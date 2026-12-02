<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Category;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogueStockVenteTest extends TestCase
{
    private Agence $agence1;
    private Agence $agence2;
    private User $admin;
    private User $caissier;
    private User $magasinier;
    private Category $categorie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agence1 = Agence::create(['nom' => 'Cotonou', 'actif' => true]);
        $this->agence2 = Agence::create(['nom' => 'Parakou', 'actif' => true]);
        $this->admin = User::factory()->admin()->create();
        $this->caissier = User::factory()->caissier()->create(['agence_id' => $this->agence1->id]);
        $this->magasinier = User::factory()->magasinier()->create(['agence_id' => $this->agence1->id]);
        $this->categorie = Category::create(['nom' => 'Ciment']);
    }

    public function test_prix_gros_superieur_prix_detail_est_refuse(): void
    {
        $token = $this->magasinier->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/produits', [
            'nom' => 'Ciment Portland',
            'categorie_id' => $this->categorie->id,
            'prix_detail' => 4500,
            'prix_gros' => 5000,
            'stock_minimum' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['prix_gros']);
    }

    public function test_mouvements_stock_et_alertes_par_agence(): void
    {
        $produit = Produit::create([
            'categorie_id' => $this->categorie->id,
            'nom' => 'Ciment 42.5',
            'prix_detail' => 5000,
            'prix_gros' => 4700,
            'stock_minimum' => 10,
        ]);

        Stock::create(['produit_id' => $produit->id, 'agence_id' => $this->agence2->id, 'quantite' => 2]);

        $token = $this->magasinier->createToken('api')->plainTextToken;

        // Sortie sans stock -> 409 STOCK_INSUFFISANT
        $this->withToken($token)->postJson('/api/v1/mouvements-stock', [
            'produit_id' => $produit->id,
            'type' => 'SORTIE',
            'quantite' => 5,
        ])->assertStatus(409)->assertJsonPath('code', 'STOCK_INSUFFISANT');

        $this->assertDatabaseCount('mouvements_stock', 0);

        // Entrée 15 puis sortie 8 -> reste 7 (< stock_minimum 10)
        $this->withToken($token)->postJson('/api/v1/mouvements-stock', [
            'produit_id' => $produit->id,
            'type' => 'ENTREE',
            'quantite' => 15,
        ])->assertStatus(201);

        $this->withToken($token)->postJson('/api/v1/mouvements-stock', [
            'produit_id' => $produit->id,
            'type' => 'SORTIE',
            'quantite' => 8,
        ])->assertStatus(201);

        $this->assertDatabaseHas('stocks', [
            'produit_id' => $produit->id,
            'agence_id' => $this->agence1->id,
            'quantite' => 7,
        ]);

        // Alertes ne doit lister que l'agence 1
        $alertes = $this->withToken($token)->getJson('/api/v1/stocks/alertes');
        $alertes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.agence_id', $this->agence1->id);
    }

    public function test_vente_calcul_serveur_idempotence_et_annulation(): void
    {
        $produit = Produit::create([
            'categorie_id' => $this->categorie->id,
            'nom' => 'Fer 10mm',
            'prix_detail' => 3000,
            'prix_gros' => 2800,
            'stock_minimum' => 5,
        ]);

        $magToken = $this->magasinier->createToken('api')->plainTextToken;
        $this->withToken($magToken)->postJson('/api/v1/mouvements-stock', [
            'produit_id' => $produit->id,
            'type' => 'ENTREE',
            'quantite' => 20,
        ])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $caissierToken = $this->caissier->createToken('api')->plainTextToken;
        $uuid = (string) Str::uuid();

        // Total envoyé par client (1) doit être ignoré -> serveur calcule 3 * 3000 = 9000
        $res = $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'uuid' => $uuid,
            'mode_paiement' => 'ESPECES',
            'montant_total' => 1,
            'lignes' => [
                ['produit_id' => $produit->id, 'quantite' => 3, 'type_prix' => 'DETAIL'],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.montant_total', 9000);

        $venteId = $res->json('data.id');

        // Rejouer avec même UUID -> pas de doublon
        $res2 = $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'uuid' => $uuid,
            'mode_paiement' => 'ESPECES',
            'lignes' => [
                ['produit_id' => $produit->id, 'quantite' => 3, 'type_prix' => 'DETAIL'],
            ],
        ]);
        $res2->assertStatus(201)->assertJsonPath('data.id', $venteId);
        $this->assertDatabaseCount('ventes', 1);
        $this->assertDatabaseHas('stocks', ['produit_id' => $produit->id, 'agence_id' => $this->agence1->id, 'quantite' => 17]);

        // Annulation par caissier -> 403
        $this->withToken($caissierToken)->postJson("/api/v1/ventes/{$venteId}/annuler", ['motif' => 'Erreur'])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $adminToken = $this->admin->createToken('api')->plainTextToken;

        // Annulation sans motif -> 422
        $this->withToken($adminToken)->postJson("/api/v1/ventes/{$venteId}/annuler", [])
            ->assertStatus(422);

        // Annulation valide -> stock restauré à 20 + statut ANNULEE + journal
        $this->withToken($adminToken)->postJson("/api/v1/ventes/{$venteId}/annuler", ['motif' => 'Erreur saisie'])
            ->assertStatus(200)
            ->assertJsonPath('data.statut', 'ANNULEE');

        $this->assertDatabaseHas('stocks', ['produit_id' => $produit->id, 'agence_id' => $this->agence1->id, 'quantite' => 20]);
        $this->assertDatabaseHas('journal_actions', ['action' => 'vente.annuler', 'entite_id' => $venteId]);
    }

    public function test_dashboard_permissions_et_donnees_financieres_masquees_magasinier(): void
    {
        $magToken = $this->magasinier->createToken('api')->plainTextToken;

        $this->withToken($magToken)->getJson('/api/v1/dashboard/direction')
            ->assertStatus(403);

        $agenceDash = $this->withToken($magToken)->getJson('/api/v1/dashboard/agence');
        $agenceDash->assertStatus(200)
            ->assertJsonMissingPath('data.chiffre_affaires')
            ->assertJsonMissingPath('data.benefice_mois')
            ->assertJsonStructure(['data' => ['agence_id', 'stocks_bas', 'ruptures', 'commandes_en_cours', 'transferts_en_attente']]);
    }
}
