<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Setting;

echo "=== TEST DE LA LOGIQUE DE JEU ===\n\n";

// Test 1: Multiplicateurs
echo "1. MULTIPLICATEURS D'ALIGNEMENT:\n";
for ($i = 3; $i <= 7; $i++) {
    $mult = Setting::get("alignment_multiplier_{$i}", $i);
    echo "   {$i} alignés: × {$mult}\n";
}

// Test 2: Frais de table (victoire)
echo "\n2. FRAIS DE TABLE (VICTOIRE):\n";
$bets = [30, 60, 150, 300, 500, 800];
foreach ($bets as $bet) {
    if ($bet >= 700) $fee = Setting::get('table_fee_700_plus', 150);
    elseif ($bet >= 400) $fee = Setting::get('table_fee_400_699', 80);
    elseif ($bet >= 200) $fee = Setting::get('table_fee_200_399', 40);
    elseif ($bet >= 100) $fee = Setting::get('table_fee_100_199', 20);
    elseif ($bet >= 50) $fee = Setting::get('table_fee_50_99', 10);
    else $fee = Setting::get('table_fee_0_49', 5);

    echo "   Mise {$bet} coins → Frais: {$fee} coins\n";
}

// Test 3: Bonus de niveau
echo "\n3. BONUS DE VICTOIRE PAR NIVEAU:\n";
for ($level = 1; $level <= 5; $level++) {
    $bonus = Setting::get("level_{$level}_win_bonus", 0);
    echo "   Niveau {$level}: +{$bonus} coins\n";
}

// Test 4: Progression de niveau
echo "\n4. PROGRESSION DE NIVEAU:\n";
for ($level = 2; $level <= 5; $level++) {
    $wins = Setting::get("level_{$level}_wins_required", 0);
    echo "   Niveau {$level}: {$wins} victoires requises\n";
}

// Test 5: Simulation de gain
echo "\n5. SIMULATION DE GAIN (Mise 50 coins, 5 alignés, Niveau 2):\n";
$bet = 50;
$alignment = 5;
$playerLevel = 2;

$totalTable = $bet * 2;
$multiplier = Setting::get("alignment_multiplier_{$alignment}", 5);
$grossWin = $totalTable * $multiplier;
$tableFee = Setting::get('table_fee_50_99', 10);
$levelBonus = Setting::get("level_{$playerLevel}_win_bonus", 0);
$netWin = $grossWin - $tableFee + $levelBonus;

echo "   Mise par joueur: {$bet} coins\n";
echo "   Mise totale table: {$totalTable} coins\n";
echo "   Multiplicateur (5 alignés): × {$multiplier}\n";
echo "   Gain brut: {$grossWin} coins\n";
echo "   Frais de table: -{$tableFee} coins\n";
echo "   Bonus niveau {$playerLevel}: +{$levelBonus} coins\n";
echo "   ----------------------------------------\n";
echo "   GAIN NET: {$netWin} coins\n";

echo "\n✅ Test terminé !\n";
