<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            // Modifier game_type pour inclure 'custom' et 'classic'
            DB::statement("ALTER TABLE game_rooms MODIFY game_type ENUM('easy', 'advanced', 'custom', 'classic') DEFAULT 'easy'");

            // Ajouter colonne pour la taille personnalisée (7-10)
            $table->integer('custom_grid_size')->nullable()->after('current_grid_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            DB::statement("ALTER TABLE game_rooms MODIFY game_type ENUM('easy', 'advanced') DEFAULT 'easy'");
            $table->dropColumn('custom_grid_size');
        });
    }
};
