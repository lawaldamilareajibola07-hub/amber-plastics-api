<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SplitDelivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'batch_number',
        'batch_sequence',
        'status',
        'waybill_number',
        'logistics_partner',
        'qr_code',
        'pod_photo',
        'scheduled_date',
        'delivered_at',
        'notes',
        'items',
    ];

    protected $casts = [
        'items'          => 'array',
        'scheduled_date' => 'datetime',
        'delivered_at'   => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}