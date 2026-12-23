<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Change le statut d'une commande ; une annulation remet les produits en stock.
 *
 * La validité de la transition (pending → paid, etc.) est contrôlée avant
 * l'appel, par OrderUpdateRequest et OrderStatus::canTransitionTo().
 */
class ChangeOrderStatus
{
    /**
     * Applique le nouveau statut dans une transaction et renvoie la commande à jour.
     */
    public function handle(Order $order, OrderStatus $status): Order
    {
        return DB::transaction(function () use ($order, $status): Order {
            // Annulation : chaque quantité commandée retourne dans le stock du produit
            if ($status === OrderStatus::Cancelled) {
                foreach ($order->items()->get() as $item) {
                    Product::query()->whereKey($item->product_id)->increment('quantity', $item->quantity);
                }
            }

            $order->update(['status' => $status]);

            return $order;
        });
    }
}
