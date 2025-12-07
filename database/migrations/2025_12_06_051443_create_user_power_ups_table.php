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
        Schema::create('user_power_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('power_up_id')->constrained()->onDelete('cascade');
            $table->integer('quantity')->default(1); // Nombre possédé
            $table->timestamps();

            // Un user ne peut avoir qu'une seule entrée par power-up
            $table->unique(['user_id', 'power_up_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_power_ups');
    }
};
