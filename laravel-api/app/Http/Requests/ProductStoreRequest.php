<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide le corps de POST /api/products avant la création d'un produit.
 *
 * En cas d'échec, Laravel renvoie automatiquement une réponse 422 avec la
 * liste des erreurs, et la méthode store() du contrôleur n'est jamais exécutée.
 */
class ProductStoreRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + ProductPolicy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de création : name, price et quantity sont obligatoires,
     * description et category_id sont facultatifs.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            // La catégorie doit exister pour respecter la clé étrangère products.category_id
            'category_id' => 'nullable|integer|exists:categories,id',
        ];
    }
}
