<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Génère des lignes de commande factices pour les tests.
 *
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Ligne de 1 à 5 unités au prix actuel du produit.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'quantity' => fake()->numberBetween(1, 5),
            // product_id est déjà résolu en id quand cette closure est évaluée
            'unit_price' => fn (array $attributes) => Product::query()->find($attributes['product_id'])->price,
        ];
    }
}
