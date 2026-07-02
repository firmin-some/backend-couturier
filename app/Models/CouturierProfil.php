<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouturierProfil extends Model
{
    protected $fillable = [
        'user_id', 'specialite', 'bio', 'annees_experience', 'note_moyenne',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
