<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder principal lancé par `php artisan db:seed` ou `migrate --seed`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Ordre imposé par les clés étrangères : rôles → catalogue → clients → comptes (reliés aux clients) → commandes.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            ClientSeeder::class,
            UserSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
