<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Company;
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

        $ledgerBalance = is_numeric($ledgerBalance) ? (float) $ledgerBalance : 0.0;

        $deposits = (float) LedgerEntry::where('company_id', $company->id)
            ->where('entry_type', 'credit')
            ->sum('amount');
        $debits = (float) LedgerEntry::where('company_id', $company->id)
            ->where('entry_type', 'debit')
            ->sum('amount');

        $this->line(sprintf(
            'Company #%d %s | balance=%0.2f | credits=%0.2f | debits=%0.2f | net=%0.2f',
            $company->id,
            $company->name,
            (float) $company->balance,
            $deposits,
            $debits,
            $ledgerBalance
        ));

        if (abs((float) $company->balance - $ledgerBalance) > 0.01) {
            $issues++;
            $this->error('Reconciliation mismatch');
        }
    }

    $this->newLine();
    $this->info($issues === 0
        ? 'PetroFleet reconciliation completed: no cached-balance mismatch found.'
        : "PetroFleet reconciliation completed: {$issues} mismatch(es) found.");

    return $issues === 0 ? 0 : 1;
})->purpose('Reconcile company balances against ledger entries');
