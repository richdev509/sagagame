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
        Schema::table('jackpot_rooms', function (Blueprint $table) {
            $table->timestamp('grace_period_started_at')->nullable()->after('turn_started_at');
            $table->string('disconnected_player', 10)->nullable()->after('grace_period_started_at'); // 'player1', 'player2', 'both'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jackpot_rooms', function (Blueprint $table) {
            $table->dropColumn(['grace_period_started_at', 'disconnected_player']);
        });
    }
};
