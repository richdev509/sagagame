<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameRoom extends Model
{
    protected $fillable = [
        'code',
        'name',
        'creator_id',
        'player1_id',
        'player2_id',
        'bet_amount',
        'status',
        'privacy',
        'game_type',
        'current_grid_size',
        'custom_grid_size',
        'time_limit',
        'alignment_length',
        'winner_id',
        'board',
        'current_turn',
        'move_count',
        'metadata',
        'started_at',
        'finished_at',
        'player1_last_activity',
        'player2_last_activity'
    ];

    protected $casts = [
        'board' => 'array',
        'metadata' => 'array',
        'bet_amount' => 'integer',
        'move_count' => 'integer',
        'current_grid_size' => 'integer',
        'custom_grid_size' => 'integer',
        'time_limit' => 'integer',
        'alignment_length' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'player1_last_activity' => 'datetime',
        'player2_last_activity' => 'datetime'
    ];

    // Relations
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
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

    // Générer un code unique pour la room
    public static function generateCode()
    {
        do {
            $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    // Initialiser le plateau de jeu
    public function initializeBoard()
    {
        // S'assurer que current_grid_size est bien chargé
        $this->refresh();

        // Déterminer la taille de la grille selon le mode
        $gridSize = $this->current_grid_size ?? 3;
        $totalCells = $gridSize * $gridSize;

        $this->board = array_fill(0, $totalCells, null);
        $this->current_turn = 'X';
        $this->move_count = 0;
        $this->save();
    }
}

