<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffChatMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id', 'user_id', 'role',
        'last_read_at', 'is_muted',
    ];

    protected $casts = [
        'is_muted'     => 'boolean',
        'last_read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(StaffChatRoom::class, 'room_id');
    }
}