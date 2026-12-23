<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'une catégorie (seule ou imbriquée dans ProductResource).
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * Le nombre de produits et la liste des produits n'apparaissent que s'ils ont été chargés.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            // Présent après withCount('products') / loadCount('products')
            'products_count' => $this->whenCounted('products'),
            // Présent après load('products') : chargement eager, une seule requête
            'products' => ProductResource::collection($this->whenLoaded('products')),
        ];
    }
}
