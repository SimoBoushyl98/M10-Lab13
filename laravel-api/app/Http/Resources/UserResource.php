<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil renvoyé par /api/auth/me, register et login : jamais de mot de passe ni de token stocké.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Identité, rôles et fiche client rattachée.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()),
            'client_id' => $this->whenLoaded('client', fn () => $this->client?->id),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
