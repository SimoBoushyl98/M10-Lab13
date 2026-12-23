<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crée une commande et ses lignes dans une transaction (LAB 9 – étape 15).
 *
 * Toutes les écritures (commande, lignes, baisse du stock, total) réussissent
 * ensemble ou sont annulées ensemble : une erreur au milieu ne laisse jamais
 * une commande à moitié enregistrée.
 */
class PlaceOrder
{
    /**
     * Enregistre la commande du client et renvoie la commande créée.
     *
     * @param  list<array{product_id: int, quantity: int}>  $items  lignes déjà validées par OrderStoreRequest
     *
     * @throws ValidationException si un produit n'a plus assez de stock (la transaction est annulée)
     */
    public function handle(int $clientId, array $items): Order
    {
        return DB::transaction(function () use ($clientId, $items): Order {
            $order = Order::create([
                'client_id' => $clientId,
                'status' => OrderStatus::Pending,
            ]);

            // lockForUpdate : deux commandes simultanées ne peuvent pas vendre le même stock
            $products = Product::query()
                ->whereIn('id', array_column($items, 'product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $index => $item) {
                $product = $products->get($item['product_id']);

                // Le produit a pu être supprimé entre la validation et le verrou
                if ($product === null) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Ce produit n\'existe plus.',
                    ]);
                }

                // Lever une exception annule toute la transaction, y compris la commande créée plus haut
                if ($product->quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Stock insuffisant pour « {$product->name} » : {$product->quantity} disponible(s).",
                    ]);
                }

                // Le prix unitaire est figé au moment de la commande
                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);

                $product->decrement('quantity', $item['quantity']);
            }

            $order->recalculateTotal();

            return $order;
        });
    }
}
