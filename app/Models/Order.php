<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number',
        'user_id',
        'distributor_id',
        'status',
        'payment_method',
        'payment_status',
        'amount_paid',
        'subtotal',
        'vat_amount',
        'delivery_fee',
        'discount_amount',
        'total_amount',
        'delivery_type',
        'delivery_address',
        'delivery_city',
        'delivery_state',
        'scheduled_delivery_date',
        'delivery_notes',
        'waybill_number',
        'logistics_partner',
        'qr_code',
        'pod_photo',
        'pod_signature',
        'delivered_at',
        'is_split_delivery',
        'split_delivery_count',
        'order_notes',
        'admin_notes',
        'cancellation_reason',
        'cancelled_at',
    ];

    protected $casts = [
        'subtotal'                 => 'decimal:2',
        'vat_amount'               => 'decimal:2',
        'delivery_fee'             => 'decimal:2',
        'discount_amount'          => 'decimal:2',
        'total_amount'             => 'decimal:2',
        'amount_paid'              => 'decimal:2',
        'is_split_delivery'        => 'boolean',
        'scheduled_delivery_date'  => 'datetime',
        'delivered_at'             => 'datetime',
        'cancelled_at'             => 'datetime',
    ];

    // Auto generate order number
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($order) {
            $order->order_number = 'AMP-ORD-' . strtoupper(Str::random(8));
            $order->qr_code      = Str::uuid();
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Helpers
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function getBalanceDueAttribute(): float
    {
        return $this->total_amount - $this->amount_paid;
    }
}