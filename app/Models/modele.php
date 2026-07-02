<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Modele extends Model
{
    protected $table = 'modeles';

    protected $fillable = [
        'atelier_id', 'nom', 'description', 'categorie', 'prix_indicatif', 'image', 'disponible',
    ];

    protected $casts = [
        'prix_indicatif' => 'decimal:2',
        'disponible' => 'boolean',
    ];

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function detailCommandes()
    {
        return $this->hasMany(DetailCommande::class, 'modele_id');
    }

    public function favoris()
    {
        return $this->hasMany(Favori::class, 'modele_id');
    }
}