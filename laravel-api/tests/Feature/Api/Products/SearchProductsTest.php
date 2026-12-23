<?php

namespace Tests\Feature\Api\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/products?q=…&per_page=… : scope de recherche et taille de page (LAB 9 – étape 17).
 */
class SearchProductsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_q_matches_name_or_description(): void
    {
        $byName = Product::factory()->create(['name' => 'Casque Bluetooth', 'description' => 'Audio']);
        $byDescription = Product::factory()->create(['name' => 'Enceinte JBL', 'description' => 'Bluetooth étanche']);
        Product::factory()->create(['name' => 'Clavier', 'description' => 'Filaire']);

        $ids = $this->getJson('/api/products?q=bluetooth')->assertOk()->json('data.*.id');

        $this->assertEqualsCanonicalizing([$byName->id, $byDescription->id], $ids);
    }

    /**
     * Le OR du scope est entre parenthèses : il ne doit pas annuler le filtre de prix combiné.
     */
    public function test_q_combined_with_price_filter_keeps_both_conditions(): void
    {
        Product::factory()->create(['name' => 'Casque Bluetooth', 'price' => 3000]);
        $cheap = Product::factory()->create(['name' => 'Écouteurs', 'description' => 'Bluetooth', 'price' => 900]);

        $this->getJson('/api/products?q=bluetooth&price_max=1000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $cheap->id);
    }

    public function test_per_page_changes_page_size(): void
    {
        Product::factory()->count(5)->for(Category::factory())->create();

        $this->getJson('/api/products?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_rejects_per_page_above_100_with_422(): void
    {
        $this->getJson('/api/products?per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page' => 'The per page field must not be greater than 100.']);
    }
}
