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
        Schema::create('coin_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('reference_id')->unique(); // ID unique pour la transaction
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('coins_amount'); // Nombre de coins achetés
            $table->decimal('price', 10, 2); // Prix payé
            $table->string('currency', 3); // USD ou HTG
            $table->enum('payment_method', ['stripe', 'moncash']); // Méthode de paiement
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->string('transaction_id')->nullable(); // ID transaction du provider
            $table->text('payment_url')->nullable(); // URL de paiement externe
            $table->json('metadata')->nullable(); // Données supplémentaires
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('reference_id');
            $table->index('user_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coin_purchases');
    }
};
