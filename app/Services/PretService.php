<?php

namespace App\Services;

/**
 * Simulation de prêt à mensualités constantes.
 * Mensualité = C x t / (1 - (1 + t)^-n), avec t = taux annuel / 12 et n = durée en mois.
 * Exemple : 1 000 000 F sur 24 mois à 9 % donne 45 685 F par mois.
 */
class PretService
{
    public function mensualite(float $capital, int $mois, float $tauxAnnuel): float
    {
        $t = $tauxAnnuel / 100 / 12;
        if ($t == 0.0) {
            return round($capital / $mois, 2);
        }

        return round($capital * $t / (1 - (1 + $t) ** (-$mois)), 2);
    }

    public function simuler(float $capital, int $mois, float $tauxAnnuel): array
    {
        $mensualite = $this->mensualite($capital, $mois, $tauxAnnuel);
        $coutTotal = round($mensualite * $mois, 2);

        return [
            'montant_demande' => $capital,
            'duree_mois' => $mois,
            'taux_interet' => $tauxAnnuel,
            'mensualite' => $mensualite,
            'cout_total' => $coutTotal,
            'total_interets' => round($coutTotal - $capital, 2),
        ];
    }

    /** Tableau d'amortissement : une ligne par mois. */
    public function amortissement(float $capital, int $mois, float $tauxAnnuel): array
    {
        $t = $tauxAnnuel / 100 / 12;
        $mensualite = $this->mensualite($capital, $mois, $tauxAnnuel);
        $restant = $capital;
        $lignes = [];

        for ($k = 1; $k <= $mois; $k++) {
            $interets = round($restant * $t, 2);
            $principal = $k === $mois ? $restant : round($mensualite - $interets, 2);
            $restant = round($restant - $principal, 2);

            $lignes[] = [
                'mois' => $k,
                'mensualite' => $k === $mois ? round($principal + $interets, 2) : $mensualite,
                'interets' => $interets,
                'capital_rembourse' => $principal,
                'capital_restant' => max($restant, 0),
            ];
        }

        return $lignes;
    }
}
