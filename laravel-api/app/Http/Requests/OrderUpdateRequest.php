<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use App\Models\Order;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Valide PUT/PATCH /api/orders/{order} : seul le statut d'une commande est modifiable.
 *
 * Client, lignes et total sont figés à la création ; on ne change que l'avancement.
 */
class OrderUpdateRequest extends FormRequest
{
    /**
     * L'accès est contrôlé en amont par les routes (auth:sanctum + Gate ou Policy), voir routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Le statut doit être une valeur de l'enum OrderStatus.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ];
    }

    /**
     * Vérifie ensuite que la transition est permise (ex. shipped → pending est refusé).
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Inutile de tester la transition si le statut est déjà invalide
                if ($validator->errors()->has('status')) {
                    return;
                }

                /** @var Order $order */
                $order = $this->route('order');
                $next = OrderStatus::from($this->input('status'));

                if (! $order->status->canTransitionTo($next)) {
                    $validator->errors()->add(
                        'status',
                        "Transition impossible : {$order->status->value} → {$next->value}.",
                    );
                }
            },
        ];
    }
}
