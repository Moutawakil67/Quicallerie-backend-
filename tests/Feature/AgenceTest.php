<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\User;
use Tests\TestCase;

class AgenceTest extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
    }

    public function test_admin_peut_lister_les_agences(): void
    {
        Agence::create(['nom' => 'Cotonou', 'actif' => true]);

        $token = $this->admin->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/agences');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_peut_creer_une_agence(): void
    {
        $token = $this->admin->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/agences', [
            'nom' => 'Nouvelle Agence',
            'adresse' => 'Adresse test',
            'telephone' => '01 23 45 67 89',
            'actif' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.nom', 'Nouvelle Agence');

        $this->assertDatabaseHas('agences', ['nom' => 'Nouvelle Agence']);
    }

    public function test_admin_peut_modifier_une_agence(): void
    {
        $agence = Agence::create(['nom' => 'Ancien Nom', 'actif' => true]);

        $token = $this->admin->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->putJson("/api/agences/{$agence->id}", [
            'nom' => 'Nouveau Nom',
            'adresse' => 'Nouvelle adresse',
            'telephone' => '98 76 54 32 10',
            'actif' => true,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.nom', 'Nouveau Nom');
    }
}