<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Discount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'description', 'type', 'value',
        'minimum_order', 'maximum_discount', 'usage_limit',
        'usage_count', 'per_user_limit', 'is_active',
        'first_order_only', 'applicable_tiers',
        'starts_at', 'expires_at',
    ];

    protected $casts = [
        'value'            => 'decimal:2',
        'minimum_order'    => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'is_active'        => 'boolean',
        'first_order_only' => 'boolean',
        'applicable_tiers' => 'array',
        'starts_at'        => 'datetime',
        'expires_at'       => 'datetime',
    ];

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->starts_at && now()->isBefore($this->starts_at)) return false;
        if ($this->expires_at && now()->isAfter($this->expires_at)) return false;
        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) return false;
        return true;
    }

    public function calculateDiscount(float $orderTotal): float
    {
        if ($orderTotal < $this->minimum_order) return 0;

        $discount = match($this->type) {
            'percentage'    => $orderTotal * ($this->value / 100),
            'fixed'         => $this->value,
            'free_delivery' => 0,
            default         => 0,
        };

        if ($this->maximum_discount) {
            $discount = min($discount, $this->maximum_discount);
        }

        return $discount;
    }
}