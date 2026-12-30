<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyFuelPrice;
use App\Models\Driver;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use App\Models\NfcTag;
use App\Models\PosDevice;
use App\Models\PosRejection;
use App\Models\Station;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkerShift;
use App\Services\AuditService;
use App\Services\FuelingGuardService;
use App\Services\NotificationService;
use App\Services\VehicleVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FuelingController extends Controller
{
    // =========================================================================
    // FR-4.1 — NFC Scan
    // =========================================================================

    public function verifyTag(Request $request): JsonResponse
    {
        $request->validate(['tag_uid' => 'required|string']);

        $context = $this->resolveStationAndShift($request, true, 'nfc');
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return VehicleVerificationService::byNfc(
            $request,
            trim((string) $request->tag_uid),
            $context['station_id']
        );
    }

    // =========================================================================
    // Unified Verify (NFC / QR / Manual)
    // =========================================================================

    public function verifyVehicle(Request $request): JsonResponse
    {
        $request->validate([
            'method'       => 'nullable|in:nfc,qr,manual',
            'tag_uid'      => 'nullable|string|max:150',
            'qr_payload'   => 'nullable|string|max:500',
            'vehicle_id'   => 'nullable|integer|exists:vehicles,id',
            'plate_number' => 'nullable|string|max:80',
            'device_code'  => 'nullable|string|max:100',
        ]);

        $method = $this->inferVerificationMethod($request);
        if (! $method) {
            return response()->json([
                'success' => false,
                'code'    => 'IDENTIFICATION_REQUIRED',
                'message' => 'يرجى تمرير بطاقة NFC أو مسح رمز QR أو إدخال رقم لوحة السيارة',
            ], 422);
        }

        $context = $this->resolveStationAndShift($request, false, $method);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        $stationId = $context['station_id'];

        return match ($method) {
            'nfc'    => VehicleVerificationService::byNfc($request, trim((string) $request->tag_uid), $stationId),
            'qr'     => VehicleVerificationService::byQr($request, (string) $request->qr_payload, $stationId),
            default  => VehicleVerificationService::byManual($request, $stationId),
        };
    }

    // =========================================================================
    // Vehicle Search
    // =========================================================================

    public function searchVehicles(Request $request): JsonResponse
    {
        $query           = trim((string) $request->query('q', ''));
        $normalizedQuery = VehicleVerificationService::normalizePlate($query);

        $vehicles = Vehicle::with(['company', 'fuelType', 'nfcTag'])
            ->where('status', 'active')
            ->whereHas('company', fn ($q) => $q->where('status', 'active'))
            ->orderBy('plate_number')
            ->get()
            ->filter(function (Vehicle $v) use ($query, $normalizedQuery) {
                if ($query === '') {
                    return true;
                }
                $plateNorm = VehicleVerificationService::normalizePlate((string) $v->plate_number);
                $qLower    = mb_strtolower($query);

                return str_contains($plateNorm, $normalizedQuery)
                    || str_contains(mb_strtolower((string) $v->model), $qLower)
                    || str_contains(mb_strtolower((string) ($v->company?->name ?? '')), $qLower)
                    || str_contains(mb_strtolower((string) ($v->nfcTag?->tag_uid ?? '')), $qLower);
            })
            ->take(15)
            ->values()
            ->map(fn (Vehicle $v) => [
                'id'            => $v->id,
                'plate_number'  => $v->plate_number,
                'model'         => $v->model,
                'company_name'  => $v->company?->name,
                'fuel_type_name'=> $v->fuelType?->name,
                'tag_uid'       => $v->nfcTag?->tag_uid,
                'qr_payload'    => $v->qrPayload(),
            ]);

        return response()->json(['success' => true, 'data' => $vehicles]);
    }

    // =========================================================================
    // FR-4.3 & FR-4.4 — Confirm Fueling
    // =========================================================================

    public function confirm(Request $request): JsonResponse
    {
        $request->validate([
            'idempotency_key'     => 'required|string|max:100',
            'vehicle_id'          => 'required|exists:vehicles,id',
            'fuel_type_id'        => 'required|exists:fuel_types,id',
            'liters'              => 'required|numeric|decimal:0,2|min:0.5',
            'driver_id'           => 'required|exists:drivers,id',
            'driver_pin'          => 'required|string',
            'verification_method' => 'nullable|in:nfc,qr,manual',
            'odometer_image'      => 'required|image|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'odometer_image.required' => 'يلزم تصوير شاشة العداد لتأكيد العملية',
            'odometer_image.image'    => 'ملف صورة العداد غير صالح',
            'odometer_image.mimes'    => 'صيغة صورة العداد غير مدعومة (JPG, PNG, WEBP)',
        ]);

        $verificationMethod = $request->input('verification_method') ?: 'nfc';
        $idempotencyKey     = trim((string) $request->idempotency_key);
        $attendant          = $request->user();
        $stationId          = (int) ($attendant->station_id ?? $request->input('station_id'));

        // --- Idempotency: fast path before entering transaction ---
        $existingTx = FuelTransaction::with(['company', 'station', 'vehicle', 'driver', 'fuelType'])
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingTx) {
            return $this->replayResponse($existingTx, $attendant, $stationId, $verificationMethod);
        }

        // --- Pre-flight shift + device check (outside transaction for speed) ---
        $preShift = FuelingGuardService::resolveShiftAndDevice(
            $request, $stationId, $verificationMethod, false
        );
        if ($preShift instanceof JsonResponse) {
            return $preShift;
        }

        // --- Main atomic transaction ---
        return DB::transaction(function () use (
            $request, $idempotencyKey, $attendant, $stationId, $verificationMethod, $preShift
        ) {
            // Double-check idempotency inside transaction (concurrent request guard)
            $concurrentTx = FuelTransaction::with(['company', 'station', 'vehicle', 'driver', 'fuelType'])
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($concurrentTx) {
                return $this->replayResponse($concurrentTx, $attendant, $stationId, $verificationMethod);
            }

            // Lock shift + device again inside transaction
            $shift = FuelingGuardService::resolveShiftAndDevice(
                $request, $stationId, $verificationMethod, true
            );
            if ($shift instanceof JsonResponse) {
                return $shift;
            }

            // Lock station
            $station = Station::whereKey($stationId)->lockForUpdate()->first();
            if (! $station || $station->status !== 'active') {
                return FuelingGuardService::reject($request, 'STATION_INACTIVE',
                    'المحطة غير متاحة لتنفيذ التموين', 403);
            }

            // Geofencing
            $location = FuelingGuardService::resolveLocation($request, $station);
            if ($location instanceof JsonResponse) {
                return $location;
            }

            // Lock vehicle + load relations
            $vehicle = Vehicle::whereKey($request->vehicle_id)
                ->lockForUpdate()
                ->firstOrFail();
            $vehicle->load(['fuelType', 'company', 'policy']);

            if (($err = FuelingGuardService::checkVehicle($request, $vehicle)) !== null) {
                return $err;
            }

            // Lock company
            $company = Company::whereKey($vehicle->company_id)->lockForUpdate()->firstOrFail();
            if (($err = FuelingGuardService::checkCompany($request, $company)) !== null) {
                return $err;
            }

            // Lock driver
            $driver = Driver::whereKey($request->driver_id)
                ->where('company_id', $vehicle->company_id)
                ->lockForUpdate()
                ->first();

            if (! $driver) {
                return FuelingGuardService::reject($request, 'DRIVER_NOT_ELIGIBLE',
                    'السائق غير تابع للشركة المالكة للمركبة', 403);
            }

            if (($err = FuelingGuardService::checkDriver($request, $driver, $vehicle)) !== null) {
                return $err;
            }

            if (($err = FuelingGuardService::checkFuelType($request, $vehicle, (int) $request->fuel_type_id)) !== null) {
                return $err;
            }

            if (($err = FuelingGuardService::checkVehiclePolicy($vehicle, $station)) !== null) {
                return $err;
            }

            $liters = (float) $request->liters;

            $quota = FuelingGuardService::checkQuota($request, $vehicle, $liters);
            if ($quota instanceof JsonResponse) {
                return $quota;
            }

            // PIN verification (saves driver if correct)
            $pinErr = FuelingGuardService::verifyDriverPin($driver, (string) $request->driver_pin);
            if ($pinErr !== null) {
                return $pinErr;
            }

            // Balance check — السعر الخاص بالشركة، الرصيد واحد
            $fuelTypeId  = (int) $vehicle->fuel_type_id;

            // استخدام سعر الشركة الخاص إن وُجد، وإلا السعر العالمي
            $customPrice = CompanyFuelPrice::where('company_id', $company->id)
                ->where('fuel_type_id', $fuelTypeId)
                ->value('price_per_liter');
            $unitPrice   = $customPrice !== null
                ? (float) $customPrice
                : (float) $vehicle->fuelType->price_per_liter;

            $totalAmount = round($liters * $unitPrice, 2);

            $balanceResult = FuelingGuardService::checkBalance($company, $totalAmount);
            if ($balanceResult instanceof JsonResponse) {
                return $balanceResult;
            }

            // --- Deduct from company balance ---
            $company->balance = $balanceResult['new_balance'];
            $company->save();

            $odometerImagePath = $request->hasFile('odometer_image')
                ? $request->file('odometer_image')->store('odometer_photos', 'public')
                : null;

            $txCode = 'TX-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

            $transaction = FuelTransaction::create([
                'transaction_code'            => $txCode,
                'idempotency_key'             => $idempotencyKey,
                'company_id'                  => $company->id,
                'station_id'                  => $stationId,
                'attendant_id'                => $attendant->id,
                'vehicle_id'                  => $vehicle->id,
                'driver_id'                   => $driver->id,
                'fuel_type_id'                => $vehicle->fuel_type_id,
                'liters'                      => $liters,
                'unit_price'                  => $unitPrice,
                'total_amount'                => $totalAmount,
                'gps_lat'                     => $location['latitude'],
                'gps_lng'                     => $location['longitude'],
                'distance_to_station_meters'  => $location['distance_meters'],
                'is_flagged'                  => false,
                'flag_reason'                 => null,
                'device_id'                   => $shift?->device?->device_code
                                                    ?? $request->input('device_id')
                                                    ?? 'TERMINAL-POS-V2',
                'verification_method'         => $verificationMethod,
                'odometer_image'              => $odometerImagePath,
                'status'                      => 'completed',
                'currency'                    => 'EGP',
                'created_at'                  => now(),
                'completed_at'                => now(),
            ]);

            LedgerEntry::create([
                'company_id'      => $company->id,
                'reference_tx_id' => $transaction->id,
                'idempotency_key' => 'debit-' . $transaction->id,
                'entry_type'      => 'debit',
                'source'          => 'fueling',
                'amount'          => $totalAmount,
                'currency'        => 'EGP',
                'balance_after'   => $balanceResult['new_balance'],
                'description'     => "تموين وقود ({$vehicle->fuelType?->name} - {$liters} لتر) لسيارة {$vehicle->plate_number}",
                'created_by'      => $attendant->id,
                'created_at'      => now(),
            ]);

            AuditService::record($request, 'fuel_transaction.created', 'fuel_transaction', $transaction->id, [
                'liters'      => $liters,
                'total'       => $totalAmount,
                'method'      => $verificationMethod,
                'vehicle_id'  => $vehicle->id,
                'driver_id'   => $driver->id,
            ]);

            // ---- إشعارات ----
            // تحديث balance في الكائن المُحمَّل لأن save() لا يُحدّث العلاقة المؤقتة
            $transaction->setRelation('company', $company);
            NotificationService::notifyTransactionCompleted($transaction);

            return response()->json([
                'success'     => true,
                'message'     => 'تمت العملية وخصم الرصيد بنجاح',
                'transaction' => [
                    'id'                  => $transaction->id,
                    'transaction_code'    => $txCode,
                    'company_name'        => $company->name,
                    'station_name'        => $station->name,
                    'plate_number'        => $vehicle->plate_number,
                    'vehicle_model'       => $vehicle->model,
                    'driver_name'         => $driver->name,
                    'fuel_name'           => $vehicle->fuelType?->name,
                    'liters'              => $liters,
                    'unit_price'          => $unitPrice,
                    'total_amount'        => $totalAmount,
                    'balance_after'       => $balanceResult['new_balance'],
                    'verification_method' => $verificationMethod,
                    'odometer_image_url'  => $transaction->odometerImageUrl(),
                    'is_flagged'          => false,
                    'created_at'          => $transaction->created_at,
                ],
            ]);
        });
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * التحقق من الشيفت قبل أي verify وتحديد station_id.
     *
     * @return array{station_id:int}|JsonResponse
     */
    private function resolveStationAndShift(Request $request, bool $requireDeviceCode, string $method): array|JsonResponse
    {
        $stationId = $request->user()->station_id ?? $request->input('station_id');
        if (! $stationId) {
            return response()->json([
                'success' => false,
                'message' => 'حساب العامل غير مرتبط بأي محطة وقود',
            ], 400);
        }

        if ($request->user()->hasAnyRole(['attendant', 'worker'])) {
            $shift = FuelingGuardService::resolveShiftAndDevice($request, (int) $stationId, $method, false);
            if ($shift instanceof JsonResponse) {
                return $shift;
            }

            // device_code mismatch check
            $deviceCode = trim((string) $request->input('device_code', ''));
            if (
                $requireDeviceCode && $deviceCode === ''
                || (
                    $deviceCode !== ''
                    && $shift
                    && $shift->device
                    && $shift->device->device_code !== $deviceCode
                )
            ) {
                PosRejection::record($request, 'DEVICE_NOT_APPROVED', 'الجهاز غير معتمد للشيفت', [
                    'shift_id'            => $shift?->id,
                    'verification_method' => $method,
                ]);

                return response()->json([
                    'success' => false,
                    'code'    => 'DEVICE_NOT_APPROVED',
                    'message' => 'الجهاز غير معتمد للشيفت أو المحطة',
                ], 403);
            }
        }

        return ['station_id' => (int) $stationId];
    }

    /** استنتاج طريقة التحقق من حقول الطلب. */
    private function inferVerificationMethod(Request $request): ?string
    {
        if ($request->filled('method'))       return (string) $request->input('method');
        if ($request->filled('qr_payload'))   return 'qr';
        if ($request->filled('vehicle_id') || $request->filled('plate_number')) return 'manual';
        if ($request->filled('tag_uid'))       return 'nfc';

        return null;
    }

    /** إعادة نتيجة عملية مكتملة مسبقاً (Idempotency Replay). */
    private function replayResponse(
        FuelTransaction $tx,
        User $attendant,
        int $stationId,
        string $verificationMethod
    ): JsonResponse {
        $matches =
            (int) $tx->attendant_id === (int) $attendant->id
            && (int) $tx->station_id === $stationId
            && (int) $tx->vehicle_id === (int) request()->vehicle_id
            && (int) $tx->fuel_type_id === (int) request()->fuel_type_id
            && (int) $tx->driver_id === (int) request()->driver_id
            && round((float) $tx->liters, 2) === round((float) request()->liters, 2)
            && ($tx->verification_method ?? 'nfc') === $verificationMethod;

        if (! $matches) {
            return response()->json([
                'success' => false,
                'code'    => 'IDEMPOTENCY_KEY_REUSED',
                'message' => 'مفتاح العملية مستخدم لطلب تموين مختلف',
            ], 409);
        }

        return response()->json([
            'success'              => true,
            'is_idempotent_replay' => true,
            'message'              => 'تم استرجاع نتيجة العملية المكتملة مسبقاً',
            'transaction' => [
                'id'                  => $tx->id,
                'transaction_code'    => $tx->transaction_code,
                'plate_number'        => $tx->vehicle?->plate_number,
                'driver_name'         => $tx->driver?->name,
                'fuel_name'           => $tx->fuelType?->name,
                'liters'              => $tx->liters,
                'total_amount'        => $tx->total_amount,
                'verification_method' => $tx->verification_method ?? $verificationMethod,
                'odometer_image_url'  => $tx->odometerImageUrl(),
                'status'              => $tx->status,
            ],
        ]);
    }
}
