<?php

namespace Database\Seeders;

use App\Models\Agence;
use Illuminate\Database\Seeder;

class AgenceSeeder extends Seeder
{
    public function run(): void
    {
        Agence::updateOrCreate(
            ['nom' => 'Agence principale'],
            ['adresse' => 'Cotonou', 'actif' => true]
        );
    }
}