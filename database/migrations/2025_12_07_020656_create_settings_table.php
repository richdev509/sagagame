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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, boolean, integer, json
            $table->text('description')->nullable();
            $table->string('group')->default('general'); // general, payment, game, etc.
            $table->timestamps();
        });

        // Insérer les paramètres par défaut pour les paiements
        DB::table('settings')->insert([
            // Stripe
            [
                'key' => 'stripe_enabled',
                'value' => 'false',
                'type' => 'boolean',
                'description' => 'Activer les paiements Stripe',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'stripe_mode',
                'value' => 'test',
                'type' => 'string',
                'description' => 'Mode Stripe (test ou live)',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'stripe_secret_key',
                'value' => '',
                'type' => 'string',
                'description' => 'Clé secrète Stripe (sk_test_... ou sk_live_...)',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'stripe_publishable_key',
                'value' => '',
                'type' => 'string',
                'description' => 'Clé publique Stripe (pk_test_... ou pk_live_...)',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'stripe_webhook_secret',
                'value' => '',
                'type' => 'string',
                'description' => 'Secret webhook Stripe (whsec_...)',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // MonCash
            [
                'key' => 'moncash_enabled',
                'value' => 'false',
                'type' => 'boolean',
                'description' => 'Activer les paiements MonCash',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'moncash_payment_url',
                'value' => '',
                'type' => 'string',
                'description' => 'URL de paiement MonCash configurée',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'moncash_merchant_id',
                'value' => '',
                'type' => 'string',
                'description' => 'ID du marchand MonCash',
                'group' => 'payment',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Général
            [
                'key' => 'app_name',
                'value' => 'JEXU',
                'type' => 'string',
                'description' => 'Nom de l\'application',
                'group' => 'general',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'maintenance_mode',
                'value' => 'false',
                'type' => 'boolean',
                'description' => 'Mode maintenance',
                'group' => 'general',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
