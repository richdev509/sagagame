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
        // Ajouter le paramètre stripe_mode dans la table settings
        DB::table('settings')->insert([
            'key' => 'stripe_mode',
            'value' => 'test',
            'type' => 'string',
            'description' => 'Mode Stripe (test ou live)',
            'group' => 'payment',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer le paramètre stripe_mode
        DB::table('settings')->where('key', 'stripe_mode')->delete();
    }
};
