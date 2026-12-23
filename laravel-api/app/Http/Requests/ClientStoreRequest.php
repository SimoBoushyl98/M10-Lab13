<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide le corps de POST /api/clients.
 */
class ClientStoreRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + Gate ou Policy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Nom, prénom et e-mail (unique) obligatoires ; téléphone et adresse facultatifs.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:clients,email',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
        ];
    }
}
