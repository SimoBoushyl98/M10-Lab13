<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Client de la boutique, stocké dans la table `clients`.
 *
 * Un client passe plusieurs commandes (One-to-Many) ; sa dernière commande
 * est exposée par une relation One-to-One (hasOne + latestOfMany).
 * Depuis le LAB 10, un client peut être relié à un compte utilisateur (user_id).
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    /**
     * Attributs autorisés à l'affectation de masse.
     *
     * @var list<string>
     */
    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'address'];

    /**
     * Compte utilisateur propriétaire de la fiche (null si le client n'a pas de compte).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Commandes passées par le client.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Dernière commande du client : relation hasOne construite sur la table orders.
     *
     * @return HasOne<Order, $this>
     */
    public function latestOrder(): HasOne
    {
        return $this->hasOne(Order::class)->latestOfMany();
    }

    /**
     * Nom complet calculé ("Prénom Nom"), utilisé par ClientResource.
     *
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => "{$this->first_name} {$this->last_name}");
    }
}
