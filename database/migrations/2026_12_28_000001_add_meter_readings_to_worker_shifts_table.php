<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_shifts', function (Blueprint $table) {
            $table->decimal('opening_meter_reading', 12, 2)->nullable()->after('opening_cash');
            $table->decimal('closing_meter_reading', 12, 2)->nullable()->after('closing_cash');
            $table->string('opening_meter_image', 255)->nullable()->after('opening_meter_reading');
            $table->string('closing_meter_image', 255)->nullable()->after('closing_meter_reading');
            $table->foreignId('previous_shift_id')->nullable()->after('device_id')->constrained('worker_shifts')->nullOnDelete();
            $table->decimal('previous_closing_meter', 12, 2)->nullable()->after('previous_shift_id');
            $table->decimal('meter_discrepancy', 12, 2)->default(0)->after('previous_closing_meter');
            $table->boolean('has_meter_discrepancy')->default(false)->after('meter_discrepancy');
            $table->text('discrepancy_note')->nullable()->after('has_meter_discrepancy');
        });
    }

    public function down(): void
    {
        Schema::table('worker_shifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_shift_id');
            $table->dropColumn([
                'opening_meter_reading',
                'closing_meter_reading',
                'opening_meter_image',
                'closing_meter_image',
                'previous_closing_meter',
                'meter_discrepancy',
                'has_meter_discrepancy',
                'discrepancy_note',
            ]);
        });
    }
};
