<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PurchaseOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'po_number',
        'supplier_id',
        'created_by',
        'production_request_id',
        'status',
        'total_amount',
        'expected_delivery_date',
        'delivered_at',
        'receipt_document',
        'notes',
    ];

    protected $casts = [
        'total_amount'            => 'decimal:2',
        'expected_delivery_date'  => 'datetime',
        'delivered_at'            => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($po) {
            $po->po_number = 'AMP-PO-' . strtoupper(Str::random(8));
        });
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function productionRequest()
    {
        return $this->belongsTo(ProductionRequest::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
}