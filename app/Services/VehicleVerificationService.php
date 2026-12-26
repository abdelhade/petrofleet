<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\CompanyFuelPrice;
use App\Models\FuelTransaction;
use App\Models\NfcTag;
use App\Models\PosRejection;
use App\Models\Station;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * VehicleVerificationService
 *
 * يتولى التحقق من هوية المركبة بالطرق الثلاث:
 *   - NFC  : verifyByNfcTag()
 *   - QR   : verifyByQrPayload()
 *   - Manual: verifyByManualEntry()
 *
 * وبناء استجابة verify الموحدة عبر buildVerifyResponse().
 */
class VehicleVerificationService
{
    // -------------------------------------------------------------------------
    // Public entry points
    // -------------------------------------------------------------------------

    public static function byNfc(Request $request, string $tagUid, int $stationId): JsonResponse
    {
        $cryptoCheck = NfcCryptoService::verify($tagUid, $request->input('encrypted_payload'));
        if (! $cryptoCheck['isValid']) {
            return response()->json([
                'success' => false,
                'code'    => 'NFC_SECURITY_ALERT',
                'message' => "فشل التحقق الأمني من الشريحة: {$cryptoCheck['error']}",
            ], 400);
        }

        $tag = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])
            ->where('tag_uid', $tagUid)
            ->first();

        if (! $tag || ! $tag->vehicle) {
            return response()->json([
                'success' => false,
                'code'    => 'TAG_NOT_REGISTERED',
                'message' => 'شريحة الـ NFC غير مسجلة بالنظام أو غير مربوطة بأي سيارة',
            ], 404);
        }

        if ($tag->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'شريحة الـ NFC ملغاة أو موقوفة'], 403);
        }

        $tag->last_scanned_at = now();
        $tag->save();

        return self::buildVerifyResponse($request, $tag->vehicle, $tag, 'nfc', $stationId);
    }

    public static function byQr(Request $request, string $rawPayload, int $stationId): JsonResponse
    {
        $payload = trim($rawPayload);
        if ($payload === '') {
            return response()->json([
                'success' => false,
                'code'    => 'QR_PAYLOAD_REQUIRED',
                'message' => 'رمز QR فارغ، يرجى إعادة المسح أو إدخال الكود',
            ], 422);
        }

        [$vehicle, $tag] = self::resolveVehicleFromQr($payload);

        if (! $vehicle) {
            PosRejection::record($request, 'QR_VEHICLE_NOT_FOUND', 'لم يتم العثور على سيارة مطابقة لرمز QR', [
                'verification_method' => 'qr',
            ]);

            return response()->json([
                'success' => false,
                'code'    => 'QR_VEHICLE_NOT_FOUND',
                'message' => 'رمز QR غير مسجل أو غير مرتبط بأي مركبة بالنظام',
            ], 404);
        }

        if ($tag && $tag->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'البطاقة المرتبطة بالرمز موقوفة'], 403);
        }

        return self::buildVerifyResponse($request, $vehicle, $tag ?? $vehicle->nfcTag, 'qr', $stationId);
    }

    public static function byManual(Request $request, int $stationId): JsonResponse
    {
        $vehicle = null;

        if ($request->filled('vehicle_id')) {
            $vehicle = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
                ->find((int) $request->vehicle_id);
        } elseif ($request->filled('plate_number')) {
            $vehicle = self::findByPlate((string) $request->plate_number);
        }

        if (! $vehicle) {
            PosRejection::record($request, 'VEHICLE_NOT_FOUND', 'لم يتم العثور على السيارة بالإدخال اليدوي', [
                'verification_method' => 'manual',
            ]);

            return response()->json([
                'success' => false,
                'code'    => 'VEHICLE_NOT_FOUND',
                'message' => 'لم يتم العثور على مركبة مطابقة لرقم اللوحة المدخل',
            ], 404);
        }

        return self::buildVerifyResponse($request, $vehicle, $vehicle->nfcTag, 'manual', $stationId);
    }

    // -------------------------------------------------------------------------
    // Shared response builder
    // -------------------------------------------------------------------------

    private static function buildVerifyResponse(
        Request  $request,
        Vehicle  $vehicle,
        ?NfcTag  $tag,
        string   $method,
        int      $stationId
    ): JsonResponse {
        $vehicle->loadMissing(['fuelType', 'company', 'policy']);
        $company  = $vehicle->company;
        $fuelType = $vehicle->fuelType;
        $station  = \App\Models\Station::find($stationId);

        if (! $company) {
            return response()->json([
                'success' => false,
                'code'    => 'COMPANY_INACTIVE',
                'message' => 'الشركة المالكة للمركبة مؤرشفة أو غير متاحة',
            ], 403);
        }

        // Geofencing
        $location = FuelingGuardService::resolveLocation($request, $station);
        if ($location instanceof JsonResponse) {
            return $location;
        }

        if (! $station || $station->status !== 'active') {
            return response()->json(['success' => false, 'code' => 'STATION_INACTIVE',
                'message' => 'المحطة غير متاحة لتنفيذ التموين'], 403);
        }

        if (($err = FuelingGuardService::checkVehiclePolicy($vehicle, $station)) !== null)  return $err;
        if (($err = FuelingGuardService::checkVehicle($request, $vehicle))         !== null)  return $err;
        if (($err = FuelingGuardService::checkCompany($request, $company))          !== null)  return $err;

        // Balance preview — رصيد واحد مع سعر الشركة الخاص
        $availableFunds = $company->billing_type === 'prepaid'
            ? (float) $company->balance
            : (float) $company->balance + (float) $company->credit_limit;

        if ($availableFunds <= 0) {
            return response()->json([
                'success' => false,
                'code'    => 'INSUFFICIENT_BALANCE',
                'message' => $company->billing_type === 'prepaid'
                    ? 'رصيد الشركة مسبق الدفع نفد (0.00 ج.م). يرجى تغذية الرصيد'
                    : 'تجاوزت الشركة الحد الائتماني المسموح به',
            ], 403);
        }

        // سعر اللتر: خاص بالشركة إن وُجد، وإلا السعر العالمي
        $customPrice = CompanyFuelPrice::where('company_id', $company->id)
            ->where('fuel_type_id', $fuelType->id)
            ->value('price_per_liter');
        $effectivePrice = $customPrice !== null
            ? (float) $customPrice
            : (float) $fuelType->price_per_liter;

        // Quota preview
        $dailyConsumed = FuelTransaction::where('vehicle_id', $vehicle->id)
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('liters');

        $monthlyConsumed = FuelTransaction::where('vehicle_id', $vehicle->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', 'completed')
            ->sum('liters');

        $remainingDaily   = max(0, (float) $vehicle->daily_limit_liters   - (float) $dailyConsumed);
        $remainingMonthly = max(0, (float) $vehicle->monthly_limit_liters - (float) $monthlyConsumed);

        if ($remainingDaily <= 0) {
            return response()->json(['success' => false, 'code' => 'DAILY_LIMIT_EXCEEDED',
                'message' => "استنفدت السيارة الحصة اليومية بالكامل ({$vehicle->daily_limit_liters} لتر)"], 403);
        }

        if ($remainingMonthly <= 0) {
            return response()->json(['success' => false, 'code' => 'MONTHLY_LIMIT_EXCEEDED',
                'message' => "استنفدت السيارة الحصة الشهرية بالكامل ({$vehicle->monthly_limit_liters} لتر)"], 403);
        }

        $unitPrice          = $effectivePrice;
        $maxAffordable      = $effectivePrice > 0 ? floor(($availableFunds / $effectivePrice) * 100) / 100 : 0;
        $maxAllowed         = min((float) $vehicle->max_liters_per_tx, $remainingDaily, $remainingMonthly, $maxAffordable);

        $drivers = $vehicle->whitelistedDrivers()
            ->where('drivers.company_id', $company->id)
            ->where('drivers.status', 'active')
            ->orderBy('drivers.name')
            ->get(['drivers.id', 'drivers.name', 'drivers.phone']);

        return response()->json([
            'success' => true,
            'data'    => [
                'verification_method' => $method,
                'tag_uid'             => $tag?->tag_uid,
                'qr_payload'          => $vehicle->qrPayload(),
                'vehicle' => [
                    'id'                => $vehicle->id,
                    'plate_number'      => $vehicle->plate_number,
                    'model'             => $vehicle->model,
                    'name'              => trim(($vehicle->model ?? '') . ' — ' . $vehicle->plate_number),
                    'max_liters_per_tx' => (float) $vehicle->max_liters_per_tx,
                    'daily_limit'       => (float) $vehicle->daily_limit_liters,
                    'remaining_daily'   => $remainingDaily,
                    'remaining_monthly' => $remainingMonthly,
                ],
                'company' => [
                    'id'           => $company->id,
                    'name'         => $company->name,
                    'billing_type' => $company->billing_type,
                ],
                'fuel_type' => [
                    'id'              => $fuelType->id,
                    'code'            => $fuelType->code,
                    'name'            => $fuelType->name,
                    'price_per_liter' => $effectivePrice,  // سعر الشركة الخاص (أو العالمي إن لم يُضبط)
                    'is_locked'       => true,
                ],
                'max_allowed_liters' => max(0, $maxAllowed),
                'geofence' => [
                    'is_within_geofence' => true,
                    'distance_meters'    => $location['distance_meters'],
                    'radius_meters'      => $location['radius_meters'],
                ],
                'eligible_drivers' => $drivers,
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // QR resolution helpers
    // -------------------------------------------------------------------------

    /** @return array{0:?Vehicle, 1:?NfcTag} */
    private static function resolveVehicleFromQr(string $payload): array
    {
        $vehicle = null;
        $tag     = null;

        // 1. JSON payload
        if (str_starts_with($payload, '{')) {
            $decoded = json_decode($payload, true);
            if (is_array($decoded)) {
                if (! empty($decoded['vehicle_id'])) {
                    $vehicle = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
                        ->find((int) $decoded['vehicle_id']);
                } elseif (! empty($decoded['tag_uid'])) {
                    $tag     = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])
                        ->where('tag_uid', trim((string) $decoded['tag_uid']))->first();
                    $vehicle = $tag?->vehicle;
                } elseif (! empty($decoded['plate_number'])) {
                    $vehicle = self::findByPlate((string) $decoded['plate_number']);
                }
            }
        }

        // 2. Signed QR: PETROFLEET:VEH:{id}:{sig}
        if (! $vehicle && preg_match('/^(?:PETROFLEET:VEH|PF-VEH):(\d+)(?::([a-f0-9]+))?$/i', $payload, $m)) {
            $candidate = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])->find((int) $m[1]);
            if ($candidate && isset($m[2])) {
                $expected = substr(hash_hmac('sha256', "PETROFLEET:VEH:{$candidate->id}", (string) config('app.key')), 0, 12);
                if (! hash_equals($expected, strtolower($m[2]))) {
                    // توقيع خاطئ — نتجاهل لأن المستدعي يتعامل مع null
                    return [null, null];
                }
            }
            $vehicle = $candidate;
        }

        // 3. Tag UID prefix
        if (! $vehicle && preg_match('/^(?:PETROFLEET:TAG|PF-TAG):(.+)$/i', $payload, $m)) {
            $tag     = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])
                ->where('tag_uid', trim($m[1]))->first();
            $vehicle = $tag?->vehicle;
        }

        // 4. Raw UID
        if (! $vehicle) {
            $tag     = NfcTag::with(['vehicle.fuelType', 'vehicle.company', 'vehicle.policy'])
                ->where('tag_uid', $payload)->first();
            $vehicle = $tag?->vehicle;
        }

        // 5. Plate number
        if (! $vehicle) {
            $vehicle = self::findByPlate($payload);
        }

        return [$vehicle, $tag];
    }

    // -------------------------------------------------------------------------
    // Plate helpers
    // -------------------------------------------------------------------------

    public static function findByPlate(string $input): ?Vehicle
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        $exact = Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
            ->where('plate_number', $trimmed)
            ->first();

        if ($exact) {
            return $exact;
        }

        $target = self::normalizePlate($trimmed);
        if ($target === '') {
            return null;
        }

        return Vehicle::with(['fuelType', 'company', 'policy', 'nfcTag'])
            ->get()
            ->first(fn (Vehicle $v) => self::normalizePlate((string) $v->plate_number) === $target);
    }

    public static function normalizePlate(string $plate): string
    {
        $arabicDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latinDigits  = ['0','1','2','3','4','5','6','7','8','9'];
        $normalized   = str_replace($arabicDigits, $latinDigits, $plate);
        $normalized   = str_replace(['أ','إ','آ','ى','ة'], ['ا','ا','ا','ي','ه'], $normalized);
        $normalized   = preg_replace('/[\s\-_]+/u', '', $normalized) ?? $normalized;

        return mb_strtolower($normalized);
    }
}
