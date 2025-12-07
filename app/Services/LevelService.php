<?php

namespace App\Services;

use App\Models\User;
use App\Models\PowerUp;
use Illuminate\Support\Facades\DB;

class LevelService
{
    /**
     * Configuration des niveaux
     */
    private const LEVELS = [
        1 => ['wins_required' => 0, 'bonus' => 15, 'badge' => '🥉', 'name' => 'Débutant'],
        2 => ['wins_required' => 10, 'bonus' => 25, 'badge' => '🥈', 'name' => 'Intermédiaire'],
        3 => ['wins_required' => 25, 'bonus' => 40, 'badge' => '🥇', 'name' => 'Avancé'],
        4 => ['wins_required' => 50, 'bonus' => 60, 'badge' => '💎', 'name' => 'Expert'],
        5 => ['wins_required' => 100, 'bonus' => 100, 'badge' => '👑', 'name' => 'Maître'],
    ];

    /**
     * Récompenses par niveau (power-ups)
     */
    private const LEVEL_REWARDS = [
        2 => [
            ['slug' => 'bomb', 'quantity' => 2]
        ],
        3 => [
            ['slug' => 'drone', 'quantity' => 1],
            ['slug' => 'time_freeze', 'quantity' => 1]
        ],
        4 => [
            ['slug' => 'shield_bronze', 'quantity' => 2],
            ['slug' => 'radar', 'quantity' => 1]
        ],
        5 => [
            ['slug' => 'shield_gold', 'quantity' => 2],
            ['slug' => 'mine', 'quantity' => 1]
        ]
    ];

    /**
     * Obtenir le bonus de coins pour une victoire selon le niveau
     */
    public function getWinBonus(int $level): int
    {
        return \App\Models\Setting::get("level_{$level}_win_bonus", self::LEVELS[$level]['bonus'] ?? 0);
    }

    /**
     * Obtenir les infos d'un niveau
     */
    public function getLevelInfo(int $level): array
    {
        return self::LEVELS[$level] ?? self::LEVELS[1];
    }

    /**
     * Obtenir badge du niveau
     */
    public function getLevelBadge(int $level): string
    {
        return self::LEVELS[$level]['badge'] ?? '🥉';
    }

    /**
     * Vérifier et mettre à jour le niveau après une victoire
     */
    public function checkLevelUp(User $user): array
    {
        $result = [
            'leveled_up' => false,
            'new_level' => $user->level,
            'rewards' => []
        ];

        // Vérifier si le joueur peut monter de niveau
        $currentLevel = $user->level;
        $nextLevel = $currentLevel + 1;

        if ($nextLevel > 5) {
            return $result; // Niveau max atteint
        }

        $winsRequired = \App\Models\Setting::get("level_{$nextLevel}_wins_required", self::LEVELS[$nextLevel]['wins_required']);

        if ($user->wins >= $winsRequired) {
            // Montée de niveau !
            $user->level = $nextLevel;
            $user->save();

            $result['leveled_up'] = true;
            $result['new_level'] = $nextLevel;
            $result['level_name'] = self::LEVELS[$nextLevel]['name'];
            $result['badge'] = self::LEVELS[$nextLevel]['badge'];

            // Distribuer les récompenses
            if (isset(self::LEVEL_REWARDS[$nextLevel])) {
                $result['rewards'] = $this->giveRewards($user, $nextLevel);
            }
        }

        return $result;
    }

    /**
     * Donner les récompenses de niveau
     */
    private function giveRewards(User $user, int $level): array
    {
        $rewards = [];
        $rewardsConfig = self::LEVEL_REWARDS[$level] ?? [];

        foreach ($rewardsConfig as $reward) {
            $powerUp = PowerUp::where('slug', $reward['slug'])->first();

            if ($powerUp) {
                // Ajouter à l'inventaire
                for ($i = 0; $i < $reward['quantity']; $i++) {
                    DB::table('user_power_ups')->insert([
                        'user_id' => $user->id,
                        'power_up_id' => $powerUp->id,
                        'quantity' => 1,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }

                $rewards[] = [
                    'name' => $powerUp->name,
                    'icon' => $powerUp->icon,
                    'quantity' => $reward['quantity']
                ];
            }
        }

        return $rewards;
    }

    /**
     * Obtenir la progression du niveau actuel
     */
    public function getLevelProgress(User $user): array
    {
        $currentLevel = $user->level;
        $nextLevel = $currentLevel + 1;

        if ($nextLevel > 5) {
            return [
                'current_level' => $currentLevel,
                'wins' => $user->wins,
                'wins_required' => 0,
                'progress_percent' => 100,
                'max_level' => true
            ];
        }

        $currentLevelWins = \App\Models\Setting::get("level_{$currentLevel}_wins_required", self::LEVELS[$currentLevel]['wins_required']);
        $nextLevelWins = \App\Models\Setting::get("level_{$nextLevel}_wins_required", self::LEVELS[$nextLevel]['wins_required']);
        $winsInCurrentLevel = $user->wins - $currentLevelWins;
        $winsNeededForNext = $nextLevelWins - $currentLevelWins;
        $progressPercent = ($winsInCurrentLevel / $winsNeededForNext) * 100;

        return [
            'current_level' => $currentLevel,
            'wins' => $user->wins,
            'wins_in_level' => $winsInCurrentLevel,
            'wins_required' => $winsNeededForNext,
            'progress_percent' => round($progressPercent, 1),
            'max_level' => false
        ];
    }
}
