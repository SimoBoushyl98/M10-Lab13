<?php

namespace Tests\Feature\Api\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/products/{product} : consultation d'un produit.
 */
class ShowProductTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_product_with_its_category(): void
    {
        $category = Category::factory()->create(['name' => 'Audio']);
        $product = Product::factory()->for($category)->create([
            'name' => 'Casque Sony WH-1000XM5',
            'price' => 3290,
        ]);

        $this->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', 'Casque Sony WH-1000XM5')
            ->assertJsonPath('data.price', '3290.00')
            ->assertJsonPath('data.category', ['id' => $category->id, 'name' => 'Audio', 'description' => $category->description])
            ->assertJsonPath('data.created_at', $product->created_at->toIso8601String());
    }

    public function test_returns_null_category_for_product_without_category(): void
    {
        $product = Product::factory()->withoutCategory()->create();

        $this->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.category_id', null)
            ->assertJsonPath('data.category', null);
    }

    /**
     * La réponse 404 reste courte et ne divulgue pas la trace de pile, même avec APP_DEBUG=true.
     */
    public function test_returns_404_with_short_json_message_for_missing_product(): void
    {
        $this->getJson('/api/products/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }
}
