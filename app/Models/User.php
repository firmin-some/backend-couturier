<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nom', 'prenom', 'email', 'telephone', 'password', 'role', 'photo', 'actif',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    // ---- Relations ----

    /** L'atelier que ce styliste possède (si role = styliste) */
    public function atelier()
    {
        return $this->hasOne(Atelier::class, 'styliste_id');
    }

    /** Les ateliers où cet utilisateur travaille comme employé */
    public function emplois()
    {
        return $this->hasMany(AtelierEmploye::class, 'user_id');
    }

    public function commandesClient()
    {
        return $this->hasMany(Commande::class, 'client_id');
    }

    public function mensurations()
    {
        return $this->hasMany(Mensuration::class, 'client_id');
    }

    public function avisDonnes()
    {
        return $this->hasMany(Avis::class, 'client_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id');
    }
    public function achatsBoutique()
    {
        return $this->hasMany(AchatBoutique::class, 'client_id');
    }

    public function favoris()
    {
        return $this->hasMany(Favori::class, 'client_id');
    }

    // ---- Helpers de rôle ----

    public function estAdmin(): bool { return $this->role === 'admin'; }
    public function estStyliste(): bool { return $this->role === 'styliste'; }
    public function estEmploye(): bool { return $this->role === 'employe'; }
    public function estClient(): bool { return $this->role === 'client'; }
}