<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\JackpotRoom;
use App\Models\JackpotQueue;
use Illuminate\Support\Facades\DB;

class CleanupAbandonedRooms extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jackpot:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nettoyer les rooms jackpot abandonnées et les entrées queue expirées';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧹 Nettoyage des rooms abandonnées...');

        // 1. Fermer les rooms "playing" sans activité depuis 10 minutes
        $tenMinutesAgo = now()->subMinutes(10);
        
        $abandonedRooms = JackpotRoom::where('status', 'playing')
            ->where(function($query) use ($tenMinutesAgo) {
                $query->where('player1_last_activity', '<', $tenMinutesAgo)
                      ->where('player2_last_activity', '<', $tenMinutesAgo);
            })
            ->orWhere(function($query) use ($tenMinutesAgo) {
                // Rooms créées mais jamais jouées
                $query->where('status', 'playing')
                      ->whereNull('player1_last_activity')
                      ->whereNull('player2_last_activity')
                      ->where('created_at', '<', $tenMinutesAgo);
            })
            ->get();

        foreach ($abandonedRooms as $room) {
            $room->update([
                'status' => 'finished',
                'finished_at' => now()
            ]);
            $this->line("  ❌ Room #{$room->id} fermée (abandonnée)");
        }

        // 2. Supprimer les entrées "matched" de la queue (plus de 60 secondes)
        $sixtySecondsAgo = now()->subSeconds(60);
        $deletedMatched = JackpotQueue::where('status', 'matched')
            ->where('updated_at', '<', $sixtySecondsAgo)
            ->delete();

        // 3. Supprimer les joueurs inactifs de la queue (plus de 30 secondes)
        $thirtySecondsAgo = now()->subSeconds(30);
        $deletedInactive = DB::table('jackpot_queue')
            ->join('users', 'jackpot_queue.user_id', '=', 'users.id')
            ->where('jackpot_queue.status', 'waiting')
            ->where('users.last_active', '<', $thirtySecondsAgo)
            ->delete();

        $this->info("✅ Nettoyage terminé:");
        $this->line("  • {$abandonedRooms->count()} rooms fermées");
        $this->line("  • {$deletedMatched} entrées 'matched' supprimées");
        $this->line("  • {$deletedInactive} joueurs inactifs retirés");

        return Command::SUCCESS;
    }
}
