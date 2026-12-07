<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('stations')
            ->where('code', 'PETROMIN-AJA')
            ->update([
                'latitude' => 30.96068,
                'longitude' => 31.24435,
            ]);
    }

    public function down(): void
    {
        DB::table('stations')
            ->where('code', 'PETROMIN-AJA')
            ->where('latitude', 30.96068)
            ->where('longitude', 31.24435)
            ->update([
                'latitude' => 30.0131,
                'longitude' => 31.4328,
            ]);
    }
};
