<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'price_bronze',
        'price_silver',
        'price_gold',
        'price_platinum',
        'stock_quantity',
        'low_stock_threshold',
        'moq',
        'colors',
        'sizes',
        'weight',
        'dimensions',
        'material',
        'main_image',
        'gallery_images',
        'is_active',
        'is_featured',
        'is_new',
        'total_orders',
        'total_revenue',
    ];

    protected $casts = [
        'colors'         => 'array',
        'sizes'          => 'array',
        'gallery_images' => 'array',
        'is_active'      => 'boolean',
        'is_featured'    => 'boolean',
        'is_new'         => 'boolean',
        'price_bronze'   => 'decimal:2',
        'price_silver'   => 'decimal:2',
        'price_gold'     => 'decimal:2',
        'price_platinum' => 'decimal:2',
        'total_revenue'  => 'decimal:2',
    ];

    // Auto generate slug and SKU
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($product) {
            $product->slug = Str::slug($product->name);
            $product->sku  = 'AMP-' . strtoupper(Str::random(8));
        });
    }

    // Relationships
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Get price based on distributor tier
    public function getPriceForTier(string $tier): float
    {
        return match($tier) {
            'silver'   => $this->price_silver,
            'gold'     => $this->price_gold,
            'platinum' => $this->price_platinum,
            default    => $this->price_bronze,
        };
    }

    // Check if low stock
    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->low_stock_threshold;
    }

    // Check if in stock
    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }
}