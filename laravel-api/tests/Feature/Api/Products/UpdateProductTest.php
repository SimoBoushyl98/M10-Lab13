<?php

namespace Tests\Feature\Api\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * PUT/PATCH /api/products/{product} : mise à jour totale ou partielle via ProductUpdateRequest.
 */
class UpdateProductTest extends TestCase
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

    public function test_patch_updates_only_provided_fields_and_returns_200(): void
    {
        $product = Product::factory()->create([
            'name' => 'Ordinateur portable Lenovo',
            'description' => 'Intel Core i7, 16 Go RAM, SSD 512 Go',
            'price' => 8500,
            'quantity' => 10,
        ]);

        $this->patchJson('/api/products/'.$product->id, ['price' => 7900.00, 'quantity' => 15])
            ->assertOk()
            ->assertJsonPath('data.price', '7900.00')
            ->assertJsonPath('data.quantity', 15)
            ->assertJsonPath('data.name', 'Ordinateur portable Lenovo');

        // Les champs absents de la requête conservent leur ancienne valeur
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Ordinateur portable Lenovo',
            'description' => 'Intel Core i7, 16 Go RAM, SSD 512 Go',
            'quantity' => 15,
        ]);
    }

    public function test_put_with_all_fields_replaces_product_values(): void
    {
        $product = Product::factory()->create();
        $category = Category::factory()->create(['name' => 'Téléphonie']);

        $this->putJson('/api/products/'.$product->id, [
            'name' => 'Samsung Galaxy S24',
            'description' => '256 Go, 8 Go RAM, 5G',
            'price' => 9800,
            'quantity' => 20,
            'category_id' => $category->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Samsung Galaxy S24')
            ->assertJsonPath('data.category.name', 'Téléphonie');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Samsung Galaxy S24',
            'category_id' => $category->id,
        ]);
    }

    public function test_null_category_detaches_product_from_its_category(): void
    {
        $product = Product::factory()->create();

        $this->patchJson('/api/products/'.$product->id, ['category_id' => null])
            ->assertOk()
            ->assertJsonPath('data.category', null);

        $this->assertNull($product->fresh()->category_id);
    }

    public function test_rejects_invalid_values_with_422_and_keeps_product_unchanged(): void
    {
        $product = Product::factory()->create(['name' => 'Nom initial', 'price' => 100]);

        $this->patchJson('/api/products/'.$product->id, ['name' => '', 'price' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'price' => 'The price field must be at least 0.',
            ]);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Nom initial', 'price' => 100]);
    }

    public function test_returns_404_for_missing_product(): void
    {
        $this->patchJson('/api/products/999', ['price' => 10])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }
}
