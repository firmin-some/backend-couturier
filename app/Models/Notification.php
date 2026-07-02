<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id', 'titre', 'message', 'type', 'canal', 'lu', 'envoye_le',
    ];

    protected $casts = [
        'lu' => 'boolean',
        'envoye_le' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}