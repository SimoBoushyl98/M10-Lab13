<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * LAB 9 – étape 10 : table pivot `order_items` entre commandes et produits (relation N-M).
 *
 * Chaque ligne garde la quantité et le prix unitaire au moment de la commande :
 * un changement de prix ultérieur du produit ne modifie pas les anciennes commandes.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // restrict : un produit présent dans une commande ne peut pas être supprimé
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 8, 2);
            $table->timestamps();

            // Un produit n'apparaît qu'une fois par commande (les quantités sont regroupées)
            $table->unique(['order_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
