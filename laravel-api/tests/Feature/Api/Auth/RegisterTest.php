<?php

namespace Tests\Feature\Api\Auth;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * POST /api/auth/register : création de compte, rôle USER et fiche client (LAB 10 – étape 8).
 */
class RegisterTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Alice Martin',
            'email' => 'alice@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ], $overrides);
    }

    public function test_returns_201_with_a_usable_bearer_token(): void
    {
        $response = $this->postJson('/api/auth/register', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('abilities', ['order:create', 'order:view'])
            ->assertJsonPath('user.roles', ['USER'])
            ->assertJsonMissingPath('user.password');

        $this->withToken($response->json('access_token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'alice@example.com');
    }

    public function test_creates_a_client_profile_linked_to_the_account(): void
    {
        $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $user = User::where('email', 'alice@example.com')->sole();
        $this->assertDatabaseHas('clients', [
            'user_id' => $user->id,
            'email' => 'alice@example.com',
            'first_name' => 'Alice',
            'last_name' => 'Martin',
        ]);
    }

    /**
     * Un client déjà saisi par un admin retrouve son historique en créant son compte.
     */
    public function test_reuses_existing_client_profile_with_the_same_email(): void
    {
        $client = Client::factory()->create(['email' => 'alice@example.com']);

        $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $this->assertSame(1, Client::count());
        $this->assertNotNull($client->fresh()->user_id);
    }

    public function test_stores_the_password_hashed(): void
    {
        $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $stored = User::where('email', 'alice@example.com')->value('password');
        $this->assertNotSame('Secret123!', $stored);
        $this->assertTrue(Hash::check('Secret123!', $stored));
    }

    public function test_rejects_short_or_unconfirmed_password_with_422(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['password' => 'court', 'password_confirmation' => 'autre']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'The password field confirmation does not match.']);

        $this->assertDatabaseEmpty('users');
    }

    public function test_rejects_email_already_used_by_an_account_with_422(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        $this->postJson('/api/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);
    }

    /**
     * Une fiche client déjà reliée à un autre compte ne peut pas être « reprise ».
     */
    public function test_rejects_email_of_a_client_owned_by_another_account_with_422(): void
    {
        $owner = User::factory()->create(['email' => 'proprietaire@example.com']);
        Client::factory()->for($owner)->create(['email' => 'alice@example.com']);

        $this->postJson('/api/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);
    }
}
