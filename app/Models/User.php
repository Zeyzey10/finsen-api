<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * Classe mère Utilisateur.
 * Le champ "type" indique la classe fille : client ou admin.
 */
class User extends Authenticatable implements JWTSubject
{
    // Laravel lit le mot de passe dans cette colonne au lieu de "password".
    protected $authPasswordName = 'mot_de_passe';

    protected $fillable = [
        'nom', 'prenom', 'email', 'mot_de_passe', 'telephone',
        'date_naissance', 'biometrie_activee', 'langue', 'type', 'fcm_token',
    ];

    protected $hidden = ['mot_de_passe', 'fcm_token'];

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'date_naissance' => 'date:Y-m-d',
            'biometrie_activee' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->mot_de_passe;
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    public function estAdmin(): bool
    {
        return $this->type === 'admin';
    }

    // ---- JWTSubject
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['type' => $this->type];
    }
}
