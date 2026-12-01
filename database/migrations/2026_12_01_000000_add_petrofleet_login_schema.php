<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('tax_number', 50)->nullable();
                $table->string('billing_type', 20)->default('prepaid');
                $table->decimal('balance', 12, 2)->default(0);
                $table->decimal('credit_limit', 12, 2)->default(0);
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stations')) {
            Schema::create('stations', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('code', 50)->unique();
                $table->decimal('latitude', 10, 8);
                $table->decimal('longitude', 11, 8);
                $table->unsignedInteger('geofence_radius_meters')->default(200);
                $table->string('city', 100)->default('القاهرة');
                $table->string('address')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 30)->default('attendant');
            }
            if (! Schema::hasColumn('users', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable();
            }
            if (! Schema::hasColumn('users', 'station_id')) {
                $table->unsignedBigInteger('station_id')->nullable();
            }
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 100)->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'password_hash')) {
                $table->string('password_hash')->nullable();
            }
            if (! Schema::hasColumn('users', 'full_name')) {
                $table->string('full_name', 150)->nullable();
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 50)->nullable();
            }
            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status', 20)->default('active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter([
                'role',
                'company_id',
                'station_id',
                'username',
                'password_hash',
                'full_name',
                'phone',
                'status',
            ], fn (string $column): bool => Schema::hasColumn('users', $column));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('stations');
        Schema::dropIfExists('companies');
    }
};
