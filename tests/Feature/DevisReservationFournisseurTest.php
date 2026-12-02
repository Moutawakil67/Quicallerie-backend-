<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Category;
use App\Models\Client;
use App\Models\Fournisseur;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\User;
use Tests\TestCase;

class DevisReservationFournisseurTest extends TestCase
{
    private Agence $agence;
    private User $caissier;
    private User $magasinier;
    private User $responsable;
    private Produit $produit;
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agence = Agence::create(['nom' => 'Cotonou', 'actif' => true]);
        $this->caissier = User::factory()->caissier()->create(['agence_id' => $this->agence->id]);
        $this->magasinier = User::factory()->magasinier()->create(['agence_id' => $this->agence->id]);
        $this->responsable = User::factory()->responsable()->create(['agence_id' => $this->agence->id]);

        $cat = Category::create(['nom' => 'Outillage']);
        $this->produit = Produit::create([
            'categorie_id' => $cat->id,
            'nom' => 'Marteau Pro',
            'prix_detail' => 4000,
            'prix_gros' => 3500,
            'stock_minimum' => 3,
        ]);
        Stock::create(['produit_id' => $this->produit->id, 'agence_id' => $this->agence->id, 'quantite' => 10]);

        $this->client = Client::create(['nom' => 'Benoit', 'type' => 'PARTICULIER']);
    }

    public function test_devis_ne_modifie_pas_stock_et_conversion_baisse_stock(): void
    {
        $token = $this->caissier->createToken('api')->plainTextToken;

        $devisRes = $this->withToken($token)->postJson('/api/v1/devis', [
            'client_id' => $this->client->id,
            'date_validite' => now()->addDays(10)->toDateString(),
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 4]],
        ])->assertStatus(201);

        $devisId = $devisRes->json('data.id');
        $this->assertDatabaseHas('stocks', ['produit_id' => $this->produit->id, 'quantite' => 10]);

        $this->withToken($token)->postJson("/api/v1/devis/{$devisId}/valider")
            ->assertStatus(200)
            ->assertJsonPath('data.statut', 'VALIDE');

        $this->assertDatabaseHas('stocks', ['produit_id' => $this->produit->id, 'quantite' => 10]);

        // Conversion en vente -> stock passe à 6, devis passe à CONVERTI
        $this->withToken($token)->postJson("/api/v1/devis/{$devisId}/convertir", [
            'mode_paiement' => 'ESPECES',
        ])->assertStatus(201);

        $this->assertDatabaseHas('stocks', ['produit_id' => $this->produit->id, 'quantite' => 6]);
        $this->assertDatabaseHas('devis', ['id' => $devisId, 'statut' => 'CONVERTI']);

        // Modification d'un devis converti refusée -> 409
        $this->withToken($token)->putJson("/api/v1/devis/{$devisId}", [
            'date_validite' => now()->addDays(20)->toDateString(),
        ])->assertStatus(409);
    }

    public function test_reservation_bloque_et_expire_apres_7_jours(): void
    {
        $token = $this->caissier->createToken('api')->plainTextToken;

        $res = $this->withToken($token)->postJson('/api/v1/reservations', [
            'client_id' => $this->client->id,
            'lignes' => [['produit_id' => $this->produit->id, 'quantite' => 5]],
        ])->assertStatus(201);

        $this->assertDatabaseHas('stocks', [
            'produit_id' => $this->produit->id,
            'quantite' => 10,
            'quantite_reservee' => 5,
        ]);

        // Après 8 jours -> tâche planifiée libère la réservation
        $this->travel(8)->days();
        $this->artisan('reservations:expirer')->assertExitCode(0);

        $this->assertDatabaseHas('reservations', ['id' => $res->json('data.id'), 'statut' => 'EXPIREE']);
        $this->assertDatabaseHas('stocks', [
            'produit_id' => $this->produit->id,
            'quantite' => 10,
            'quantite_reservee' => 0,
        ]);
    }

    public function test_commande_fournisseur_receptions_pertes_et_retours(): void
    {
        $fournisseur = Fournisseur::create(['nom' => 'Quincaillerie Grossiste', 'contact' => '97000000']);
        $magToken = $this->magasinier->createToken('api')->plainTextToken;

        $cmdRes = $this->withToken($magToken)->postJson('/api/v1/commandes', [
            'fournisseur_id' => $fournisseur->id,
            'lignes' => [
                ['produit_id' => $this->produit->id, 'quantite_commandee' => 10, 'prix_unitaire' => 3000],
            ],
        ])->assertStatus(201);

        $cmdId = $cmdRes->json('data.id');
        $ligneId = $cmdRes->json('data.lignes.0.id');

        // Réception partielle de 4 -> stock 14, statut PARTIELLEMENT_LIVREE
        $this->withToken($magToken)->postJson("/api/v1/commandes/{$cmdId}/receptions", [
            'lignes' => [['ligne_commande_id' => $ligneId, 'quantite_recue' => 4]],
        ])->assertStatus(200)->assertJsonPath('data.statut', 'PARTIELLEMENT_LIVREE');

        $this->assertDatabaseHas('stocks', ['produit_id' => $this->produit->id, 'quantite' => 14]);

        // Réception supérieure au reste (7 > 6) -> 422
        $this->withToken($magToken)->postJson("/api/v1/commandes/{$cmdId}/receptions", [
            'lignes' => [['ligne_commande_id' => $ligneId, 'quantite_recue' => 7]],
        ])->assertStatus(422);

        // Réception complète des 6 restants -> TOTALEMENT_LIVREE, stock 20
        $this->withToken($magToken)->postJson("/api/v1/commandes/{$cmdId}/receptions", [
            'lignes' => [['ligne_commande_id' => $ligneId, 'quantite_recue' => 6]],
        ])->assertStatus(200)->assertJsonPath('data.statut', 'TOTALEMENT_LIVREE');

        $this->assertDatabaseHas('stocks', ['produit_id' => $this->produit->id, 'quantite' => 20]);

        // Perte de 2 -> stock 18
        $this->withToken($magToken)->postJson('/api/v1/pertes', [
            'produit_id' => $this->produit->id,
            'quantite' => 2,
            'categorie_motif' => 'CASSE',
            'motif' => 'Manche cassé',
        ])->assertStatus(201);

        // Retour client (+1 -> 19) et retour fournisseur (-3 -> 16)
        $this->withToken($magToken)->postJson('/api/v1/retours', [
            'type' => 'CLIENT',
            'produit_id' => $this->produit->id,
            'quantite' => 1,
            'motif' => 'Échange taille',
            'decision' => 'ECHANGE',
        ])->assertStatus(201);

        $this->withToken($magToken)->postJson('/api/v1/retours', [
            'type' => 'FOURNISSEUR',
            'produit_id' => $this->produit->id,
            'fournisseur_id' => $fournisseur->id,
            'quantite' => 3,
            'motif' => 'Lot défectueux',
        ])->assertStatus(201);

        $this->assertDatabaseHas('stocks', ['produit_id' => $this->produit->id, 'quantite' => 16]);
    }
}
