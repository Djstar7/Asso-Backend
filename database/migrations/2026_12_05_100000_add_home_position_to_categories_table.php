<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catégories mises en tête de l'accueil : leurs produits passent avant les autres
 * dans le fil, dans l'ordre de home_position (1 = tout en haut). Vide = pas en tête.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedSmallInteger('home_position')->nullable()->after('is_library');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('home_position');
        });
    }
};
