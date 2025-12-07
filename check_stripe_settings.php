<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Paramètres Stripe dans la base de données ===\n";

$settings = App\Models\Setting::whereIn('key', [
    'stripe_enabled',
    'stripe_mode',
    'stripe_publishable_key',
    'stripe_secret_key'
])->get(['key', 'value']);

foreach($settings as $setting) {
    $value = $setting->value ?: '(vide)';
    if ($setting->key === 'stripe_publishable_key' && !empty($setting->value)) {
        $value = substr($setting->value, 0, 12) . '...';
    }
    if ($setting->key === 'stripe_secret_key' && !empty($setting->value)) {
        $value = substr($setting->value, 0, 12) . '...';
    }
    echo "{$setting->key} = {$value}\n";
}

echo "\n=== Test de l'endpoint API ===\n";

// Simuler la requête API
$publishableKey = App\Models\Setting::get('stripe_publishable_key') ?: config('services.stripe.key');
echo "publishable_key retourné par API: " . ($publishableKey ?: '(vide)') . "\n";
echo "Est vide? " . (empty($publishableKey) ? 'OUI' : 'NON') . "\n";
echo "Longueur: " . strlen($publishableKey ?? '') . "\n";
echo "Commence par pk_? " . (str_starts_with($publishableKey ?? '', 'pk_') ? 'OUI' : 'NON') . "\n";
