<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RawMaterial extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'unit',
        'quantity_in_stock',
        'low_stock_threshold',
        'unit_cost',
        'status',
    ];

    protected $casts = [
        'quantity_in_stock'   => 'decimal:2',
        'low_stock_threshold' => 'decimal:2',
        'unit_cost'           => 'decimal:2',
    ];

    // Auto generate code
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($material) {
            $material->code = 'MAT-' . strtoupper(Str::random(6));
        });
    }

    // Update status based on stock
    public function updateStatus(): void
    {
        if ($this->quantity_in_stock <= 0) {
            $this->update(['status' => 'out_of_stock']);
        } elseif ($this->quantity_in_stock <= $this->low_stock_threshold) {
            $this->update(['status' => 'low_stock']);
        } else {
            $this->update(['status' => 'available']);
        }
    }

    public function isLowStock(): bool
    {
        return $this->quantity_in_stock <= $this->low_stock_threshold;
    }
}