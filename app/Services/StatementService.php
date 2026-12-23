<?php

namespace App\Services;

use App\Models\Company;
use App\Models\LedgerEntry;
use App\Models\FuelType;

/**
 * StatementService
 *
 * يبني كشف الحساب المفصّل بالفلاتر:
 *   - تصفية بالتاريخ (from / to)
 *   - تصفية بنوع القيد (credit / debit / all)
 *   - تصفية بنوع الوقود (عبر reference_tx_id → fuel_transactions.fuel_type_id)
 *   - رصيد افتتاحي / ختامي
 *   - إجمالي الإيداعات والخصميات
 */
class StatementService
{
    public static function build(
        Company $company,
        ?string $from,
        ?string $to,
        string  $type        = 'all',
        mixed   $fuelTypeId  = null,
        int     $perPage     = 50
    ): array {
        $fuelTypeId = $fuelTypeId ? (int) $fuelTypeId : null;

        // ------------------------------------------------------------------ //
        // 1. الرصيد الافتتاحي = balance_after لآخر قيد قبل تاريخ البداية
        // ------------------------------------------------------------------ //
        $openingBalance = 0.0;
        if ($from) {
            $lastBefore = LedgerEntry::where('company_id', $company->id)
                ->whereDate('created_at', '<', $from)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('balance_after');
            $openingBalance = $lastBefore !== null ? (float) $lastBefore : 0.0;
        }

        // ------------------------------------------------------------------ //
        // 2. بناء الـ query الأساسي
        // ------------------------------------------------------------------ //
        $query = LedgerEntry::with(['transaction.vehicle', 'transaction.fuelType', 'creator'])
            ->where('company_id', $company->id);

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($type !== 'all') {
            $query->where('entry_type', $type);
        }
        if ($fuelTypeId) {
            // القيود المرتبطة بمعاملة وقود من هذا النوع فقط
            $query->whereHas('transaction', fn ($q) => $q->where('fuel_type_id', $fuelTypeId));
        }

        // ------------------------------------------------------------------ //
        // 3. ملخص إجمالي (على نفس الفلاتر)
        // ------------------------------------------------------------------ //
        $totalsQuery = clone $query;
        $totals = $totalsQuery->selectRaw(
            "COALESCE(SUM(CASE WHEN entry_type='credit' THEN amount ELSE 0 END),0) as total_credits,
             COALESCE(SUM(CASE WHEN entry_type='debit'  THEN amount ELSE 0 END),0) as total_debits"
        )->first();

        $totalCredits = (float) ($totals->total_credits ?? 0);
        $totalDebits  = (float) ($totals->total_debits  ?? 0);

        // ------------------------------------------------------------------ //
        // 4. الرصيد الختامي
        // ------------------------------------------------------------------ //
        $lastEntry = (clone $query)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('balance_after');
        $closingBalance = $lastEntry !== null
            ? (float) $lastEntry
            : (float) $company->balance;

        // ------------------------------------------------------------------ //
        // 5. جلب الصفحة
        // ------------------------------------------------------------------ //
        $entries = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        // ------------------------------------------------------------------ //
        // 6. تنسيق الصفوف
        // ------------------------------------------------------------------ //
        $rows = collect($entries->items())->map(function (LedgerEntry $l) {
            return [
                'id'               => $l->id,
                'created_at'       => $l->created_at?->format('Y-m-d H:i'),
                'entry_type'       => $l->entry_type,
                'entry_label'      => $l->entry_type === 'credit' ? 'إيداع' : 'خصم',
                'source'           => $l->source,
                'source_label'     => match ($l->source) {
                    'fueling'  => 'تموين وقود',
                    'reversal' => 'عكس معاملة',
                    'system'   => 'نظام',
                    default    => 'إيداع يدوي',
                },
                'amount'           => (float) $l->amount,
                'balance_after'    => (float) $l->balance_after,
                'description'      => $l->description,
                'transaction_code' => $l->transaction?->transaction_code,
                'plate_number'     => $l->transaction?->vehicle?->plate_number,
                'fuel_type_name'   => $l->transaction?->fuelType?->name,
                'liters'           => $l->transaction?->liters ? (float) $l->transaction->liters : null,
                'created_by'       => $l->creator?->full_name,
            ];
        });

        // ------------------------------------------------------------------ //
        // 7. أنواع الوقود للفلتر
        // ------------------------------------------------------------------ //
        $fuelTypes = FuelType::orderBy('id')
            ->get(['id', 'name'])
            ->map(fn ($f) => ['id' => $f->id, 'name' => $f->name]);

        return [
            'company' => [
                'id'           => $company->id,
                'name'         => $company->name,
                'billing_type' => $company->billing_type,
                'balance'      => (float) $company->balance,
                'credit_limit' => (float) $company->credit_limit,
                'status'       => $company->status,
            ],
            'filters' => [
                'from'         => $from,
                'to'           => $to,
                'type'         => $type,
                'fuel_type_id' => $fuelTypeId,
            ],
            'summary' => [
                'opening_balance' => $openingBalance,
                'total_credits'   => $totalCredits,
                'total_debits'    => $totalDebits,
                'net'             => round($totalCredits - $totalDebits, 2),
                'closing_balance' => $closingBalance,
                'entry_count'     => $entries->total(),
            ],
            'fuel_types' => $fuelTypes,
            'entries'    => $rows,
            'pagination' => [
                'total'        => $entries->total(),
                'per_page'     => $entries->perPage(),
                'current_page' => $entries->currentPage(),
                'last_page'    => $entries->lastPage(),
            ],
        ];
    }
}
