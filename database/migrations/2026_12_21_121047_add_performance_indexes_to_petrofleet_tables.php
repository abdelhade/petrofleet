<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance Indexes Migration
 *
 * يضيف الـ Indexes الناقصة على أعمدة البحث والفلترة الشائعة.
 * كل index مُبرَّر بالاستعلام الذي يخدمه.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // fuel_transactions
        // ----------------------------------------------------------------
        Schema::table('fuel_transactions', function (Blueprint $table) {
            // FuelingController::confirm — بحث بـ idempotency_key (موجود كـ UNIQUE لكن نتأكد من وجود INDEX)
            // Laravel يُنشئ index تلقائياً مع unique() — لا نضيفه مرة ثانية

            // TransactionService / ReportController — فلترة حالة المعاملة
            $table->index('status', 'fuel_tx_status_idx');

            // WorkerController::shiftSummary + history — معاملات العامل
            $table->index(['attendant_id', 'created_at'], 'fuel_tx_attendant_created_idx');

            // SuperAdminController::transactions — فلترة بالسائق
            $table->index('driver_id', 'fuel_tx_driver_idx');

            // TransactionService::reverse + عكس المعاملات
            $table->index('reversed_by', 'fuel_tx_reversed_by_idx');
        });

        // ----------------------------------------------------------------
        // drivers
        // ----------------------------------------------------------------
        Schema::table('drivers', function (Blueprint $table) {
            // FuelingController — جلب سائق نشط تابع لشركة معينة
            $table->index(['company_id', 'status'], 'drivers_company_status_idx');

            // AuthController / FuelingController — فحص القفل
            $table->index('locked_until', 'drivers_locked_until_idx');

            // CompanyController / SuperAdminController — بحث بالرقم القومي
            $table->index('national_id', 'drivers_national_id_idx');
        });

        // ----------------------------------------------------------------
        // vehicles
        // ----------------------------------------------------------------
        Schema::table('vehicles', function (Blueprint $table) {
            // CompanyController::vehicles — قائمة مركبات الشركة النشطة
            $table->index(['company_id', 'status'], 'vehicles_company_status_idx');

            // FuelingController::searchVehicles — بحث سريع بنوع الوقود
            $table->index('fuel_type_id', 'vehicles_fuel_type_idx');
        });

        // ----------------------------------------------------------------
        // nfc_tags
        // ----------------------------------------------------------------
        Schema::table('nfc_tags', function (Blueprint $table) {
            // FuelingController — ربط الـ tag بالمركبة عند التحقق
            $table->index('vehicle_id', 'nfc_tags_vehicle_id_idx');

            // فلترة الـ tags النشطة
            $table->index('status', 'nfc_tags_status_idx');
        });

        // ----------------------------------------------------------------
        // worker_shifts
        // ----------------------------------------------------------------
        Schema::table('worker_shifts', function (Blueprint $table) {
            // WorkerController::activeShift + FuelingGuardService::resolveShiftAndDevice
            // الاستعلام الأكثر تكراراً في كل عملية تموين
            $table->index(['worker_id', 'status', 'station_id'], 'shifts_worker_status_station_idx');

            // StationController — شيفتات المحطة النشطة
            $table->index(['station_id', 'status'], 'shifts_station_status_idx');

            // تقارير الشيفتات بالتاريخ
            $table->index('started_at', 'shifts_started_at_idx');
        });

        // ----------------------------------------------------------------
        // audit_logs
        // ----------------------------------------------------------------
        Schema::table('audit_logs', function (Blueprint $table) {
            // SuperAdminController::auditLogs — بحث بالكيان
            $table->index(['entity_type', 'entity_id'], 'audit_entity_idx');

            // فلترة سجلات مستخدم معين
            $table->index('user_id', 'audit_user_idx');

            // فلترة بالتاريخ في التقارير
            $table->index('created_at', 'audit_created_at_idx');

            // بحث بنوع الإجراء
            $table->index('action', 'audit_action_idx');
        });

        // ----------------------------------------------------------------
        // pos_rejections
        // ----------------------------------------------------------------
        Schema::table('pos_rejections', function (Blueprint $table) {
            // تقارير المحطة — رفوض العامل بالتاريخ
            $table->index(['worker_id', 'created_at'], 'rejections_worker_created_idx');

            // تحليل أسباب الرفض الشائعة
            $table->index('reason_code', 'rejections_reason_code_idx');

            // رفوض محطة معينة
            $table->index(['station_id', 'created_at'], 'rejections_station_created_idx');
        });

        // ----------------------------------------------------------------
        // ledger_entries
        // ----------------------------------------------------------------
        Schema::table('ledger_entries', function (Blueprint $table) {
            // TransactionService::reverse — جلب قيد بـ reference_tx_id
            $table->index('reference_tx_id', 'ledger_ref_tx_idx');

            // فلترة بنوع القيد (credit / debit)
            $table->index(['company_id', 'entry_type'], 'ledger_company_entry_type_idx');
        });

        // ----------------------------------------------------------------
        // users
        // ----------------------------------------------------------------
        Schema::table('users', function (Blueprint $table) {
            // CheckRole / ScopeTenantCompany — جلب مستخدمي شركة معينة
            $table->index(['company_id', 'status'], 'users_company_status_idx');

            // جلب عمال محطة معينة
            $table->index(['station_id', 'role'], 'users_station_role_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_company_status_idx');
            $table->dropIndex('users_station_role_idx');
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropIndex('ledger_ref_tx_idx');
            $table->dropIndex('ledger_company_entry_type_idx');
        });

        Schema::table('pos_rejections', function (Blueprint $table) {
            $table->dropIndex('rejections_worker_created_idx');
            $table->dropIndex('rejections_reason_code_idx');
            $table->dropIndex('rejections_station_created_idx');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_entity_idx');
            $table->dropIndex('audit_user_idx');
            $table->dropIndex('audit_created_at_idx');
            $table->dropIndex('audit_action_idx');
        });

        Schema::table('worker_shifts', function (Blueprint $table) {
            $table->dropIndex('shifts_worker_status_station_idx');
            $table->dropIndex('shifts_station_status_idx');
            $table->dropIndex('shifts_started_at_idx');
        });

        Schema::table('nfc_tags', function (Blueprint $table) {
            $table->dropIndex('nfc_tags_vehicle_id_idx');
            $table->dropIndex('nfc_tags_status_idx');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex('vehicles_company_status_idx');
            $table->dropIndex('vehicles_fuel_type_idx');
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropIndex('drivers_company_status_idx');
            $table->dropIndex('drivers_locked_until_idx');
            $table->dropIndex('drivers_national_id_idx');
        });

        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->dropIndex('fuel_tx_status_idx');
            $table->dropIndex('fuel_tx_attendant_created_idx');
            $table->dropIndex('fuel_tx_driver_idx');
            $table->dropIndex('fuel_tx_reversed_by_idx');
        });
    }
};
