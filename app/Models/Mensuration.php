<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mensuration extends Model
{
    protected $fillable = [
        'client_id', 'commande_id', 'tour_poitrine', 'tour_taille', 'tour_hanches',
        'longueur', 'longueur_manches', 'epaule', 'autres_mesures', 'date_prise',
    ];

    protected $casts = [
        'autres_mesures' => 'array',
        'date_prise' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }
}
