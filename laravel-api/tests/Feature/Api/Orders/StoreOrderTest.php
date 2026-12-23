<?php

namespace Tests\Feature\Api\Orders;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * POST /api/orders : création d'une commande dans une transaction (PlaceOrder).
 */
class StoreOrderTest extends TestCase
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

    public function test_valid_order_returns_201_with_items_total_and_message(): void
    {
        $client = Client::factory()->create();
        $laptop = Product::factory()->create(['name' => 'Lenovo', 'price' => 8500, 'quantity' => 10]);
        $mouse = Product::factory()->create(['name' => 'Souris', 'price' => 390.50, 'quantity' => 5]);

        $response = $this->postJson('/api/orders', [
            'client_id' => $client->id,
            'items' => [
                ['product_id' => $laptop->id, 'quantity' => 1],
                ['product_id' => $mouse->id, 'quantity' => 2],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Order created successfully')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_amount', '9281.00')
            ->assertJsonPath('data.client.email', $client->email)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.1.product_name', 'Souris')
            ->assertJsonPath('data.items.1.subtotal', '781.00');

        $orderId = $response->json('data.id');
        $this->assertStringEndsWith('/api/orders/'.$orderId, $response->headers->get('Location'));
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'client_id' => $client->id, 'total_amount' => 9281.00]);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_order_decrements_stock_of_each_ordered_product(): void
    {
        $product = Product::factory()->create(['quantity' => 10]);

        $this->postJson('/api/orders', [
            'client_id' => Client::factory()->create()->id,
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
        ])->assertCreated();

        $this->assertSame(6, $product->fresh()->quantity);
    }

    /**
     * Le prix est copié dans la ligne : une hausse de prix ultérieure ne change pas la commande.
     */
    public function test_line_keeps_unit_price_when_product_price_changes_later(): void
    {
        $product = Product::factory()->create(['price' => 100, 'quantity' => 10]);

        $orderId = $this->postJson('/api/orders', [
            'client_id' => Client::factory()->create()->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->json('data.id');

        $product->update(['price' => 150]);

        $this->getJson('/api/orders/'.$orderId)
            ->assertJsonPath('data.items.0.unit_price', '100.00')
            ->assertJsonPath('data.total_amount', '200.00');
    }

    /**
     * La deuxième ligne échoue : la transaction annule aussi la commande et la baisse de stock de la première.
     */
    public function test_insufficient_stock_returns_422_and_rolls_back_every_write(): void
    {
        $available = Product::factory()->create(['quantity' => 10]);
        $scarce = Product::factory()->create(['name' => 'Hub USB-C', 'quantity' => 1]);

        $this->postJson('/api/orders', [
            'client_id' => Client::factory()->create()->id,
            'items' => [
                ['product_id' => $available->id, 'quantity' => 3],
                ['product_id' => $scarce->id, 'quantity' => 2],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.1.quantity' => 'Stock insuffisant pour « Hub USB-C » : 1 disponible(s).']);

        $this->assertDatabaseEmpty('orders');
        $this->assertDatabaseEmpty('order_items');
        $this->assertSame(10, $available->fresh()->quantity);
        $this->assertSame(1, $scarce->fresh()->quantity);
    }

    public function test_empty_payload_returns_422_listing_required_fields(): void
    {
        $this->postJson('/api/orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'client_id' => 'The client id field is required.',
                'items' => 'The items field is required.',
            ]);
    }

    public function test_rejects_unknown_client_and_product_with_422(): void
    {
        $this->postJson('/api/orders', [
            'client_id' => 999,
            'items' => [['product_id' => 999, 'quantity' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'client_id' => 'The selected client id is invalid.',
                'items.0.product_id' => 'The selected items.0.product_id is invalid.',
            ]);

        $this->assertSame(0, Order::count());
    }

    public function test_rejects_same_product_on_two_lines_with_422(): void
    {
        $product = Product::factory()->create(['quantity' => 10]);

        $this->postJson('/api/orders', [
            'client_id' => Client::factory()->create()->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.product_id' => 'The items.0.product_id field has a duplicate value.']);
    }

    public function test_rejects_zero_quantity_with_422(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/api/orders', [
            'client_id' => Client::factory()->create()->id,
            'items' => [['product_id' => $product->id, 'quantity' => 0]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity' => 'The items.0.quantity field must be at least 1.']);
    }
}
