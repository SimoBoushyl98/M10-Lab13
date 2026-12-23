<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/auth/me, POST /api/auth/logout et /logout-all (étapes 10 et 11).
 */
class SessionTokenTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Connecte le client depuis un appareil et renvoie le token en clair.
     */
    private function loginFrom(User $user, string $device): string
    {
        return $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => $device])
            ->json('access_token');
    }

    public function test_me_without_token_returns_401_json(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Non authentifié : token absent, invalide ou expiré.']);
    }

    public function test_me_returns_profile_roles_client_and_token_abilities(): void
    {
        $customer = User::factory()->customer()->create();

        $this->withToken($this->loginFrom($customer, 'postman'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.roles', ['USER'])
            ->assertJsonPath('data.client_id', $customer->client->id)
            ->assertJsonPath('token.abilities', ['order:create', 'order:view']);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $customer = User::factory()->customer()->create();
        $laptop = $this->loginFrom($customer, 'laptop');
        $phone = $this->loginFrom($customer, 'phone');

        $this->withToken($laptop)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertExactJson(['message' => 'Déconnecté.']);

        // Le guard garde l'utilisateur en mémoire entre deux requêtes du même test : on le réinitialise
        $this->app['auth']->forgetGuards();
        $this->withToken($laptop)->getJson('/api/auth/me')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($phone)->getJson('/api/auth/me')->assertOk();
    }

    public function test_logout_all_revokes_every_token_of_the_account(): void
    {
        $customer = User::factory()->customer()->create();
        $this->loginFrom($customer, 'laptop');
        $phone = $this->loginFrom($customer, 'phone');

        $this->withToken($phone)->postJson('/api/auth/logout-all')
            ->assertOk()
            ->assertJsonPath('message', 'Déconnecté de tous les appareils (2 token(s) révoqué(s)).');

        $this->assertSame(0, $customer->tokens()->count());
    }
}
