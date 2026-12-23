<?php

namespace Tests\Feature\Policies;

use App\Models\Product;
use App\Models\User;
use App\Policies\ProductPolicy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matrice complète de ProductPolicy : un échec nomme directement la règle fausse.
 */
class ProductPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: bool, 2: bool}>
     */
    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', true, true],
            'view' => ['view', true, true],
            'create' => ['create', true, false],
            'update' => ['update', true, false],
            'delete' => ['delete', true, false],
        ];
    }

    #[DataProvider('abilities')]
    public function test_admin_and_customer_permissions(string $ability, bool $adminAllowed, bool $customerAllowed): void
    {
        $product = Product::factory()->create();
        $arguments = $ability === 'viewAny' || $ability === 'create' ? [Product::class] : [$product];

        $this->assertSame($adminAllowed, User::factory()->admin()->create()->can($ability, $arguments));
        $this->assertSame($customerAllowed, User::factory()->customer()->create()->can($ability, $arguments));
    }

    public function test_guest_may_read_the_catalogue(): void
    {
        $policy = new ProductPolicy;

        $this->assertTrue($policy->viewAny(null));
        $this->assertTrue($policy->view(null, Product::factory()->create()));
    }
}
