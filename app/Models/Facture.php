<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facture extends Model
{
    protected $fillable = [
        'commande_id', 'numero', 'date_emission', 'montant_total',
    ];

    protected $casts = [
        'date_emission' => 'date',
    ];

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }
}
