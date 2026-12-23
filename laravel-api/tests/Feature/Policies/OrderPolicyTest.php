<?php

namespace Tests\Feature\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Matrice de OrderPolicy pour l'admin, le client propriétaire, un autre client et un compte sans rôle.
 */
class OrderPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_permission_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();
        $withoutRole = User::factory()->create();
        $order = Order::factory()->for($owner->client)->create();

        // [utilisateur, viewAny, view, create, update]
        $expectations = [
            'admin' => [$admin, true, true, true, true],
            'propriétaire' => [$owner, true, true, true, false],
            'autre client' => [$otherCustomer, true, false, true, false],
            'sans rôle' => [$withoutRole, false, false, false, false],
        ];

        foreach ($expectations as $label => [$user, $viewAny, $view, $create, $update]) {
            $this->assertSame($viewAny, $user->can('viewAny', Order::class), "$label / viewAny");
            $this->assertSame($view, $user->can('view', $order), "$label / view");
            $this->assertSame($create, $user->can('create', Order::class), "$label / create");
            $this->assertSame($update, $user->can('update', $order), "$label / update");
        }
    }
}
