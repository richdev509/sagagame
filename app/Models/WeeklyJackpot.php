<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;
use App\Models\Setting;

class WeeklyJackpot extends Model
{
    protected $fillable = [
        'week_start',
        'week_end',
        'total_pool',
        'status',
        'total_matches',
        'total_players'
    ];

    protected $casts = [
        'week_start' => 'datetime',
        'week_end' => 'datetime',
        'total_pool' => 'integer',
        'total_matches' => 'integer',
        'total_players' => 'integer'
    ];

    public function leaderboard(): HasMany
    {
        return $this->hasMany(WeeklyLeaderboard::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(JackpotRoom::class);
    }

    /**
     * Obtenir ou créer la cagnotte active de la semaine
     */
    public static function current(): self
    {
        $now = Carbon::now();

        // Lundi 00:00 de cette semaine
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);

        // Vendredi 23:59:59 de cette semaine
        $weekEnd = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays(4)->endOfDay();

        $jackpot = self::where('status', 'active')
            ->where('week_start', '<=', $now)
            ->where('week_end', '>=', $now)
            ->first();

        if (!$jackpot) {
            $jackpot = self::create([
                'week_start' => $weekStart,
                'week_end' => $weekEnd,
                'total_pool' => 0,
                'status' => 'active',
                'total_matches' => 0,
                'total_players' => 0
            ]);
        }

        return $jackpot;
    }

    /**
     * Ajouter au pool de la cagnotte
     */
    public function addToPool(int $amount): void
    {
        $this->increment('total_pool', $amount);
        $this->increment('total_matches');
    }

    /**
     * Distribuer les prix aux top 10
     */
    public function distributePrizes(): void
    {
        $this->update(['status' => 'distributing']);

        // Obtenir le top 10
        $topPlayers = $this->leaderboard()
            ->orderBy('points', 'desc')
            ->orderBy('wins', 'desc')
            ->limit(10)
            ->get();

        if ($topPlayers->isEmpty()) {
            $this->update(['status' => 'distributed']);
            return;
        }

        // Distribution des pourcentages depuis les settings
        $distribution = [
            1 => (float) Setting::get('jackpot_distribution_rank_1', 40) / 100,
            2 => (float) Setting::get('jackpot_distribution_rank_2', 25) / 100,
            3 => (float) Setting::get('jackpot_distribution_rank_3', 15) / 100,
            4 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100,
            5 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100,
            6 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100,
            7 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100,
            8 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100,
            9 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100,
            10 => (float) Setting::get('jackpot_distribution_rank_4_10', 2.5) / 100
        ];

        foreach ($topPlayers as $index => $entry) {
            $rank = $index + 1;
            $percentage = $distribution[$rank] ?? 0;
            $prize = (int) ($this->total_pool * $percentage);

            // Mettre à jour le classement
            $entry->update([
                'rank' => $rank,
                'prize_won' => $prize
            ]);

            // Donner les coins au joueur
            $entry->user->increment('coins', $prize);
        }

        $this->update(['status' => 'distributed']);
    }

    /**
     * Vérifier si la cagnotte est expirée
     */
    public function isExpired(): bool
    {
        return Carbon::now()->greaterThan($this->week_end);
    }
}
