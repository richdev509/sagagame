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
        Schema::table('jackpot_queue', function (Blueprint $table) {
            // Supprimer la foreign key qui utilise l'index
            $table->dropForeign(['user_id']);

            // Supprimer l'ancienne contrainte unique sur user_id seul
            $table->dropUnique('jackpot_queue_user_id_unique');

            // Recréer la foreign key sans contrainte unique
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jackpot_queue', function (Blueprint $table) {
            // Supprimer la foreign key
            $table->dropForeign(['user_id']);

            // Remettre la contrainte unique
            $table->unique('user_id');

            // Recréer la foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
