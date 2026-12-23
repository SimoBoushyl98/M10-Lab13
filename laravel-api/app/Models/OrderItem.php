<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne de commande (table pivot `order_items`) : un produit, sa quantité et son prix figé.
 */
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * Attributs autorisés à l'affectation de masse.
     *
     * @var list<string>
     */
    protected $fillable = ['order_id', 'product_id', 'quantity', 'unit_price'];

    /**
     * Conversions : entiers pour les clés et la quantité, décimal exact pour le prix.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    /**
     * Commande à laquelle appartient la ligne.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Produit commandé.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Sous-total de la ligne (quantité × prix unitaire), formaté comme les autres montants.
     */
    public function subtotal(): string
    {
        $cents = $this->quantity * (int) round((float) $this->unit_price * 100);

        return number_format($cents / 100, 2, '.', '');
    }
}
