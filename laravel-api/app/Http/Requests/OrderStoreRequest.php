<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide le corps de POST /api/orders (LAB 9 – étape 18).
 *
 * Exemple : {"client_id": 3, "items": [{"product_id": 5, "quantity": 2}]}
 * Le stock disponible est vérifié ensuite, dans la transaction de PlaceOrder.
 *
 * LAB 10 : un ADMIN commande pour n'importe quel client (client_id obligatoire) ;
 * un USER commande pour sa propre fiche client (client_id facultatif).
 */
class OrderStoreRequest extends FormRequest
{
    /**
     * OrderPolicy::create, puis : un USER ne peut viser que sa propre fiche client.
     */
    public function authorize(): Response
    {
        $user = $this->user();

        if ($user->cannot('create', Order::class)) {
            return Response::deny('Votre rôle ne permet pas de passer commande.');
        }

        if ($user->isAdmin()) {
            return Response::allow();
        }

        if ($user->client === null) {
            return Response::deny('Aucune fiche client n\'est associée à ce compte.');
        }

        // Commander au nom d'un autre client est interdit (403), même avec un client_id valide
        return ! $this->filled('client_id') || $this->integer('client_id') === $user->client->id
            ? Response::allow()
            : Response::deny('Vous ne pouvez commander que pour votre propre fiche client.');
    }

    /**
     * Au moins une ligne ; chaque produit existe, n'apparaît qu'une fois et a une quantité ≥ 1.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Obligatoire pour un admin ; pour un USER, sa fiche client est utilisée par défaut
            'client_id' => [Rule::requiredIf(fn (): bool => $this->user()->isAdmin()), 'integer', 'exists:clients,id'],
            'items' => 'required|array|min:1',
            // distinct : un même produit ne peut pas être sur deux lignes (index unique order_id + product_id)
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ];
    }
}
