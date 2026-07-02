<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ateliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('styliste_id')->constrained('users')->cascadeOnDelete();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('specialite')->nullable();   // ex: robes de mariée, tenues traditionnelles
            $table->string('categorie')->nullable();     // ex: haute couture, prêt-à-porter, retouches
            $table->string('ville')->nullable();
            $table->string('adresse')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('telephone')->nullable();
            $table->string('email')->nullable();
            $table->json('horaires')->nullable(); // ex: {"lundi":"8h-18h", ...}
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('logo')->nullable();
            $table->string('image_couverture')->nullable();
            $table->decimal('note_moyenne', 3, 2)->default(0);
            $table->unsignedInteger('nombre_avis')->default(0);
            // en_attente | valide | suspendu (modération par l'admin)
            $table->enum('statut', ['en_attente', 'valide', 'suspendu'])->default('en_attente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ateliers');
    }
};