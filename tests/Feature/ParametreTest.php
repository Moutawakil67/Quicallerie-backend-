<?php

namespace Tests\Feature;

use App\Models\Parametre;
use App\Models\User;
use Tests\TestCase;

class ParametreTest extends TestCase
{
    public function test_parametres_seeded(): void
    {
        $this->assertDatabaseHas('parametres', ['cle' => 'remise.plafond.CAISSIER']);
        $this->assertDatabaseHas('parametres', ['cle' => 'remise.plafond.RESPONSABLE']);
        $this->assertDatabaseHas('parametres', ['cle' => 'remise.plafond.ADMIN']);
        $this->assertDatabaseHas('parametres', ['cle' => 'reservation.duree_jours']);
        $this->assertDatabaseHas('parametres', ['cle' => 'tva.taux']);
    }

    public function test_get_parametre(): void
    {
        $result = Parametre::get('remise.plafond.CAISSIER', '5');
        $this->assertEquals('3', $result);
    }

    public function test_get_float_parametre(): void
    {
        $result = Parametre::getFloat('tva.taux');
        $this->assertEquals(18.0, $result);
    }

    public function test_admin_modifie_parametre_avec_journal(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('api')->plainTextToken;

        $this->withToken($token)->putJson('/api/v1/parametres/reservation.duree_jours', ['valeur' => '10'])
            ->assertStatus(200)
            ->assertJsonPath('data.valeur', '10');

        $this->assertDatabaseHas('journal_actions', ['action' => 'parametre.modifier']);
    }
}