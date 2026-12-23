<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * يتراجع عن per-fuel-type balances وينشئ بدلها company_fuel_prices:
 *   - يشيل fuel_type_id من ledger_entries
 *   - يشيل جدول company_fuel_balances
 *   - يُعيد الرصيد الإجمالي لعمود balance على companies (مجموع الأرصدة المفرقة)
 *   - ينشئ جدول company_fuel_prices (شركة × نوع وقود → سعر اللتر الخاص)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------ //
        // 1. استرداد الرصيد الإجمالي من مجموع الأرصدة المفرقة
        // ------------------------------------------------------------------ //
        $rows = DB::table('company_fuel_balances')
            ->selectRaw('company_id, SUM(balance) as total_balance')
            ->groupBy('company_id')
            ->get();

        foreach ($rows as $row) {
            DB::table('companies')
                ->where('id', $row->company_id)
                ->update(['balance' => $row->total_balance]);
        }

        // ------------------------------------------------------------------ //
        // 2. شيل fuel_type_id من ledger_entries
        // ------------------------------------------------------------------ //
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropForeign(['fuel_type_id']);
            $table->dropColumn('fuel_type_id');
        });

        // ------------------------------------------------------------------ //
        // 3. شيل جدول company_fuel_balances
        // ------------------------------------------------------------------ //
        Schema::dropIfExists('company_fuel_balances');

        // ------------------------------------------------------------------ //
        // 4. جدول company_fuel_prices (سعر اللتر الخاص بكل شركة لكل نوع وقود)
        // ------------------------------------------------------------------ //
        Schema::create('company_fuel_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->foreignId('fuel_type_id')
                  ->constrained('fuel_types')
                  ->cascadeOnDelete();
            $table->decimal('price_per_liter', 10, 2);
            $table->timestamps();

            $table->unique(['company_id', 'fuel_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_fuel_prices');

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->foreignId('fuel_type_id')
                  ->nullable()
                  ->after('company_id')
                  ->constrained('fuel_types')
                  ->nullOnDelete();
        });

        Schema::create('company_fuel_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('fuel_type_id')->constrained('fuel_types')->cascadeOnDelete();
            $table->decimal('balance', 12, 2)->default(0);
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['company_id', 'fuel_type_id']);
        });
    }
};
