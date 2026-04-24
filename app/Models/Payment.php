<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'user_id',
        'reference',
        'gateway',
        'amount',
        'currency',
        'status',
        'gateway_reference',
        'gateway_response',
        'bank_name',
        'account_name',
        'transfer_reference',
        'transfer_receipt',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'gateway_response' => 'array',
        'verified_at'      => 'datetime',
    ];

    // Auto generate reference
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($payment) {
            $payment->reference = 'AMP-PAY-' . strtoupper(Str::random(10));
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}