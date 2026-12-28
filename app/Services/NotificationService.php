<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Driver;
use App\Models\FuelTransaction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkerShift;
use App\Notifications\DepositReceived;
use App\Notifications\FuelPriceUpdated;
use App\Notifications\FuelTransactionCompleted;
use App\Notifications\LowBalanceAlert;
use App\Notifications\NewCompanyRegistered;
use App\Notifications\NewDriverAdded;
use App\Notifications\NewVehicleAdded;
use App\Notifications\ShiftMeterDiscrepancy;
use App\Notifications\TransactionFlagged;
use App\Notifications\TransactionReversed;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * الحد الافتراضي للرصيد المنخفض (بالجنيه).
     * يمكن تغييره عبر config أو .env لاحقاً.
     */
    private const LOW_BALANCE_THRESHOLD = 500.0;

    // =========================================================================
    // الإشعارات الخاصة بمدير الشركة (company_admin)
    // =========================================================================

    /**
     * إشعار اكتمال عملية التمويل → company_admin فقط.
     */
    public static function notifyTransactionCompleted(FuelTransaction $transaction): void
    {
        $transaction->loadMissing(['company.users', 'vehicle', 'driver', 'fuelType', 'station']);

        $admins = self::companyAdmins($transaction->company_id);
        if ($admins->isEmpty()) {
            return;
        }

        $notification = new FuelTransactionCompleted($transaction);
        foreach ($admins as $admin) {
            self::send($admin, $notification);
        }

        // تحقق من الرصيد بعد العملية
        $company = $transaction->company;
        if ($company && (float) $company->balance < self::LOW_BALANCE_THRESHOLD) {
            self::notifyLowBalance($company);
        }
    }

    /**
     * إشعار رصيد منخفض → company_admin + super_admin.
     */
    public static function notifyLowBalance(Company $company, float $threshold = self::LOW_BALANCE_THRESHOLD): void
    {
        $currentBalance = (float) $company->balance;
        $notification   = new LowBalanceAlert($company, $currentBalance, $threshold);

        // company_admin
        $companyAdmins = self::companyAdmins($company->id);
        foreach ($companyAdmins as $admin) {
            self::send($admin, $notification);
        }

        // super_admin (فقط إذا الرصيد صفر أو أقل، أو أقل من نصف الحد)
        if ($currentBalance <= 0 || $currentBalance < ($threshold / 2)) {
            $superAdmins = self::superAdmins();
            foreach ($superAdmins as $admin) {
                self::send($admin, $notification);
            }
        }
    }

    /**
     * إشعار استلام إيداع → company_admin.
     */
    public static function notifyDepositReceived(
        Company $company,
        float   $amount,
        float   $balanceAfter,
        string  $depositedBy
    ): void {
        $admins = self::companyAdmins($company->id);
        if ($admins->isEmpty()) {
            return;
        }

        $notification = new DepositReceived($company, $amount, $balanceAfter, $depositedBy);
        foreach ($admins as $admin) {
            self::send($admin, $notification);
        }
    }

    /**
     * إشعار معاملة مشبوهة → super_admin + company_admin.
     */
    public static function notifyTransactionFlagged(FuelTransaction $transaction, string $reason): void
    {
        $transaction->loadMissing(['company', 'vehicle', 'station', 'driver']);

        $notification = new TransactionFlagged($transaction, $reason);

        // super_admin دائماً
        foreach (self::superAdmins() as $admin) {
            self::send($admin, $notification);
        }

        // company_admin
        foreach (self::companyAdmins($transaction->company_id) as $admin) {
            self::send($admin, $notification);
        }
    }

    /**
     * إشعار عكس معاملة → company_admin.
     */
    public static function notifyTransactionReversed(
        FuelTransaction $transaction,
        string          $reason,
        string          $reversedBy
    ): void {
        $transaction->loadMissing(['company', 'vehicle', 'fuelType', 'station']);

        $admins = self::companyAdmins($transaction->company_id);
        if ($admins->isEmpty()) {
            return;
        }

        $notification = new TransactionReversed($transaction, $reason, $reversedBy);
        foreach ($admins as $admin) {
            self::send($admin, $notification);
        }
    }

    /**
     * إشعار إضافة مركبة جديدة من شركة → super_admin.
     */
    public static function notifyNewVehicleAdded(Vehicle $vehicle, Company $company, string $addedBy): void
    {
        $notification = new NewVehicleAdded($vehicle, $company, $addedBy);
        foreach (self::superAdmins() as $admin) {
            self::send($admin, $notification);
        }
    }

    /**
     * إشعار إضافة سائق جديد من شركة → super_admin.
     */
    public static function notifyNewDriverAdded(Driver $driver, Company $company, string $addedBy): void
    {
        $notification = new NewDriverAdded($driver, $company, $addedBy);
        foreach (self::superAdmins() as $admin) {
            self::send($admin, $notification);
        }
    }

    // =========================================================================
    // الإشعارات الخاصة بالسوبر أدمن (super_admin)
    // =========================================================================

    /**
     * إشعار تسجيل شركة جديدة → super_admin.
     */
    public static function notifyNewCompanyRegistered(Company $company, string $createdBy): void
    {
        $notification = new NewCompanyRegistered($company, $createdBy);
        foreach (self::superAdmins() as $admin) {
            self::send($admin, $notification);
        }
    }

    /**
     * إشعار تحديث أسعار الوقود → company_admin (إذا كان تحديث خاص بشركة) أو super_admin.
     */
    public static function notifyFuelPriceUpdated(
        ?Company $company,
        array    $updatedPrices,
        string   $updatedBy
    ): void {
        $notification = new FuelPriceUpdated($company, $updatedPrices, $updatedBy);

        if ($company) {
            // تحديث سعر خاص بشركة → company_admin + super_admin
            foreach (self::companyAdmins($company->id) as $admin) {
                self::send($admin, $notification);
            }
        }

        // super_admin دائماً يُعلَم بأي تغيير في الأسعار
        foreach (self::superAdmins() as $admin) {
            self::send($admin, $notification);
        }
    }

    /**
     * إشعار وجود خلاف بين قراءة بداية الشيفت ونهاية الشيفت السابق → super_admin + station_admin للمحطة.
     */
    public static function notifyShiftMeterDiscrepancy(
        WorkerShift $shift,
        float       $previousClosing,
        float       $openingReading,
        float       $discrepancy
    ): void {
        $shift->loadMissing(['worker', 'station', 'device']);
        $notification = new ShiftMeterDiscrepancy($shift, $previousClosing, $openingReading, $discrepancy);

        $recipients = self::superAdmins();
        $stationAdmins = User::where('station_id', $shift->station_id)
            ->where('role', 'station_admin')
            ->where('status', 'active')
            ->get();

        foreach ($recipients->merge($stationAdmins)->unique('id') as $manager) {
            self::send($manager, $notification);
        }
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * جلب مديري الشركة (company_admin) التابعين لشركة معينة.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private static function companyAdmins(int $companyId): \Illuminate\Database\Eloquent\Collection
    {
        return User::where('company_id', $companyId)
            ->where('role', 'company_admin')
            ->where('status', 'active')
            ->get();
    }

    /**
     * جلب كل Super Admins.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private static function superAdmins(): \Illuminate\Database\Eloquent\Collection
    {
        return User::where('role', 'super_admin')
            ->where('status', 'active')
            ->get();
    }

    /**
     * إرسال الإشعار مع التقاط أي خطأ حتى لا يوقف سير العملية الأساسية.
     */
    private static function send(User $user, \Illuminate\Notifications\Notification $notification): void
    {
        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            Log::error('NotificationService: فشل إرسال الإشعار', [
                'user_id'           => $user->id,
                'notification_type' => get_class($notification),
                'error'             => $e->getMessage(),
            ]);
        }
    }
}
