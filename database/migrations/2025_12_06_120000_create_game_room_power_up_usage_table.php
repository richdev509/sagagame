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
        Schema::create('game_room_power_up_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_room_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('power_up_slug'); // Slug du power-up utilisé
            $table->integer('usage_count')->default(1); // Nombre d'utilisations
            $table->timestamps();

            // Index pour recherche rapide (nom personnalisé pour éviter dépassement)
            $table->index(['game_room_id', 'user_id', 'power_up_slug'], 'grpu_usage_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_room_power_up_usage');
    }
};
