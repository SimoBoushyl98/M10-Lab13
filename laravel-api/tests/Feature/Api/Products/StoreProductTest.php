<?php

namespace Tests\Feature\Api\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * POST /api/products : création d'un produit et validation par ProductStoreRequest.
 */
class StoreProductTest extends TestCase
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

    /**
     * Régression : store() déclarait un type de retour ProductResource et renvoyait une erreur 500.
     */
    public function test_valid_payload_creates_product_and_returns_201(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Ordinateur portable Lenovo',
            'description' => 'Intel Core i7, 16 Go RAM, SSD 512 Go',
            'price' => 8500.00,
            'quantity' => 10,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Ordinateur portable Lenovo')
            ->assertJsonPath('data.price', '8500.00')
            ->assertJsonPath('data.quantity', 10)
            ->assertJsonPath('data.category', null);

        $id = $response->json('data.id');
        $this->assertStringEndsWith('/api/products/'.$id, $response->headers->get('Location'));
        $this->assertDatabaseHas('products', [
            'id' => $id,
            'name' => 'Ordinateur portable Lenovo',
            'quantity' => 10,
        ]);
    }

    public function test_creates_product_attached_to_an_existing_category(): void
    {
        $category = Category::factory()->create(['name' => 'Accessoires']);

        $this->postJson('/api/products', [
            'name' => 'Nouveau produit',
            'description' => 'Description test',
            'price' => 49.90,
            'quantity' => 5,
            'category_id' => $category->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.category', ['id' => $category->id, 'name' => 'Accessoires', 'description' => $category->description]);

        $this->assertDatabaseHas('products', ['name' => 'Nouveau produit', 'category_id' => $category->id]);
    }

    /**
     * Régression : un corps vide provoquait une erreur SQL 500 car tous les champs étaient en `sometimes`.
     */
    public function test_empty_payload_returns_422_listing_required_fields(): void
    {
        $this->postJson('/api/products', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'price' => 'The price field is required.',
                'quantity' => 'The quantity field is required.',
            ]);

        $this->assertDatabaseEmpty('products');
    }

    /**
     * Exemple d'erreur de validation donné dans l'énoncé du lab.
     */
    public function test_rejects_empty_name_and_negative_values_with_422(): void
    {
        $this->postJson('/api/products', [
            'name' => '',
            'description' => 'Produit de test',
            'price' => -100,
            'quantity' => -5,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'price' => 'The price field must be at least 0.',
                'quantity' => 'The quantity field must be at least 0.',
            ]);

        $this->assertDatabaseEmpty('products');
    }

    public function test_rejects_unknown_category_with_422(): void
    {
        $this->postJson('/api/products', [
            'name' => 'Produit orphelin',
            'price' => 10,
            'quantity' => 1,
            'category_id' => 999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id' => 'The selected category id is invalid.']);

        $this->assertSame(0, Product::count());
    }
}
