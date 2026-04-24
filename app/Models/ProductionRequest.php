<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProductionRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'request_number',
        'order_id',
        'created_by',
        'assigned_to',
        'product_id',
        'product_name',
        'quantity',
        'color',
        'size',
        'status',
        'priority',
        'expected_completion_date',
        'completed_at',
        'ready_at',
        'batch_number',
        'quality_check',
        'quality_notes',
        'material_status',
        'sales_notes',
        'production_notes',
    ];

    protected $casts = [
        'expected_completion_date' => 'datetime',
        'completed_at'             => 'datetime',
        'ready_at'                 => 'datetime',
    ];

    // Auto generate request number
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($request) {
            $request->request_number = 'AMP-PRD-' . strtoupper(Str::random(8));
        });
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Helpers
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isReadyForDispatch(): bool
    {
        return $this->status === 'ready_for_dispatch';
    }
}