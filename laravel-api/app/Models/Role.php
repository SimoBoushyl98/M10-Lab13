<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Rôle applicatif (ADMIN ou USER), attribué aux utilisateurs via la table pivot role_user.
 */
class Role extends Model
{
    /**
     * Attributs autorisés à l'affectation de masse.
     *
     * @var list<string>
     */
    protected $fillable = ['name'];

    /**
     * Utilisateurs possédant ce rôle.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
