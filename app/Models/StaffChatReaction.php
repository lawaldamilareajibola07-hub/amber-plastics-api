<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffChatReaction extends Model
{
    use HasFactory;

    protected $fillable = ['message_id', 'user_id', 'emoji'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function message()
    {
        return $this->belongsTo(StaffChatMessage::class, 'message_id');
    }
}