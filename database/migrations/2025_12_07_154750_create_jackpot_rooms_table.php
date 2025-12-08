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
        Schema::create('jackpot_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();
            $table->foreignId('weekly_jackpot_id')->constrained('weekly_jackpots')->onDelete('cascade');
            $table->foreignId('player1_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('player2_id')->constrained('users')->onDelete('cascade');
            $table->integer('bet_amount');
            $table->enum('status', ['playing', 'finished'])->default('playing');
            $table->json('board')->nullable();
            $table->string('current_turn', 1)->default('X');
            $table->foreignId('winner_id')->nullable()->constrained('users')->onDelete('set null');
            $table->integer('alignment_length')->nullable();
            $table->integer('move_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('turn_started_at')->nullable();
            $table->timestamp('player1_last_activity')->nullable();
            $table->timestamp('player2_last_activity')->nullable();
            $table->integer('time_limit')->default(300);
            $table->timestamps();

            $table->index(['status', 'weekly_jackpot_id']);
            $table->index('winner_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jackpot_rooms');
    }
};
