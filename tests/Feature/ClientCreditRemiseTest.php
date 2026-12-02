<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Category;
use App\Models\Client;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\User;
use Tests\TestCase;

class ClientCreditRemiseTest extends TestCase
{
    private Agence $agence1;
    private Agence $agence2;
    private User $admin;
    private User $caissier;
    private User $responsable1;
    private User $responsable2;
    private Produit $produit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agence1 = Agence::create(['nom' => 'Cotonou', 'actif' => true]);
        $this->agence2 = Agence::create(['nom' => 'Calavi', 'actif' => true]);
        $this->admin = User::factory()->admin()->create();
        $this->caissier = User::factory()->caissier()->create(['agence_id' => $this->agence1->id]);
        $this->responsable1 = User::factory()->responsable()->create(['agence_id' => $this->agence1->id]);
        $this->responsable2 = User::factory()->responsable()->create(['agence_id' => $this->agence2->id]);

        $cat = Category::create(['nom' => 'Peinture']);
        $this->produit = Produit::create([
            'categorie_id' => $cat->id,
            'nom' => 'Pot Peinture 20L',
            'prix_detail' => 25000,
            'prix_gros' => 22000,
            'stock_minimum' => 2,
        ]);

        Stock::create(['produit_id' => $this->produit->id, 'agence_id' => $this->agence1->id, 'quantite' => 20]);
    }

    public function test_vente_credit_paiements_et_annulation_annule_dette(): void
    {
        $caissierToken = $this->caissier->createToken('api')->plainTextToken;
        $client = Client::create(['nom' => 'Koffi Mensah', 'type' => 'MACON']);

        // Crédit sans client -> 422
        $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'CREDIT',
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 2]],
        ])->assertStatus(422);

        // Crédit avec client -> 201 (total = 50 000)
        $venteRes = $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'CREDIT',
            'client_id' => $client->id,
            'date_echeance' => now()->addDays(15)->toDateString(),
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 2]],
        ])->assertStatus(201);

        $venteId = $venteRes->json('data.id');

        // Paiement supérieur au solde -> 422
        $this->withToken($caissierToken)->postJson("/api/v1/ventes/{$venteId}/paiements", [
            'montant' => 60000,
            'mode' => 'ESPECES',
        ])->assertStatus(422);

        // Paiement valide 20 000 -> reste dû 30 000
        $this->withToken($caissierToken)->postJson("/api/v1/ventes/{$venteId}/paiements", [
            'montant' => 20000,
            'mode' => 'ESPECES',
        ])->assertStatus(201);

        $this->withToken($caissierToken)->getJson("/api/v1/clients/{$client->id}/dettes")
            ->assertStatus(200)
            ->assertJsonPath('data.reste_du', 30000);

        // Annulation vente par admin -> dette annulée (R17)
        $this->app['auth']->forgetGuards();
        $adminToken = $this->admin->createToken('api')->plainTextToken;

        $this->withToken($adminToken)->postJson("/api/v1/ventes/{$venteId}/annuler", ['motif' => 'Annulation test'])
            ->assertStatus(200);

        $this->withToken($adminToken)->getJson("/api/v1/clients/{$client->id}/dettes")
            ->assertStatus(200)
            ->assertJsonPath('data.reste_du', 0);
    }

    public function test_workflow_remises_plafond_autre_agence_et_usage_unique(): void
    {
        $caissierToken = $this->caissier->createToken('api')->plainTextToken;

        // Demande de remise de 10% (> plafond responsable 8%)
        $r1 = $this->withToken($caissierToken)->postJson('/api/v1/remises', [
            'montant' => 2500,
            'pourcentage' => 10,
            'motif' => 'Client fidèle',
        ])->assertStatus(201);
        $r1Id = $r1->json('data.id');

        // Responsable d'une AUTRE agence -> 403
        $this->app['auth']->forgetGuards();
        $resp2Token = $this->responsable2->createToken('api')->plainTextToken;
        $this->withToken($resp2Token)->postJson("/api/v1/remises/{$r1Id}/approuver")
            ->assertStatus(403);

        // Responsable agence 1 essaie d'approuver 10% (> plafond 8%) -> 422
        $this->app['auth']->forgetGuards();
        $resp1Token = $this->responsable1->createToken('api')->plainTextToken;
        $this->withToken($resp1Token)->postJson("/api/v1/remises/{$r1Id}/approuver")
            ->assertStatus(422);

        // Admin (plafond 12%) approuve -> 200
        $this->app['auth']->forgetGuards();
        $adminToken = $this->admin->createToken('api')->plainTextToken;
        $this->withToken($adminToken)->postJson("/api/v1/remises/{$r1Id}/approuver")
            ->assertStatus(200)
            ->assertJsonPath('data.statut', 'APPROUVEE');

        // Caissier utilise la remise dans une vente -> total 25000 - 2500 = 22500
        $this->app['auth']->forgetGuards();
        $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'ESPECES',
            'remise_id' => $r1Id,
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 1]],
        ])->assertStatus(201)
            ->assertJsonPath('data.montant_total', 22500);

        // Réutiliser la même remise -> 409
        $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'ESPECES',
            'remise_id' => $r1Id,
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 1]],
        ])->assertStatus(409);
    }
}
