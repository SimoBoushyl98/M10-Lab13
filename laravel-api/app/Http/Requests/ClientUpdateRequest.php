<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide le corps de PUT/PATCH /api/clients/{client} (mise à jour partielle possible).
 */
class ClientUpdateRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + Gate ou Policy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mêmes règles qu'à la création, en `sometimes` ; l'e-mail du client lui-même reste accepté.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'sometimes|required|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',
            'email' => [
                'sometimes', 'required', 'email', 'max:255',
                Rule::unique('clients', 'email')->ignore($this->route('client')),
            ],
            'phone' => 'sometimes|nullable|string|max:30',
            'address' => 'sometimes|nullable|string|max:500',
        ];
    }
}
