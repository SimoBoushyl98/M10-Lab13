<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * LAB 10 – étape 16 : relie un compte utilisateur à sa fiche client (relation 1-1).
 *
 * C'est ce lien qui permet de savoir à qui appartient une commande :
 * commande → client → user_id. Les clients sans compte (créés par un admin) gardent null.
 */
return new class extends Migration
{
    /**
     * unique() garantit qu'un compte n'a qu'une fiche client ; nullOnDelete() garde le client
     * (et son historique de commandes) si le compte utilisateur est supprimé.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Supprime la contrainte puis la colonne user_id.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
