<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "\n=== PARAMÈTRES DE JEU ACTUELS ===\n\n";

$settings = App\Models\Setting::where('group', 'game')->orderBy('key')->get();

foreach($settings as $s) {
    echo str_pad($s->key, 35) . " = " . str_pad($s->value, 5) . " // " . $s->description . "\n";
}

echo "\n=== ANALYSE DES GAINS ===\n\n";

// Simuler différents scénarios
$betAmounts = [20, 50, 100, 200, 500];

echo "SCÉNARIO 1 : VICTOIRE (avec multiplicateur selon alignement)\n";
echo str_repeat("-", 80) . "\n";
foreach ($betAmounts as $bet) {
    echo "Mise: {$bet} coins\n";
    for ($align = 3; $align <= 7; $align++) {
        $winAmount = $bet * $align;
        echo "  - {$align} alignés: {$winAmount} coins\n";
    }
    echo "\n";
}

echo "\nSCÉNARIO 2 : MATCH NUL (remboursement)\n";
echo str_repeat("-", 80) . "\n";
$drawReturn = App\Models\Setting::get('draw_coins_return', 100);
foreach ($betAmounts as $bet) {
    $refund = $bet * ($drawReturn / 100);
    echo "Mise: {$bet} coins → Remboursement: {$refund} coins ({$drawReturn}%)\n";
}

echo "\n=== BONUS QUOTIDIEN PAR NIVEAU ===\n";
echo str_repeat("-", 80) . "\n";
$bonusBase = App\Models\Setting::get('daily_bonus_base', 50);
$bonusPerLevel = App\Models\Setting::get('daily_bonus_per_level', 5);
$bonusMax = App\Models\Setting::get('daily_bonus_max', 100);

for ($level = 1; $level <= 20; $level++) {
    $bonus = min($bonusBase + ($level * $bonusPerLevel), $bonusMax);
    echo "Niveau {$level}: {$bonus} coins\n";
    if ($bonus >= $bonusMax) {
        echo "(Plafond atteint à partir du niveau {$level})\n";
        break;
    }
}

echo "\n";
