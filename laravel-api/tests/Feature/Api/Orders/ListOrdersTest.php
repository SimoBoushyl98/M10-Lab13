<?php

namespace Tests\Feature\Api\Orders;

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * GET /api/orders : liste paginée, filtres et chargement eager (LAB 9 – étape 16).
 */
class ListOrdersTest extends TestCase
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

    public function test_returns_latest_orders_first_with_client_and_items(): void
    {
        $older = Order::factory()->has(OrderItem::factory()->count(2), 'items')->create();
        $newer = Order::factory()->has(OrderItem::factory(), 'items')->create();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.items_count', 2)
            ->assertJsonPath('data.1.client.id', $older->client_id)
            ->assertJsonStructure(['data' => [['items' => [['product_name', 'quantity', 'unit_price', 'subtotal']]]], 'links', 'meta']);
    }

    public function test_filters_orders_by_status(): void
    {
        Order::factory()->status(OrderStatus::Paid)->create();
        $pending = Order::factory()->create();

        $this->getJson('/api/orders?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);
    }

    public function test_filters_orders_by_client(): void
    {
        $client = Client::factory()->create();
        $own = Order::factory()->for($client)->create();
        Order::factory()->create();

        $this->getJson('/api/orders?client_id='.$client->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_rejects_unknown_status_filter_with_422(): void
    {
        $this->getJson('/api/orders?status=lost')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'The selected status is invalid.']);
    }

    /**
     * Régression N+1 : 10 commandes coûtent autant de requêtes qu'une seule.
     */
    public function test_query_count_does_not_grow_with_number_of_orders(): void
    {
        Order::factory()->has(OrderItem::factory()->count(2), 'items')->create();
        $queriesForOneOrder = $this->countQueries(fn () => $this->getJson('/api/orders')->assertOk());

        Order::factory()->count(9)->has(OrderItem::factory()->count(2), 'items')->create();
        $queriesForTenOrders = $this->countQueries(fn () => $this->getJson('/api/orders')->assertOk());

        $this->assertSame($queriesForOneOrder, $queriesForTenOrders);
    }

    /**
     * Nombre de requêtes SQL exécutées pendant $callback.
     */
    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
