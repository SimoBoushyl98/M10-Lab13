<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Produit du catalogue, stocké dans la table `products`.
 *
 * La colonne `quantity` (héritée du LAB 8) joue le rôle du `stock` de l'énoncé du LAB 9 :
 * elle diminue à chaque commande et remonte quand une commande est annulée.
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Attributs autorisés à l'affectation de masse (Product::create(), $product->update()).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'price',
        'quantity',
        'category_id',
    ];

    /**
     * Le prix reste une chaîne "8500.00" pour éviter les erreurs d'arrondi des flottants ;
     * quantité et catégorie deviennent des entiers même si le client envoie "2".
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'quantity' => 'integer',
            'category_id' => 'integer',
        ];
    }

    /**
     * Catégorie à laquelle appartient le produit (côté N de la relation 1:N).
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Lignes de commande qui référencent ce produit.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Commandes contenant ce produit, via la table pivot order_items (relation N-M).
     *
     * @return BelongsToMany<Order, $this>
     */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items')
            ->withPivot(['quantity', 'unit_price'])
            ->withTimestamps();
    }

    /**
     * Scope de recherche (étape 17) : nom OU description contenant le terme.
     *
     * Le OR est placé dans un groupe (parenthèses SQL) pour ne pas annuler
     * les autres filtres combinés avec ce scope (prix, catégorie…).
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        // Un terme vide ne filtre rien : ?q= renvoie la liste complète
        if ($term === null || trim($term) === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }
}
