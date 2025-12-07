<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class GameSettingsSeeder extends Seeder
{
    /**
     * Seed the game settings.
     */
    public function run(): void
    {
        $gameSettings = [
            // ============================================
            // BONUS QUOTIDIEN
            // ============================================
            [
                'key' => 'daily_bonus_base',
                'value' => '50',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Montant de base du bonus quotidien (en coins)'
            ],
            [
                'key' => 'daily_bonus_per_level',
                'value' => '5',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Coins supplémentaires par niveau pour le bonus quotidien'
            ],
            [
                'key' => 'daily_bonus_max',
                'value' => '100',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Montant maximum du bonus quotidien'
            ],

            // ============================================
            // FRAIS D'ENTRÉE DES ROOMS
            // ============================================
            [
                'key' => 'room_entry_fee_easy',
                'value' => '20',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Frais d\'entrée pour une room Easy (mise par défaut)'
            ],
            [
                'key' => 'room_entry_fee_advanced',
                'value' => '50',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Frais d\'entrée pour une room Advanced (mise par défaut)'
            ],
            [
                'key' => 'room_entry_fee_classic',
                'value' => '30',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Frais d\'entrée pour une room Classic (mise par défaut)'
            ],
            [
                'key' => 'room_entry_fee_custom',
                'value' => '0',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Frais d\'entrée pour une room Custom (mise par défaut)'
            ],
            [
                'key' => 'room_min_bet',
                'value' => '0',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Mise minimale pour créer une room'
            ],
            [
                'key' => 'room_max_bet',
                'value' => '1000',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Mise maximale pour créer une room'
            ],

            // ============================================
            // SYSTÈME DE GAINS (Aligné sur logique métier actuelle)
            // ============================================

            // MULTIPLICATEUR D'ALIGNEMENT (utilisé dans handleWin)
            // Le gain = mise × multiplicateur_alignement
            // Exemples: 3 alignés = 3x, 4 alignés = 4x, etc.
            [
                'key' => 'alignment_multiplier_3',
                'value' => '3',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Multiplicateur pour 3 alignés (gain = mise × 3)'
            ],
            [
                'key' => 'alignment_multiplier_4',
                'value' => '4',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Multiplicateur pour 4 alignés (gain = mise × 4)'
            ],
            [
                'key' => 'alignment_multiplier_5',
                'value' => '5',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Multiplicateur pour 5 alignés (gain = mise × 5)'
            ],
            [
                'key' => 'alignment_multiplier_6',
                'value' => '6',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Multiplicateur pour 6 alignés (gain = mise × 6)'
            ],
            [
                'key' => 'alignment_multiplier_7',
                'value' => '7',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Multiplicateur pour 7 alignés (gain = mise × 7)'
            ],

            // FRAIS DE TABLE (VICTOIRE) - Aligné sur calculateTableFee actuel
            [
                'key' => 'table_fee_0_49',
                'value' => '5',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 0-49 coins (victoire)'
            ],
            [
                'key' => 'table_fee_50_99',
                'value' => '10',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 50-99 coins (victoire)'
            ],
            [
                'key' => 'table_fee_100_199',
                'value' => '20',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 100-199 coins (victoire)'
            ],
            [
                'key' => 'table_fee_200_399',
                'value' => '40',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 200-399 coins (victoire)'
            ],
            [
                'key' => 'table_fee_400_699',
                'value' => '80',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 400-699 coins (victoire)'
            ],
            [
                'key' => 'table_fee_700_plus',
                'value' => '150',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 700+ coins (victoire)'
            ],

            // FRAIS DE TABLE (MATCH NUL) - 50% des frais normaux
            [
                'key' => 'draw_table_fee_0_49',
                'value' => '3',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 0-49 coins (match nul)'
            ],
            [
                'key' => 'draw_table_fee_50_99',
                'value' => '5',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 50-99 coins (match nul)'
            ],
            [
                'key' => 'draw_table_fee_100_199',
                'value' => '10',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 100-199 coins (match nul)'
            ],
            [
                'key' => 'draw_table_fee_200_399',
                'value' => '20',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 200-399 coins (match nul)'
            ],
            [
                'key' => 'draw_table_fee_400_699',
                'value' => '40',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 400-699 coins (match nul)'
            ],
            [
                'key' => 'draw_table_fee_700_plus',
                'value' => '75',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Frais de table pour mise 700+ coins (match nul)'
            ],

            // BONUS DE NIVEAU (Aligné sur LevelService::LEVELS)
            [
                'key' => 'level_1_win_bonus',
                'value' => '15',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Bonus coins pour victoire niveau 1 (Débutant)'
            ],
            [
                'key' => 'level_2_win_bonus',
                'value' => '25',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Bonus coins pour victoire niveau 2 (Intermédiaire)'
            ],
            [
                'key' => 'level_3_win_bonus',
                'value' => '40',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Bonus coins pour victoire niveau 3 (Avancé)'
            ],
            [
                'key' => 'level_4_win_bonus',
                'value' => '60',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Bonus coins pour victoire niveau 4 (Expert)'
            ],
            [
                'key' => 'level_5_win_bonus',
                'value' => '100',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Bonus coins pour victoire niveau 5 (Maître)'
            ],

            // PROGRESSION DE NIVEAU (Basé sur victoires)
            [
                'key' => 'level_2_wins_required',
                'value' => '10',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Victoires requises pour atteindre niveau 2'
            ],
            [
                'key' => 'level_3_wins_required',
                'value' => '25',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Victoires requises pour atteindre niveau 3'
            ],
            [
                'key' => 'level_4_wins_required',
                'value' => '50',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Victoires requises pour atteindre niveau 4'
            ],
            [
                'key' => 'level_5_wins_required',
                'value' => '100',
                'type' => 'integer',
                'group' => 'game_rewards',
                'description' => 'Victoires requises pour atteindre niveau 5'
            ],

            // ============================================
            // TIMEOUTS ET LIMITES
            // ============================================
            [
                'key' => 'default_turn_time_limit',
                'value' => '300',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Temps limite par défaut pour un tour (en secondes)'
            ],
            [
                'key' => 'min_turn_time_limit',
                'value' => '60',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Temps limite minimum pour un tour (en secondes)'
            ],
            [
                'key' => 'max_turn_time_limit',
                'value' => '600',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Temps limite maximum pour un tour (en secondes)'
            ],

            // ============================================
            // SYSTÈME DE PROGRESSION
            // ============================================
            [
                'key' => 'registration_bonus',
                'value' => '100',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Coins offerts lors de l\'inscription'
            ],

            // ============================================
            // POWER-UPS
            // ============================================
            [
                'key' => 'custom_mode_powerup_required',
                'value' => '1',
                'type' => 'integer',
                'group' => 'game',
                'description' => 'Nombre minimum de power-ups requis pour le mode custom'
            ],
        ];

        foreach ($gameSettings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        $this->command->info('✅ Game settings seeded successfully!');
        $this->command->info('📊 Total settings: ' . count($gameSettings));
    }
}
