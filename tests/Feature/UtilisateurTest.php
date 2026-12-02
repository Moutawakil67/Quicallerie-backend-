<?php

namespace Tests\Feature;

use App\Mail\CompteCreeMail;
use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UtilisateurTest extends TestCase
{
    protected User $admin;
    protected User $caissier;
    protected User $magasinier;
    protected User $responsable;
    protected Agence $agence;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agence = Agence::create(['nom' => 'Cotonou', 'adresse' => 'Test', 'actif' => true]);
        $this->admin = User::factory()->admin()->create(['email' => 'testadmin@example.com']);
        $this->caissier = User::factory()->caissier()->create(['agence_id' => $this->agence->id]);
        $this->magasinier = User::factory()->magasinier()->create(['agence_id' => $this->agence->id]);
        $this->responsable = User::factory()->responsable()->create(['agence_id' => $this->agence->id]);
    }

    public function test_caissier_ne_peut_pas_lister_les_utilisateurs(): void
    {
        $token = $this->caissier->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/utilisateurs');

        $response->assertStatus(403);
    }

    public function test_magasinier_ne_peut_pas_creer_un_utilisateur(): void
    {
        $token = $this->magasinier->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/utilisateurs', [
            'nom' => 'Nouveau',
            'email' => 'nouveau@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::where('code', Role::CAISSIER)->first()->id,
            'agence_id' => $this->agence->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_cree_un_caissier_rattache_a_une_agence(): void
    {
        Mail::fake();
        $token = $this->admin->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/utilisateurs', [
            'nom' => 'Nouveau Caissier',
            'email' => 'caissier@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::where('code', Role::CAISSIER)->first()->id,
            'agence_id' => $this->agence->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.nom', 'Nouveau Caissier')
            ->assertJsonPath('data.email', 'caissier@example.com')
            ->assertJsonPath('data.role.code', Role::CAISSIER);

        Mail::assertSent(CompteCreeMail::class, fn (CompteCreeMail $mail) => $mail->hasTo('caissier@example.com'));

        $this->assertDatabaseHas('journal_actions', [
            'action' => 'utilisateur.creer',
            'entite' => 'users',
        ]);
    }

    public function test_caissier_sans_agence_est_refuse(): void
    {
        $token = $this->admin->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/utilisateurs', [
            'nom' => 'Caissier Sans Agence',
            'email' => 'sansagence@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::where('code', Role::CAISSIER)->first()->id,
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_ne_peut_pas_se_desactiver_lui_meme(): void
    {
        $token = $this->admin->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/utilisateurs/{$this->admin->id}/activation",
            ['actif' => false]
        );

        $response->assertStatus(403);
    }

    public function test_desactivation_revoke_les_sessions(): void
    {
        $caissierToken = $this->caissier->createToken('api')->plainTextToken;
        $response1 = $this->withToken($caissierToken)->getJson('/api/auth/me');
        $response1->assertStatus(200);

        // Réinitialise le cache des guards Sanctum entre deux tokens dans le même test
        $this->app['auth']->forgetGuards();

        $adminToken = $this->admin->createToken('api')->plainTextToken;
        $response2 = $this->withToken($adminToken)->patchJson(
            "/api/utilisateurs/{$this->caissier->id}/activation",
            ['actif' => false]
        );

        $response2->assertStatus(200)
            ->assertJsonPath('data.actif', false);

        $this->assertDatabaseHas('journal_actions', [
            'action' => 'utilisateur.desactiver',
            'entite' => 'users',
            'entite_id' => $this->caissier->id,
        ]);

        $this->app['auth']->forgetGuards();

        // Le token du caissier a été révoqué (401)
        $response3 = $this->withToken($caissierToken)->getJson('/api/auth/me');
        $response3->assertStatus(401);
    }
}
