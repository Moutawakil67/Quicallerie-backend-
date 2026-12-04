<?php

namespace Tests\Feature;

use App\Models\Role;
use Tests\TestCase;

class RoleTest extends TestCase
{
    public function test_roles_exist(): void
    {
        $this->assertDatabaseHas('roles', ['code' => 'ADMIN']);
        $this->assertDatabaseHas('roles', ['code' => 'RESPONSABLE']);
        $this->assertDatabaseHas('roles', ['code' => 'CAISSIER']);
        $this->assertDatabaseHas('roles', ['code' => 'MAGASINIER']);
    }

    public function test_role_codes_are_valid(): void
    {
        $codes = Role::pluck('code')->toArray();

        $this->assertContains(Role::ADMIN, $codes);
        $this->assertContains(Role::RESPONSABLE, $codes);
        $this->assertContains(Role::CAISSIER, $codes);
        $this->assertContains(Role::MAGASINIER, $codes);
    }

    public function test_database_seeder_complet_sans_erreur(): void
    {
        $this->seed();

        $this->assertDatabaseHas('agences', ['nom' => 'Cotonou']);
        $this->assertDatabaseHas('categories', ['nom' => 'Ciment']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'caissier@example.com']);
    }
}