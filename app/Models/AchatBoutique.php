<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AchatBoutique extends Model
{
    protected $table = 'achats_boutique';

    protected $fillable = [
        'client_id', 'produit_id', 'commande_id', 'quantite', 'prix_unitaire', 'montant_total', 'statut',
    ];

    protected $casts = [
        'prix_unitaire' => 'decimal:2',
        'montant_total' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function produit()
    {
        return $this->belongsTo(ProduitBoutique::class, 'produit_id');
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }
}