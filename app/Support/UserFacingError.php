<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Database\QueryException;

class UserFacingError
{
    public static function fromQueryException(QueryException $exception): string
    {
        $message = $exception->getMessage();

        if (self::matches($message, ['companies_name_unique', 'companies.name', 'companies_name_unique'])) {
            $companyName = self::duplicateValue($message);
            $company = $companyName
                ? Company::withTrashed()->where('name', $companyName)->first()
                : null;

            if ($company?->trashed()) {
                return 'هذه الشركة موجودة في الأرشيف. افتح صفحة الشركات المؤرشفة ثم اضغط استعادة.';
            }

            return 'اسم الشركة مستخدم بالفعل. اختر اسماً آخر.';
        }

        if (self::matches($message, ['users_username_unique', 'users.username'])) {
            $username = self::duplicateValue($message);
            $user = $username
                ? \App\Models\User::withTrashed()->where('username', $username)->first()
                : null;

            if ($user?->trashed()) {
                return 'هذا المستخدم موجود في الأرشيف. افتح صفحة المستخدمين المؤرشفين ثم اضغط استعادة.';
            }

            return 'اسم المستخدم مستخدم بالفعل. اختر اسماً آخر.';
        }

        $map = [
            ['users_email_unique', 'users.email'] => 'البريد الإلكتروني مستخدم بالفعل.',
            ['stations_code_unique', 'stations.code'] => 'كود المحطة مستخدم بالفعل. اختر كوداً آخر.',
            ['vehicles_company_id_plate_number_unique', 'vehicles.company_id', 'plate_number'] => 'رقم اللوحة مسجل بالفعل لهذه الشركة.',
            ['nfc_tags_tag_uid_unique', 'nfc_tags.tag_uid', 'tag_uid'] => 'بطاقة NFC هذه مربوطة مسبقاً.',
            ['pos_devices_device_code_unique', 'pos_devices.device_code', 'device_code'] => 'كود جهاز نقطة البيع مستخدم بالفعل.',
            ['fuel_types_code_unique', 'fuel_types.code'] => 'كود نوع الوقود مستخدم بالفعل.',
            ['nfc_tags_vehicle_id_unique', 'nfc_tags.vehicle_id'] => 'هذه السيارة مرتبطة ببطاقة NFC بالفعل.',
        ];

        foreach ($map as $needles => $friendly) {
            if (self::matches($message, $needles)) {
                return $friendly;
            }
        }

        if (self::isDuplicate($exception)) {
            return 'هذه البيانات مستخدمة بالفعل. راجع القيم ثم أعد المحاولة.';
        }

        return 'تعذر حفظ البيانات. راجع المدخلات ثم أعد المحاولة.';
    }

    public static function isTechnical(?string $message): bool
    {
        if ($message === null || $message === '') {
            return false;
        }

        return (bool) preg_match('/SQLSTATE|Integrity constraint|Duplicate entry|UNIQUE constraint|Stack trace|Illuminate\\\\|PDOException/i', $message);
    }

    private static function isDuplicate(QueryException $exception): bool
    {
        $code = (string) $exception->getCode();
        $message = $exception->getMessage();

        return $code === '23000' || str_contains($message, 'UNIQUE constraint failed') || str_contains($message, 'Duplicate entry');
    }

    private static function matches(string $message, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }

    private static function duplicateValue(string $message): ?string
    {
        if (preg_match("/Duplicate entry '([^']+)' for key/", $message, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
