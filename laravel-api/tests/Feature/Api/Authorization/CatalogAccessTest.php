<?php

namespace Tests\Feature\Api\Authorization;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Accès au catalogue et aux clients : lecture publique, écriture et fiches clients réservées (étapes 13 à 15).
 */
class CatalogAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_can_read_products_and_categories(): void
    {
        $product = Product::factory()->create();

        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/products/'.$product->id)->assertOk();
        $this->getJson('/api/categories/'.$product->category_id)->assertOk();
    }

    public function test_guest_cannot_create_a_product_401(): void
    {
        $this->postJson('/api/products', ['name' => 'X', 'price' => 1, 'quantity' => 1])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Non authentifié : token absent, invalide ou expiré.']);
    }

    public function test_customer_cannot_create_a_product_403(): void
    {
        $this->actingAsCustomer();

        $this->postJson('/api/products', ['name' => 'X', 'price' => 1, 'quantity' => 1])
            ->assertForbidden()
            ->assertExactJson(['message' => 'Accès refusé.']);

        $this->assertDatabaseEmpty('products');
    }

    public function test_customer_cannot_delete_a_product_403(): void
    {
        $product = Product::factory()->create();
        $this->actingAsCustomer();

        $this->deleteJson('/api/products/'.$product->id)->assertForbidden();

        $this->assertModelExists($product);
    }

    public function test_customer_cannot_change_categories_403_admin_gate(): void
    {
        $category = Category::factory()->create();
        $this->actingAsCustomer();

        $this->patchJson('/api/categories/'.$category->id, ['name' => 'Piratée'])
            ->assertForbidden()
            ->assertExactJson(['message' => 'Action réservée aux administrateurs.']);
    }

    public function test_customer_cannot_list_client_records_403(): void
    {
        $this->actingAsCustomer();

        $this->getJson('/api/clients')->assertForbidden();
    }

    public function test_admin_can_list_client_records(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/clients')->assertOk();
    }
}
