<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProduitBoutique extends Model
{
    protected $table = 'produits_boutique';

    protected $fillable = [
        'atelier_id', 'nom', 'description', 'categorie', 'prix', 'unite', 'stock', 'image', 'disponible',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'disponible' => 'boolean',
    ];

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function achats()
    {
        return $this->hasMany(AchatBoutique::class, 'produit_id');
    }
}