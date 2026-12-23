<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Insère les catégories de démonstration utilisées par ProductSeeder.
 */
class CategorySeeder extends Seeder
{
    /**
     * Nom => description, dans l'ordre d'insertion (Informatique reçoit l'id 1 sur une base vide).
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'Informatique' => 'Ordinateurs portables, tablettes et écrans',
        'Téléphonie' => 'Smartphones et forfaits associés',
        'Audio' => 'Casques, écouteurs et enceintes',
        'Accessoires' => 'Souris, claviers, chargeurs et stockage',
    ];

    /**
     * updateOrCreate rend le seeder ré-exécutable sans créer de doublons.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $name => $description) {
            Category::updateOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
