<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class JackpotQueue extends Model
{
    protected $table = 'jackpot_queue';

    protected $fillable = [
        'user_id',
        'status',
        'joined_at',
        'matched_at'
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'matched_at' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Trouver un adversaire disponible et en ligne
     */
    public static function findOpponent(int $excludeUserId): ?self
    {
        return self::where('status', 'waiting')
            ->where('user_id', '!=', $excludeUserId)
            ->whereHas('user', function($query) {
                // Utilisateur actif dans les 5 dernières minutes
                $query->where('last_active', '>=', Carbon::now()->subMinutes(5));
            })
            ->oldest('joined_at')
            ->lockForUpdate()
            ->first();
    }

    /**
     * Nettoyer les entrées anciennes (timeout ou déconnectés)
     */
    public static function cleanupOld(): void
    {
        $timeout = Carbon::now()->subMinutes(2);

        // Supprimer les entrées expirées ou d'utilisateurs inactifs
        self::where('status', 'waiting')
            ->where(function($query) use ($timeout) {
                $query->where('joined_at', '<', $timeout)
                      ->orWhereHas('user', function($q) {
                          // Utilisateur inactif depuis plus de 5 minutes
                          $q->where('last_active', '<', Carbon::now()->subMinutes(5));
                      });
            })
            ->delete();
    }

    /**
     * Marquer comme matché
     */
    public function markMatched(): void
    {
        $this->update([
            'status' => 'matched',
            'matched_at' => now()
        ]);
    }
}
