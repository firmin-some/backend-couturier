<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tissu extends Model
{
    protected $fillable = [
        'nom', 'couleur', 'prix_metre', 'stock',
    ];

    public function commandes()
    {
        return $this->hasMany(Commande::class, 'tissu_id');
    }
}
