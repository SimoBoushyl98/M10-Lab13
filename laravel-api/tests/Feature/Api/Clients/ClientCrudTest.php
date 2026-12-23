<?php

namespace Tests\Feature\Api\Clients;

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * /api/clients : CRUD des clients et chargement de leurs commandes (LAB 9 – étape 14).
 */
class ClientCrudTest extends TestCase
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

    public function test_lists_clients_by_last_name_with_order_count(): void
    {
        $benali = Client::factory()->has(Order::factory()->count(2))->create(['last_name' => 'Benali']);
        Client::factory()->create(['last_name' => 'Tazi']);

        $this->getJson('/api/clients')
            ->assertOk()
            ->assertJsonPath('data.0.id', $benali->id)
            ->assertJsonPath('data.0.orders_count', 2)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_search_matches_name_or_email(): void
    {
        $karim = Client::factory()->create(['first_name' => 'Karim', 'email' => 'k.benali@example.com']);
        Client::factory()->create(['first_name' => 'Salma', 'email' => 'salma@example.com']);

        $this->getJson('/api/clients?search=benali')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $karim->id);
    }

    public function test_show_returns_client_with_latest_orders_first(): void
    {
        $client = Client::factory()->create(['first_name' => 'Nadia', 'last_name' => 'Alaoui']);
        $first = Order::factory()->for($client)->create();
        $second = Order::factory()->for($client)->has(OrderItem::factory(), 'items')->create();

        $this->getJson('/api/clients/'.$client->id)
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Nadia Alaoui')
            ->assertJsonPath('data.orders_count', 2)
            ->assertJsonPath('data.orders.0.id', $second->id)
            ->assertJsonPath('data.orders.0.items_count', 1)
            ->assertJsonPath('data.orders.1.id', $first->id)
            ->assertJsonMissingPath('data.updated_at');
    }

    public function test_valid_payload_creates_client_and_returns_201(): void
    {
        $response = $this->postJson('/api/clients', [
            'first_name' => 'Omar',
            'last_name' => 'Tazi',
            'email' => 'omar.tazi@example.com',
            'phone' => '0661234504',
        ]);

        $response->assertCreated()->assertJsonPath('data.full_name', 'Omar Tazi');
        $this->assertStringEndsWith('/api/clients/'.$response->json('data.id'), $response->headers->get('Location'));
        $this->assertDatabaseHas('clients', ['email' => 'omar.tazi@example.com', 'address' => null]);
    }

    public function test_empty_payload_returns_422_listing_required_fields(): void
    {
        $this->postJson('/api/clients', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name' => 'The first name field is required.',
                'last_name' => 'The last name field is required.',
                'email' => 'The email field is required.',
            ]);
    }

    public function test_rejects_duplicate_or_malformed_email_with_422(): void
    {
        Client::factory()->create(['email' => 'pris@example.com']);

        $this->postJson('/api/clients', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'pris@example.com'])
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);

        $this->postJson('/api/clients', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'pas-un-email'])
            ->assertJsonValidationErrors(['email' => 'The email field must be a valid email address.']);
    }

    public function test_update_keeps_own_email_and_changes_phone(): void
    {
        $client = Client::factory()->create(['email' => 'moi@example.com']);

        $this->patchJson('/api/clients/'.$client->id, ['email' => 'moi@example.com', 'phone' => '0700000000'])
            ->assertOk()
            ->assertJsonPath('data.phone', '0700000000');
    }

    public function test_destroy_deletes_client_with_orders_and_lines(): void
    {
        $order = Order::factory()->has(OrderItem::factory(), 'items')->create();

        $this->deleteJson('/api/clients/'.$order->client_id)->assertNoContent();

        $this->assertModelMissing($order);
        $this->assertDatabaseEmpty('order_items');
    }

    public function test_returns_404_for_missing_client(): void
    {
        $this->getJson('/api/clients/999')->assertNotFound();
    }
}
