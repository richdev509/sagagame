<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('power_ups', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Nom du power-up
            $table->string('slug')->unique(); // Identifiant unique (bombe, gel, etc.)
            $table->text('description'); // Description
            $table->enum('type', ['attack', 'defense', 'special']); // Type
            $table->integer('price'); // Prix en coins
            $table->string('icon')->nullable(); // Emoji ou icône
            $table->boolean('is_active')->default(true); // Disponible à l'achat
            $table->integer('usage_limit')->nullable(); // Limite d'utilisation par match (null = illimité)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('power_ups');
    }
};
