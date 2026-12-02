<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nom' => 'Vis et boulons', 'description' => 'Visserie, boulonnerie et fixations'],
            ['nom' => 'Peinture', 'description' => 'Peintures, vernis et enduits'],
            ['nom' => 'Plomberie', 'description' => 'Tuyauterie, raccords et robinetterie'],
            ['nom' => 'Électricité', 'description' => 'Câbles, disjoncteurs et appareillages'],
            ['nom' => 'Outillage', 'description' => 'Outils à main et électroportatifs'],
            ['nom' => 'Ciment', 'description' => 'Ciments, mortiers et colles'],
            ['nom' => 'Fer', 'description' => 'Fers à béton, tôles et profilés'],
        ];

        foreach ($categories as $categorie) {
            Category::updateOrCreate(['nom' => $categorie['nom']], $categorie);
        }
    }
}
