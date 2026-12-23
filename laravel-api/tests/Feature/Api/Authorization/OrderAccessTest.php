<?php

namespace Tests\Feature\Api\Authorization;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Commandes : propriétaire, administrateur et capacités du token (étapes 16 et 17).
 */
class OrderAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_cannot_list_orders_401(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
    }

    public function test_customer_order_is_placed_for_their_own_client_profile(): void
    {
        $customer = $this->actingAsCustomer();
        $product = Product::factory()->create(['quantity' => 5]);

        $this->postJson('/api/orders', ['items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertCreated()
            ->assertJsonPath('data.client_id', $customer->client->id);
    }

    public function test_customer_cannot_order_for_another_client_403(): void
    {
        $this->actingAsCustomer();
        $otherClient = Client::factory()->create();
        $product = Product::factory()->create(['quantity' => 5]);

        $this->postJson('/api/orders', ['client_id' => $otherClient->id, 'items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertForbidden()
            ->assertExactJson(['message' => 'Vous ne pouvez commander que pour votre propre fiche client.']);

        $this->assertDatabaseEmpty('orders');
    }

    public function test_admin_must_name_the_client_422(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create();

        $this->postJson('/api/orders', ['items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['client_id' => 'The client id field is required.']);
    }

    public function test_customer_lists_only_their_own_orders(): void
    {
        $customer = $this->actingAsCustomer();
        $own = Order::factory()->for($customer->client)->create();
        Order::factory()->count(2)->create();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_customer_can_view_own_order(): void
    {
        $customer = $this->actingAsCustomer();
        $own = Order::factory()->for($customer->client)->create();

        $this->getJson('/api/orders/'.$own->id)->assertOk();
    }

    public function test_customer_cannot_view_another_clients_order_403(): void
    {
        $this->actingAsCustomer();
        $foreign = Order::factory()->create();

        $this->getJson('/api/orders/'.$foreign->id)
            ->assertForbidden()
            ->assertExactJson(['message' => 'Cette commande appartient à un autre client.']);
    }

    public function test_customer_cannot_change_order_status_403(): void
    {
        $customer = $this->actingAsCustomer();
        $own = Order::factory()->for($customer->client)->create();

        $this->patchJson('/api/orders/'.$own->id, ['status' => 'paid'])
            ->assertForbidden()
            ->assertExactJson(['message' => 'Seul un administrateur peut modifier une commande.']);

        $this->assertSame('pending', $own->fresh()->status->value);
    }

    /**
     * Étape 17 : un token « lecture seule » consulte les commandes mais ne peut pas en créer.
     */
    public function test_read_only_token_cannot_place_an_order_403(): void
    {
        $this->actingAsCustomer(['order:view']);
        $product = Product::factory()->create(['quantity' => 5]);

        $this->getJson('/api/orders')->assertOk();
        $this->postJson('/api/orders', ['items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertForbidden()
            ->assertExactJson(['message' => 'Permission manquante : ce token n\'a pas la capacité requise.']);

        $this->assertDatabaseEmpty('orders');
    }

    public function test_token_without_view_ability_cannot_list_orders_403(): void
    {
        $this->actingAsCustomer(['order:create']);

        $this->getJson('/api/orders')->assertForbidden();
    }
}
