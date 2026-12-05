<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Administrateur de la plateforme (hérite de Utilisateur). */
class Admin extends Model
{
    protected $fillable = ['user_id', 'role', 'niveau_acces', 'derniere_connexion'];

    protected function casts(): array
    {
        return ['derniere_connexion' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
