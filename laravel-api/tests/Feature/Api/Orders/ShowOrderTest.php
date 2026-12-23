<?php

namespace Tests\Feature\Api\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/orders/{order} : détail d'une commande.
 */
class ShowOrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * LAB 10 : ces routes exigent un token ; les scénarios du LAB 9 sont rejoués en administrateur.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsAdmin();
    }

    public function test_returns_order_with_client_lines_and_subtotals(): void
    {
        $product = Product::factory()->create(['name' => 'Clavier K380', 'price' => 450]);
        $order = Order::factory()
            ->has(OrderItem::factory()->for($product)->state(['quantity' => 3, 'unit_price' => 450]), 'items')
            ->create();

        $this->getJson('/api/orders/'.$order->id)
            ->assertOk()
            ->assertJsonPath('data.client.id', $order->client_id)
            ->assertJsonPath('data.total_amount', '1350.00')
            ->assertJsonPath('data.items.0.product_name', 'Clavier K380')
            ->assertJsonPath('data.items.0.quantity', 3)
            ->assertJsonPath('data.items.0.subtotal', '1350.00');
    }

    public function test_returns_404_for_missing_order(): void
    {
        $this->getJson('/api/orders/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }
}
