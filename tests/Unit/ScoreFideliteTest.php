<?php

namespace Tests\Unit;

use App\Models\Agence;
use App\Models\Client;
use App\Models\Paiement;
use App\Models\User;
use App\Models\Vente;
use App\Services\ScoreFideliteService;
use Tests\TestCase;

class ScoreFideliteTest extends TestCase
{
    public function test_calcul_score_fidelite_exact_et_client_sans_achat(): void
    {
        $agence = Agence::create(['nom' => 'Cotonou', 'actif' => true]);
        $user = User::factory()->caissier()->create(['agence_id' => $agence->id]);

        $c1 = Client::create(['nom' => 'Alpha', 'type' => 'ENTREPRENEUR']);
        $c2 = Client::create(['nom' => 'Beta', 'type' => 'MACON']);
        $c3 = Client::create(['nom' => 'Gamma', 'type' => 'PARTICULIER']);
        $sansAchat = Client::create(['nom' => 'Inactif', 'type' => 'PARTICULIER']);

        // c1 : 2 ventes comptant = 100 000 FCFA (A=100, B=100, C=50 => 40 + 30 + 15 = 85.0)
        foreach ([60000, 40000] as $i => $m) {
            Vente::create([
                'numero' => "V-TEST-00{$i}",
                'agence_id' => $agence->id,
                'user_id' => $user->id,
                'client_id' => $c1->id,
                'date_vente' => now()->subDays(5),
                'montant_brut' => $m,
                'montant_remise' => 0,
                'montant_total' => $m,
                'mode_paiement' => 'ESPECES',
                'statut' => 'VALIDEE',
            ]);
        }

        // c2 : 1 vente crédit 50 000 soldée avant échéance (A=50, B=50, C=100 => 20 + 15 + 30 = 65.0)
        $v2 = Vente::create([
            'numero' => 'V-TEST-010',
            'agence_id' => $agence->id,
            'user_id' => $user->id,
            'client_id' => $c2->id,
            'date_vente' => now()->subDays(10),
            'date_echeance' => now()->addDays(10)->toDateString(),
            'montant_brut' => 50000,
            'montant_remise' => 0,
            'montant_total' => 50000,
            'mode_paiement' => 'CREDIT',
            'statut' => 'VALIDEE',
        ]);
        Paiement::create([
            'vente_id' => $v2->id,
            'user_id' => $user->id,
            'montant' => 50000,
            'mode' => 'ESPECES',
            'date_paiement' => now()->subDays(2),
        ]);

        // c3 : 1 vente crédit 25 000 non soldée (A=25, B=50, C=0 => 10 + 15 + 0 = 25.0)
        Vente::create([
            'numero' => 'V-TEST-020',
            'agence_id' => $agence->id,
            'user_id' => $user->id,
            'client_id' => $c3->id,
            'date_vente' => now()->subDays(3),
            'date_echeance' => now()->subDay()->toDateString(),
            'montant_brut' => 25000,
            'montant_remise' => 0,
            'montant_total' => 25000,
            'mode_paiement' => 'CREDIT',
            'statut' => 'VALIDEE',
        ]);

        $service = app(ScoreFideliteService::class);
        $classement = $service->classement($agence->id, 10);

        $this->assertCount(3, $classement);
        $this->assertEquals($c1->id, $classement[0]['client_id']);
        $this->assertEquals(85.0, $classement[0]['score']);
        $this->assertEquals($c2->id, $classement[1]['client_id']);
        $this->assertEquals(65.0, $classement[1]['score']);
        $this->assertEquals($c3->id, $classement[2]['client_id']);
        $this->assertEquals(25.0, $classement[2]['score']);
        $this->assertEquals(0.0, $service->scoreClient($sansAchat, $agence->id));
    }
}
