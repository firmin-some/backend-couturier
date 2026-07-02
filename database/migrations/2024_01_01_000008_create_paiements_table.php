<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->decimal('montant', 10, 2);
            // acompte | solde
            $table->enum('type', ['acompte', 'solde'])->default('acompte');
            $table->string('mode_paiement')->nullable(); // especes, mobile_money, carte...
            $table->enum('statut', ['en_attente', 'valide', 'echoue'])->default('valide');
            $table->string('reference_recu')->unique()->nullable();
            $table->date('date_paiement');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
