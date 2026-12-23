<?php

namespace Tests\Feature\Api\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * PATCH /api/orders/{order} : avancement du statut et annulation.
 */
class UpdateOrderTest extends TestCase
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

    public function test_moves_pending_order_to_paid(): void
    {
        $order = Order::factory()->create();

        $this->patchJson('/api/orders/'.$order->id, ['status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_cancelling_order_puts_products_back_in_stock(): void
    {
        $product = Product::factory()->create(['quantity' => 5]);
        $order = Order::factory()
            ->has(OrderItem::factory()->for($product)->state(['quantity' => 3]), 'items')
            ->create();

        $this->patchJson('/api/orders/'.$order->id, ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(8, $product->fresh()->quantity);
    }

    public function test_rejects_forbidden_transition_with_422(): void
    {
        $order = Order::factory()->status(OrderStatus::Shipped)->create();

        $this->patchJson('/api/orders/'.$order->id, ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'Transition impossible : shipped → pending.']);

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_rejects_unknown_status_with_422(): void
    {
        $order = Order::factory()->create();

        $this->patchJson('/api/orders/'.$order->id, ['status' => 'lost'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'The selected status is invalid.']);
    }

    public function test_orders_cannot_be_deleted(): void
    {
        $order = Order::factory()->create();

        $this->deleteJson('/api/orders/'.$order->id)->assertMethodNotAllowed();

        $this->assertModelExists($order);
    }
}
