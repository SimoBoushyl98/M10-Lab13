<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON publique d'un client.
 *
 * updated_at n'est pas exposé ; les commandes n'apparaissent que si elles ont été chargées.
 *
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * Transforme le client en tableau sérialisé dans la clé `data`.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'orders_count' => $this->whenCounted('orders'),
            'latest_order' => new OrderResource($this->whenLoaded('latestOrder')),
            'orders' => OrderResource::collection($this->whenLoaded('orders')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
