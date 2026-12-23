<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commande d'un client, stockée dans la table `orders`.
 *
 * Le montant total est toujours recalculé à partir des lignes (order_items),
 * jamais envoyé par le client de l'API.
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Attributs autorisés à l'affectation de masse.
     *
     * @var list<string>
     */
    protected $fillable = ['client_id', 'total_amount', 'status'];

    /**
     * Valeurs par défaut visibles avant l'insertion (mêmes défauts que la migration).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'total_amount' => 0,
        'status' => 'pending',
    ];

    /**
     * status devient l'enum OrderStatus ; le total reste une chaîne décimale exacte.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'total_amount' => 'decimal:2',
            'status' => OrderStatus::class,
        ];
    }

    /**
     * Client qui a passé la commande.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Lignes de la commande (produit, quantité, prix unitaire figé).
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Produits de la commande via la table pivot order_items (relation N-M).
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'order_items')
            ->withPivot(['quantity', 'unit_price'])
            ->withTimestamps();
    }

    /**
     * Recalcule total_amount = Σ (quantité × prix unitaire) et l'enregistre.
     *
     * Le calcul se fait en centimes entiers pour éviter les erreurs d'arrondi des flottants.
     */
    public function recalculateTotal(): void
    {
        $totalInCents = $this->items()->get()->sum(
            fn (OrderItem $item): int => $item->quantity * (int) round((float) $item->unit_price * 100),
        );

        $this->update(['total_amount' => number_format($totalInCents / 100, 2, '.', '')]);
    }
}
