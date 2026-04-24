<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'account_type',
        'status',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
        'login_attempts',
        'locked_until',
        'last_login_at',
        'last_login_ip',
        'avatar',
        'theme',
'preferences',
'last_seen_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    protected $casts = [
        'email_verified_at'      => 'datetime',
        'two_factor_expires_at'  => 'datetime',
        'locked_until'           => 'datetime',
        'last_login_at'          => 'datetime',
        'two_factor_enabled'     => 'boolean',
        'password'               => 'hashed',
        'preferences'            => 'array',
        'last_seen_at'           => 'datetime',
    ];

    // Full name helper
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    // Check if account is locked
    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    // Check if account is active
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    // Check if distributor
    public function isDistributor(): bool
    {
        return $this->account_type === 'distributor';
    }

    // Check if staff
    public function isStaff(): bool
    {
        return $this->account_type === 'staff';
    }
    // Distributor profile
    public function distributor()
    {
        return $this->hasOne(Distributor::class);
    }
}