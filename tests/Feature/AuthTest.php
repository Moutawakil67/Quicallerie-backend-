<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function creerUtilisateur(string $role, array $attrs = []): User
    {
        return User::create(array_merge([
            'nom'       => 'Test',
            'email'     => uniqid() . '@test.com',
            'password'  => 'password123',
            'role_id'   => Role::where('code', $role)->value('id'),
            'agence_id' => Agence::first()->id,
            'actif'     => true,
        ], $attrs));
    }

    public function test_connexion_reussie_renvoie_token_et_permissions(): void
    {
        $user = $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'caisse@test.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user', 'permissions'])
            ->assertJsonMissing(['password']);

        $this->assertContains('ventes.creer', $response->json('permissions'));
        $this->assertNotContains('utilisateurs.gerer', $response->json('permissions'));
        $this->assertNotNull($user->fresh()->derniere_connexion);
    }

    public function test_mauvais_mot_de_passe_renvoie_422(): void
    {
        $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $this->postJson('/api/auth/login', [
            'email'    => 'caisse@test.com',
            'password' => 'mauvais',
        ])->assertStatus(422);
    }

    public function test_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        $this->creerUtilisateur(Role::CAISSIER, [
            'email' => 'inactif@test.com',
            'actif' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'inactif@test.com',
            'password' => 'password123',
        ])->assertStatus(403);
    }

    public function test_logout_revoque_le_token(): void
    {
        $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'caisse@test.com', 'password' => 'password123',
        ])->json('token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_desactivation_bloque_un_token_existant(): void
    {
        $user = $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'caisse@test.com', 'password' => 'password123',
        ])->json('token');

        $user->update(['actif' => false]);

        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertForbidden();
    }
}