<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->decimal('price_per_liter', 8, 2);
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('fuel_price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fuel_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('price_per_liter', 8, 2);
            $table->timestamp('effective_from')->useCurrent();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('plate_number', 50);
            $table->string('model', 100);
            $table->foreignId('fuel_type_id')->constrained();
            $table->decimal('max_liters_per_tx', 8, 2)->default(80);
            $table->decimal('daily_limit_liters', 8, 2)->default(150);
            $table->decimal('monthly_limit_liters', 8, 2)->default(2000);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['company_id', 'plate_number']);
        });

        Schema::create('nfc_tags', function (Blueprint $table) {
            $table->id();
            $table->string('tag_uid', 100)->unique();
            $table->text('encrypted_payload')->nullable();
            $table->foreignId('vehicle_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('tag_type', 50)->default('NTAG424_DNA');
            $table->string('status', 20)->default('active');
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('national_id', 50)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('pin_hash', 255);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('driver_vehicle_whitelist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['driver_id', 'vehicle_id']);
        });

        Schema::create('fuel_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 50)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('station_id')->constrained();
            $table->foreignId('attendant_id')->constrained('users');
            $table->foreignId('vehicle_id')->constrained();
            $table->foreignId('driver_id')->constrained();
            $table->foreignId('fuel_type_id')->constrained();
            $table->decimal('liters', 8, 2);
            $table->decimal('unit_price', 8, 2);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('gps_lat', 10, 8)->nullable();
            $table->decimal('gps_lng', 11, 8)->nullable();
            $table->decimal('distance_to_station_meters', 8, 2)->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->string('flag_reason')->nullable();
            $table->string('device_id', 100)->nullable();
            $table->string('status', 20)->default('completed');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reference_tx_id')->nullable()->constrained('fuel_transactions')->nullOnDelete();
            $table->string('entry_type', 20);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('description');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('details')->nullable();
            $table->string('ip_address', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('fuel_transactions');
        Schema::dropIfExists('driver_vehicle_whitelist');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('nfc_tags');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('fuel_price_history');
        Schema::dropIfExists('fuel_types');
    }
};
