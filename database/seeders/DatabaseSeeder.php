<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            RolePermissionSeeder::class,
            AgenceSeeder::class,
            CategorieSeeder::class,
            AdminSeeder::class,
            ParametresSeeder::class,
        ]);
    }
}
