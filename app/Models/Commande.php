<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    protected $fillable = [
        'client_id', 'atelier_id', 'employe_id', 'modele_id', 'modele', 'tissu_id',
        'modele_propose_client', 'tissu_fourni_client', 'description',
        'prix_devis', 'prix_total', 'statut', 'date_commande', 'date_livraison_prevue',
    ];

    protected $casts = [
        'date_commande' => 'date',
        'date_livraison_prevue' => 'date',
        'prix_devis' => 'decimal:2',
        'prix_total' => 'decimal:2',
        'modele_propose_client' => 'boolean',
        'tissu_fourni_client' => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function employe()
    {
        return $this->belongsTo(User::class, 'employe_id');
    }

    public function tissu()
    {
        return $this->belongsTo(Tissu::class, 'tissu_id');
    }

    public function detailCommandes()
    {
        return $this->hasMany(DetailCommande::class, 'commande_id');
    }

    public function devis()
    {
        return $this->hasOne(Devis::class, 'commande_id');
    }

    public function facture()
    {
        return $this->hasOne(Facture::class, 'commande_id');
    }

    public function mensurations()
    {
        return $this->hasMany(Mensuration::class, 'commande_id');
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class, 'commande_id');
    }

    public function avis()
    {
        return $this->hasOne(Avis::class, 'commande_id');
    }

    public function montantPaye()
    {
        return $this->paiements()->where('statut', 'valide')->sum('montant');
    }

    public function soldeRestant()
    {
        return $this->prix_total - $this->montantPaye();
    }
}