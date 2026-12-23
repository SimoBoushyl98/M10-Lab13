<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Génère des produits factices pour les tests.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Par défaut, chaque produit est rattaché à une nouvelle catégorie.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 10, 20000),
            'quantity' => fake()->numberBetween(0, 200),
            'category_id' => Category::factory(),
        ];
    }

    /**
     * Produit sans catégorie (category_id = null).
     */
    public function withoutCategory(): static
    {
        return $this->state(fn (array $attributes) => [
            'category_id' => null,
        ]);
    }
}
