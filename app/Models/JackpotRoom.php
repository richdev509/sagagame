<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class JackpotRoom extends Model
{
    protected $fillable = [
        'code',
        'weekly_jackpot_id',
        'player1_id',
        'player2_id',
        'bet_amount',
        'status',
        'board',
        'current_turn',
        'winner_id',
        'alignment_length',
        'move_count',
        'started_at',
        'finished_at',
        'turn_started_at',
        'player1_last_activity',
        'player2_last_activity',
        'time_limit',
        'grace_period_started_at',
        'disconnected_player'
    ];

    protected $casts = [
        'board' => 'array',
        'current_turn' => 'integer',
        'bet_amount' => 'integer',
        'alignment_length' => 'integer',
        'move_count' => 'integer',
        'time_limit' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'turn_started_at' => 'datetime',
        'player1_last_activity' => 'datetime',
        'player2_last_activity' => 'datetime'
    ];

    public function jackpot(): BelongsTo
    {
        return $this->belongsTo(WeeklyJackpot::class, 'weekly_jackpot_id');
    }

    public function player1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * Générer un code unique
     */
    public static function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    /**
     * Initialiser le plateau 25x25 (tableau plat comme GameRoom)
     */
    public function initializeBoard(): void
    {
        // Créer un tableau plat de 625 cases (25x25)
        $board = array_fill(0, 625, null);

        $this->update(['board' => $board]);
    }

    /**
     * Obtenir l'ID de l'adversaire
     */
    public function getOpponentId(int $userId): ?int
    {
        if ($this->player1_id === $userId) {
            return $this->player2_id;
        }

        if ($this->player2_id === $userId) {
            return $this->player1_id;
        }

        return null;
    }

    /**
     * Obtenir le symbole du joueur
     */
    public function getPlayerSymbol(int $userId): ?string
    {
        if ($this->player1_id === $userId) {
            return 'X';
        }

        if ($this->player2_id === $userId) {
            return 'O';
        }

        return null;
    }
}
