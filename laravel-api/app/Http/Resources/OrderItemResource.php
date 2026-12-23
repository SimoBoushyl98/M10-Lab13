<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'une ligne de commande, imbriquée dans OrderResource.
 *
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * Quantité, prix unitaire figé et sous-total calculé de la ligne.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            // Seulement le nom : le reste du produit est disponible sur /api/products/{id}
            'product_name' => $this->whenLoaded('product', fn () => $this->product->name),
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'subtotal' => $this->subtotal(),
        ];
    }
}
