<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les bannières deviennent des publicités : affiche ou vidéo, emplacement
 * (accueil ou Immobilier), dates de campagne, destination dans l'app,
 * pop-up à l'ouverture et compteurs.
 *
 * Les bannières existantes restent dans le carrousel de l'accueil, en image,
 * sans dates et sans pop-up : rien ne change pour elles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            // Une pub vidéo prend l'affiche de sa vidéo : l'image devient facultative.
            $table->string('image_path')->nullable()->change();

            $table->string('media_type', 10)->default('image')->after('image_path');
            $table->foreignId('video_id')->nullable()->after('media_type')
                ->constrained('product_videos')->nullOnDelete();
            $table->string('placement', 30)->default('home_carousel')->after('video_id');
            $table->boolean('show_popup')->default(false)->after('placement');
            $table->timestamp('starts_at')->nullable()->after('show_popup');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->string('target_type', 20)->default('none')->after('link');
            $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
            $table->string('cta_label')->nullable()->after('target_id');
            $table->unsignedBigInteger('impressions_count')->default(0);
            $table->unsignedBigInteger('clicks_count')->default(0);

            $table->index(['placement', 'is_active']);
        });

        // Un lien saisi avant cette version reste la destination de la bannière.
        \Illuminate\Support\Facades\DB::table('banners')
            ->whereNotNull('link')->where('link', '!=', '')
            ->update(['target_type' => 'url']);
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex(['placement', 'is_active']);
            $table->dropConstrainedForeignId('video_id');
            $table->dropColumn([
                'media_type', 'placement', 'show_popup', 'starts_at', 'ends_at',
                'target_type', 'target_id', 'cta_label', 'impressions_count', 'clicks_count',
            ]);
        });
    }
};
