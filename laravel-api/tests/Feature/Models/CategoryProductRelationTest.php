<?php

namespace Tests\Feature\Models;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Relation One-to-Many : Category hasMany Product / Product belongsTo Category.
 */
class CategoryProductRelationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_category_returns_only_its_own_products(): void
    {
        $category = Category::factory()->create();
        $ownProducts = Product::factory()->count(2)->for($category)->create();
        Product::factory()->create();

        $this->assertEqualsCanonicalizing(
            $ownProducts->modelKeys(),
            $category->products->modelKeys(),
        );
    }

    public function test_product_returns_its_category(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->assertTrue($product->category->is($category));
    }

    /**
     * Comportement voulu par la migration (cascadeOnDelete) : supprimer une catégorie supprime ses produits.
     */
    public function test_deleting_a_category_deletes_its_products(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        $unrelated = Product::factory()->create();

        $category->delete();

        $this->assertModelMissing($product);
        $this->assertModelExists($unrelated);
    }
}
