<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FlashSale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'description', 'product_id',
        'discount_percentage',
        'original_price_bronze', 'sale_price_bronze',
        'original_price_silver', 'sale_price_silver',
        'original_price_gold', 'sale_price_gold',
        'original_price_platinum', 'sale_price_platinum',
        'stock_limit', 'sold_count', 'is_active',
        'starts_at', 'ends_at',
    ];

    protected $casts = [
        'discount_percentage'     => 'decimal:2',
        'original_price_bronze'   => 'decimal:2',
        'sale_price_bronze'       => 'decimal:2',
        'original_price_silver'   => 'decimal:2',
        'sale_price_silver'       => 'decimal:2',
        'original_price_gold'     => 'decimal:2',
        'sale_price_gold'         => 'decimal:2',
        'original_price_platinum' => 'decimal:2',
        'sale_price_platinum'     => 'decimal:2',
        'is_active'               => 'boolean',
        'starts_at'               => 'datetime',
        'ends_at'                 => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function isActive(): bool
    {
        return $this->is_active &&
               now()->isAfter($this->starts_at) &&
               now()->isBefore($this->ends_at) &&
               (!$this->stock_limit || $this->sold_count < $this->stock_limit);
    }

    public function getSalePriceForTier(string $tier): float
    {
        return match($tier) {
            'silver'   => $this->sale_price_silver,
            'gold'     => $this->sale_price_gold,
            'platinum' => $this->sale_price_platinum,
            default    => $this->sale_price_bronze,
        };
    }

    public function getTimeRemainingAttribute(): string
    {
        if (now()->isAfter($this->ends_at)) return 'Ended';
        $diff = now()->diff($this->ends_at);
        return $diff->format('%H hrs %I mins remaining');
    }
}