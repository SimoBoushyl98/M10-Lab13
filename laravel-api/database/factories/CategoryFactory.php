<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Génère des catégories factices pour les tests.
 *
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Catégorie au nom unique, avec une courte description (colonne ajoutée au LAB 9).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'description' => fake()->sentence(),
        ];
    }
}
