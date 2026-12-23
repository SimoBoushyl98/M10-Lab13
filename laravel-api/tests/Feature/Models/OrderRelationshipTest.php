<?php

namespace Tests\Feature\Models;

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Relations Client / Order / OrderItem / Product (LAB 9 – étape 20).
 *
 * Placé dans tests/Feature et non tests/Unit comme dans l'énoncé : les factories
 * ont besoin de l'application Laravel et d'une base de données.
 */
class OrderRelationshipTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Test de l'énoncé : commande avec 3 lignes, son client et un total cohérent.
     *
     * L'énoncé compare une somme de flottants au total décimal, ce qui échoue au hasard
     * (ex. 67432.01000000001 ≠ "67432.01") : la somme attendue est calculée en centimes entiers.
     */
    public function test_order_has_items_and_client(): void
    {
        $order = Order::factory()
            ->has(OrderItem::factory()->count(3), 'items')
            ->create();

        $expectedCents = $order->items->sum(
            fn (OrderItem $item): int => $item->quantity * (int) round((float) $item->unit_price * 100),
        );

        $this->assertInstanceOf(Client::class, $order->client);
        $this->assertCount(3, $order->items);
        $this->assertSame(number_format($expectedCents / 100, 2, '.', ''), $order->fresh()->total_amount);
    }

    public function test_order_products_are_reachable_through_the_pivot_table(): void
    {
        $product = Product::factory()->create();
        $order = Order::factory()
            ->has(OrderItem::factory()->for($product)->state(['quantity' => 4, 'unit_price' => 12.5]), 'items')
            ->create();

        $orderedProduct = $order->products->sole();

        $this->assertTrue($orderedProduct->is($product));
        $this->assertSame(4, (int) $orderedProduct->pivot->quantity);
        $this->assertEquals(12.5, $orderedProduct->pivot->unit_price);
        $this->assertTrue($product->orders->sole()->is($order));
    }

    public function test_client_latest_order_is_the_most_recent_one(): void
    {
        $client = Client::factory()->create();
        Order::factory()->for($client)->create();
        $latest = Order::factory()->for($client)->create();

        $this->assertTrue($client->latestOrder->is($latest));
        $this->assertCount(2, $client->orders);
    }

    /**
     * Contrainte restrictOnDelete : la base refuse de supprimer un produit déjà commandé.
     */
    public function test_database_refuses_to_delete_an_ordered_product(): void
    {
        $item = OrderItem::factory()->create();

        $this->expectException(QueryException::class);

        $item->product->delete();
    }
}
