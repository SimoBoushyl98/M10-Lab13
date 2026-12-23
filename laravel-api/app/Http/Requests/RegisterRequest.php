<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide POST /api/auth/register (LAB 10 – étape 8).
 */
class RegisterRequest extends FormRequest
{
    /**
     * L'inscription est ouverte à tous (route publique, limitée par le rate limiter `auth`).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mot de passe d'au moins 8 caractères, confirmé par password_confirmation.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255', 'unique:users,email',
                // Une fiche client existante peut être reprise, sauf si un autre compte la possède déjà
                Rule::unique('clients', 'email')->whereNotNull('user_id'),
            ],
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
