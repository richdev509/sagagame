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
        Schema::create('weekly_jackpots', function (Blueprint $table) {
            $table->id();
            $table->timestamp('week_start');
            $table->timestamp('week_end');
            $table->bigInteger('total_pool')->default(0);
            $table->enum('status', ['active', 'distributing', 'distributed'])->default('active');
            $table->integer('total_matches')->default(0);
            $table->integer('total_players')->default(0);
            $table->timestamps();
            
            $table->index(['status', 'week_start', 'week_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weekly_jackpots');
    }
};
