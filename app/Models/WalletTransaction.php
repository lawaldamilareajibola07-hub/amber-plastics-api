<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WalletTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'distributor_id',
        'reference',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'status',
        'reference_type',
        'reference_id',
    ];

    protected $casts = [
        'amount'         => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after'  => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($transaction) {
            $transaction->reference = 'AMP-WLT-' . strtoupper(Str::random(10));
        });
    }

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }
}