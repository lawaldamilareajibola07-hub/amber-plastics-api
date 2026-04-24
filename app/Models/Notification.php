<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

   protected $fillable = [
    'user_id',
    'title',
    'message',
    'type',
    'reference_type',
    'reference_id',
    'is_read',
    'read_at',
    'is_popup',
    'popup_shown',
    'popup_type',
    'popup_data',
];

protected $casts = [
    'is_read'     => 'boolean',
    'is_popup'    => 'boolean',
    'popup_shown' => 'boolean',
    'read_at'     => 'datetime',
    'popup_data'  => 'array',
];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}