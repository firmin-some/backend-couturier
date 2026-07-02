<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atelier_employes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atelier_id')->constrained('ateliers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('poste')->nullable(); // ex: couturier, vendeur, réceptionniste
            $table->date('date_embauche')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['atelier_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atelier_employes');
    }
};