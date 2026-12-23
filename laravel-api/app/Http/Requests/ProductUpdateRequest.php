<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide le corps de PUT/PATCH /api/products/{product}.
 *
 * Toutes les règles commencent par `sometimes` : seuls les champs envoyés sont
 * validés puis modifiés, ce qui permet une mise à jour partielle (PATCH).
 */
class ProductUpdateRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + ProductPolicy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de modification : un champ fourni doit être valide, un champ absent est ignoré.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'quantity' => 'sometimes|required|integer|min:0',
            // null détache le produit de sa catégorie, un id doit exister dans categories
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
        ];
    }
}
