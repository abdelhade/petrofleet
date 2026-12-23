<?php

namespace App\Services;

use App\Models\Company;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
// NotificationService مُستخدَم بشكل static داخل الـ closure

class TransactionService
{
    public static function reverse(Request $request, int $transactionId, string $reason): array
    {
        return DB::transaction(function () use ($request, $transactionId, $reason) {
            $transaction = FuelTransaction::where('id', $transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->status === 'reversed') {
                return [
                    'success' => true,
                    'is_replay' => true,
                    'transaction' => $transaction,
                ];
            }

            if ($transaction->status !== 'completed') {
                throw new \RuntimeException('لا يمكن عكس معاملة غير مكتملة');
            }

            $company = Company::where('id', $transaction->company_id)
                ->lockForUpdate()
                ->firstOrFail();

            $newBalance = round((float) $company->balance + (float) $transaction->total_amount, 2);
            $company->balance = $newBalance;
            $company->save();

            $transaction->status = 'reversed';
            $transaction->reversed_by = $request->user()->id;
            $transaction->reversed_at = now();
            $transaction->reversal_reason = $reason;
            $transaction->save();

            $ledger = LedgerEntry::create([
                'company_id'      => $company->id,
                'reference_tx_id' => $transaction->id,
                'idempotency_key' => 'reversal-'.$transaction->id,
                'entry_type'      => 'credit',
                'source'          => 'reversal',
                'amount'          => $transaction->total_amount,
                'currency'        => 'EGP',
                'balance_after'   => $newBalance,
                'description'     => 'عكس معاملة تموين: '.$transaction->transaction_code.' - '.$reason,
                'created_by'      => $request->user()->id,
                'created_at'      => now(),
            ]);

            AuditService::record(
                $request,
                'fuel_transaction.reversed',
                'fuel_transaction',
                $transaction->id,
                ['reason' => $reason, 'amount' => (float) $transaction->total_amount]
            );

            // ---- إشعارات ----
            $reversedByName = $request->user()->full_name ?? $request->user()->username ?? 'مدير النظام';
            NotificationService::notifyTransactionReversed($transaction, $reason, $reversedByName);

            return [
                'success' => true,
                'is_replay' => false,
                'transaction' => $transaction,
                'ledger_entry' => $ledger,
                'balance_after' => $newBalance,
            ];
        });
    }

    public static function reconciliation(int $companyId): array
    {
        $company = Company::findOrFail($companyId);

        $ledgerBalance = (float) LedgerEntry::where('company_id', $companyId)
            ->selectRaw("COALESCE(SUM(CASE WHEN entry_type = 'credit' THEN amount ELSE -amount END), 0) as balance")
            ->value('balance');

        $transactionDebits = (float) FuelTransaction::where('company_id', $companyId)
            ->where('status', 'completed')
            ->sum('total_amount');

        return [
            'company_id'                  => $companyId,
            'cached_balance'              => (float) $company->balance,
            'ledger_net_amount'           => $ledgerBalance,
            'completed_transaction_debits'=> $transactionDebits,
        ];
    }
}
