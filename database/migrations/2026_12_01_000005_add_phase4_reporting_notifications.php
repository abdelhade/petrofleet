<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->index(['company_id', 'created_at'], 'fuel_tx_company_created_idx');
            $table->index(['station_id', 'created_at'], 'fuel_tx_station_created_idx');
            $table->index(['vehicle_id', 'created_at'], 'fuel_tx_vehicle_created_idx');
            $table->index(['is_flagged', 'created_at'], 'fuel_tx_flag_created_idx');
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->index(['company_id', 'created_at'], 'ledger_company_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', fn (Blueprint $table) =>
            $table->dropIndex('ledger_company_created_idx')
        );
        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->dropIndex('fuel_tx_company_created_idx');
            $table->dropIndex('fuel_tx_station_created_idx');
            $table->dropIndex('fuel_tx_vehicle_created_idx');
            $table->dropIndex('fuel_tx_flag_created_idx');
        });
        Schema::dropIfExists('notifications');
    }
};
