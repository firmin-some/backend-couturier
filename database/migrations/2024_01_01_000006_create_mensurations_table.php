<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mensurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete();
            $table->decimal('tour_poitrine', 5, 2)->nullable();
            $table->decimal('tour_taille', 5, 2)->nullable();
            $table->decimal('tour_hanches', 5, 2)->nullable();
            $table->decimal('longueur', 5, 2)->nullable();
            $table->decimal('longueur_manches', 5, 2)->nullable();
            $table->decimal('epaule', 5, 2)->nullable();
            $table->json('autres_mesures')->nullable(); // mesures additionnelles libres
            $table->date('date_prise');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensurations');
    }
};
