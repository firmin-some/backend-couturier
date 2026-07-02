<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avis extends Model
{
    protected $table = 'avis';

    protected $fillable = [
        'atelier_id', 'client_id', 'commande_id', 'note', 'commentaire',
    ];

    protected static function booted()
    {
        static::created(fn ($avis) => $avis->atelier->recalculerNote());
        static::updated(fn ($avis) => $avis->atelier->recalculerNote());
        static::deleted(fn ($avis) => $avis->atelier->recalculerNote());
    }

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }
}