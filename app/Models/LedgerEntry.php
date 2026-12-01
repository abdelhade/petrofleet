<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    protected $table = 'ledger_entries';
    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'reference_tx_id',
        'entry_type',
        'amount',
        'balance_after',
        'description',
        'created_by',
        'created_at',
        'currency',
        'idempotency_key',
        'source',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function transaction()
    {
        return $this->belongsTo(FuelTransaction::class, 'reference_tx_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
