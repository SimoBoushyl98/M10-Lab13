<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'une commande (LAB 9 – étape 18).
 *
 * Contrairement à l'énoncé, client et lignes passent par whenLoaded() :
 * la ressource ne déclenche jamais de requête cachée (pas de N+1 dans les listes).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * Transforme la commande en tableau sérialisé dans la clé `data`.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'total_amount' => $this->total_amount,
            'client_id' => $this->client_id,
            'client' => new ClientResource($this->whenLoaded('client')),
            'items_count' => $this->whenCounted('items'),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
