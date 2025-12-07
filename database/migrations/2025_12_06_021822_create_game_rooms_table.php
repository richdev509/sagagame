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
        Schema::create('game_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique(); // Code de la room (ex: ABC123)
            $table->string('name'); // Nom de la room
            $table->foreignId('creator_id')->constrained('users')->onDelete('cascade'); // Créateur
            $table->foreignId('player1_id')->nullable()->constrained('users')->onDelete('set null'); // Joueur 1 (X)
            $table->foreignId('player2_id')->nullable()->constrained('users')->onDelete('set null'); // Joueur 2 (O)
            $table->integer('bet_amount')->default(0); // Mise en coins
            $table->enum('status', ['waiting', 'playing', 'finished'])->default('waiting'); // Statut
            $table->enum('privacy', ['public', 'private'])->default('public'); // Public/Privé
            $table->enum('game_type', ['easy', 'advanced'])->default('easy'); // Type: facile (3x3 fixe) ou avancé (upgrade grille)
            $table->integer('current_grid_size')->default(3); // Taille actuelle de la grille (3-7)
            $table->foreignId('winner_id')->nullable()->constrained('users')->onDelete('set null'); // Gagnant
            $table->json('board')->nullable(); // État du plateau (JSON)
            $table->string('current_turn')->nullable(); // Tour actuel (X ou O)
            $table->integer('move_count')->default(0); // Nombre de coups
            $table->timestamp('started_at')->nullable(); // Début de la partie
            $table->timestamp('finished_at')->nullable(); // Fin de la partie
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_rooms');
    }
};
