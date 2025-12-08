<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformRevenue extends Model
{
    protected $fillable = [
        'weekly_jackpot_id',
        'jackpot_room_id',
        'source',
        'amount',
        'bet_amount',
        'fee_percentage',
        'description'
    ];

    protected $casts = [
        'amount' => 'integer',
        'bet_amount' => 'integer',
        'fee_percentage' => 'integer'
    ];

    public function weeklyJackpot(): BelongsTo
    {
        return $this->belongsTo(WeeklyJackpot::class);
    }

    public function jackpotRoom(): BelongsTo
    {
        return $this->belongsTo(JackpotRoom::class);
    }

    /**
     * Obtenir le total des revenus de la plateforme
     */
    public static function getTotalRevenue(): int
    {
        return self::sum('amount');
    }

    /**
     * Obtenir les revenus par cagnotte
     */
    public static function getRevenueByJackpot(int $jackpotId): int
    {
        return self::where('weekly_jackpot_id', $jackpotId)->sum('amount');
    }

    /**
     * Enregistrer un revenu de match jackpot
     */
    public static function recordJackpotMatch(int $jackpotId, int $roomId, int $betAmount, int $feeAmount, int $feePercentage): void
    {
        self::create([
            'weekly_jackpot_id' => $jackpotId,
            'jackpot_room_id' => $roomId,
            'source' => 'jackpot_match',
            'amount' => $feeAmount,
            'bet_amount' => $betAmount,
            'fee_percentage' => $feePercentage,
            'description' => "Frais de plateforme ({$feePercentage}%) sur match jackpot"
        ]);
    }
}
