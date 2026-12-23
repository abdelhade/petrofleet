<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Driver;
use App\Models\FuelTransaction;
use App\Models\PosDevice;
use App\Models\PosRejection;
use App\Models\Station;
use App\Models\Vehicle;
use App\Models\WorkerShift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * FuelingGuardService
 *
 * يحتوي جميع فحوصات ما قبل التموين:
 *   - الشيفت وجهاز POS
 *   - Geofencing
 *   - حالة المركبة / الشركة / السائق
 *   - Driver-Vehicle Whitelist
 *   - نوع الوقود
 *   - سياسة المركبة (محطة + يوم + وقت)
 *   - حدود الكمية (per-tx / يومي / شهري)
 *   - رصيد الشركة
 *   - PIN السائق
 */
class FuelingGuardService
{
    // -------------------------------------------------------------------------
    // Shift & Device
    // -------------------------------------------------------------------------

    /**
     * التحقق من وجود شيفت نشط وجهاز POS معتمد.
     * يُرجع الشيفت أو JsonResponse عند الفشل.
     */
    public static function resolveShiftAndDevice(
        Request $request,
        int $stationId,
        string $verificationMethod,
        bool $lockForUpdate = false
    ): WorkerShift|JsonResponse|null {
        $attendant = $request->user();

        if (! $attendant->hasAnyRole(['attendant', 'worker'])) {
            return null; // super_admin / station_admin لا يحتاجون شيفت
        }

        $query = WorkerShift::with('device')
            ->where('worker_id', $attendant->id)
            ->where('station_id', $stationId)
            ->where('status', 'active')
            ->whereNull('ended_at')
            ->latest('started_at');

        $shift = $lockForUpdate ? $query->lockForUpdate()->first() : $query->first();

        if (! $shift) {
            PosRejection::record($request, 'SHIFT_NOT_ACTIVE', 'لا يوجد شيفت عامل نشط', [
                'verification_method' => $verificationMethod,
            ]);

            return response()->json([
                'success' => false,
                'code' => 'SHIFT_NOT_ACTIVE',
                'message' => 'لا يمكن تنفيذ العملية بدون شيفت نشط',
            ], 409);
        }

        $deviceQuery = PosDevice::where('id', $shift->device_id)
            ->where('station_id', $stationId)
            ->where('status', 'active');

        $device = $lockForUpdate
            ? $deviceQuery->lockForUpdate()->first()
            : $deviceQuery->first();

        if (! $shift->device_id || ! $device) {
            PosRejection::record($request, 'DEVICE_NOT_APPROVED', 'الجهاز غير معتمد للشيفت', [
                'shift_id' => $shift->id,
                'verification_method' => $verificationMethod,
            ]);

            return response()->json([
                'success' => false,
                'code' => 'DEVICE_NOT_APPROVED',
                'message' => 'الجهاز غير معتمد للشيفت أو المحطة',
            ], 403);
        }

        $shift->setRelation('device', $device);

        return $shift;
    }

    // -------------------------------------------------------------------------
    // Geofencing
    // -------------------------------------------------------------------------

    /**
     * التحقق من إحداثيات GPS وأن الجهاز ضمن نطاق المحطة.
     *
     * @return array{latitude:float,longitude:float,captured_at:int,distance_meters:float,radius_meters:int}|JsonResponse
     */
    public static function resolveLocation(Request $request, Station $station): array|JsonResponse
    {
        if ($station->latitude === null || $station->longitude === null) {
            return self::reject($request, 'GEOFENCE_UNAVAILABLE',
                'إحداثيات المحطة غير مكتملة، لا يمكن التحقق من نطاق التموين', 503);
        }

        if (
            ! $request->has(['gps_lat', 'gps_lng', 'gps_captured_at'])
            || ! is_numeric($request->gps_lat)
            || ! is_numeric($request->gps_lng)
            || ! is_numeric($request->gps_captured_at)
        ) {
            return self::reject($request, 'GPS_LOCATION_REQUIRED',
                'يلزم الحصول على موقع GPS حديث قبل متابعة التموين', 422);
        }

        $lat = (float) $request->gps_lat;
        $lng = (float) $request->gps_lng;
        $capturedAt = (int) $request->gps_captured_at;
        $nowMs = (int) floor(microtime(true) * 1000);

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return self::reject($request, 'GPS_LOCATION_INVALID', 'إحداثيات GPS غير صالحة', 422);
        }

        if ($capturedAt < $nowMs - 120_000 || $capturedAt > $nowMs + 5_000) {
            return self::reject($request, 'GPS_LOCATION_STALE',
                'موقع GPS قديم؛ حدّث الموقع وحاول مرة أخرى', 422);
        }

