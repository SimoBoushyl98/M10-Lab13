<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Compte utilisateur de l'API (LAB 10 – étape 5).
 *
 * HasApiTokens ajoute createToken(), tokens() et tokenCan() (Laravel Sanctum).
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Le cast `hashed` chiffre automatiquement le mot de passe à l'enregistrement.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Rôles de l'utilisateur (relation N-M via role_user).
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Fiche client rattachée au compte (null pour un administrateur sans achat).
     *
     * @return HasOne<Client, $this>
     */
    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    /**
     * Indique si l'utilisateur possède le rôle donné (étape 12).
     *
     * La collection `roles` est chargée une seule fois puis réutilisée par les appels suivants.
     */
    public function hasRole(RoleName|string $role): bool
    {
        $name = $role instanceof RoleName ? $role->value : $role;

        return $this->roles->contains('name', $name);
    }

    /**
     * Raccourci lisible pour les policies et les contrôleurs.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(RoleName::Admin);
    }

    /**
     * Ajoute un rôle à l'utilisateur sans créer de doublon dans role_user.
     */
    public function assignRole(RoleName $role): void
    {
        $roleId = Role::query()->firstOrCreate(['name' => $role->value])->id;

        $this->roles()->syncWithoutDetaching([$roleId]);
        // Recharge la relation pour que hasRole() voie immédiatement le nouveau rôle
        $this->unsetRelation('roles');
    }

    /**
     * Capacités Sanctum maximales autorisées pour ce compte : union des capacités de ses rôles.
     *
     * @return list<string>
     */
    public function allowedTokenAbilities(): array
    {
        if ($this->isAdmin()) {
            return RoleName::Admin->tokenAbilities();
        }

        return $this->hasRole(RoleName::User) ? RoleName::User->tokenAbilities() : [];
    }
}
