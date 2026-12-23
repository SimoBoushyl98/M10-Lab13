<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * LAB 9 – étape 9 : crée la table `orders` (une commande appartient à un client).
 */
return new class extends Migration
{
    /**
     * Montant total calculé à partir des lignes et statut limité par un ENUM.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Supprimer un client supprime ses commandes (et leurs lignes, voir order_items)
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_amount', 10, 2)->default(0);
            // Mêmes valeurs que l'enum PHP App\Enums\OrderStatus
            $table->enum('status', ['pending', 'paid', 'shipped', 'cancelled'])->default('pending');
            $table->timestamps();

            // Filtre ?status= de GET /api/orders
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
