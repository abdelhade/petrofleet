<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->string('verification_method', 20)->default('nfc')->after('device_id');
        });

        Schema::table('pos_rejections', function (Blueprint $table) {
            $table->string('verification_method', 20)->nullable()->after('shift_id');
        });
    }

    public function down(): void
    {
        Schema::table('pos_rejections', function (Blueprint $table) {
            $table->dropColumn('verification_method');
        });

        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->dropColumn('verification_method');
        });
    }
};
