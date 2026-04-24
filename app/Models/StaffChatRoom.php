<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffChatRoom extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'description', 'avatar', 'type',
        'created_by', 'is_active', 'last_message_at',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'last_message_at' => 'datetime',
    ];

    public function members()
    {
        return $this->hasMany(StaffChatMember::class, 'room_id');
    }

    public function messages()
    {
        return $this->hasMany(StaffChatMessage::class, 'room_id');
    }

    public function latestMessage()
    {
        return $this->hasOne(StaffChatMessage::class, 'room_id')->latest();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getUnreadCountForUser(int $userId): int
    {
        $member = $this->members()->where('user_id', $userId)->first();
        if (!$member) return 0;
        return $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('created_at', '>', $member->last_read_at ?? '2000-01-01')
            ->where('is_deleted', false)
            ->count();
    }
}