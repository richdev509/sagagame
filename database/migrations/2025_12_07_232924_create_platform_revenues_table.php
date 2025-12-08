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
        Schema::create('platform_revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_jackpot_id')->nullable()->constrained('weekly_jackpots')->onDelete('set null');
            $table->foreignId('jackpot_room_id')->nullable()->constrained('jackpot_rooms')->onDelete('set null');
            $table->string('source')->default('jackpot_match'); // jackpot_match, other_source
            $table->integer('amount')->default(0); // Montant des frais (10%)
            $table->integer('bet_amount')->default(0); // Mise totale du match
            $table->integer('fee_percentage')->default(10); // Pourcentage prélevé
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('weekly_jackpot_id');
            $table->index('source');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_revenues');
    }
};
