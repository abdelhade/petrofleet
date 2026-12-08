<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $table = 'companies';

    protected $fillable = [
        'name',
        'tax_number',
        'billing_type',
        'balance',
        'credit_limit',
        'status',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
    ];

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'company_id');
    }

    public function drivers()
    {
        return $this->hasMany(Driver::class, 'company_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function transactions()
    {
        return $this->hasMany(FuelTransaction::class, 'company_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(LedgerEntry::class, 'company_id');
    }
}
