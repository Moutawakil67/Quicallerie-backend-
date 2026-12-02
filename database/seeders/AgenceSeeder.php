<?php

namespace Database\Seeders;

use App\Models\Agence;
use Illuminate\Database\Seeder;

class AgenceSeeder extends Seeder
{
    public function run(): void
    {
        $agences = [
            ['nom' => 'Cotonou', 'adresse' => 'Avenue Steinmetz, Cotonou', 'telephone' => '0197000001', 'actif' => true],
            ['nom' => 'Calavi', 'adresse' => 'Carrefour Arconville, Abomey-Calavi', 'telephone' => '0197000002', 'actif' => true],
            ['nom' => 'Parakou', 'adresse' => 'Quartier Banikanni, Parakou', 'telephone' => '0197000003', 'actif' => true],
        ];

        foreach ($agences as $agence) {
            Agence::updateOrCreate(['nom' => $agence['nom']], $agence);
        }
    }
}
