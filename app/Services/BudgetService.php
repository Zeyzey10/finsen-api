<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;

/** Vérifie les plafonds après chaque sortie et prévient le client en cas de dépassement. */
class BudgetService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function verifierApresSortie(Transaction $transaction): ?Budget
    {
        if ($transaction->sens !== 'sortie' || ! $transaction->categorie) {
            return null;
        }

        $budget = Budget::where('client_id', $transaction->client_id)
            ->where('categorie', $transaction->categorie)
            ->where('mois', $transaction->date_transaction->month)
            ->where('annee', $transaction->date_transaction->year)
            ->first();

        if (! $budget || ! $budget->alerte_active) {
            return null;
        }

        $depense = $budget->montantDepense();
        $avant = $depense - $transaction->montant;

        // On prévient une seule fois : au moment où le plafond est franchi.
        if ($depense > $budget->montant_alloue && $avant <= $budget->montant_alloue) {
            $ecart = $depense - $budget->montant_alloue;
            $this->notifications->envoyer(
                $transaction->client,
                'alerte_budget',
                'Budget dépassé',
                "Budget {$budget->categorie} dépassé de ".NotificationService::montant($ecart).'.'
            );
        }

        return $budget;
    }
}
