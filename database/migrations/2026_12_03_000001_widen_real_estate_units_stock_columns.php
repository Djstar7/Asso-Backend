<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Terrain morcelable au m² : un lot de 1 m² répété sur toute la surface
 * (ex. 80 000 m²) dépasse le smallint (32 767). Passage en integer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('real_estate_units', function (Blueprint $table) {
            $table->integer('units_total')->default(1)->change();
            $table->integer('units_available')->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('real_estate_units', function (Blueprint $table) {
            $table->smallInteger('units_total')->default(1)->change();
            $table->smallInteger('units_available')->default(1)->change();
        });
    }
};
