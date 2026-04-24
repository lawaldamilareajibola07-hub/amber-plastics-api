<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Distributor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'distributor_id',
        'business_name',
        'cac_number',
        'business_address',
        'city',
        'state',
        'country',
        'contact_person',
        'contact_phone',
        'contact_email',
        'cac_document',
        'id_document',
        'tier',
        'credit_limit',
        'credit_used',
        'credit_score',
        'credit_status',
        'wallet_balance',
        'total_spent',
        'total_orders',
        'referral_code',
        'referred_by',
        'account_manager_id',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'notes',
    ];

    protected $casts = [
        'approved_at'  => 'datetime',
        'credit_limit' => 'decimal:2',
        'credit_used'  => 'decimal:2',
        'credit_score' => 'decimal:2',
        'wallet_balance' => 'decimal:2',
        'total_spent'  => 'decimal:2',
    ];

    // Auto generate distributor ID and referral code
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($distributor) {
            $distributor->distributor_id = 'AMP' . strtoupper(Str::random(7));
            $distributor->referral_code  = strtoupper(Str::random(8));
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function accountManager()
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function referredBy()
    {
        return $this->belongsTo(Distributor::class, 'referred_by');
    }

    // Helpers
    public function getAvailableCreditAttribute(): float
    {
        return $this->credit_limit - $this->credit_used;
    }

    public function hasSufficientCredit(float $amount): bool
    {
        return $this->available_credit >= $amount;
    }

    public function getTierLabelAttribute(): string
    {
        return ucfirst($this->tier);
    }
}