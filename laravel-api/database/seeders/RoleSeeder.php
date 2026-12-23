<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Crée les rôles ADMIN et USER (LAB 10 – étape 12).
 */
class RoleSeeder extends Seeder
{
    /**
     * firstOrCreate rend le seeder ré-exécutable sans doublons.
     */
    public function run(): void
    {
        foreach (RoleName::cases() as $role) {
            Role::firstOrCreate(['name' => $role->value]);
        }
    }
}
