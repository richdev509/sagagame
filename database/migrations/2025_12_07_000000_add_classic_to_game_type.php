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
        // Modifier game_type pour inclure 'classic'
        DB::statement("ALTER TABLE game_rooms MODIFY game_type ENUM('easy', 'advanced', 'custom', 'classic') DEFAULT 'easy'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE game_rooms MODIFY game_type ENUM('easy', 'advanced', 'custom') DEFAULT 'easy'");
    }
};
