<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtelierEmploye extends Model
{
    protected $table = 'atelier_employes';

    protected $fillable = [
        'atelier_id', 'user_id', 'poste', 'date_embauche', 'actif',
    ];

    protected $casts = [
        'date_embauche' => 'date',
        'actif' => 'boolean',
    ];

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}