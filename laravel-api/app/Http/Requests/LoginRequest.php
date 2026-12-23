<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide POST /api/auth/login (LAB 10 – étapes 9 et 17).
 */
class LoginRequest extends FormRequest
{
    /**
     * La connexion est ouverte à tous (route publique, limitée par le rate limiter `auth`).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * device_name nomme le token ; abilities (facultatif) demande un token restreint,
     * par exemple ["order:view"] pour un token en lecture seule.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string|max:100',
            'abilities' => 'sometimes|array|min:1',
            'abilities.*' => 'string|distinct',
        ];
    }
}
