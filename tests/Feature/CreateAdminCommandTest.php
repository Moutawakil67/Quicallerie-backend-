<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Seed roles manuellement
        Role::updateOrCreate(['code' => Role::ADMIN], ['libelle' => 'Administrateur', 'description' => 'Accès à toutes les agences']);
        Role::updateOrCreate(['code' => Role::RESPONSABLE], ['libelle' => 'Responsable', 'description' => 'Gère son agence']);
        Role::updateOrCreate(['code' => Role::CAISSIER], ['libelle' => 'Caissier', 'description' => 'Ventes et consultation']);
        Role::updateOrCreate(['code' => Role::MAGASINIER], ['libelle' => 'Magasinier', 'description' => 'Stock']);
    }

    public function test_cree_un_admin_quand_aucun_existe_pas(): void
    {
        $adminRoleId = Role::where('code', Role::ADMIN)->first()?->id;
        $this->assertDatabaseMissing('users', ['role_id' => $adminRoleId]);

        $this->artisan('app:create-admin', [
            '--nom' => 'Admin Test',
            '--email' => 'admin@test.test',
            '--mot-de-passe' => 'motdepassecorrect123',
        ])->assertSuccessful();

        // Vérifier qu'un admin a été créé avec le rôle ADMIN
        $this->assertDatabaseHas('users', [
            'role_id' => $adminRoleId,
            'actif' => true,
            'agence_id' => null,
        ]);
    }

    public function test_ne_cree_rien_si_admin_existe_deja(): void
    {
        $adminEmail = 'existing@test.test';
        $plainPassword = 'password123';
        User::create([
            'nom' => 'Admin Existant',
            'email' => $adminEmail,
            'password' => Hash::make($plainPassword),
            'role_id' => Role::where('code', Role::ADMIN)->first()?->id,
            'actif' => true,
        ]);

        $this->artisan('app:create-admin')
            ->expectsOutput('Un administrateur existe déjà : ' . $adminEmail)
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => $adminEmail]);
        $user = User::where('email', $adminEmail)->first();
        $this->assertTrue(Hash::check($plainPassword, $user->password));
    }

    public function test_echoue_si_mot_de_passe_moins_de_12_caracteres(): void
    {
        config(['admin.name' => 'Test Admin']);
        config(['admin.email' => 'test@test.test']);
        config(['admin.password' => 'short']);

        // Re-seme pour recréer le rôle ADMIN
        Role::updateOrCreate(['code' => Role::ADMIN], ['libelle' => 'Administrateur', 'description' => 'Accès à toutes les agences']);

        $this->artisan('app:create-admin')
            ->expectsOutput('Validation échouée :')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'test@test.test']);
    }

    public function test_echoue_si_role_admin_nexiste_pas(): void
    {
        Role::where('code', Role::ADMIN)->delete();

        $this->artisan('app:create-admin')
            ->expectsOutput('Le rôle ADMIN n\'existe pas. Exécutez d\'abord le seeder des rôles.')
            ->assertFailed();
    }

    public function test_mot_de_passe_est_hache(): void
    {
        config(['admin.name' => 'Test Admin']);
        config(['admin.email' => 'admin@test.test']);
        config(['admin.password' => 'motdepassecorrect123']);

        // Re-seme pour recréer le rôle ADMIN
        Role::updateOrCreate(['code' => Role::ADMIN], ['libelle' => 'Administrateur', 'description' => 'Accès à toutes les agences']);

        $this->artisan('app:create-admin')->assertSuccessful();

        $user = User::where('email', 'admin@test.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('motdepassecorrect123', $user->password));
        $this->assertNotEquals('motdepassecorrect123', $user->password);
    }
}