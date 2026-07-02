<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disponibilite extends Model
{
    protected $fillable = [
        'atelier_id', 'employe_id', 'date', 'heure_debut', 'heure_fin', 'est_reserve',
    ];

    protected $casts = [
        'date' => 'date',
        'est_reserve' => 'boolean',
    ];

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function employe()
    {
        return $this->belongsTo(User::class, 'employe_id');
    }

    public function rendezVous()
    {
        return $this->hasOne(RendezVous::class, 'disponibilite_id');
    }
}