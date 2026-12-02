<?php

namespace Database\Factories;

use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'nom' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role_id' => Role::where('code', Role::ADMIN)->first()?->id ?? 1,
            'actif' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('code', Role::ADMIN)->first()?->id ?? 1,
            'agence_id' => null,
        ]);
    }

    public function responsable(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('code', Role::RESPONSABLE)->first()?->id ?? 2,
            'agence_id' => Agence::first()?->id ?? Agence::factory(),
        ]);
    }

    public function magasinier(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('code', Role::MAGASINIER)->first()?->id ?? 4,
            'agence_id' => Agence::first()?->id ?? Agence::factory(),
        ]);
    }

    public function caissier(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('code', Role::CAISSIER)->first()?->id ?? 3,
            'agence_id' => Agence::first()?->id ?? Agence::factory(),
        ]);
    }

    public function inactif(): static
    {
        return $this->state(fn () => ['actif' => false]);
    }
}
