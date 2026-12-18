<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('division_real_estate_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->string('listing_type', 30)->unique();
            $table->timestamps();
        });

        $division = DB::table('divisions')->where('type', 'real_estate')->orderBy('id')->first();
        if ($division) {
            foreach (['rent', 'land', 'sale'] as $type) {
                DB::table('division_real_estate_types')->insert([
                    'division_id' => $division->id, 'listing_type' => $type,
                    'created_at' => $division->created_at, 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('division_real_estate_types');
    }
};
