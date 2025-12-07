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
        Schema::create('game_room_power_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_room_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Qui a utilisé
            $table->foreignId('power_up_id')->constrained()->onDelete('cascade');
            $table->integer('position')->nullable(); // Position ciblée (si applicable)
            $table->json('metadata')->nullable(); // Données supplémentaires
            $table->timestamp('used_at'); // Quand utilisé
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_room_power_ups');
    }
};
