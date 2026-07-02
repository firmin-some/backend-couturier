<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits_boutique', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atelier_id')->constrained('ateliers')->cascadeOnDelete();
            $table->string('nom');
            $table->text('description')->nullable();
            // tissu | accessoire | materiel
            $table->enum('categorie', ['tissu', 'accessoire', 'materiel']);
            $table->decimal('prix', 10, 2);
            $table->string('unite')->nullable(); // ex: mètre, pièce, rouleau
            $table->unsignedInteger('stock')->default(0);
            $table->string('image')->nullable();
            $table->boolean('disponible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produits_boutique');
    }
};