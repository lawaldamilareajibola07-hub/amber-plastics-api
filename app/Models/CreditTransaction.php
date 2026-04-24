<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CreditTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'distributor_id',
        'order_id',
        'reference',
        'type',
        'amount',
        'credit_used_before',
        'credit_used_after',
        'credit_limit',
        'due_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'amount'              => 'decimal:2',
        'credit_used_before'  => 'decimal:2',
        'credit_used_after'   => 'decimal:2',
        'credit_limit'        => 'decimal:2',
        'due_date'            => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($transaction) {
            $transaction->reference = 'AMP-CRD-' . strtoupper(Str::random(10));
        });
    }

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'active' &&
               $this->due_date &&
               now()->isAfter($this->due_date);
    }
}