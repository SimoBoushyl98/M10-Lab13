<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Génère des commandes factices pour les tests.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Commande en attente, rattachée à un nouveau client, sans ligne.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'total_amount' => 0,
            'status' => OrderStatus::Pending,
        ];
    }

    /**
     * Recalcule le total après la création des lignes ajoutées avec ->has(OrderItem::factory()).
     *
     * Les lignes « enfants » sont créées avant les callbacks afterCreating ;
     * une commande sans ligne garde le total qui lui a été donné.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Order $order): void {
            if ($order->items()->exists()) {
                $order->recalculateTotal();
            }
        });
    }

    /**
     * Commande dans un statut donné (paid, shipped, cancelled…).
     */
    public function status(OrderStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
