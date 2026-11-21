<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UtilisateurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function tokenPour(string $role): string
    {
        $email = strtolower($role) . '-' . uniqid() . '@test.com';

        User::create([
            'nom'       => $role,
            'email'     => $email,
            'password'  => 'password123',
            'role_id'   => Role::where('code', $role)->value('id'),
            'agence_id' => $role === Role::ADMIN ? null : Agence::first()->id,
            'actif'     => true,
        ]);

        return $this->postJson('/api/auth/login', [
            'email' => $email, 'password' => 'password123',
        ])->json('token');
    }

    public function test_caissier_ne_peut_pas_lister_les_utilisateurs(): void
    {
        $this->withToken($this->tokenPour(Role::CAISSIER))
            ->getJson('/api/utilisateurs')
            ->assertForbidden();
    }

    public function test_magasinier_ne_peut_pas_creer_un_utilisateur(): void
    {
        $this->withToken($this->tokenPour(Role::MAGASINIER))
            ->postJson('/api/utilisateurs', [])
            ->assertForbidden();
    }

    public function test_admin_cree_un_caissier_rattache_a_une_agence(): void
    {
        $response = $this->withToken($this->tokenPour(Role::ADMIN))
            ->postJson('/api/utilisateurs', [
                'nom'       => 'Koffi Caisse',
                'email'     => 'koffi@test.com',
                'password'  => 'motdepasse1',
                'role_id'   => Role::where('code', Role::CAISSIER)->value('id'),
                'agence_id' => Agence::first()->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.role.code', Role::CAISSIER)
            ->assertJsonMissing(['password']);

        $this->assertDatabaseHas('users', ['email' => 'koffi@test.com']);
    }

    public function test_caissier_sans_agence_est_refuse(): void
    {
        $this->withToken($this->tokenPour(Role::ADMIN))
            ->postJson('/api/utilisateurs', [
                'nom'      => 'Sans agence',
                'email'    => 'sans@test.com',
                'password' => 'motdepasse1',
                'role_id'  => Role::where('code', Role::CAISSIER)->value('id'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agence_id']);
    }

    public function test_admin_ne_peut_pas_se_desactiver_lui_meme(): void
    {
        $token = $this->tokenPour(Role::ADMIN);
        $moi   = User::where('email', 'like', 'admin-%')->first();

        $this->withToken($token)
            ->patchJson("/api/utilisateurs/{$moi->id}/activation", ['actif' => false])
            ->assertUnprocessable();
    }

    public function test_desactivation_revoque_les_sessions_de_l_utilisateur(): void
    {
        $tokenAdmin = $this->tokenPour(Role::ADMIN);

        $caissier = User::create([
            'nom'       => 'Caissier test',
            'email'     => 'caissier-off@test.com',
            'password'  => 'password123',
            'role_id'   => Role::where('code', Role::CAISSIER)->value('id'),
            'agence_id' => Agence::first()->id,
            'actif'     => true,
        ]);

        $tokenCaissier = $this->postJson('/api/auth/login', [
            'email' => 'caissier-off@test.com', 'password' => 'password123',
        ])->json('token');

        $this->withToken($tokenAdmin)
            ->patchJson("/api/utilisateurs/{$caissier->id}/activation", ['actif' => false])
            ->assertOk()
            ->assertJsonPath('data.actif', false);

        app('auth')->forgetGuards();
        $this->withToken($tokenCaissier)->getJson('/api/auth/me')->assertUnauthorized();
    }
}