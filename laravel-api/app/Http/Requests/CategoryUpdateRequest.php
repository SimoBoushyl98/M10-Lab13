<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide le corps de PUT/PATCH /api/categories/{category} (mise à jour partielle possible).
 */
class CategoryUpdateRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + Gate ou Policy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Le nom reste unique, en ignorant la catégorie modifiée elle-même.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('categories', 'name')->ignore($this->route('category')),
            ],
            'description' => 'sometimes|nullable|string',
        ];
    }
}
