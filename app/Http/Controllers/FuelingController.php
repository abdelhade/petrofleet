<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Driver;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use App\Models\NfcTag;
use App\Models\PosDevice;
use App\Models\PosRejection;
use App\Models\Station;
use App\Models\Vehicle;
use App\Models\WorkerShift;
use App\Services\HaversineService;
use App\Services\NfcCryptoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $context = $this->resolveStationAndShift($request, true, 'nfc');
        if ($context instanceof JsonResponse) {
            return $context;
        }

        $tagUid = trim((string) $request->tag_uid);

        return $this->verifyByNfcTag($request, $tagUid, $context['station_id']);
    }

    /**
     * Unified Vehicle Verification via NFC, QR Code, or Manual Plate/Vehicle Entry
     */
    public function verifyVehicle(Request $request)
    {
        $request->validate([
            'method' => 'nullable|in:nfc,qr,manual',
            'tag_uid' => 'nullable|string|max:150',
            'qr_payload' => 'nullable|string|max:500',
            'vehicle_id' => 'nullable|integer|exists:vehicles,id',
            'plate_number' => 'nullable|string|max:80',
            'device_code' => 'nullable|string|max:100',
        ]);

        $method = $this->inferVerificationMethod($request);
        if (!$method) {
            return response()->json([
                'success' => false,
                'code' => 'IDENTIFICATION_REQUIRED',
                'message' => 'يرجى تمرير بطاقة NFC أو مسح رمز QR أو إدخال رقم لوحة السيارة',
            ], 422);
        }

        $context = $this->resolveStationAndShift($request, false, $method);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        $stationId = $context['station_id'];

        if ($method === 'nfc') {
            $tagUid = trim((string) $request->tag_uid);
            if ($tagUid === '') {
                return response()->json([
                    'success' => false,
                    'code' => 'TAG_UID_REQUIRED',
                    'message' => 'يرجى إدخال أو قراءة كود شريحة NFC',
                ], 422);
            }

            return $this->verifyByNfcTag($request, $tagUid, $stationId);
        }

        if ($method === 'qr') {
            return $this->verifyByQrPayload($request, (string) $request->qr_payload, $stationId);
        }

        return $this->verifyByManualEntry($request, $stationId);
    }

    /**
     * Search active vehicles for manual plate entry / QR quick lookup in Worker App
     */
    public function searchVehicles(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $normalizedQuery = $this->normalizePlate($query);

        $vehicles = Vehicle::with(['company', 'fuelType', 'nfcTag'])
            ->where('status', 'active')
            ->whereHas('company', fn($q) => $q->where('status', 'active'))
            ->orderBy('plate_number')
            ->get()
            ->filter(function (Vehicle $vehicle) use ($query, $normalizedQuery) {
                if ($query === '') {
                    return true;
                }

                $plateNorm = $this->normalizePlate((string) $vehicle->plate_number);
                $model = mb_strtolower((string) $vehicle->model);
                $company = mb_strtolower((string) ($vehicle->company?->name ?? ''));
                $tagUid = mb_strtolower((string) ($vehicle->nfcTag?->tag_uid ?? ''));
                $qLower = mb_strtolower($query);

                return str_contains($plateNorm, $normalizedQuery)
                    || str_contains($model, $qLower)
                    || str_contains($company, $qLower)
                    || ($tagUid !== '' && str_contains($tagUid, $qLower));
            })
            ->take(15)
            ->values()
            ->map(fn(Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'model' => $vehicle->model,
                'company_name' => $vehicle->company?->name,
                'fuel_type_name' => $vehicle->fuelType?->name,
                'tag_uid' => $vehicle->nfcTag?->tag_uid,
                'qr_payload' => $vehicle->qrPayload(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $vehicles,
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
            'verification_method' => 'nullable|in:nfc,qr,manual',
        ]);

        $verificationMethod = $request->input('verification_method', 'nfc');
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
                    'verification_method' => $existingTx->verification_method ?? $verificationMethod,
                    'status' => $existingTx->status,
                ]
            ]);
        }

        $attendant = $request->user();
        $stationId = $attendant->station_id ?? $request->input('station_id');
        $activeShift = null;

        if ($attendant->hasAnyRole(['attendant', 'worker'])) {
            $activeShift = WorkerShift::with('device')
                ->where('worker_id', $attendant->id)
                ->where('station_id', $stationId)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            if (!$activeShift) {
                PosRejection::record($request, 'SHIFT_NOT_ACTIVE', 'لا يوجد شيفت عامل نشط', [
                    'verification_method' => $verificationMethod,
                    'vehicle_id' => (int) $request->vehicle_id,
                    'driver_id' => (int) $request->driver_id,
                ]);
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
                PosRejection::record($request, 'DEVICE_NOT_APPROVED', 'الجهاز غير معتمد للشيفت', [
                    'shift_id' => $activeShift->id,
                    'verification_method' => $verificationMethod,
                ]);
                return response()->json([
                    'success' => false,
                    'code' => 'DEVICE_NOT_APPROVED',
                    'message' => 'الجهاز غير معتمد للشيفت أو المحطة',
                ], 403);
            }
        }

        return DB::transaction(function () use ($request, $idempotencyKey, $attendant, $stationId, $verificationMethod, $activeShift) {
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
                        'verification_method' => $concurrentReplay->verification_method ?? $verificationMethod,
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
                }

                $driver->failed_attempts = $newFailed;
                $driver->save();

                return response()->json([
                    'success' => false,
                    'code' => 'INVALID_PIN',
                    'message' => 'كود السائق PIN غير صحيح! المحاولات المتبقية قبل القفل: ' . (3 - $newFailed)
                ], 401);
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
                'device_id' => $request->device_id ?? $activeShift?->device?->device_code ?? 'TERMINAL-POS-V2',
                'verification_method' => $verificationMethod,
                'status' => 'completed',
                'currency' => 'EGP',
                'created_at' => now(),
                'completed_at' => now(),
            ]);

            LedgerEntry::create([
                'company_id' => $company->id,
                'reference_tx_id' => $transaction->id,
                'idempotency_key' => 'debit-' . $transaction->id,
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
                    'verification_method' => $verificationMethod,
                    'is_flagged' => $isFlagged,
                    'created_at' => $transaction->created_at,
                ]
            ]);
        });
    }

    private function inferVerificationMethod(Request $request): ?string
    {
        if ($request->filled('method')) {
            return (string) $request->input('method');
        }
        if ($request->filled('qr_payload')) {
            return 'qr';
        }
        if ($request->filled('vehicle_id') || $request->filled('plate_number')) {
            return 'manual';
        }
        if ($request->filled('tag_uid')) {
            return 'nfc';
        }

        return null;
    }

    private function resolveStationAndShift(Request $request, bool $requireDeviceCodeParam, string $method): array|JsonResponse
    {
        $attendantStationId = $request->user()->station_id ?? $request->input('station_id');
        if (!$attendantStationId) {
            return response()->json(['success' => false, 'message' => 'حساب العامل غير مرتبط بأي محطة وقود'], 400);
        }

        if ($request->user()->hasAnyRole(['attendant', 'worker'])) {
            $activeShift = WorkerShift::with('device')
                ->where('worker_id', $request->user()->id)
                ->where('station_id', $attendantStationId)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            if (!$activeShift) {
                PosRejection::record($request, 'SHIFT_NOT_ACTIVE', 'لا يوجد شيفت عامل نشط', [
                    'verification_method' => $method,
                ]);
                return response()->json([
                    'success' => false,
                    'code' => 'SHIFT_NOT_ACTIVE',
                    'message' => 'لا يمكن التحقق من السيارة بدون شيفت نشط',
                ], 409);
            }

            $deviceCode = trim((string) $request->device_code);
            $hasApprovedDevice = $activeShift->device_id &&
                PosDevice::where('id', $activeShift->device_id)
                    ->where('station_id', $attendantStationId)
                    ->where('status', 'active')
                    ->exists();

            $deviceCodeMismatch = $deviceCode !== '' &&
                $activeShift->device &&
                $activeShift->device->device_code !== $deviceCode;

            if (!$hasApprovedDevice || ($requireDeviceCodeParam && $deviceCode === '') || $deviceCodeMismatch) {
                PosRejection::record($request, 'DEVICE_NOT_APPROVED', 'الجهاز غير معتمد للشيفت', [
                    'shift_id' => $activeShift->id,
                    'verification_method' => $method,
                ]);
                return response()->json([
                    'success' => false,
                    'code' => 'DEVICE_NOT_APPROVED',
                    'message' => 'الجهاز غير معتمد للشيفت أو المحطة',
                ], 403);
            }
        }

        return ['station_id' => (int) $attendantStationId];
    }

    private function verifyByNfcTag(Request $request, string $tagUid, int $stationId): JsonResponse
    {
        $cryptoCheck = NfcCryptoService::verify($tagUid, $request->encrypted_payload);
        if (!$cryptoCheck['isValid']) {
            return response()->json([
                'success' => false,
                'code' => 'NFC_SECURITY_ALERT',
                'message' => "فشل التحقق الأمني من الشريحة: {$cryptoCheck['error']}"
            ], 400);
        }

        $tag = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])
            ->where('tag_uid', $tagUid)
            ->first();

        if (!$tag || !$tag->vehicle) {
            return response()->json([
                'success' => false,
                'code' => 'TAG_NOT_REGISTERED',
                'message' => 'شريحة الـ NFC غير مسجلة بالنظام أو غير مربوطة بأي سيارة'
            ], 404);
        }

        if ($tag->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'شريحة الـ NFC ملغاة أو موقوفة'], 403);
        }

        $tag->last_scanned_at = now();
        $tag->save();

        return $this->verifyResolvedVehicle($request, $tag->vehicle, $tag, 'nfc', $stationId);
    }

    private function verifyByQrPayload(Request $request, string $rawPayload, int $stationId): JsonResponse
    {
        $payload = trim($rawPayload);
        if ($payload === '') {
            return response()->json([
                'success' => false,
                'code' => 'QR_PAYLOAD_REQUIRED',
                'message' => 'رمز QR فارغ، يرجى إعادة المسح أو إدخال الكود',
            ], 422);
        }

        $vehicle = null;
        $tag = null;

        // 1. JSON payload: {"vehicle_id": 1, "tag_uid": "...", "plate_number": "..."}
        if (str_starts_with($payload, '{')) {
            $decoded = json_decode($payload, true);
            if (is_array($decoded)) {
                if (!empty($decoded['vehicle_id'])) {
                    $vehicle = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])->find((int) $decoded['vehicle_id']);
                } elseif (!empty($decoded['tag_uid'])) {
                    $tag = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])->where('tag_uid', trim((string) $decoded['tag_uid']))->first();
                    $vehicle = $tag?->vehicle;
                } elseif (!empty($decoded['plate_number'])) {
                    $vehicle = $this->findVehicleByPlate((string) $decoded['plate_number']);
                }
            }
        }

        // 2. Signed or prefix vehicle QR: PETROFLEET:VEH:{id}:{sig} | PF-VEH:{id}
        if (!$vehicle && preg_match('/^(?:PETROFLEET:VEH|PF-VEH):(\d+)(?::([a-f0-9]+))?$/i', $payload, $matches)) {
            $vehicleId = (int) $matches[1];
            $providedSig = $matches[2] ?? null;
            $candidate = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])->find($vehicleId);

            if ($candidate && $providedSig !== null) {
                $expectedSig = substr(hash_hmac('sha256', "PETROFLEET:VEH:{$candidate->id}", (string) config('app.key')), 0, 12);
                if (!hash_equals($expectedSig, strtolower($providedSig))) {
                    return response()->json([
                        'success' => false,
                        'code' => 'QR_SECURITY_ALERT',
                        'message' => 'فشل التحقق الأمني من رمز QR — التوقيع الرقمي غير صالح',
                    ], 400);
                }
            }

            $vehicle = $candidate;
        }

        // 3. Tag-prefixed QR: PETROFLEET:TAG:{uid} | PF-TAG:{uid}
        if (!$vehicle && preg_match('/^(?:PETROFLEET:TAG|PF-TAG):(.+)$/i', $payload, $matches)) {
            $tag = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])->where('tag_uid', trim($matches[1]))->first();
            $vehicle = $tag?->vehicle;
        }

        // 4. Raw NFC tag UID or plate number encoded in QR
        if (!$vehicle) {
            $tag = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])->where('tag_uid', $payload)->first();
            $vehicle = $tag?->vehicle;
        }

        if (!$vehicle) {
            $vehicle = $this->findVehicleByPlate($payload);
        }

        if (!$vehicle) {
            PosRejection::record($request, 'QR_VEHICLE_NOT_FOUND', 'لم يتم العثور على سيارة مطابقة لرمز QR', [
                'verification_method' => 'qr',
            ]);
            return response()->json([
                'success' => false,
                'code' => 'QR_VEHICLE_NOT_FOUND',
                'message' => 'رمز QR غير مسجل أو غير مرتبط بأي مركبة بالنظام',
            ], 404);
        }

        if ($tag && $tag->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'البطاقة المرتبطة بالرمز موقوفة'], 403);
        }

        return $this->verifyResolvedVehicle($request, $vehicle, $tag ?? $vehicle->nfcTag, 'qr', $stationId);
    }

    private function verifyByManualEntry(Request $request, int $stationId): JsonResponse
    {
        $vehicle = null;

        if ($request->filled('vehicle_id')) {
            $vehicle = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
                ->find((int) $request->vehicle_id);
        } elseif ($request->filled('plate_number')) {
            $vehicle = $this->findVehicleByPlate((string) $request->plate_number);
        }

        if (!$vehicle) {
            PosRejection::record($request, 'VEHICLE_NOT_FOUND', 'لم يتم العثور على السيارة بالإدخال اليدوي', [
                'verification_method' => 'manual',
            ]);
            return response()->json([
                'success' => false,
                'code' => 'VEHICLE_NOT_FOUND',
                'message' => 'لم يتم العثور على مركبة مطابقة لرقم اللوحة المدخل',
            ], 404);
        }

        return $this->verifyResolvedVehicle($request, $vehicle, $vehicle->nfcTag, 'manual', $stationId);
    }

    private function findVehicleByPlate(string $plateInput): ?Vehicle
    {
        $trimmed = trim($plateInput);
        if ($trimmed === '') {
            return null;
        }

        $exact = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
            ->where('plate_number', $trimmed)
            ->first();

        if ($exact) {
            return $exact;
        }

        $target = $this->normalizePlate($trimmed);
        if ($target === '') {
            return null;
        }

        return Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
            ->get()
            ->first(fn(Vehicle $v) => $this->normalizePlate((string) $v->plate_number) === $target);
    }

    private function normalizePlate(string $plate): string
    {
        $arabicDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latinDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $normalized = str_replace($arabicDigits, $latinDigits, $plate);
        $normalized = str_replace(['أ', 'إ', 'آ', 'ى', 'ة'], ['ا', 'ا', 'ا', 'ي', 'ه'], $normalized);
        $normalized = preg_replace('/[\s\-_]+/u', '', $normalized) ?? $normalized;

        return mb_strtolower($normalized);
    }

    private function verifyResolvedVehicle(
        Request $request,
        Vehicle $vehicle,
        ?NfcTag $tag,
        string $method,
        int $stationId
    ): JsonResponse {
        $vehicle->loadMissing(['fuelType', 'company', 'policy']);
        $company = $vehicle->company;
        $fuelType = $vehicle->fuelType;
        $station = Station::find($stationId);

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

        // Quota Calculations (Daily & Monthly)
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

        // Geofencing Calculation
        $gpsLat = $request->gps_lat ? (float) $request->gps_lat : null;
        $gpsLng = $request->gps_lng ? (float) $request->gps_lng : null;
        $distance = null;
        $isWithinGeofence = true;
        $allowedRadius = $station?->geofence_radius_meters ?? 200;

        if ($gpsLat && $gpsLng && $station) {
            $distance = HaversineService::distanceMeters($gpsLat, $gpsLng, (float) $station->latitude, (float) $station->longitude);
            $isWithinGeofence = $distance <= $allowedRadius;
        }

        // Eligible Drivers (Whitelist filter)
        $drivers = Driver::where('company_id', $company->id)
            ->where('status', 'active')
            ->get()
            ->filter(function ($d) use ($vehicle) {
                $whitelistedCount = DB::table('driver_vehicle_whitelist')->where('driver_id', $d->id)->count();
                if ($whitelistedCount === 0) {
                    return true;
                }
                return DB::table('driver_vehicle_whitelist')
                    ->where('driver_id', $d->id)
                    ->where('vehicle_id', $vehicle->id)
                    ->exists();
            })
            ->values()
            ->map(fn($d) => ['id' => $d->id, 'name' => $d->name, 'phone' => $d->phone]);

        return response()->json([
            'success' => true,
            'data' => [
                'verification_method' => $method,
                'tag_uid' => $tag?->tag_uid,
                'qr_payload' => $vehicle->qrPayload(),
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
                    'is_locked' => true,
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
}
