<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== VÉRIFICATION DES PARAMÈTRES ===\n\n";

$keys = [
    'alignment_multiplier_3',
    'alignment_multiplier_4',
    'alignment_multiplier_5',
    'level_1_win_bonus',
    'level_2_win_bonus',
    'level_3_win_bonus',
    'table_fee_0_49',
    'table_fee_50_99',
];

foreach ($keys as $key) {
    $setting = App\Models\Setting::where('key', $key)->first();
    if ($setting) {
        echo "$key = {$setting->value}\n";
    } else {
        echo "$key = NON TROUVÉ\n";
    }
}

echo "\n=== TOTAL GAME_REWARDS ===\n";
echo "Count: " . App\Models\Setting::where('group', 'game_rewards')->count() . "\n";
