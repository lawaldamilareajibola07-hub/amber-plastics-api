<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bundle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'description', 'products',
        'bundle_price', 'original_price',
        'savings', 'image', 'is_active', 'expires_at',
    ];

    protected $casts = [
        'products'       => 'array',
        'bundle_price'   => 'decimal:2',
        'original_price' => 'decimal:2',
        'savings'        => 'decimal:2',
        'is_active'      => 'boolean',
        'expires_at'     => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->is_active &&
               (!$this->expires_at || now()->isBefore($this->expires_at));
    }
}