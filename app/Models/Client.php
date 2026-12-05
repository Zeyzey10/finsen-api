<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Client : titulaire d'un compte FinSen (hérite de Utilisateur).
 * Ses comptes bancaires et portefeuilles mobile money ne sont pas des tables :
 * ils apparaissent comme "provenance" de chaque transaction.
 */
class Client extends Model
{
    protected $fillable = ['user_id', 'numero_cni', 'adresse', 'statut'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function prets(): HasMany
    {
        return $this->hasMany(Pret::class);
    }

    public function estActif(): bool
    {
        return $this->statut === 'actif';
    }
}
