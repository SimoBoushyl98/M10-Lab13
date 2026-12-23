<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Règles d'accès aux commandes (LAB 10 – étape 16).
 *
 * Un client ne voit que ses propres commandes ; l'administrateur voit et modifie tout.
 * La propriété passe par la fiche client du compte : commande → client_id → users.client.
 */
class OrderPolicy
{
    /**
     * Tout utilisateur connecté (USER ou ADMIN) peut lister des commandes ;
     * le contrôleur restreint la liste aux siennes pour un USER.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasRole(RoleName::User);
    }

    /**
     * Détail : l'administrateur, ou le client propriétaire de la commande.
     */
    public function view(User $user, Order $order): Response
    {
        if ($user->isAdmin() || $this->owns($user, $order)) {
            return Response::allow();
        }

        return Response::deny('Cette commande appartient à un autre client.');
    }

    /**
     * Passer une commande : rôle USER ou ADMIN.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->hasRole(RoleName::User);
    }

    /**
     * Changer le statut d'une commande (paiement, expédition, annulation) : administrateur uniquement.
     */
    public function update(User $user, Order $order): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Seul un administrateur peut modifier une commande.');
    }

    /**
     * Vrai si la commande a été passée par la fiche client de cet utilisateur.
     */
    private function owns(User $user, Order $order): bool
    {
        return $user->client !== null && $user->client->id === $order->client_id;
    }
}
