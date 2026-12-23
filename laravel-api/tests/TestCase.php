<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

/**
 * Classe de base des tests : raccourcis pour s'authentifier comme un admin ou un client (LAB 10).
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * Authentifie les requêtes suivantes avec un administrateur (token aux capacités `*`).
     */
    protected function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin, $admin->allowedTokenAbilities());

        return $admin;
    }

    /**
     * Authentifie les requêtes suivantes avec un client (rôle USER + fiche client).
     *
     * @param  list<string>|null  $abilities  capacités du token ; par défaut celles du rôle USER
     */
    protected function actingAsCustomer(?array $abilities = null): User
    {
        $customer = User::factory()->customer()->create();
        Sanctum::actingAs($customer, $abilities ?? $customer->allowedTokenAbilities());

        return $customer;
    }
}
