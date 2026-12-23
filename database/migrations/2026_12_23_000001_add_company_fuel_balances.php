<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: رصيد منفصل لكل نوع وقود لكل شركة
 *
 * - ينشئ جدول company_fuel_balances (company_id × fuel_type_id → balance / credit_limit).
 * - يُضيف fuel_type_id إلى ledger_entries حتى يرتبط كل قيد بالخزينة المحاسبية الصحيحة.
 * - يُهاجر الرصيد الموجود على الشركة إلى خزينة أول نوع وقود (diesel افتراضياً إن وُجد).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------ //
        // 1. جدول company_fuel_balances
        // ------------------------------------------------------------------ //
        Schema::create('company_fuel_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->foreignId('fuel_type_id')
                  ->constrained('fuel_types')
                  ->cascadeOnDelete();
            $table->decimal('balance', 12, 2)->default(0);
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'fuel_type_id']);
        });

        // ------------------------------------------------------------------ //
        // 2. إضافة fuel_type_id إلى ledger_entries
        // ------------------------------------------------------------------ //
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->foreignId('fuel_type_id')
                  ->nullable()
                  ->after('company_id')
                  ->constrained('fuel_types')
                  ->nullOnDelete();
        });

        // ------------------------------------------------------------------ //
        // 3. ترحيل الرصيد القديم (global balance على companies)
        //    → تُنشأ صف لكل (شركة × نوع وقود) برصيد صفر، ثم يُقسّم
        //    الرصيد القديم بالتساوي على جميع أنواع الوقود الموجودة.
        //    إذا لم يكن للشركة رصيد قديم لا يُضاف شيء.
        // ------------------------------------------------------------------ //
        $fuelTypeIds = DB::table('fuel_types')->pluck('id')->toArray();
        if (empty($fuelTypeIds)) {
            return; // لا توجد أنواع وقود بعد — السيدر سيتكفل بالبيانات
        }

        $fuelCount = count($fuelTypeIds);
        $companies = DB::table('companies')->whereNull('deleted_at')->get();

        foreach ($companies as $company) {
            $oldBalance     = (float) ($company->balance ?? 0);
            $oldCreditLimit = (float) ($company->credit_limit ?? 0);

            // وزّع الرصيد القديم بالتساوي على جميع أنواع الوقود
            $balancePerFuel = $fuelCount > 0
                ? round($oldBalance / $fuelCount, 2)
                : 0;
            $creditPerFuel = $fuelCount > 0
                ? round($oldCreditLimit / $fuelCount, 2)
                : 0;

            foreach ($fuelTypeIds as $fuelTypeId) {
                DB::table('company_fuel_balances')->insertOrIgnore([
                    'company_id'   => $company->id,
                    'fuel_type_id' => $fuelTypeId,
                    'balance'      => $balancePerFuel,
                    'credit_limit' => $creditPerFuel,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropForeign(['fuel_type_id']);
            $table->dropColumn('fuel_type_id');
        });

        Schema::dropIfExists('company_fuel_balances');
    }
};
