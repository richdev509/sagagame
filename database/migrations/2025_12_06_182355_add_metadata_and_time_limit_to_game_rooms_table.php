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
        Schema::table('game_rooms', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('board'); // Métadonnées pour mines, radar, etc.
            $table->integer('time_limit')->default(300)->after('custom_grid_size'); // Limite de temps en secondes
            $table->integer('alignment_length')->nullable()->after('time_limit'); // Nombre de symboles pour gagner (mode custom)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropColumn(['metadata', 'time_limit', 'alignment_length']);
        });
    }
};
