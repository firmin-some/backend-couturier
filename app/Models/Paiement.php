<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = [
        'commande_id', 'montant', 'type', 'mode_paiement', 'statut', 'reference_recu', 'date_paiement',
    ];

    protected $casts = [
        'date_paiement' => 'date',
        'montant' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($paiement) {
            if (empty($paiement->reference_recu)) {
                $paiement->reference_recu = 'RECU-' . strtoupper(uniqid());
            }
        });
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }
}
