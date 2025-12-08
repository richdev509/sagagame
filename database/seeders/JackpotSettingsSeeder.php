<?php

namespace Database\Seeders;

use App\Models\JackpotSetting;
use Illuminate\Database\Seeder;

class JackpotSettingsSeeder extends Seeder
{
    /**
     * Seed jackpot settings - Paramètres pour les rooms cagnotte
     */
    public function run(): void
    {
        $settings = [
            // ============================================
            // FRAIS D'ENTRÉE CAGNOTTE
            // ============================================
            [
                'key' => 'jackpot_entry_fee',
                'value' => '50',
                'type' => 'integer',
                'description' => 'Frais d\'entrée pour rejoindre la cagnotte hebdomadaire (en coins)'
            ],
            [
                'key' => 'jackpot_min_entry_fee',
                'value' => '10',
                'type' => 'integer',
                'description' => 'Frais d\'entrée minimum autorisé pour la cagnotte'
            ],
            [
                'key' => 'jackpot_max_entry_fee',
                'value' => '1000',
                'type' => 'integer',
                'description' => 'Frais d\'entrée maximum autorisé pour la cagnotte'
            ],

            // ============================================
            // FRAIS DE TABLE CAGNOTTE (comme game_rooms)
            // ============================================
            [
                'key' => 'jackpot_table_fee_0_49',
                'value' => '5',
                'type' => 'integer',
                'description' => 'Frais de table pour mise 0-49 coins en mode cagnotte'
            ],
            [
                'key' => 'jackpot_table_fee_50_99',
                'value' => '10',
                'type' => 'integer',
                'description' => 'Frais de table pour mise 50-99 coins en mode cagnotte'
            ],
            [
                'key' => 'jackpot_table_fee_100_199',
                'value' => '20',
                'type' => 'integer',
                'description' => 'Frais de table pour mise 100-199 coins en mode cagnotte'
            ],
            [
                'key' => 'jackpot_table_fee_200_499',
                'value' => '50',
                'type' => 'integer',
                'description' => 'Frais de table pour mise 200-499 coins en mode cagnotte'
            ],
            [
                'key' => 'jackpot_table_fee_500_699',
                'value' => '100',
                'type' => 'integer',
                'description' => 'Frais de table pour mise 500-699 coins en mode cagnotte'
            ],
            [
                'key' => 'jackpot_table_fee_700_plus',
                'value' => '150',
                'type' => 'integer',
                'description' => 'Frais de table pour mise 700+ coins en mode cagnotte'
            ],

            // ============================================
            // DISTRIBUTION DU POT
            // ============================================
            [
                'key' => 'jackpot_platform_fee',
                'value' => '10',
                'type' => 'integer',
                'description' => 'Pourcentage prélevé par la plateforme sur chaque match (10% = profit)'
            ],
            [
                'key' => 'jackpot_pool_percentage',
                'value' => '90',
                'type' => 'integer',
                'description' => 'Pourcentage allant au prize pool de la cagnotte (90%)'
            ],

            // ============================================
            // DISTRIBUTION DES GAINS (TOP 10)
            // ============================================
            [
                'key' => 'jackpot_prize_rank_1',
                'value' => '40',
                'type' => 'integer',
                'description' => 'Pourcentage du prize pool pour le 1er (40%)'
            ],
            [
                'key' => 'jackpot_prize_rank_2',
                'value' => '25',
                'type' => 'integer',
                'description' => 'Pourcentage du prize pool pour le 2ème (25%)'
            ],
            [
                'key' => 'jackpot_prize_rank_3',
                'value' => '15',
                'type' => 'integer',
                'description' => 'Pourcentage du prize pool pour le 3ème (15%)'
            ],
            [
                'key' => 'jackpot_prize_rank_4_to_10',
                'value' => '2.5',
                'type' => 'float',
                'description' => 'Pourcentage du prize pool pour les rangs 4 à 10 (2.5% chacun)'
            ],

            // ============================================
            // SYSTÈME DE POINTS
            // ============================================
            [
                'key' => 'jackpot_points_win',
                'value' => '3',
                'type' => 'integer',
                'description' => 'Points gagnés pour une victoire en cagnotte'
            ],
            [
                'key' => 'jackpot_points_draw',
                'value' => '1',
                'type' => 'integer',
                'description' => 'Points gagnés pour un match nul en cagnotte'
            ],
            [
                'key' => 'jackpot_points_loss',
                'value' => '0',
                'type' => 'integer',
                'description' => 'Points gagnés pour une défaite en cagnotte'
            ],

            // ============================================
            // PÉRIODE DE LA CAGNOTTE
            // ============================================
            [
                'key' => 'jackpot_start_day',
                'value' => '1',
                'type' => 'integer',
                'description' => 'Jour de début de la cagnotte (1 = Lundi)'
            ],
            [
                'key' => 'jackpot_end_day',
                'value' => '5',
                'type' => 'integer',
                'description' => 'Jour de fin de la cagnotte (5 = Vendredi)'
            ],
            [
                'key' => 'jackpot_distribution_hour',
                'value' => '23',
                'type' => 'integer',
                'description' => 'Heure de distribution des gains (23 = 23h00)'
            ],

            // ============================================
            // LIMITES ET RÈGLES
            // ============================================
            [
                'key' => 'jackpot_min_players',
                'value' => '2',
                'type' => 'integer',
                'description' => 'Nombre minimum de joueurs pour distribuer la cagnotte'
            ],
            [
                'key' => 'jackpot_queue_timeout',
                'value' => '120',
                'type' => 'integer',
                'description' => 'Timeout de la file d\'attente en secondes (120s = 2min)'
            ],
            [
                'key' => 'jackpot_match_time_limit',
                'value' => '300',
                'type' => 'integer',
                'description' => 'Limite de temps par tour en secondes (300s = 5min)'
            ],
            [
                'key' => 'jackpot_enabled',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Activer/désactiver le système de cagnotte'
            ],
        ];

        foreach ($settings as $setting) {
            JackpotSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        $this->command->info('✅ Jackpot settings seeded successfully!');
        $this->command->info('🏆 Total jackpot settings: ' . count($settings));
    }
}