        $distance = HaversineService::distanceMeters(
            $lat, $lng,
            (float) $station->latitude,
            (float) $station->longitude
        );
        $radius = (int) ($station->geofence_radius_meters ?? 200);

        if ($distance > $radius) {
            return self::reject($request, 'GEOFENCE_OUTSIDE',
                "موقع الجهاز خارج النطاق المسموح للمحطة ({$radius}م)", 403);
        }

        return compact('lat', 'lng', 'capturedAt', 'distance', 'radius') + [
            'latitude'         => $lat,
            'longitude'        => $lng,
            'captured_at'      => $capturedAt,
            'distance_meters'  => $distance,
            'radius_meters'    => $radius,
        ];
    }

    // -------------------------------------------------------------------------
    // Eligibility checks
    // -------------------------------------------------------------------------

    /** التحقق من حالة المركبة. */
    public static function checkVehicle(Request $request, Vehicle $vehicle): ?JsonResponse
    {
        if ($vehicle->status !== 'active') {
            return self::reject($request, 'VEHICLE_INACTIVE', 'حساب السيارة موقوف حالياً', 403);
        }

        return null;
    }

    /** التحقق من حالة الشركة. */
    public static function checkCompany(Request $request, Company $company): ?JsonResponse
    {
        if ($company->status !== 'active') {
            return self::reject($request, 'COMPANY_INACTIVE',
                'حساب الشركة المالكة موقوف من قبل الإدارة', 403);
        }

        return null;
    }

    /**
     * التحقق من السائق: نشط + تابع للشركة + مدرج في Whitelist للمركبة.
     */
    public static function checkDriver(
        Request $request,
        Driver $driver,
        Vehicle $vehicle
    ): ?JsonResponse {
        if ($driver->status !== 'active') {
            return self::reject($request, 'DRIVER_NOT_ELIGIBLE',
                'السائق غير نشط أو غير تابع للشركة المالكة للمركبة', 403);
        }

        $isWhitelisted = DB::table('driver_vehicle_whitelist')
            ->where('driver_id', $driver->id)
            ->where('vehicle_id', $vehicle->id)
            ->exists();

        if (! $isWhitelisted) {
            return self::reject($request, 'DRIVER_VEHICLE_NOT_AUTHORIZED',
                "السائق '{$driver->name}' غير مخوّل بقيادة هذه المركبة ({$vehicle->plate_number})", 403);
        }

        return null;
    }

    /** التحقق من تطابق نوع الوقود. */
    public static function checkFuelType(Request $request, Vehicle $vehicle, int $requestedFuelTypeId): ?JsonResponse
    {
        if ($requestedFuelTypeId !== (int) $vehicle->fuel_type_id) {
            return self::reject($request, 'FUEL_TYPE_MISMATCH',
                "نوع الوقود المختار غير مطابق للنوع المعتمد للسيارة: {$vehicle->fuelType?->name}", 422);
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Vehicle Policy
    // -------------------------------------------------------------------------

    /** التحقق من سياسة المركبة (محطات + أيام + نافذة وقت). */
    public static function checkVehiclePolicy(Vehicle $vehicle, Station $station): ?JsonResponse
    {
        $policy = $vehicle->policy;
        if (! $policy || $policy->status !== 'active') {
            return null;
        }

        $allowedStations = $policy->allowed_stations ?? [];
        if ($allowedStations !== [] && ! in_array((int) $station->id, array_map('intval', $allowedStations), true)) {
            return response()->json([
                'success' => false,
                'code' => 'STATION_NOT_ALLOWED',
                'message' => 'المركبة غير مخولة بالتموين من هذه المحطة',
            ], 403);
        }

        $allowedDays = $policy->allowed_days ?? [];
        if ($allowedDays !== [] && ! in_array((int) now()->dayOfWeek, array_map('intval', $allowedDays), true)) {
            return response()->json([
                'success' => false,
                'code' => 'DAY_NOT_ALLOWED',
                'message' => 'المركبة غير مخولة بالتموين في هذا اليوم',
            ], 403);
        }

        if ($policy->allowed_time_from && $policy->allowed_time_to) {
            $now = now()->format('H:i');
            if ($now < $policy->allowed_time_from || $now > $policy->allowed_time_to) {
                return response()->json([
                    'success' => false,
                    'code' => 'TIME_WINDOW_NOT_ALLOWED',
                    'message' => 'التموين خارج نافذة الوقت المسموح للمركبة',
                ], 403);
            }
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Quota / Limits
    // -------------------------------------------------------------------------

    /**
     * التحقق من حدود الكمية (per-tx / يومي / شهري).
     *
     * @return array{remaining_daily:float,remaining_monthly:float}|JsonResponse
     */
    public static function checkQuota(Request $request, Vehicle $vehicle, float $liters): array|JsonResponse
    {
        if ($liters > (float) $vehicle->max_liters_per_tx) {
            return self::reject($request, 'TRANSACTION_LIMIT_EXCEEDED',
                "الكمية تتجاوز الحد الأقصى للعملية ({$vehicle->max_liters_per_tx} لتر)", 403);
        }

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

        if ($liters > $remainingDaily) {
            return self::reject($request, 'DAILY_LIMIT_EXCEEDED',
                "الكمية تتجاوز المتبقي من الحصة اليومية ({$remainingDaily} لتر)", 403);
        }

        if ($liters > $remainingMonthly) {
            return self::reject($request, 'MONTHLY_LIMIT_EXCEEDED',
                "الكمية تتجاوز المتبقي من الحصة الشهرية ({$remainingMonthly} لتر)", 403);
        }

        return compact('remainingDaily', 'remainingMonthly');
    }

    // -------------------------------------------------------------------------
    // Balance
    // -------------------------------------------------------------------------

    /**
     * التحقق من رصيد الشركة قبل الخصم (رصيد واحد للشركة بغض النظر عن نوع الوقود).
     *
     * @return array{new_balance:float}|JsonResponse
     */
    public static function checkBalance(Company $company, float $totalAmount): array|JsonResponse
    {
        $newBalance  = round((float) $company->balance - $totalAmount, 2);
        $creditLimit = (float) $company->credit_limit;

        if ($company->billing_type === 'prepaid' && $newBalance < 0) {
            return response()->json([
                'success' => false,
                'code'    => 'INSUFFICIENT_BALANCE',
                'message' => "رصيد الشركة الحالي ({$company->balance} ج.م) لا يكفي لتغطية تكلفة الوقود ({$totalAmount} ج.م)",
            ], 400);
        }

        if ($company->billing_type !== 'prepaid' && $newBalance < -$creditLimit) {
            return response()->json([
                'success' => false,
                'code'    => 'CREDIT_LIMIT_EXCEEDED',
                'message' => "تتجاوز هذه العملية الحد الائتماني الأقصى للشركة ({$creditLimit} ج.م)",
            ], 400);
        }

        return ['new_balance' => $newBalance];
    }

    // -------------------------------------------------------------------------
    // Driver PIN
    // -------------------------------------------------------------------------

    /**
     * التحقق من PIN السائق مع منطق القفل.
     * يُعيد null عند النجاح أو JsonResponse عند الفشل.
     */
    public static function verifyDriverPin(Driver $driver, string $pin): ?JsonResponse
    {
        if ($driver->locked_until && $driver->locked_until > now()) {
            $rem = (int) ceil(now()->diffInMinutes($driver->locked_until));

            return response()->json([
                'success' => false,
                'code'    => 'DRIVER_LOCKED_OUT',
                'message' => "حساب السائق مقفل مؤقتاً. يرجى المحاولة بعد {$rem} دقيقة",
            ], 403);
        }

        if (password_verify($pin, $driver->pin_hash)) {
            $driver->failed_attempts = 0;
            $driver->locked_until    = null;
            $driver->save();

            return null;
        }

        $newFailed = $driver->failed_attempts + 1;
        $driver->failed_attempts = $newFailed;

        if ($newFailed >= 3) {
            $driver->locked_until = now()->addMinutes(15);
            $driver->save();

            return response()->json([
                'success' => false,
                'code'    => 'DRIVER_LOCKED_OUT',
                'message' => 'تم قفل حساب السائق مؤقتاً لمدة 15 دقيقة بعد 3 محاولات خاطئة متتالية',
            ], 403);
        }

        $driver->save();

        return response()->json([
            'success' => false,
            'code'    => 'INVALID_PIN',
            'message' => 'كود السائق PIN غير صحيح! المحاولات المتبقية قبل القفل: ' . (3 - $newFailed),
        ], 401);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** تسجيل الرفض وإرجاع JsonResponse موحّد. */
    public static function reject(Request $request, string $code, string $message, int $status): JsonResponse
    {
        PosRejection::record($request, $code, $message, [
            'station_id'          => $request->user()?->station_id
                ?? (is_numeric($request->input('station_id')) ? (int) $request->input('station_id') : null),
            'verification_method' => $request->input('verification_method') ?? $request->input('method'),
            'vehicle_id'          => is_numeric($request->input('vehicle_id')) ? (int) $request->input('vehicle_id') : null,
            'driver_id'           => is_numeric($request->input('driver_id'))  ? (int) $request->input('driver_id')  : null,
        ]);

        return response()->json(['success' => false, 'code' => $code, 'message' => $message], $status);
    }
}
