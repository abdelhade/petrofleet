<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Driver;
use App\Models\FuelTransaction;
use App\Models\FuelType;
use App\Models\LedgerEntry;
use App\Models\NfcTag;
use App\Models\Station;
use App\Models\Vehicle;
use App\Models\WorkerShift;
use App\Models\PosDevice;
use App\Models\PosRejection;
use App\Services\HaversineService;
use App\Services\NfcCryptoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FuelingController extends Controller
{
    /**
     * FR-4.1: NFC Scan and Sequential Verification
     */
    public function verifyTag(Request $request)
    {
        $request->validate([
            'tag_uid' => 'required|string',
        ]);

        $attendantStationId = $request->user()->station_id ?? $request->input('station_id');
        if (!$attendantStationId) {
            return response()->json(['success' => false, 'message' => 'حساب العامل غير مرتبط بأي محطة وقود'], 400);
        }

        if ($request->user()->hasAnyRole(['attendant', 'worker'])) {
            $activeShift = WorkerShift::where('worker_id', $request->user()->id)
                ->where('station_id', $attendantStationId)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            if (!$activeShift) {
                PosRejection::record($request, 'SHIFT_NOT_ACTIVE', 'لا يوجد شيفت عامل نشط');
                return response()->json([
                    'success' => false,
                    'code' => 'SHIFT_NOT_ACTIVE',
                    'message' => 'لا يمكن مسح بطاقة NFC بدون شيفت نشط',
                ], 409);
            }

            $deviceCode = trim((string) $request->device_code);
            if ($deviceCode === '' || !$activeShift->device_id ||
                !PosDevice::where('id', $activeShift->device_id)
                    ->where('station_id', $attendantStationId)
                    ->where('status', 'active')
                    ->exists()) {
                PosRejection::record($request, 'DEVICE_NOT_APPROVED', 'الجهاز غير معتمد للشيفت');
                return response()->json([
                    'success' => false,
                    'code' => 'DEVICE_NOT_APPROVED',
                    'message' => 'الجهاز غير معتمد للشيفت أو المحطة',
                ], 403);
            }
        }

        $tagUid = trim($request->tag_uid);

        // 1. Cryptographic Authentication
        $cryptoCheck = NfcCryptoService::verify($tagUid, $request->encrypted_payload);
        if (!$cryptoCheck['isValid']) {
            return response()->json([
                'success' => false,
                'code' => 'NFC_SECURITY_ALERT',
                'message' => "فشل التحقق الأمني من الشريحة: {$cryptoCheck['error']}"
            ], 400);
        }

        // 2. Fetch Tag, Vehicle, Fuel, Company, Station
        $tag = NfcTag::with(['vehicle.fuelType', 'vehicle.company'])->where('tag_uid', $tagUid)->first();

        if (!$tag || !$tag->vehicle) {
            return response()->json([
                'success' => false,
                'code' => 'TAG_NOT_REGISTERED',
                'message' => 'شريحة الـ NFC غير مسجلة بالنظام أو غير مربوطة بأي سيارة'
            ], 404);
        }

        $vehicle = $tag->vehicle;
        $company = $vehicle->company;
        $fuelType = $vehicle->fuelType;
        $station = Station::find($attendantStationId);

        $policy = $vehicle->policy;
        if ($policy && $policy->status === 'active') {
            $allowedStations = $policy->allowed_stations ?? [];
            if ($allowedStations !== [] && !in_array((int) $station?->id, array_map('intval', $allowedStations), true)) {
                return response()->json([
                    'success' => false,
                    'code' => 'STATION_NOT_ALLOWED',
                    'message' => 'المركبة غير مخولة بالتموين من هذه المحطة'
                ], 403);
            }

            $allowedDays = $policy->allowed_days ?? [];
            if ($allowedDays !== [] && !in_array((int) now()->dayOfWeek, array_map('intval', $allowedDays), true)) {
                return response()->json([
                    'success' => false,
                    'code' => 'DAY_NOT_ALLOWED',
                    'message' => 'المركبة غير مخولة بالتموين في هذا اليوم'
                ], 403);
            }

            if ($policy->allowed_time_from && $policy->allowed_time_to) {
                $currentTime = now()->format('H:i');
                if ($currentTime < $policy->allowed_time_from || $currentTime > $policy->allowed_time_to) {
                    return response()->json([
                        'success' => false,
                        'code' => 'TIME_WINDOW_NOT_ALLOWED',
                        'message' => 'التموين خارج نافذة الوقت المسموح للمركبة'
                    ], 403);
                }
            }
        }

        // Status checks
        if ($tag->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'شريحة الـ NFC ملغاة أو موقوفة'], 403);
        }
        if ($vehicle->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'حساب السيارة موقوف حالياً'], 403);
        }
        if ($company->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'حساب الشركة المالكة موقوف من قبل الإدارة'], 403);
        }

        // Financial balance check
        $availableFunds = $company->billing_type === 'prepaid'
            ? (float) $company->balance
            : (float) $company->balance + (float) $company->credit_limit;

        if ($availableFunds <= 0) {
            return response()->json([
                'success' => false,
                'code' => 'INSUFFICIENT_BALANCE',
                'message' => $company->billing_type === 'prepaid'
                    ? 'رصيد الشركة مسبق الدفع نفد (0.00 ج.م). يرجى تغذية الرصيد'
                    : 'تجاوزت الشركة الحد الائتماني المسموح به'
            ], 403);
        }

        // 3. Quota Calculations (Daily & Monthly)
        $dailyConsumed = FuelTransaction::where('vehicle_id', $vehicle->id)
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('liters');

        $monthlyConsumed = FuelTransaction::where('vehicle_id', $vehicle->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', 'completed')
            ->sum('liters');

        $remainingDaily = max(0, (float) $vehicle->daily_limit_liters - (float) $dailyConsumed);
        $remainingMonthly = max(0, (float) $vehicle->monthly_limit_liters - (float) $monthlyConsumed);

        if ($remainingDaily <= 0) {
            return response()->json([
                'success' => false,
                'code' => 'DAILY_LIMIT_EXCEEDED',
                'message' => "استنفدت السيارة الحصة اليومية بالكامل ({$vehicle->daily_limit_liters} لتر)"
            ], 403);
        }
        if ($remainingMonthly <= 0) {
            return response()->json([
                'success' => false,
                'code' => 'MONTHLY_LIMIT_EXCEEDED',
                'message' => "استنفدت السيارة الحصة الشهرية بالكامل ({$vehicle->monthly_limit_liters} لتر)"
            ], 403);
        }

        $unitPrice = (float) $fuelType->price_per_liter;
        $maxAffordableLiters = floor(($availableFunds / $unitPrice) * 100) / 100;

        $maxAvailableLiters = min(
            (float) $vehicle->max_liters_per_tx,
            $remainingDaily,
            $remainingMonthly,
            $maxAffordableLiters
        );

        // 4. Geofencing Calculation
        $gpsLat = $request->gps_lat ? (float) $request->gps_lat : null;
        $gpsLng = $request->gps_lng ? (float) $request->gps_lng : null;
        $distance = null;
        $isWithinGeofence = true;
        $allowedRadius = $station?->geofence_radius_meters ?? 200;

        if ($gpsLat && $gpsLng && $station) {
            $distance = HaversineService::distanceMeters($gpsLat, $gpsLng, (float) $station->latitude, (float) $station->longitude);
            $isWithinGeofence = $distance <= $allowedRadius;
        }

        // 5. Eligible Drivers (Whitelist filter)
        $drivers = Driver::where('company_id', $company->id)
            ->where('status', 'active')
            ->get()
            ->filter(function ($d) use ($vehicle) {
                $whitelistedCount = DB::table('driver_vehicle_whitelist')->where('driver_id', $d->id)->count();
                if ($whitelistedCount === 0) {
                    return true; // allowed for all vehicles
                }
                return DB::table('driver_vehicle_whitelist')
                    ->where('driver_id', $d->id)
                    ->where('vehicle_id', $vehicle->id)
                    ->exists();
            })
            ->values()
            ->map(fn($d) => ['id' => $d->id, 'name' => $d->name, 'phone' => $d->phone]);

        // Update last scanned timestamp
        $tag->last_scanned_at = now();
        $tag->save();

        return response()->json([
            'success' => true,
            'data' => [
                'vehicle' => [
                    'id' => $vehicle->id,
                    'plate_number' => $vehicle->plate_number,
                    'model' => $vehicle->model,
                    'max_liters_per_tx' => (float) $vehicle->max_liters_per_tx,
                    'daily_limit' => (float) $vehicle->daily_limit_liters,
                    'remaining_daily' => $remainingDaily,
                    'remaining_monthly' => $remainingMonthly,
                ],
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'billing_type' => $company->billing_type,
                ],
                'fuel_type' => [
                    'id' => $fuelType->id,
                    'code' => $fuelType->code,
                    'name' => $fuelType->name,
                    'price_per_liter' => (float) $fuelType->price_per_liter,
                    'is_locked' => true, // FR-4.2
                ],
                'max_allowed_liters' => max(0, $maxAvailableLiters),
                'geofence' => [
                    'is_within_geofence' => $isWithinGeofence,
                    'distance_meters' => $distance,
                    'radius_meters' => $allowedRadius,
                    'warning' => $isWithinGeofence ? null : "تنبيه أمني: بعد الهاتف عن المحطة ({$distance}م) يتجاوز النطاق المسموح",
                ],
                'eligible_drivers' => $drivers,
            ]
        ]);
    }

    /**
     * FR-4.3 & FR-4.4: Confirm Fueling with Row-Level Lock, Idempotency, and Driver PIN
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'idempotency_key' => 'required|string',
            'vehicle_id' => 'required|exists:vehicles,id',
            'fuel_type_id' => 'required|exists:fuel_types,id',
            'liters' => 'required|numeric|min:0.5',
            'driver_id' => 'required|exists:drivers,id',
            'driver_pin' => 'required|string',
        ]);

        $idempotencyKey = trim($request->idempotency_key);

        // 1. Check Idempotency Key Replay
        $existingTx = FuelTransaction::with(['company', 'station', 'vehicle', 'driver', 'fuelType'])
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingTx) {
            return response()->json([
                'success' => true,
                'is_idempotent_replay' => true,
                'message' => 'تم استرجاع نتيجة العملية المكتملة مسبقاً (Idempotent Cached Response)',
                'transaction' => [
                    'id' => $existingTx->id,
                    'transaction_code' => $existingTx->transaction_code,
                    'plate_number' => $existingTx->vehicle?->plate_number,
                    'driver_name' => $existingTx->driver?->name,
                    'fuel_name' => $existingTx->fuelType?->name,
                    'liters' => $existingTx->liters,
                    'total_amount' => $existingTx->total_amount,
                    'status' => $existingTx->status,
                ]
            ]);
        }

        $attendant = $request->user();
        $stationId = $attendant->station_id ?? $request->input('station_id');

        if ($attendant->hasAnyRole(['attendant', 'worker'])) {
            $activeShift = WorkerShift::where('worker_id', $attendant->id)
                ->where('station_id', $stationId)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            if (!$activeShift) {
                PosRejection::record($request, 'SHIFT_NOT_ACTIVE', 'لا يوجد شيفت عامل نشط');
                return response()->json([
                    'success' => false,
                    'code' => 'SHIFT_NOT_ACTIVE',
                    'message' => 'لا يمكن تأكيد التموين بدون شيفت نشط',
                ], 409);
            }

            if (!$activeShift->device_id ||
                !PosDevice::where('id', $activeShift->device_id)
                    ->where('station_id', $stationId)
                    ->where('status', 'active')
                    ->exists()) {
                PosRejection::record($request, 'DEVICE_NOT_APPROVED', 'الجهاز غير معتمد للشيفت');
                return response()->json([
                    'success' => false,
                    'code' => 'DEVICE_NOT_APPROVED',
                    'message' => 'الجهاز غير معتمد للشيفت أو المحطة',
                ], 403);
            }
        }

        return DB::transaction(function () use ($request, $idempotencyKey, $attendant, $stationId) {
            $concurrentReplay = FuelTransaction::with(['company', 'station', 'vehicle', 'driver', 'fuelType'])
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($concurrentReplay) {
                return response()->json([
                    'success' => true,
                    'is_idempotent_replay' => true,
                    'message' => 'تم استرجاع نتيجة العملية المكتملة مسبقاً',
                    'transaction' => [
                        'id' => $concurrentReplay->id,
                        'transaction_code' => $concurrentReplay->transaction_code,
                        'plate_number' => $concurrentReplay->vehicle?->plate_number,
                        'driver_name' => $concurrentReplay->driver?->name,
                        'fuel_name' => $concurrentReplay->fuelType?->name,
                        'liters' => $concurrentReplay->liters,
                        'total_amount' => $concurrentReplay->total_amount,
                        'status' => $concurrentReplay->status,
                    ],
                ]);
            }

            $vehicle = Vehicle::with('fuelType')->where('id', $request->vehicle_id)->firstOrFail();

            $policy = $vehicle->policy;
            if ($policy && $policy->status === 'active') {
                $allowedStations = $policy->allowed_stations ?? [];
                if ($allowedStations !== [] && !in_array((int) $stationId, array_map('intval', $allowedStations), true)) {
                    return response()->json([
                        'success' => false,
                        'code' => 'STATION_NOT_ALLOWED',
                        'message' => 'المركبة غير مخولة بالتموين من هذه المحطة'
                    ], 403);
                }
            }

            // Fuel type match verification
            if ((int) $request->fuel_type_id !== (int) $vehicle->fuel_type_id) {
                return response()->json([
                    'success' => false,
                    'message' => "نوع الوقود المختار غير مطابق للنوع المعتمد للسيارة: {$vehicle->fuelType?->name}"
                ], 400);
            }

            // Driver PIN & Lockout Verification
            $driver = Driver::where('id', $request->driver_id)->where('company_id', $vehicle->company_id)->firstOrFail();

            if ($driver->locked_until && $driver->locked_until > now()) {
                $remMinutes = ceil(now()->diffInMinutes($driver->locked_until));
                return response()->json([
                    'success' => false,
                    'code' => 'DRIVER_LOCKED_OUT',
                    'message' => "حساب السائق مقفل مؤقتاً لتجاوز محاولات الـ PIN الخاطئة. يرجى المحاولة بعد {$remMinutes} دقيقة"
                ], 403);
            }

            if (!password_verify((string) $request->driver_pin, $driver->pin_hash)) {
                $newFailed = $driver->failed_attempts + 1;
                if ($newFailed >= 3) {
                    $driver->failed_attempts = $newFailed;
                    $driver->locked_until = now()->addMinutes(15);
                    $driver->save();

                    return response()->json([
                        'success' => false,
                        'code' => 'DRIVER_LOCKED_OUT',
                        'message' => 'تم قفل حساب السائق مؤقتاً لمدة 15 دقيقة بعد 3 محاولات خاطئة متتالية'
                    ], 403);
                } else {
                    $driver->failed_attempts = $newFailed;
                    $driver->save();

                    return response()->json([
                        'success' => false,
                        'code' => 'INVALID_PIN',
                        'message' => 'كود السائق PIN غير صحيح! المحاولات المتبقية قبل القفل: ' . (3 - $newFailed)
                    ], 401);
                }
            }

            // Reset failed attempts on success
            $driver->failed_attempts = 0;
            $driver->locked_until = null;
            $driver->save();

            // Atomic Row Lock on Company Balance
            $company = Company::where('id', $vehicle->company_id)->lockForUpdate()->firstOrFail();

            $liters = (float) $request->liters;
            $unitPrice = (float) $vehicle->fuelType->price_per_liter;
            $totalAmount = round($liters * $unitPrice, 2);

            $currentBalance = (float) $company->balance;
            $creditLimit = (float) $company->credit_limit;
            $newBalance = round($currentBalance - $totalAmount, 2);

            if ($company->billing_type === 'prepaid') {
                if ($newBalance < 0) {
                    return response()->json([
                        'success' => false,
                        'message' => "رصيد الشركة الحالي ({$currentBalance} ج.م) لا يكفي لتغطية تكلفة الوقود ({$totalAmount} ج.م)"
                    ], 400);
                }
            } else {
                if ($newBalance < -$creditLimit) {
                    return response()->json([
                        'success' => false,
                        'message' => "تتجاوز هذه العملية الحد الائتماني الأقصى للشركة ({$creditLimit} ج.م)"
                    ], 400);
                }
            }

            // Deduct Balance
            $company->balance = $newBalance;
            $company->save();

            // Geofence check
            $station = Station::find($stationId);
            $gpsLat = $request->gps_lat ? (float) $request->gps_lat : null;
            $gpsLng = $request->gps_lng ? (float) $request->gps_lng : null;
            $distance = null;
            $isFlagged = false;
            $flagReason = null;

            if ($gpsLat && $gpsLng && $station) {
                $distance = HaversineService::distanceMeters($gpsLat, $gpsLng, (float) $station->latitude, (float) $station->longitude);
                if ($distance > ($station->geofence_radius_meters ?? 200)) {
                    $isFlagged = true;
                    $flagReason = "Geofence Breach: المسافة بين العامل والمحطة ({$distance}م) تجاوزت المسموح ({$station->geofence_radius_meters}م)";
                }
            }

            $txCode = 'TX-' . date('Ymd') . '-' . rand(1000, 9999);

            $transaction = FuelTransaction::create([
                'transaction_code' => $txCode,
                'idempotency_key' => $idempotencyKey,
                'company_id' => $company->id,
                'station_id' => $stationId,
                'attendant_id' => $attendant->id,
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'fuel_type_id' => $vehicle->fuel_type_id,
                'liters' => $liters,
                'unit_price' => $unitPrice,
                'total_amount' => $totalAmount,
                'gps_lat' => $gpsLat,
                'gps_lng' => $gpsLng,
                'distance_to_station_meters' => $distance,
                'is_flagged' => $isFlagged,
                'flag_reason' => $flagReason,
                'device_id' => $request->device_id ?? 'TERMINAL-POS-V2',
                'status' => 'completed',
                'currency' => 'EGP',
                'created_at' => now(),
                'completed_at' => now(),
            ]);

            LedgerEntry::create([
                'company_id' => $company->id,
                'reference_tx_id' => $transaction->id,
                'idempotency_key' => 'debit-'.$transaction->id,
                'entry_type' => 'debit',
                'source' => 'fueling',
                'amount' => $totalAmount,
                'currency' => 'EGP',
                'balance_after' => $newBalance,
                'description' => "تموين وقود ({$vehicle->fuelType?->name} - {$liters} لتر) لسيارة {$vehicle->plate_number}",
                'created_by' => $attendant->id,
                'created_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تمت العملية وخصم الرصيد بنجاح',
                'transaction' => [
                    'id' => $transaction->id,
                    'transaction_code' => $txCode,
                    'company_name' => $company->name,
                    'station_name' => $station?->name ?? 'محطة الوقود',
                    'plate_number' => $vehicle->plate_number,
                    'vehicle_model' => $vehicle->model,
                    'driver_name' => $driver->name,
                    'fuel_name' => $vehicle->fuelType?->name,
                    'liters' => $liters,
                    'unit_price' => $unitPrice,
                    'total_amount' => $totalAmount,
                    'balance_after' => $newBalance,
                    'is_flagged' => $isFlagged,
                    'created_at' => $transaction->created_at,
                ]
            ]);
        });
    }
}
