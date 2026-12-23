<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

/**
 * Insère 8 clients de démonstration aux données fixes (captures et tests Postman reproductibles).
 */
class ClientSeeder extends Seeder
{
    /**
     * [prénom, nom, e-mail, téléphone, adresse].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    private const CLIENTS = [
        ['Yasmine', 'El Amrani', 'yasmine.elamrani@example.com', '0661234501', '12 rue Ibn Battouta, Tanger'],
        ['Karim', 'Benali', 'karim.benali@example.com', '0661234502', '45 avenue Mohammed V, Rabat'],
        ['Salma', 'Ouazzani', 'salma.ouazzani@example.com', '0661234503', '8 boulevard Zerktouni, Casablanca'],
        ['Omar', 'Tazi', 'omar.tazi@example.com', '0661234504', '23 rue de Fès, Meknès'],
        ['Nadia', 'Alaoui', 'nadia.alaoui@example.com', '0661234505', '5 place Jemaa el-Fna, Marrakech'],
        ['Youssef', 'Chraibi', 'youssef.chraibi@example.com', '0661234506', '17 avenue Hassan II, Agadir'],
        ['Imane', 'Berrada', 'imane.berrada@example.com', '0661234507', '30 rue Allal Ben Abdellah, Fès'],
        ['Mehdi', 'Squalli', 'mehdi.squalli@example.com', '0661234508', '2 avenue des FAR, Tétouan'],
    ];

    /**
     * updateOrCreate sur l'e-mail rend le seeder ré-exécutable sans doublons.
     */
    public function run(): void
    {
        foreach (self::CLIENTS as [$firstName, $lastName, $email, $phone, $address]) {
            Client::updateOrCreate(
                ['email' => $email],
                ['first_name' => $firstName, 'last_name' => $lastName, 'phone' => $phone, 'address' => $address],
            );
        }
    }
}
