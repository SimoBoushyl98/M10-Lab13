<?php

namespace Tests\Feature\Api\Categories;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * /api/categories : CRUD des catégories (LAB 9 – étape 13).
 */
class CategoryCrudTest extends TestCase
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

    public function test_lists_categories_by_name_with_their_product_count(): void
    {
        $audio = Category::factory()->has(Product::factory()->count(2))->create(['name' => 'Audio']);
        Category::factory()->create(['name' => 'Téléphonie']);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $audio->id)
            ->assertJsonPath('data.0.products_count', 2)
            ->assertJsonPath('data.1.products_count', 0);
    }

    public function test_show_returns_category_with_its_products(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        Product::factory()->create();

        $this->getJson('/api/categories/'.$category->id)
            ->assertOk()
            ->assertJsonPath('data.products_count', 1)
            ->assertJsonPath('data.products.0.id', $product->id);
    }

    public function test_valid_payload_creates_category_and_returns_201(): void
    {
        $response = $this->postJson('/api/categories', ['name' => 'Gaming', 'description' => 'Consoles et jeux']);

        $response->assertCreated()->assertJsonPath('data.name', 'Gaming');
        $this->assertStringEndsWith('/api/categories/'.$response->json('data.id'), $response->headers->get('Location'));
        $this->assertDatabaseHas('categories', ['name' => 'Gaming', 'description' => 'Consoles et jeux']);
    }

    public function test_rejects_duplicate_name_with_422(): void
    {
        Category::factory()->create(['name' => 'Audio']);

        $this->postJson('/api/categories', ['name' => 'Audio'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);
    }

    public function test_update_accepts_the_category_own_name(): void
    {
        $category = Category::factory()->create(['name' => 'Audio']);

        $this->patchJson('/api/categories/'.$category->id, ['name' => 'Audio', 'description' => 'Son'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Son');
    }

    public function test_update_rejects_name_of_another_category_with_422(): void
    {
        Category::factory()->create(['name' => 'Audio']);
        $category = Category::factory()->create(['name' => 'Vidéo']);

        $this->patchJson('/api/categories/'.$category->id, ['name' => 'Audio'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);
    }

    public function test_destroy_deletes_category_and_its_products(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->deleteJson('/api/categories/'.$category->id)->assertNoContent();

        $this->assertModelMissing($category);
        $this->assertModelMissing($product);
    }

    public function test_destroy_returns_409_when_a_product_was_ordered(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        OrderItem::factory()->for($product)->create();

        $this->deleteJson('/api/categories/'.$category->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Des produits de cette catégorie figurent dans des commandes : suppression impossible.');

        $this->assertModelExists($category);
        $this->assertModelExists($product);
    }
}
