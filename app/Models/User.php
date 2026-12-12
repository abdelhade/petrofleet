<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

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
        'mfa_enabled',
        'mfa_secret',
        'password_changed_at',
    ];

    protected $hidden = [
        'password_hash',
        'password',
        'mfa_secret',
    ];

    public static function createWithCredentials(array $attributes): self
    {
        $user = new self($attributes);
        $user->syncLegacyAuthenticationColumns();
        $user->save();

        if ($user->role) {
            $user->syncRoles([$user->role]);
        }

        return $user;
    }

    public function syncLegacyAuthenticationColumns(): void
    {
        $username = (string) $this->getAttribute('username');
        $legacyAttributes = [
            'name' => $this->getAttribute('full_name'),
            'email' => 'user-'.hash('sha256', $username).'@petrofleet.local',
            'password' => $this->getAttribute('password_hash'),
        ];

        foreach ($legacyAttributes as $column => $value) {
            if (Schema::hasColumn($this->getTable(), $column)) {
                $this->setAttribute($column, $value);
            }
        }
    }

    /**
     * Override default password column name for Auth
     */
    public function getAuthPassword()
    {
        return $this->getAttribute('password_hash');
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
