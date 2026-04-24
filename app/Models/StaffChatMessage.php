<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffChatMessage extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'room_id', 'sender_id', 'reply_to_id',
        'message', 'type', 'attachment',
        'attachment_name', 'attachment_size',
        'duration', 'is_deleted', 'deleted_for_everyone',
    ];

    protected $casts = [
        'is_deleted'           => 'boolean',
        'deleted_for_everyone' => 'boolean',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function room()
    {
        return $this->belongsTo(StaffChatRoom::class, 'room_id');
    }

    public function replyTo()
    {
        return $this->belongsTo(StaffChatMessage::class, 'reply_to_id');
    }

    public function reactions()
    {
        return $this->hasMany(StaffChatReaction::class, 'message_id');
    }
}