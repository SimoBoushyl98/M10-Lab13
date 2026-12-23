<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Génère des clients factices pour les tests.
 *
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Client avec e-mail unique et coordonnées complètes.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('06########'),
            'address' => fake()->address(),
        ];
    }
}
