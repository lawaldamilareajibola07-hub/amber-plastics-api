<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffChatSticker extends Model
{
    use HasFactory;

    protected $fillable = [
        'pack_name', 'name', 'url', 'emoji', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}