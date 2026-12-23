<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * POST /api/auth/login : identifiants, capacités du token et rate limiting (étapes 9, 17 et 19).
 */
class LoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Test de l'énoncé (étape 21) : connexion puis accès à une route protégée.
     */
    public function test_user_can_login_and_access_protected_route(): void
    {
        $user = User::factory()->create(['password' => bcrypt('Pass1234')]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Pass1234',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk();
        $token = $response->json('access_token');

        $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_wrong_password_or_unknown_email_returns_the_same_401(): void
    {
        $user = User::factory()->customer()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'faux', 'device_name' => 'x'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Identifiants invalides.']);

        $this->postJson('/api/auth/login', ['email' => 'inconnu@example.com', 'password' => 'faux', 'device_name' => 'x'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Identifiants invalides.']);
    }

    public function test_missing_device_name_returns_422(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'a@example.com', 'password' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['device_name' => 'The device name field is required.']);
    }

    public function test_customer_token_gets_order_abilities_and_admin_token_gets_all(): void
    {
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();

        $this->postJson('/api/auth/login', ['email' => $customer->email, 'password' => 'password', 'device_name' => 'app'])
            ->assertJsonPath('abilities', ['order:create', 'order:view']);

        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'password', 'device_name' => 'app'])
            ->assertJsonPath('abilities', ['*']);
    }

    public function test_can_request_a_read_only_token(): void
    {
        $customer = User::factory()->customer()->create();

        $this->postJson('/api/auth/login', [
            'email' => $customer->email, 'password' => 'password', 'device_name' => 'dashboard', 'abilities' => ['order:view'],
        ])
            ->assertOk()
            ->assertJsonPath('abilities', ['order:view']);

        $this->assertSame(['order:view'], $customer->tokens()->sole()->abilities);
    }

    public function test_rejects_abilities_beyond_the_role_with_422(): void
    {
        $customer = User::factory()->customer()->create();

        $this->postJson('/api/auth/login', [
            'email' => $customer->email, 'password' => 'password', 'device_name' => 'app', 'abilities' => ['order:view', 'product:delete'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['abilities' => 'Capacités non autorisées pour ce compte : product:delete.']);

        $this->assertSame(0, $customer->tokens()->count());
    }

    public function test_logging_in_again_from_the_same_device_replaces_its_token(): void
    {
        $customer = User::factory()->customer()->create();
        $credentials = ['email' => $customer->email, 'password' => 'password'];

        $this->postJson('/api/auth/login', $credentials + ['device_name' => 'postman'])->assertOk();
        $this->postJson('/api/auth/login', $credentials + ['device_name' => 'postman'])->assertOk();
        $this->postJson('/api/auth/login', $credentials + ['device_name' => 'mobile'])->assertOk();

        $this->assertEqualsCanonicalizing(['postman', 'mobile'], $customer->tokens()->pluck('name')->all());
    }

    /**
     * SANCTUM_EXPIRATION vaut 1440 minutes : au-delà de 24 h le token est refusé.
     */
    public function test_token_expires_after_24_hours(): void
    {
        $customer = User::factory()->customer()->create();
        $token = $this->postJson('/api/auth/login', ['email' => $customer->email, 'password' => 'password', 'device_name' => 'app'])
            ->json('access_token');

        $this->travel(1441)->minutes();

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Non authentifié : token absent, invalide ou expiré.']);
    }

    public function test_sixth_attempt_within_a_minute_returns_429(): void
    {
        $credentials = ['email' => 'cible@example.com', 'password' => 'mauvais', 'device_name' => 'bot'];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/auth/login', $credentials)->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', $credentials)
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Trop de tentatives. Réessayez dans une minute.')
            ->assertHeader('Retry-After');
    }
}
