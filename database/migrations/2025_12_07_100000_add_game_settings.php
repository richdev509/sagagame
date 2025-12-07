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
        // La table settings existe déjà, on ajoute juste les nouveaux paramètres de jeu
        // via le seeder GameSettingsSeeder
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rien à faire, on ne supprime pas les settings
    }
};
