<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages « merci de patienter » envoyés au client depuis une fiche commande
 * du back-office : qui, quand, quel message, à quelle étape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_wait_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Historique : un compte du back-office n'est jamais supprimé, il est anonymisé.
            $table->foreignId('sent_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('template', 40);
            $table->string('note', 300)->nullable();
            $table->string('step', 60)->nullable();
            $table->foreignId('notification_id')->nullable()->constrained('notifications')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_wait_notices');
    }
};
