<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('atelier_id')->constrained('ateliers')->cascadeOnDelete();
            $table->foreignId('employe_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('modele_id')->nullable(); // lié au futur module Modèles (pas de contrainte pour l'instant)
            $table->string('modele'); // nom/description du modèle choisi ou proposé par le client
            $table->boolean('modele_propose_client')->default(false); // true si c'est le client qui a fourni son propre modèle
            $table->string('tissu')->nullable();
            $table->boolean('tissu_fourni_client')->default(true); // false si le client achète le tissu de l'atelier
            $table->text('description')->nullable();
            $table->decimal('prix_devis', 10, 2)->nullable(); // proposé par l'atelier avant validation
            $table->decimal('prix_total', 10, 2)->default(0); // prix final validé
            // en_attente_devis | devis_propose | validee | en_confection | pret | livre | annule
            $table->enum('statut', [
                'en_attente_devis', 'devis_propose', 'validee', 'en_confection', 'pret', 'livre', 'annule',
            ])->default('en_attente_devis');
            $table->date('date_commande');
            $table->date('date_livraison_prevue')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commandes');
    }
};