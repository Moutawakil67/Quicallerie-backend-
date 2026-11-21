<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@quincaillerie.local')],
            [
                'nom'      => 'Administrateur',
                'password' => env('ADMIN_PASSWORD', 'password'),
                'role_id'  => Role::where('code', Role::ADMIN)->value('id'),
                'agence_id'=> null,
                'actif'    => true,
            ]
        );
    }
}