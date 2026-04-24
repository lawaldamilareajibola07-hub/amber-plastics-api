<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PriceNegotiation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference',
        'user_id',
        'product_id',
        'handled_by',
        'quantity',
        'standard_price',
        'requested_price',
        'offered_price',
        'final_price',
        'status',
        'distributor_notes',
        'admin_notes',
        'expires_at',
    ];

    protected $casts = [
        'standard_price'  => 'decimal:2',
        'requested_price' => 'decimal:2',
        'offered_price'   => 'decimal:2',
        'final_price'     => 'decimal:2',
        'expires_at'      => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($negotiation) {
            $negotiation->reference = 'AMP-NEG-' . strtoupper(Str::random(8));
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function handledBy()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getSavingsAttribute(): float
    {
        $price = $this->final_price ?? $this->offered_price ?? $this->requested_price;
        return ($this->standard_price - $price) * $this->quantity;
    }
}