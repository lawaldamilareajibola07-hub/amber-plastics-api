<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Dispute extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference',
        'order_id',
        'user_id',
        'assigned_to',
        'type',
        'status',
        'resolution_type',
        'description',
        'evidence',
        'admin_notes',
        'resolution_notes',
        'refund_amount',
        'resolved_at',
    ];

    protected $casts = [
        'evidence'      => 'array',
        'refund_amount' => 'decimal:2',
        'resolved_at'   => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($dispute) {
            $dispute->reference = 'AMP-DSP-' . strtoupper(Str::random(8));
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}