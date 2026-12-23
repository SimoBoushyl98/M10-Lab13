<?php

namespace Tests\Feature\Api\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/products : pagination, filtres (nom, prix), tri multi-colonnes et validation des paramètres.
 */
class ListProductsTest extends TestCase
{
    use LazilyRefreshDatabase;

    // ── Pagination ────────────────────────────────────────

    public function test_returns_first_page_of_ten_products_with_links_and_meta(): void
    {
        Product::factory()->count(12)->create();

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonStructure(['data', 'links' => ['first', 'last', 'prev', 'next'], 'meta']);
    }

    public function test_returns_remaining_products_on_second_page(): void
    {
        Product::factory()->count(12)->create();

        $this->getJson('/api/products?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_pagination_links_keep_filter_and_sort_parameters(): void
    {
        Product::factory()->count(11)->sequence(fn ($sequence) => ['name' => 'Lenovo '.$sequence->index])->create();

        $nextLink = $this->getJson('/api/products?name=Lenovo&sort=price')->json('links.next');

        $this->assertStringContainsString('name=Lenovo', $nextLink);
        $this->assertStringContainsString('sort=price', $nextLink);
        $this->assertStringContainsString('page=2', $nextLink);
    }

    // ── Filtres ───────────────────────────────────────────

    public function test_filters_products_whose_name_contains_the_search_term(): void
    {
        Product::factory()->create(['name' => 'Ordinateur portable Lenovo']);
        Product::factory()->create(['name' => 'Lenovo Tab M10']);
        Product::factory()->create(['name' => 'iPhone 15']);

        $names = $this->getJson('/api/products?name=lenovo')->assertOk()->json('data.*.name');

        $this->assertEqualsCanonicalizing(['Ordinateur portable Lenovo', 'Lenovo Tab M10'], $names);
    }

    public function test_filters_products_within_inclusive_price_range(): void
    {
        Product::factory()->create(['name' => 'Trop bas', 'price' => 4999.99]);
        Product::factory()->create(['name' => 'Borne basse', 'price' => 5000]);
        Product::factory()->create(['name' => 'Borne haute', 'price' => 12000]);
        Product::factory()->create(['name' => 'Trop haut', 'price' => 12000.01]);

        $names = $this->getJson('/api/products?price_min=5000&price_max=12000')->assertOk()->json('data.*.name');

        $this->assertEqualsCanonicalizing(['Borne basse', 'Borne haute'], $names);
    }

    /**
     * Régression : la règle gte:price_min refusait price_max quand price_min était absent.
     */
    public function test_filters_by_price_max_alone(): void
    {
        Product::factory()->create(['name' => 'Clavier', 'price' => 450]);
        Product::factory()->create(['name' => 'Ordinateur', 'price' => 8500]);

        $this->getJson('/api/products?price_max=1000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Clavier');
    }

    /**
     * Régression : ?name= (valeur vide) renvoyait 422 au lieu d'ignorer le filtre.
     */
    public function test_ignores_empty_name_parameter(): void
    {
        Product::factory()->count(3)->create();

        $this->getJson('/api/products?name=')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    // ── Tri ───────────────────────────────────────────────

    public function test_sorts_products_by_price_descending(): void
    {
        Product::factory()->create(['name' => 'Moyen', 'price' => 500]);
        Product::factory()->create(['name' => 'Cher', 'price' => 9000]);
        Product::factory()->create(['name' => 'Bon marché', 'price' => 20]);

        $this->getJson('/api/products?sort=price&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Cher', 'Moyen', 'Bon marché']);
    }

    public function test_second_sort_column_breaks_ties_on_the_first(): void
    {
        Product::factory()->create(['name' => 'A', 'price' => 100, 'quantity' => 9]);
        Product::factory()->create(['name' => 'B', 'price' => 100, 'quantity' => 1]);
        Product::factory()->create(['name' => 'C', 'price' => 50, 'quantity' => 5]);

        $this->getJson('/api/products?sort=price,quantity&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['C', 'B', 'A']);
    }

    public function test_ignores_sort_columns_outside_the_whitelist(): void
    {
        $first = Product::factory()->create(['description' => 'zzz']);
        $second = Product::factory()->create(['description' => 'aaa']);

        // `description` n'est pas autorisé : l'ordre par défaut (id croissant) s'applique
        $this->getJson('/api/products?sort=description')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$first->id, $second->id]);
    }

    // ── Validation des paramètres ─────────────────────────

    public function test_rejects_price_max_lower_than_price_min_with_422(): void
    {
        $this->getJson('/api/products?price_min=5000&price_max=100')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max' => 'The price max field must be greater than or equal to 5000.']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function invalidQueryParameters(): array
    {
        return [
            'direction inconnue' => ['direction=up', 'direction', 'The selected direction is invalid.'],
            'page nulle' => ['page=0', 'page', 'The page field must be at least 1.'],
            'prix min négatif' => ['price_min=-1', 'price_min', 'The price min field must be at least 0.'],
            'prix min non numérique' => ['price_min=abc', 'price_min', 'The price min field must be a number.'],
        ];
    }

    #[DataProvider('invalidQueryParameters')]
    public function test_rejects_invalid_query_parameter_with_422(string $query, string $field, string $message): void
    {
        $this->getJson('/api/products?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    // ── Format de la ressource ────────────────────────────

    public function test_each_product_exposes_resource_fields_and_its_category(): void
    {
        $category = Category::factory()->create(['name' => 'Informatique']);
        Product::factory()->for($category)->create([
            'name' => 'Ordinateur portable Lenovo',
            'description' => 'Intel Core i7, 16 Go RAM, SSD 512 Go',
            'price' => 8500,
            'quantity' => 10,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Ordinateur portable Lenovo')
            ->assertJsonPath('data.0.price', '8500.00')
            ->assertJsonPath('data.0.quantity', 10)
            ->assertJsonPath('data.0.category', ['id' => $category->id, 'name' => 'Informatique', 'description' => $category->description])
            ->assertJsonMissingPath('data.0.updated_at');
    }
}
