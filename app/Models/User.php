<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';
    public $timestamps = false;

    protected $fillable = [
        'role',
        'company_id',
        'station_id',
        'username',
        'password_hash',
        'full_name',
        'phone',
        'status',
    ];

    protected $hidden = [
        'password_hash',
    ];

    /**
     * Override default password column name for Auth
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id');
    }
}
