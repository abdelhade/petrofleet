<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add last_counter to nfc_tags to persist the NFC replay-attack counter
     * across server restarts (replaces the in-memory static array).
     */
    public function up(): void
    {
        Schema::table('nfc_tags', function (Blueprint $table) {
            $table->unsignedBigInteger('last_counter')
                ->nullable()
                ->default(null)
                ->after('tag_type')
                ->comment('Last accepted NFC counter value — prevents replay attacks after server restart');
        });
    }

    public function down(): void
    {
        Schema::table('nfc_tags', function (Blueprint $table) {
            $table->dropColumn('last_counter');
        });
    }
};
