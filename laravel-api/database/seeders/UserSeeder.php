<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Comptes de démonstration du LAB 10 : un administrateur et deux clients reliés à leur fiche.
 *
 * Mots de passe de TEST uniquement (base locale) ; ils sont rappelés dans le README et la collection Postman.
 */
class UserSeeder extends Seeder
{
    /**
     * [nom, e-mail, mot de passe, rôle] ; l'e-mail d'un USER est celui de sa fiche client (ClientSeeder).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: RoleName}>
     */
    private const USERS = [
        ['Admin Lab 10', 'admin@lab10.test', 'Admin1234!', RoleName::Admin],
        ['Yasmine El Amrani', 'yasmine.elamrani@example.com', 'Client1234!', RoleName::User],
        ['Karim Benali', 'karim.benali@example.com', 'Client1234!', RoleName::User],
    ];

    /**
     * updateOrCreate sur l'e-mail rend le seeder ré-exécutable ; la fiche client est reliée au compte.
     */
    public function run(): void
    {
        foreach (self::USERS as [$name, $email, $password, $role]) {
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
            $user->assignRole($role);

            // user_id n'est pas fillable : le lien passe par la relation (associate)
            $client = Client::query()->where('email', $email)->first();
            $client?->user()->associate($user)->save();
        }
    }
}
