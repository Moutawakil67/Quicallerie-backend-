<?php

namespace Database\Seeders;

use App\Models\Parametre;
use Illuminate\Database\Seeder;

class ParametresSeeder extends Seeder
{
    public function run(): void
    {
        $parametres = [
            ['cle' => 'remise.plafond.CAISSIER',    'valeur' => '3'],
            ['cle' => 'remise.plafond.RESPONSABLE', 'valeur' => '8'],
            ['cle' => 'remise.plafond.ADMIN',       'valeur' => '12'],
            ['cle' => 'reservation.duree_jours',    'valeur' => '7'],
            ['cle' => 'tva.taux',                  'valeur' => '18'],
        ];

        foreach ($parametres as $parametre) {
            Parametre::updateOrCreate(['cle' => $parametre['cle']], ['valeur' => $parametre['valeur']]);
        }
    }
}