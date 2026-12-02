<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Category;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase3WorkflowTest extends TestCase
{
    private Agence $agence1;
    private Agence $agence2;
    private User $admin;
    private User $magasinier1;
    private User $responsable1;
    private User $responsable2;
    private User $caissier1;
    private Produit $produit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agence1 = Agence::create(['nom' => 'Cotonou', 'actif' => true]);
        $this->agence2 = Agence::create(['nom' => 'Parakou', 'actif' => true]);
        $this->admin = User::factory()->admin()->create();
        $this->magasinier1 = User::factory()->magasinier()->create(['agence_id' => $this->agence1->id]);
        $this->responsable1 = User::factory()->responsable()->create(['agence_id' => $this->agence1->id]);
        $this->responsable2 = User::factory()->responsable()->create(['agence_id' => $this->agence2->id]);
        $this->caissier1 = User::factory()->caissier()->create(['agence_id' => $this->agence1->id]);

        $cat = Category::create(['nom' => 'Fer']);
        $this->produit = Produit::create([
            'categorie_id' => $cat->id,
            'nom' => 'Tôle Bac',
            'prix_detail' => 6000,
            'prix_gros' => 5500,
            'stock_minimum' => 5,
        ]);
        Stock::create(['produit_id' => $this->produit->id, 'agence_id' => $this->agence1->id, 'quantite' => 30]);
        Stock::create(['produit_id' => $this->produit->id, 'agence_id' => $this->agence2->id, 'quantite' => 5]);
    }

    public function test_transfert_inter_agences_validation_et_concurrence(): void
    {
        $magToken = $this->magasinier1->createToken('api')->plainTextToken;

        $tr = $this->withToken($magToken)->postJson('/api/v1/transferts', [
            'produit_id' => $this->produit->id,
            'agence_destination_id' => $this->agence2->id,
            'quantite' => 10,
        ])->assertStatus(201);

        $trId = $tr->json('data.id');

        // Création ne modifie aucun stock (R14)
        $this->assertDatabaseHas('stocks', ['agence_id' => $this->agence1->id, 'quantite' => 30]);
        $this->assertDatabaseHas('stocks', ['agence_id' => $this->agence2->id, 'quantite' => 5]);

        // Validation par responsable d'une autre agence (agence1 != destination) -> 403
        $this->app['auth']->forgetGuards();
        $resp1Token = $this->responsable1->createToken('api')->plainTextToken;
        $this->withToken($resp1Token)->postJson("/api/v1/transferts/{$trId}/valider")
            ->assertStatus(403);

        // Validation par responsable destinataire (agence2) -> OK
        $this->app['auth']->forgetGuards();
        $resp2Token = $this->responsable2->createToken('api')->plainTextToken;
        $this->withToken($resp2Token)->postJson("/api/v1/transferts/{$trId}/valider")
            ->assertStatus(200)
            ->assertJsonPath('data.statut', 'VALIDE');

        $this->assertDatabaseHas('stocks', ['agence_id' => $this->agence1->id, 'quantite' => 20]);
        $this->assertDatabaseHas('stocks', ['agence_id' => $this->agence2->id, 'quantite' => 15]);
        $this->assertDatabaseCount('mouvements_stock', 2);

        // Re-validation -> 409
        $this->withToken($resp2Token)->postJson("/api/v1/transferts/{$trId}/valider")
            ->assertStatus(409);
    }

    public function test_cloture_caisse_unicite_et_pdf(): void
    {
        $caissierToken = $this->caissier1->createToken('api')->plainTextToken;

        // Vente espèces 12 000 + Mobile Money 6 000 + dépense 3 000 => bénéfice net 15 000
        $venteRes = $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'ESPECES',
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 2]],
        ])->assertStatus(201);

        $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'MOBILE_MONEY',
            'reference_mobile_money' => 'MOMO-123',
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 1]],
        ])->assertStatus(201);

        $this->withToken($caissierToken)->postJson('/api/v1/depenses', [
            'montant' => 3000,
            'libelle' => 'Carburant groupe',
        ])->assertStatus(201);

        $cloture = $this->withToken($caissierToken)->postJson('/api/v1/clotures', [])
            ->assertStatus(201)
            ->assertJsonPath('data.total_especes', 12000)
            ->assertJsonPath('data.total_mobile_money', 6000)
            ->assertJsonPath('data.total_credit', 0)
            ->assertJsonPath('data.total_depenses', 3000)
            ->assertJsonPath('data.benefice_net', 15000);

        $clotureId = $cloture->json('data.id');

        // Seconde clôture même jour -> 409 (R15)
        $this->withToken($caissierToken)->postJson('/api/v1/clotures', [])
            ->assertStatus(409);

        // PDF clôture et reçu vente
        $pdfCloture = $this->withToken($caissierToken)->get("/api/v1/clotures/{$clotureId}/pdf");
        $pdfCloture->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfCloture->getContent());

        $pdfRecu = $this->withToken($caissierToken)->get('/api/v1/documents/recu/' . $venteRes->json('data.id'));
        $pdfRecu->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString($venteRes->json('data.numero'), $pdfRecu->getContent());
    }

    public function test_livraisons_unicite_et_transitions_et_sync_hors_ligne(): void
    {
        $caissierToken = $this->caissier1->createToken('api')->plainTextToken;

        $venteRes = $this->withToken($caissierToken)->postJson('/api/v1/ventes', [
            'mode_paiement' => 'ESPECES',
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 1]],
        ])->assertStatus(201);
        $venteId = $venteRes->json('data.id');

        $blRes = $this->withToken($caissierToken)->postJson('/api/v1/bons-livraison', [
            'vente_id' => $venteId,
            'adresse_livraison' => 'Quartier Akpakpa',
            'chauffeur' => 'Jean',
            'immatriculation' => 'BJ-1234',
        ])->assertStatus(201);
        $blId = $blRes->json('data.id');

        // Deuxième bon pour même vente -> 409 (R19)
        $this->withToken($caissierToken)->postJson('/api/v1/bons-livraison', [
            'vente_id' => $venteId,
            'adresse_livraison' => 'Autre',
        ])->assertStatus(409);

        // Saut PREPARE -> LIVRE -> 409
        $this->withToken($caissierToken)->patchJson("/api/v1/bons-livraison/{$blId}/statut", ['statut' => 'LIVRE'])
            ->assertStatus(409);

        $this->withToken($caissierToken)->patchJson("/api/v1/bons-livraison/{$blId}/statut", ['statut' => 'EN_ROUTE'])
            ->assertStatus(200);
        $this->withToken($caissierToken)->patchJson("/api/v1/bons-livraison/{$blId}/statut", ['statut' => 'LIVRE'])
            ->assertStatus(200);

        // Sync hors ligne : 1 vente valide + 1 vente stock insuffisant + rejeu idempotent
        $uuidOk = (string) Str::uuid();
        $uuidKo = (string) Str::uuid();

        $sync1 = $this->withToken($caissierToken)->postJson('/api/v1/sync', [
            'operations' => [
                [
                    'uuid' => $uuidOk,
                    'type' => 'vente',
                    'payload' => [
                        'mode_paiement' => 'ESPECES',
                        'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 2]],
                    ],
                ],
                [
                    'uuid' => $uuidKo,
                    'type' => 'vente',
                    'payload' => [
                        'mode_paiement' => 'ESPECES',
                        'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 999]],
                    ],
                ],
            ],
        ])->assertStatus(200);

        $this->assertEquals('succes', $sync1->json('data.0.statut'));
        $this->assertEquals('erreur', $sync1->json('data.1.statut'));
        $this->assertEquals('STOCK_INSUFFISANT', $sync1->json('data.1.code'));

        // Rejeu du lot -> pas de doublon
        $sync2 = $this->withToken($caissierToken)->postJson('/api/v1/sync', [
            'operations' => [
                [
                    'uuid' => $uuidOk,
                    'type' => 'vente',
                    'payload' => [
                        'mode_paiement' => 'ESPECES',
                        'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 2]],
                    ],
                ],
            ],
        ])->assertStatus(200);

        $this->assertEquals('deja_existant', $sync2->json('data.0.statut'));
    }
}
