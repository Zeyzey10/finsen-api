<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Plafond mensuel de dépenses pour une catégorie.
 * Le montant dépensé n'est pas stocké : il est calculé à partir des transactions.
 */
class Budget extends Model
{
    protected $fillable = ['client_id', 'categorie', 'montant_alloue', 'mois', 'annee', 'alerte_active'];

    protected function casts(): array
    {
        return [
            'montant_alloue' => 'float',
            'mois' => 'integer',
            'annee' => 'integer',
            'alerte_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Somme des sorties validées de la catégorie sur le mois du budget. */
    public function montantDepense(): float
    {
        return (float) Transaction::validees()
            ->where('client_id', $this->client_id)
            ->where('sens', 'sortie')
            ->where('categorie', $this->categorie)
            ->whereMonth('date_transaction', $this->mois)
            ->whereYear('date_transaction', $this->annee)
            ->sum('montant');
    }

    public function versApi(): array
    {
        $depense = $this->montantDepense();

        return [
            'id' => $this->id,
            'categorie' => $this->categorie,
            'montant_alloue' => $this->montant_alloue,
            'montant_depense' => $depense,
            'reste' => $this->montant_alloue - $depense,
            'pourcentage' => $this->montant_alloue > 0 ? round($depense * 100 / $this->montant_alloue) : 0,
            'depasse' => $depense > $this->montant_alloue,
            'mois' => $this->mois,
            'annee' => $this->annee,
            'alerte_active' => $this->alerte_active,
        ];
    }
}
