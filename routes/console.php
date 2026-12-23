<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Company;
use App\Models\CompanyFuelPrice;
use App\Models\LedgerEntry;
use App\Models\FuelTransaction;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('petrofleet:reconcile', function () {
    $issues = 0;

    foreach (Company::all() as $company) {
        $ledgerBalance = (float) LedgerEntry::where('company_id', $company->id)
            ->latest('created_at')
            ->latest('id')
            ->value('balance_after');

        $ledgerBalance = is_numeric($ledgerBalance) ? $ledgerBalance : 0.0;

        $deposits = (float) LedgerEntry::where('company_id', $company->id)
            ->where('entry_type', 'credit')
            ->sum('amount');
        $debits = (float) LedgerEntry::where('company_id', $company->id)
            ->where('entry_type', 'debit')
            ->sum('amount');

        $this->line(sprintf(
            'Company #%d %s | balance=%.2f | credits=%.2f | debits=%.2f | last_ledger=%.2f',
            $company->id,
            $company->name,
            (float) $company->balance,
            $deposits,
            $debits,
            $ledgerBalance
        ));

        // عرض أسعار الوقود الخاصة بالشركة
        $prices = CompanyFuelPrice::with('fuelType')
            ->where('company_id', $company->id)
            ->get();

        if ($prices->isNotEmpty()) {
            foreach ($prices as $p) {
                $this->line(sprintf(
                    '   %-20s → %.2f ج.م/لتر (خاص)',
                    $p->fuelType?->name ?? "fuel#{$p->fuel_type_id}",
                    (float) $p->price_per_liter
                ));
            }
        } else {
            $this->line('   (بدون أسعار خاصة — يُستخدم السعر العالمي)');
        }

        if (abs((float) $company->balance - $ledgerBalance) > 0.01) {
            $issues++;
            $this->error('  ⚠ تعارض في الرصيد المخزّن مقابل آخر قيد');
        }

        $this->newLine();
    }

    $this->info($issues === 0
        ? 'PetroFleet reconciliation completed: no cached-balance mismatch found.'
        : "PetroFleet reconciliation completed: {$issues} mismatch(es) found.");
})->purpose('فحص اتساق أرصدة الشركات وعرض أسعار الوقود الخاصة');
