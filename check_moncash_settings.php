<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Paramètres MonCash dans la base de données ===\n";

$settings = App\Models\Setting::whereIn('key', [
    'moncash_enabled',
    'moncash_payment_url',
    'moncash_merchant_id'
])->get(['key', 'value']);

foreach($settings as $setting) {
    $value = $setting->value ?: '(vide)';
    echo "{$setting->key} = {$value}\n";
}

echo "\n=== Vérification de l'implémentation MonCash ===\n";

// Vérifier si le contrôleur a la méthode purchase
$controllerFile = 'app/Http/Controllers/CoinShopController.php';
if (file_exists($controllerFile)) {
    $content = file_get_contents($controllerFile);
    echo "✓ CoinShopController existe\n";

    if (strpos($content, 'function purchase') !== false) {
        echo "✓ Méthode purchase() existe\n";
    } else {
        echo "✗ Méthode purchase() manquante\n";
    }

    if (strpos($content, 'MonCash') !== false || strpos($content, 'moncash') !== false) {
        echo "✓ Références MonCash trouvées\n";
    } else {
        echo "✗ Aucune référence MonCash\n";
    }
}

// Vérifier les routes API
echo "\n=== Routes API ===\n";
$routeFile = 'routes/api.php';
if (file_exists($routeFile)) {
    $routes = file_get_contents($routeFile);
    if (strpos($routes, 'coin-shop/purchase') !== false) {
        echo "✓ Route POST /api/coin-shop/purchase existe\n";
    } else {
        echo "✗ Route purchase manquante\n";
    }
}
