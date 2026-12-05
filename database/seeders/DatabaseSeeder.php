<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration, identiques à celles des maquettes :
 * Aminata Fall, Banque 10 000 F, Wave 15 000 F, Orange Money 5 000 F (30 000 F au total),
 * entrées 45 000 F et sorties 15 000 F ce mois-ci, budget Transport dépassé de 500 F.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Administrateur
        $adminUser = User::create([
            'prenom' => 'Admin', 'nom' => 'Principal', 'email' => 'admin@finsen.sn',
            'mot_de_passe' => 'Admin2026', 'telephone' => '+221770000001',
            'date_naissance' => '1990-01-01', 'type' => 'admin',
        ]);
        Admin::create(['user_id' => $adminUser->id, 'role' => 'Super administrateur', 'niveau_acces' => 3]);

        // ---- Cliente de démonstration
        $aminata = $this->client('Aminata', 'Fall', 'aminata.fall@gmail.com', '+221771234567', '1 234 1990 01234', 'Sacré-Cœur 3, Dakar');
        $aminata->user->update(['biometrie_activee' => true]);

        $debut = now()->startOfMonth();
        $t = fn (int $heures) => $debut->copy()->addHours($heures)->min(now());

        $operations = [
            // sens, nature, provenance, montant, catégorie, bénéficiaire/description, date
            ['entree', 'depot', 'banque', 15000, null, 'Virement salaire', $t(9)],
            ['sortie', 'paiement', 'banque', 5000, 'Factures', 'Senelec', $t(30)],
            ['entree', 'depot', 'wave', 16500, null, 'Dépôt Wave', $t(10)],
            ['entree', 'transfert', 'wave', 5000, null, 'Transfert reçu de Moussa', $t(50)],
            ['sortie', 'paiement', 'wave', 2000, 'Transport', 'Taxi', $t(55)],
            ['entree', 'depot', 'orange_money', 3500, null, 'Dépôt Orange Money', $t(60)],
            ['sortie', 'paiement', 'orange_money', 3500, 'Transport', 'Yango', $t(70)],
            ['sortie', 'paiement', 'wave', 4500, 'Alimentation', 'Auchan Sacré-Cœur', now()->subMinutes(40)],
            ['entree', 'depot', 'orange_money', 5000, null, 'Dépôt espèces', now()->subMinutes(20)],
        ];

        foreach ($operations as [$sens, $nature, $provenance, $montant, $categorie, $libelle, $date]) {
            Transaction::create([
                'client_id' => $aminata->id, 'sens' => $sens, 'nature' => $nature,
                'provenance' => $provenance, 'montant' => $montant, 'categorie' => $categorie,
                'nom_beneficiaire' => $sens === 'sortie' ? $libelle : null,
                'description' => $sens === 'entree' ? $libelle : null,
                'date_transaction' => $date, 'statut' => 'validee',
            ]);
        }

        foreach (['Alimentation' => 20000, 'Transport' => 5000, 'Factures' => 10000] as $categorie => $plafond) {
            Budget::create([
                'client_id' => $aminata->id, 'categorie' => $categorie, 'montant_alloue' => $plafond,
                'mois' => now()->month, 'annee' => now()->year, 'alerte_active' => true,
            ]);
        }

        Notification::create(['client_id' => $aminata->id, 'type' => 'alerte_budget', 'lu' => false,
            'message' => 'Budget Transport dépassé de 500 F.', 'date_envoi' => $t(70)]);
        Notification::create(['client_id' => $aminata->id, 'type' => 'info', 'lu' => false,
            'message' => 'Paiement de 4 500 F (-) sur Wave.', 'date_envoi' => now()->subMinutes(40)]);
        Notification::create(['client_id' => $aminata->id, 'type' => 'securite', 'lu' => true,
            'message' => 'Nouvelle connexion depuis un Samsung Galaxy A54.', 'date_envoi' => now()->subDay()]);

        // ---- Autres comptes pour les écrans d'administration
        $this->client('Awa', 'Sow', 'awa.sow@mail.sn', '+221772222222', '2 345 1995 02345', 'Parcelles Assainies, Dakar');
        $this->client('Ibrahima', 'Sarr', 'i.sarr@mail.sn', '+221773333333', '1 456 1988 03456', 'Thiès');
        $this->client('Fatou', 'Diop', 'fatou.diop@mail.sn', '+221774444444', '2 567 2001 04567', 'Pikine');
        $this->client('Moussa', 'Ndiaye', 'm.ndiaye@mail.sn', '+221775555555', '1 678 1993 05678', 'Rufisque')
            ->update(['statut' => 'suspendu']);
    }

    private function client(string $prenom, string $nom, string $email, string $tel, string $cni, string $adresse): Client
    {
        $user = User::create([
            'prenom' => $prenom, 'nom' => $nom, 'email' => $email, 'telephone' => $tel,
            'mot_de_passe' => 'Finsen2026', 'date_naissance' => '2000-04-12', 'type' => 'client',
        ]);

        return Client::create(['user_id' => $user->id, 'numero_cni' => $cni, 'adresse' => $adresse]);
    }
}
