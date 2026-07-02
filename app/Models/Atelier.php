<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Atelier extends Model
{
    protected $fillable = [
        'styliste_id', 'nom', 'slug', 'description', 'specialite', 'categorie',
        'ville', 'adresse', 'latitude', 'longitude', 'telephone', 'email',
        'horaires', 'facebook', 'instagram', 'whatsapp', 'logo', 'image_couverture',
        'note_moyenne', 'nombre_avis', 'statut',
    ];

    protected $casts = [
        'horaires' => 'array',
        'note_moyenne' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($atelier) {
            if (empty($atelier->slug)) {
                $atelier->slug = \Illuminate\Support\Str::slug($atelier->nom) . '-' . uniqid();
            }
        });
    }

    public function styliste()
    {
        return $this->belongsTo(User::class, 'styliste_id');
    }

    public function employes()
    {
        return $this->hasMany(AtelierEmploye::class, 'atelier_id');
    }

    public function galerie()
    {
        return $this->hasMany(AtelierGalerie::class, 'atelier_id');
    }

    public function avis()
    {
        return $this->hasMany(Avis::class, 'atelier_id');
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class, 'atelier_id');
    }
    public function disponibilites()
    {
        return $this->hasMany(Disponibilite::class, 'atelier_id');
    }

    public function rendezVous()
    {
        return $this->hasMany(RendezVous::class, 'atelier_id');
    }
    public function modeles()
    {
        return $this->hasMany(Modele::class, 'atelier_id');
    }

    public function produitsBoutique()
    {
        return $this->hasMany(ProduitBoutique::class, 'atelier_id');
    }

    /**
     * Recalcule et met à jour la note moyenne + le nombre d'avis.
     */
    public function recalculerNote(): void
    {
        $this->update([
            'note_moyenne' => $this->avis()->avg('note') ?? 0,
            'nombre_avis' => $this->avis()->count(),
        ]);
    }
}