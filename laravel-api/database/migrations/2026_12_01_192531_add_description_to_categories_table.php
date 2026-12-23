<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * LAB 9 – étape 5 : complète la table `categories` du LAB 8 (description + nom unique).
 *
 * Nouvelle migration plutôt qu'une modification de create_categories_table,
 * déjà exécutée sur les bases du LAB 8.
 */
return new class extends Migration
{
    /**
     * Ajoute la description facultative et l'index unique sur le nom.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            // Deux catégories ne peuvent pas porter le même nom (validé aussi par CategoryStoreRequest)
            $table->unique('name');
        });
    }

    /**
     * Retire l'index unique puis la colonne description.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn('description');
        });
    }
};
