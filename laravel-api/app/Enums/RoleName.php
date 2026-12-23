<?php

namespace App\Enums;

/**
 * Noms des rôles stockés dans la table `roles` (LAB 10 – étape 12).
 */
enum RoleName: string
{
    case Admin = 'ADMIN';
    case User = 'USER';

    /**
     * Capacités Sanctum accordées au token d'un utilisateur ayant ce rôle (étape 17).
     *
     * @return list<string>
     */
    public function tokenAbilities(): array
    {
        return match ($this) {
            // L'administrateur reçoit toutes les capacités
            self::Admin => ['*'],
            self::User => ['order:create', 'order:view'],
        };
    }
}
