<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Transaction;

/**
 * Calcule les soldes à partir des opérations enregistrées.
 * Solde = somme des entrées - somme des sorties (opérations validées uniquement).
 */
class SoldeService
{
    /** Solde de chaque provenance : ['banque' => 10000, 'wave' => 15000, ...] */
    public function parProvenance(Client $client): array
    {
        $lignes = Transaction::validees()
            ->where('client_id', $client->id)
            ->selectRaw("provenance,
                SUM(CASE WHEN sens = 'entree' THEN montant ELSE 0 END) AS entrees,
                SUM(CASE WHEN sens = 'sortie' THEN montant ELSE 0 END) AS sorties")
            ->groupBy('provenance')
            ->get();

        $soldes = [];
        foreach ($lignes as $ligne) {
            $soldes[$ligne->provenance] = (float) $ligne->entrees - (float) $ligne->sorties;
        }

        return $soldes;
    }

    public function global(Client $client): float
    {
        return array_sum($this->parProvenance($client));
    }

    public function soldeDe(Client $client, string $provenance): float
    {
        return $this->parProvenance($client)[$provenance] ?? 0.0;
    }

    /** Total des entrées et des sorties sur une période (pour le tableau de bord). */
    public function totaux(Client $client, ?int $mois = null, ?int $annee = null): array
    {
        // Les virements internes ne sont ni des revenus ni des dépenses.
        $requete = Transaction::validees()->where('client_id', $client->id)->where('nature', '!=', 'virement');
        if ($mois && $annee) {
            $requete->whereMonth('date_transaction', $mois)->whereYear('date_transaction', $annee);
        }

        $entrees = (float) (clone $requete)->where('sens', 'entree')->sum('montant');
        $sorties = (float) (clone $requete)->where('sens', 'sortie')->sum('montant');

        return ['entrees' => $entrees, 'sorties' => $sorties];
    }
}
