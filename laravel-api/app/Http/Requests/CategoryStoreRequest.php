<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide le corps de POST /api/categories.
 */
class CategoryStoreRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + Gate ou Policy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Le nom est obligatoire et unique, la description facultative.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
        ];
    }
}
