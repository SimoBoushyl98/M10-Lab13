<?php

namespace Tests\Feature\Api\Products;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * DELETE /api/products/{product} : suppression d'un produit.
 */
class DestroyProductTest extends TestCase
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

    public function test_deletes_product_and_returns_204_without_body(): void
    {
        $product = Product::factory()->create();
        $other = Product::factory()->create();

        $this->deleteJson('/api/products/'.$product->id)
            ->assertNoContent();

        // Seul le produit ciblé disparaît
        $this->assertModelMissing($product);
        $this->assertModelExists($other);
    }

    public function test_returns_404_for_missing_product(): void
    {
        $this->deleteJson('/api/products/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }

    /**
     * LAB 9 : la clé étrangère order_items.product_id est en restrict ; l'API répond 409 au lieu d'une erreur SQL.
     */
    public function test_returns_409_when_product_appears_in_an_order(): void
    {
        $item = OrderItem::factory()->create();

        $this->deleteJson('/api/products/'.$item->product_id)
            ->assertConflict()
            ->assertExactJson(['message' => 'Ce produit figure dans au moins une commande et ne peut pas être supprimé.']);

        $this->assertModelExists($item->product);
    }
}
