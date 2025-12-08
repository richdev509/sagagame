<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Setting;

class WeeklyLeaderboard extends Model
{
    protected $table = 'weekly_leaderboard';

    protected $fillable = [
        'user_id',
        'weekly_jackpot_id',
        'points',
        'matches_played',
        'wins',
        'losses',
        'draws',
        'rank',
        'prize_won'
    ];

    protected $casts = [
        'points' => 'integer',
        'matches_played' => 'integer',
        'wins' => 'integer',
        'losses' => 'integer',
        'draws' => 'integer',
        'rank' => 'integer',
        'prize_won' => 'integer'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jackpot(): BelongsTo
    {
        return $this->belongsTo(WeeklyJackpot::class, 'weekly_jackpot_id');
    }

    /**
     * Ajouter des points pour une victoire
     */
    public static function addPoints(int $userId, int $points, string $result = 'win', ?int $jackpotId = null): void
    {
        $jackpotId = $jackpotId ?? WeeklyJackpot::current()->id;

        $entry = self::firstOrCreate(
            [
                'user_id' => $userId,
                'weekly_jackpot_id' => $jackpotId
            ],
            [
                'points' => 0,
                'matches_played' => 0,
                'wins' => 0,
                'losses' => 0,
                'draws' => 0
            ]
        );

        $entry->increment('points', $points);
        $entry->increment('matches_played');
        // Mapping: win->wins, losse->losses, draw->draws
        $entry->increment($result . 's');
    }

    /**
     * Obtenir le classement actuel
     */
    public static function getCurrentRanking(int $limit = 10)
    {
        $jackpot = WeeklyJackpot::current();

        return self::with('user')
            ->where('weekly_jackpot_id', $jackpot->id)
            ->orderBy('points', 'desc')
            ->orderBy('wins', 'desc')
            ->limit($limit)
            ->get();
    }
}
