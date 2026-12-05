<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Simulation de prêt enregistrée (perspective d'évolution). */
class Pret extends Model
{
    protected $fillable = [
        'client_id', 'montant_demande', 'duree_mois', 'taux_interet',
        'mensualite', 'cout_total', 'date_simulation',
    ];

    protected function casts(): array
    {
        return [
            'montant_demande' => 'float',
            'duree_mois' => 'integer',
            'taux_interet' => 'float',
            'mensualite' => 'float',
            'cout_total' => 'float',
            'date_simulation' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
