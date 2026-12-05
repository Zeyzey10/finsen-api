<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Services\PretService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tests de l'API FinSen (lancer avec : php artisan test). */
class FinSenApiTest extends TestCase
{
    use RefreshDatabase;

    private function connecter(string $email = 'aminata.fall@gmail.com', string $mdp = 'Finsen2026'): array
    {
        $jeton = $this->postJson('/api/auth/login', ['email' => $email, 'mot_de_passe' => $mdp])
            ->assertOk()->json('access_token');

        return ['Authorization' => "Bearer $jeton"];
    }

    public function test_inscription_puis_profil(): void
    {
        $reponse = $this->postJson('/api/auth/register', [
            'prenom' => 'Seynabou', 'nom' => 'Dieng', 'email' => 'seynabou@test.sn',
            'telephone' => '+221770001122', 'mot_de_passe' => 'MotDePasse1',
            'date_naissance' => '2003-04-12', 'numero_cni' => '2 999 2003 00001', 'adresse' => 'Dakar',
        ])->assertCreated()->assertJsonPath('utilisateur.client.statut', 'actif');

        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$reponse->json('access_token')])
            ->assertOk()->assertJsonPath('email', 'seynabou@test.sn');
    }

    public function test_mauvais_mot_de_passe_refuse(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->postJson('/api/auth/login', ['email' => 'aminata.fall@gmail.com', 'mot_de_passe' => 'faux'])
            ->assertUnauthorized();
    }

    public function test_compte_suspendu_ne_peut_pas_se_connecter(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->postJson('/api/auth/login', ['email' => 'm.ndiaye@mail.sn', 'mot_de_passe' => 'Finsen2026'])
            ->assertForbidden();
    }

    public function test_tableau_de_bord_reprend_les_donnees_des_maquettes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->getJson('/api/tableau-de-bord', $this->connecter())
            ->assertOk()
            ->assertJsonPath('solde_global', 30000)
            ->assertJsonPath('soldes.banque', 10000)
            ->assertJsonPath('soldes.wave', 15000)
            ->assertJsonPath('soldes.orange_money', 5000)
            ->assertJsonPath('totaux.entrees', 45000)
            ->assertJsonPath('totaux.sorties', 15000);
    }

    public function test_une_sortie_diminue_le_solde_et_une_sortie_trop_grande_est_refusee(): void
    {
        $this->seed(DatabaseSeeder::class);
        $h = $this->connecter();

        $this->postJson('/api/transactions', [
            'sens' => 'sortie', 'nature' => 'retrait', 'provenance' => 'wave',
            'montant' => 1000, 'categorie' => 'Alimentation', 'nom_beneficiaire' => 'Boutique',
        ], $h)->assertCreated()->assertJsonPath('solde_global', 29000);

        $this->postJson('/api/transactions', [
            'sens' => 'sortie', 'nature' => 'retrait', 'provenance' => 'orange_money',
            'montant' => 999999, 'categorie' => 'Alimentation',
        ], $h)->assertStatus(422);
    }

    public function test_une_sortie_sans_categorie_est_refusee(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->postJson('/api/transactions', [
            'sens' => 'sortie', 'nature' => 'retrait', 'provenance' => 'wave', 'montant' => 100,
        ], $this->connecter())->assertStatus(422)->assertJsonValidationErrors('categorie');
    }

    public function test_virement_entre_comptes_et_annulation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $h = $this->connecter();

        $virement = $this->postJson('/api/virements', ['depuis' => 'wave', 'vers' => 'banque', 'montant' => 5000], $h)
            ->assertCreated()
            ->assertJsonPath('soldes.wave', 10000)
            ->assertJsonPath('soldes.banque', 15000);

        $this->postJson('/api/transactions/'.$virement->json('sortie.id').'/annuler', [], $h)
            ->assertOk()->assertJsonPath('solde_global', 30000);

        $this->getJson('/api/soldes', $h)->assertJsonPath('solde_global', 30000);
    }

    public function test_budget_depasse_et_alerte(): void
    {
        $this->seed(DatabaseSeeder::class);
        $h = $this->connecter();

        $budgets = collect($this->getJson('/api/budgets', $h)->assertOk()->json('budgets'))->keyBy('categorie');
        $this->assertTrue($budgets['Transport']['depasse']);
        $this->assertEquals(5500, $budgets['Transport']['montant_depense']);

        // Factures : 5 000 / 10 000. Une sortie de 6 000 F franchit le plafond et crée une alerte.
        $this->postJson('/api/transactions', [
            'sens' => 'sortie', 'nature' => 'paiement', 'provenance' => 'wave',
            'montant' => 6000, 'categorie' => 'Factures', 'nom_beneficiaire' => 'Sen\'Eau',
        ], $h)->assertCreated()->assertJsonPath('budget.depasse', true);

        $this->getJson('/api/notifications?type=alerte_budget', $h)
            ->assertOk()->assertJsonFragment(['message' => 'Budget Factures dépassé de 1 000 F.']);
    }

    public function test_un_client_ne_voit_pas_les_operations_d_un_autre(): void
    {
        $this->seed(DatabaseSeeder::class);
        $idAminata = Client::whereHas('user', fn ($q) => $q->where('email', 'aminata.fall@gmail.com'))->first()
            ->transactions()->first()->id;

        $this->getJson("/api/transactions/$idAminata", $this->connecter('awa.sow@mail.sn'))->assertNotFound();
    }

    public function test_simulation_de_pret_des_maquettes(): void
    {
        $this->assertEquals(45685, round(app(PretService::class)->mensualite(1000000, 24, 9)));

        $this->seed(DatabaseSeeder::class);
        $reponse = $this->postJson('/api/prets/simuler', [
            'montant_demande' => 1000000, 'duree_mois' => 24, 'taux_interet' => 9, 'enregistrer' => true,
        ], $this->connecter())->assertCreated();

        $lignes = $reponse->json('amortissement');
        $this->assertCount(24, $lignes);
        $this->assertEquals(0, $lignes[23]['capital_restant']);
    }

    public function test_espace_admin_reserve_et_suspension(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->getJson('/api/admin/supervision', $this->connecter())->assertForbidden();

        $admin = $this->connecter('admin@finsen.sn', 'Admin2026');
        $this->getJson('/api/admin/supervision', $admin)->assertOk()->assertJsonPath('comptes_suspendus', 1);

        $awa = User::where('email', 'awa.sow@mail.sn')->first()->client;
        $this->putJson("/api/admin/utilisateurs/{$awa->id}/statut", ['statut' => 'suspendu'], $admin)->assertOk();
        $this->postJson('/api/auth/login', ['email' => 'awa.sow@mail.sn', 'mot_de_passe' => 'Finsen2026'])->assertForbidden();
    }
}
