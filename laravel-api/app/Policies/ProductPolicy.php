<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Règles d'accès aux produits (LAB 10 – étape 14) : lecture publique, écriture réservée aux admins.
 *
 * Découverte automatiquement par Laravel (App\Models\Product → App\Policies\ProductPolicy).
 */
class ProductPolicy
{
    /**
     * Le catalogue est public : ?User accepte aussi un visiteur non connecté.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Le détail d'un produit est public.
     */
    public function view(?User $user, Product $product): bool
    {
        return true;
    }

    /**
     * Seul un administrateur ajoute un produit au catalogue.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Seul un administrateur modifie un produit (prix, stock…).
     */
    public function update(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    /**
     * Seul un administrateur supprime un produit.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
