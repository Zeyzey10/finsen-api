<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Opération saisie manuellement par le client (dépôt, retrait, virement...). */
class Transaction extends Model
{
    protected $fillable = [
        'client_id', 'sens', 'nature', 'provenance', 'montant', 'date_transaction',
        'categorie', 'description', 'statut', 'nom_beneficiaire', 'reference_virement',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'float',
            'date_transaction' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Seules les opérations validées comptent dans les soldes et les budgets. */
    public function scopeValidees(Builder $query): Builder
    {
        return $query->where('statut', 'validee');
    }
}
