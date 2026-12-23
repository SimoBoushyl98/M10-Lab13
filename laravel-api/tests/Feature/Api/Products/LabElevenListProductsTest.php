<?php

namespace Tests\Feature\Api\Products;

use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Test PHPUnit de l'énoncé du LAB 11 (étape 15), adapté à l'enveloppe `data` des API Resources.
 */
class LabElevenListProductsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_can_list_products(): void
    {
        Product::factory()->count(2)->create();

        $response = $this->getJson('/api/products');
        $response->assertStatus(200)->assertJsonStructure(['data' => ['*' => ['id', 'name', 'price']]]);
    }
}
