<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DraftOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'items',
        'delivery_details',
        'payment_method',
        'estimated_total',
        'notes',
    ];

    protected $casts = [
        'items'            => 'array',
        'delivery_details' => 'array',
        'estimated_total'  => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}