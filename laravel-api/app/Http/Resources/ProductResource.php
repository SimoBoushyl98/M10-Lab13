<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON publique d'un produit.
 *
 * Découple le format de l'API de la structure de la table : updated_at n'est
 * pas exposé et la catégorie n'apparaît que si elle a été chargée.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * Transforme le produit en tableau sérialisé dans la clé `data`.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'quantity' => $this->quantity,
            'category_id' => $this->category_id,
            // Inclus seulement après ->load('category') / ->with('category'), évite le N+1
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
