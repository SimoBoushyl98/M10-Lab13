<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Ajoute la clé étrangère products.category_id → categories.id.
 *
 * Migration séparée car create_products_table avait déjà été exécutée.
 */
return new class extends Migration
{
    /**
     * nullable() garde valides les produits existants sans catégorie ;
     * cascadeOnDelete() supprime les produits quand leur catégorie est supprimée.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->cascadeOnDelete();
        });
    }

    /**
     * Supprime la contrainte puis la colonne category_id.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
