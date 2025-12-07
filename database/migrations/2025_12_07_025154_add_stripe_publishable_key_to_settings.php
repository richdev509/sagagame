<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add Stripe publishable key setting
        Setting::create([
            'key' => 'stripe_publishable_key',
            'value' => env('STRIPE_PUBLISHABLE_KEY', ''),
            'type' => 'string',
            'description' => 'Stripe publishable key for frontend (pk_...)',
            'group' => 'payment',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Setting::where('key', 'stripe_publishable_key')->delete();
    }
};
