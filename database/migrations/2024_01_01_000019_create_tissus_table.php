<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tissus', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('couleur')->nullable();
            $table->decimal('prix_metre', 10, 2)->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tissus');
    }
};
