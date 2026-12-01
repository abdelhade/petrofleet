<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->string('currency', 3)->default('EGP')->after('total_amount');
            $table->timestamp('completed_at')->nullable()->after('created_at');
            $table->foreignId('reversed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable()->after('reversed_by');
            $table->string('reversal_reason', 255)->nullable()->after('reversed_at');
            $table->foreignId('reversal_of_transaction_id')->nullable()->after('reversal_reason')
                ->constrained('fuel_transactions')->nullOnDelete();
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->string('currency', 3)->default('EGP')->after('amount');
            $table->string('idempotency_key', 100)->nullable()->unique()->after('reference_tx_id');
            $table->string('source', 50)->default('system')->after('entry_type');
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['currency', 'idempotency_key', 'source']);
        });

        Schema::table('fuel_transactions', function (Blueprint $table) {
            $table->dropForeign(['reversed_by']);
            $table->dropForeign(['reversal_of_transaction_id']);
            $table->dropColumn([
                'currency',
                'completed_at',
                'reversed_by',
                'reversed_at',
                'reversal_reason',
                'reversal_of_transaction_id',
            ]);
        });
    }
};
