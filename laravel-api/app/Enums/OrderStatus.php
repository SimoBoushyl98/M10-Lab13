<?php

namespace App\Enums;

/**
 * Statuts possibles d'une commande (mêmes valeurs que l'ENUM MySQL de la table orders).
 *
 * Le cycle de vie est linéaire : pending → paid → shipped, avec une annulation
 * possible tant que la commande n'est pas expédiée.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';

    /**
     * Statuts vers lesquels une commande peut passer depuis le statut courant.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Paid, self::Cancelled],
            self::Paid => [self::Shipped, self::Cancelled],
            // Une commande expédiée ou annulée est définitive
            self::Shipped, self::Cancelled => [],
        };
    }

    /**
     * Indique si le passage vers $next est autorisé.
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
