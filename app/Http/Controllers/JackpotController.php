<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\JackpotQueue;
use App\Models\JackpotRoom;
use App\Models\WeeklyJackpot;
use App\Models\WeeklyLeaderboard;
use App\Models\JackpotSetting;
use Carbon\Carbon;

class JackpotController extends Controller
{
    /**
     * Rejoindre la file d'attente
     */
    public function joinQueue(Request $request)
    {
        $user = $request->user();
        $entryFee = (int) JackpotSetting::get('jackpot_entry_fee', 50);
        $minFee = (int) JackpotSetting::get('jackpot_min_entry_fee', 20);
        $maxFee = (int) JackpotSetting::get('jackpot_max_entry_fee', 500);

        // Valider les limites des frais d'entrée
        if ($entryFee < $minFee || $entryFee > $maxFee) {
            return response()->json([
                'success' => false,
                'message' => "Les frais d'entrée doivent être entre {$minFee} et {$maxFee} coins"
            ], 400);
        }

        // Vérifier si le joueur a assez de coins
        if ($user->coins < $entryFee) {
            return response()->json([
                'success' => false,
                'message' => 'Pas assez de coins'
            ], 400);
        }

        // Nettoyer les anciennes entrées et utilisateurs déconnectés
        JackpotQueue::cleanupOld();

        return DB::transaction(function () use ($user, $entryFee) {
            // Vérifier si le joueur a déjà un match actif
            $activeMatch = JackpotRoom::where('status', 'playing')
                ->where(function($query) use ($user) {
                    $query->where('player1_id', $user->id)
                          ->orWhere('player2_id', $user->id);
                })
                ->exists();

            if ($activeMatch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous avez déjà un match en cours'
                ], 400);
            }

            // Supprimer toutes les anciennes entrées de ce joueur (au cas où)
            JackpotQueue::where('user_id', $user->id)->delete();

            // Ajouter à la queue
            $queueEntry = JackpotQueue::create([
                'user_id' => $user->id,
                'status' => 'waiting',
                'joined_at' => now()
            ]);

            // Chercher un adversaire avec lock pour éviter double-matching
            $opponent = JackpotQueue::where('user_id', '!=', $user->id)
                ->where('status', 'waiting')
                ->lockForUpdate()
                ->first();

            if ($opponent) {
                // Vérifier que les deux joueurs sont toujours actifs
                $user->refresh();
                $opponent->user->refresh();

                $fiveMinutesAgo = now()->subMinutes(5);
                if ($user->last_active < $fiveMinutesAgo || $opponent->user->last_active < $fiveMinutesAgo) {
                    // Un joueur est inactif, supprimer l'adversaire de la queue
                    if ($opponent->user->last_active < $fiveMinutesAgo) {
                        $opponent->delete();
                    }
                    return response()->json([
                        'success' => true,
                        'in_queue' => true,
                        'matched' => false,
                        'message' => 'En attente d\'un adversaire...'
                    ]);
                }

                // Créer le match
                $room = $this->createMatch($user, $opponent->user, $entryFee);

                // Supprimer immédiatement les deux entrées de la queue
                $queueEntry->delete();
                $opponent->delete();

                return response()->json([
                    'success' => true,
                    'matched' => true,
                    'room_id' => $room->id,
                    'room_code' => $room->code
                ]);
            }

            return response()->json([
                'success' => true,
                'in_queue' => true,
                'matched' => false
            ]);
        });
    }

    /**
     * Vérifier si un match a été trouvé
     */
    public function checkMatch(Request $request)
    {
        $user = $request->user();

        // Chercher directement si le joueur a une room active (plus besoin de vérifier queue)
        $room = JackpotRoom::where('status', 'playing')
            ->where(function($query) use ($user) {
                $query->where('player1_id', $user->id)
                      ->orWhere('player2_id', $user->id);
            })
            ->latest()
            ->first();

        if ($room) {
            return response()->json([
                'matched' => true,
                'room_id' => $room->id,
                'room_code' => $room->code
            ]);
        }

        return response()->json(['matched' => false]);
    }

    /**
     * Créer un match entre deux joueurs
     */
    private function createMatch($player1, $player2, int $entryFee)
    {
        // Re-vérifier que les deux joueurs ont assez de coins (protection)
        $player1->refresh();
        $player2->refresh();

        if ($player1->coins < $entryFee) {
            throw new \Exception("Player 1 n'a plus assez de coins");
        }

        if ($player2->coins < $entryFee) {
            throw new \Exception("Player 2 n'a plus assez de coins");
        }

        // Déduire les coins
        $player1->decrement('coins', $entryFee);
        $player2->decrement('coins', $entryFee);

        // Calculer les frais et le pool
        $totalPot = $entryFee * 2;
        $feePercentage = (int) JackpotSetting::get('jackpot_platform_fee', 10);
        $platformFee = (int) ($totalPot * ($feePercentage / 100));
        $poolAmount = $totalPot - $platformFee;

        // Obtenir la cagnotte active
        $jackpot = WeeklyJackpot::current();
        $jackpot->addToPool($poolAmount);

        // Créer la room
        $room = JackpotRoom::create([
            'code' => JackpotRoom::generateCode(),
            'weekly_jackpot_id' => $jackpot->id,
            'player1_id' => $player1->id,
            'player2_id' => $player2->id,
            'bet_amount' => $entryFee,
            'status' => 'playing',
            'current_turn' => 1,
            'move_count' => 0,
            'started_at' => now(),
            'turn_started_at' => now(),
            'player1_last_activity' => now(),
            'player2_last_activity' => now(),
            'time_limit' => 300
        ]);

        $room->initializeBoard();

        // Enregistrer le revenu de la plateforme
        \App\Models\PlatformRevenue::recordJackpotMatch(
            $jackpot->id,
            $room->id,
            $totalPot,
            $platformFee,
            $feePercentage
        );

        return $room;
    }

    /**
     * Heartbeat pour maintenir le joueur actif dans la queue
     */
    public function queueHeartbeat(Request $request)
    {
        $user = $request->user();

        $queueEntry = JackpotQueue::where('user_id', $user->id)
            ->where('status', 'waiting')
            ->first();

        if ($queueEntry) {
            // Mettre à jour le timestamp (last_active est géré par middleware)
            $queueEntry->touch();
            
            // Compter les joueurs en attente
            $waitingCount = JackpotQueue::where('status', 'waiting')
                ->where('user_id', '!=', $user->id)
                ->count();

            return response()->json([
                'success' => true,
                'in_queue' => true,
                'waiting_players' => $waitingCount
            ]);
        }

        return response()->json([
            'success' => false,
            'in_queue' => false
        ]);
    }

    /**
     * Quitter la file d'attente
     */
    public function leaveQueue(Request $request)
    {
        $user = $request->user();

        JackpotQueue::where('user_id', $user->id)
            ->where('status', 'waiting')
            ->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Obtenir la cagnotte actuelle
     */
    public function getCurrentJackpot()
    {
        $jackpot = WeeklyJackpot::current();

        return response()->json([
            'total_pool' => $jackpot->total_pool,
            'total_matches' => $jackpot->total_matches,
            'week_start' => $jackpot->week_start->format('Y-m-d'),
            'week_end' => $jackpot->week_end->format('Y-m-d'),
            'entry_fee' => (int) JackpotSetting::get('jackpot_entry_fee', 50)
        ]);
    }

    /**
     * Obtenir le classement
     */
    public function getLeaderboard()
    {
        $rankings = WeeklyLeaderboard::getCurrentRanking(10);

        return response()->json([
            'leaderboard' => $rankings->map(function($entry) {
                return [
                    'rank' => $entry->rank ?? 0,
                    'username' => $entry->user->username,
                    'points' => $entry->points,
                    'matches_played' => $entry->matches_played,
                    'wins' => $entry->wins,
                    'losses' => $entry->losses,
                    'draws' => $entry->draws
                ];
            })
        ]);
    }

    /**
     * Obtenir les détails d'une room
     */
    public function getRoom(Request $request, $id)
    {
        $user = $request->user();

        $room = JackpotRoom::with(['player1', 'player2', 'winner'])
            ->where('id', $id)
            ->where(function($query) use ($user) {
                $query->where('player1_id', $user->id)
                      ->orWhere('player2_id', $user->id);
            })
            ->firstOrFail();

        return response()->json([
            'id' => $room->id,
            'code' => $room->code,
            'status' => $room->status,
            'board' => $room->board,
            'current_turn' => $room->current_turn,
            'move_count' => $room->move_count,
            'player1_id' => $room->player1_id,
            'player2_id' => $room->player2_id,
            'my_id' => $user->id, // Ajouter l'ID de l'utilisateur actuel
            'my_symbol' => $room->player1_id === $user->id ? 1 : 2, // 1 = X, 2 = O
            'player1' => [
                'id' => $room->player1->id,
                'username' => $room->player1->username,
                'avatar' => $room->player1->avatar,
                'symbol' => 'X'
            ],
            'player2' => [
                'id' => $room->player2->id,
                'username' => $room->player2->username,
                'avatar' => $room->player2->avatar,
                'symbol' => 'O'
            ],
            'winner_id' => $room->winner_id,
            'alignment_length' => $room->alignment_length,
            'time_limit' => $room->time_limit,
            'turn_started_at' => $room->turn_started_at?->toIso8601String()
        ]);
    }

    /**
     * Faire un mouvement
     */
    public function makeMove(Request $request, $id)
    {
        $user = $request->user();

        $request->validate([
            'position' => 'required|integer|min:0|max:624'
        ]);

        return DB::transaction(function () use ($request, $id, $user) {
            $room = JackpotRoom::lockForUpdate()
                ->where('id', $id)
                ->where('status', 'playing')
                ->firstOrFail();

            // Vérifier que c'est le tour du joueur
            $isPlayer1 = $room->player1_id === $user->id;
            $isPlayer2 = $room->player2_id === $user->id;

            if (!$isPlayer1 && !$isPlayer2) {
                return response()->json(['error' => 'Non autorisé'], 403);
            }

            $expectedTurn = $isPlayer1 ? 1 : 2;
            if ($room->current_turn !== $expectedTurn) {
                return response()->json(['error' => 'Pas votre tour'], 400);
            }

            // Vérifier la case
            $position = $request->position;
            $board = $room->board;

            \Illuminate\Support\Facades\Log::info('🎯 Tentative de coup', [
                'position' => $position,
                'case_value' => $board[$position] ?? 'undefined',
                'is_null' => $board[$position] === null,
                'board_type' => gettype($board),
                'board_count' => count($board)
            ]);

            if ($board[$position] !== null) {
                \Illuminate\Support\Facades\Log::warning('❌ Case occupée refusée', [
                    'position' => $position,
                    'value' => $board[$position]
                ]);
                return response()->json(['error' => 'Case déjà occupée'], 400);
            }

            // Placer le symbole
            $symbol = $isPlayer1 ? 'X' : 'O';
            $board[$position] = $symbol;

            // LOG: État du board avant vérification
            $playerSymbols = array_keys(array_filter($board, fn($v) => $v === $symbol));
            \Illuminate\Support\Facades\Log::info('📍 COUP JOUÉ', [
                'position' => $position,
                'symbol' => $symbol,
                'total_symbols_player' => count($playerSymbols),
                'positions_player' => $playerSymbols
            ]);

            // Vérifier victoire pour le symbole qui vient de jouer
            $winner = $this->checkWinner($board, $symbol);

            \Illuminate\Support\Facades\Log::info('🔍 DEBUG Vérification victoire', [
                'position' => $position,
                'symbol' => $symbol,
                'winner_result' => $winner,
                'move_count' => $room->move_count + 1,
                'board_filled' => count(array_filter($board)),
                'positions_player' => $playerSymbols
            ]);

            if ($winner) {
                $room->update([
                    'board' => $board,
                    'status' => 'finished',
                    'winner_id' => $user->id,
                    'alignment_length' => $winner['length'],
                    'finished_at' => now()
                ]);

                // Ajouter points au classement (depuis settings)
                $winPoints = (int) JackpotSetting::get('jackpot_points_win', 3);
                $lossPoints = (int) JackpotSetting::get('jackpot_points_loss', 0);
                WeeklyLeaderboard::addPoints($user->id, $winPoints, 'win', $room->weekly_jackpot_id);
                WeeklyLeaderboard::addPoints($room->getOpponentId($user->id), $lossPoints, 'losse', $room->weekly_jackpot_id);

            } elseif ($room->move_count + 1 >= 625) {
                // Match nul (grille 25x25 = 625 cases)
                $room->update([
                    'board' => $board,
                    'status' => 'finished',
                    'winner_id' => null, // Pas de gagnant
                    'finished_at' => now()
                ]);

                // Ajouter points pour match nul (depuis settings)
                $drawPoints = (int) JackpotSetting::get('jackpot_points_draw', 1);
                WeeklyLeaderboard::addPoints($room->player1_id, $drawPoints, 'draw', $room->weekly_jackpot_id);
                WeeklyLeaderboard::addPoints($room->player2_id, $drawPoints, 'draw', $room->weekly_jackpot_id);

            } else {
                // Continuer le jeu
                $room->update([
                    'board' => $board,
                    'current_turn' => $isPlayer1 ? 2 : 1,
                    'move_count' => $room->move_count + 1,
                    'turn_started_at' => now(),
                    $isPlayer1 ? 'player1_last_activity' : 'player2_last_activity' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'board' => $room->fresh()->board,
                'status' => $room->status,
                'winner_id' => $room->winner_id
            ]);
        });
    }

    /**
     * Vérifier s'il y a 5 symboles alignés consécutifs (sans interruption)
     */
    private function checkWinner($board, $symbol)
    {
        $gridSize = 25;
        $requiredLength = 5;

        // Vérifier toutes les lignes horizontales
        for ($row = 0; $row < $gridSize; $row++) {
            $consecutiveCount = 0;
            for ($col = 0; $col < $gridSize; $col++) {
                $pos = $row * $gridSize + $col;
                if (isset($board[$pos]) && $board[$pos] === $symbol) {
                    $consecutiveCount++;
                    if ($consecutiveCount >= $requiredLength) {
                        \Illuminate\Support\Facades\Log::info('🏆 VICTOIRE - Horizontal', [
                            'row' => $row, 'col_end' => $col, 'count' => $consecutiveCount
                        ]);
                        return ['length' => $consecutiveCount];
                    }
                } else {
                    $consecutiveCount = 0; // Réinitialiser si interruption
                }
            }
        }

        // Vérifier toutes les colonnes verticales
        for ($col = 0; $col < $gridSize; $col++) {
            $consecutiveCount = 0;
            for ($row = 0; $row < $gridSize; $row++) {
                $pos = $row * $gridSize + $col;
                if (isset($board[$pos]) && $board[$pos] === $symbol) {
                    $consecutiveCount++;
                    if ($consecutiveCount >= $requiredLength) {
                        \Illuminate\Support\Facades\Log::info('🏆 VICTOIRE - Vertical', [
                            'col' => $col, 'row_end' => $row, 'count' => $consecutiveCount
                        ]);
                        return ['length' => $consecutiveCount];
                    }
                } else {
                    $consecutiveCount = 0;
                }
            }
        }

        // Vérifier diagonales ↘ (haut-gauche vers bas-droite)
        // Diagonales commençant par la première colonne
        for ($startRow = 0; $startRow < $gridSize; $startRow++) {
            $consecutiveCount = 0;
            for ($i = 0; $startRow + $i < $gridSize && $i < $gridSize; $i++) {
                $pos = ($startRow + $i) * $gridSize + $i;
                if (isset($board[$pos]) && $board[$pos] === $symbol) {
                    $consecutiveCount++;
                    if ($consecutiveCount >= $requiredLength) {
                        return ['length' => $consecutiveCount];
                    }
                } else {
                    $consecutiveCount = 0;
                }
            }
        }
        // Diagonales commençant par la première ligne (sauf coin déjà fait)
        for ($startCol = 1; $startCol < $gridSize; $startCol++) {
            $consecutiveCount = 0;
            for ($i = 0; $i < $gridSize && $startCol + $i < $gridSize; $i++) {
                $pos = $i * $gridSize + ($startCol + $i);
                if (isset($board[$pos]) && $board[$pos] === $symbol) {
                    $consecutiveCount++;
                    if ($consecutiveCount >= $requiredLength) {
                        return ['length' => $consecutiveCount];
                    }
                } else {
                    $consecutiveCount = 0;
                }
            }
        }

        // Vérifier diagonales ↙ (haut-droite vers bas-gauche)
        // Diagonales commençant par la première colonne
        for ($startRow = 0; $startRow < $gridSize; $startRow++) {
            $consecutiveCount = 0;
            for ($i = 0; $startRow + $i < $gridSize && $gridSize - 1 - $i >= 0; $i++) {
                $pos = ($startRow + $i) * $gridSize + ($gridSize - 1 - $i);
                if (isset($board[$pos]) && $board[$pos] === $symbol) {
                    $consecutiveCount++;
                    if ($consecutiveCount >= $requiredLength) {
                        return ['length' => $consecutiveCount];
                    }
                } else {
                    $consecutiveCount = 0;
                }
            }
        }
        // Diagonales commençant par la première ligne (sauf coin déjà fait)
        for ($startCol = $gridSize - 2; $startCol >= 0; $startCol--) {
            $consecutiveCount = 0;
            for ($i = 0; $i < $gridSize && $startCol - $i >= 0; $i++) {
                $pos = $i * $gridSize + ($startCol - $i);
                if (isset($board[$pos]) && $board[$pos] === $symbol) {
                    $consecutiveCount++;
                    if ($consecutiveCount >= $requiredLength) {
                        return ['length' => $consecutiveCount];
                    }
                } else {
                    $consecutiveCount = 0;
                }
            }
        }

        return null;
    }

    /**
     * Vérifier une ligne spécifique
     */
    private function checkLine($board, $positions)
    {
        $firstSymbol = $board[$positions[0]];

        if (!$firstSymbol) {
            return false;
        }

        foreach ($positions as $pos) {
            if (!isset($board[$pos]) || $board[$pos] !== $firstSymbol) {
                return false;
            }
        }

        return true;
    }

    /**
     * Vérifier l'activité des joueurs et gérer les déconnexions
     */
    public function checkPlayerActivity(Request $request, $id)
    {
        $user = $request->user();

        $room = JackpotRoom::with(['player1', 'player2'])
            ->where('id', $id)
            ->where('status', 'playing')
            ->where(function($query) use ($user) {
                $query->where('player1_id', $user->id)
                      ->orWhere('player2_id', $user->id);
            })
            ->first();

        if (!$room) {
            return response()->json(['error' => 'Room introuvable'], 404);
        }

        $now = now();
        $disconnectionThreshold = 30; // 30 secondes sans activité
        $gracePeriod = 60; // 60 secondes de grace period

        // Vérifier activité player1
        $player1Disconnected = $room->player1_last_activity 
            && $now->diffInSeconds($room->player1_last_activity) > $disconnectionThreshold;

        // Vérifier activité player2
        $player2Disconnected = $room->player2_last_activity 
            && $now->diffInSeconds($room->player2_last_activity) > $disconnectionThreshold;

        // Cas 1: Les deux joueurs déconnectés
        if ($player1Disconnected && $player2Disconnected) {
            if (!$room->grace_period_started_at) {
                $room->update([
                    'grace_period_started_at' => $now,
                    'disconnected_player' => 'both'
                ]);
            } elseif ($now->diffInSeconds($room->grace_period_started_at) >= $gracePeriod) {
                // Finaliser: les deux perdent, aucun point
                return $this->handleDisconnection($room, 'both');
            }
        }
        // Cas 2: Seulement player1 déconnecté
        elseif ($player1Disconnected && !$player2Disconnected) {
            if (!$room->grace_period_started_at) {
                $room->update([
                    'grace_period_started_at' => $now,
                    'disconnected_player' => 'player1'
                ]);
            } elseif ($now->diffInSeconds($room->grace_period_started_at) >= $gracePeriod) {
                // Player2 gagne par forfait
                return $this->handleDisconnection($room, 'player1');
            }
        }
        // Cas 3: Seulement player2 déconnecté
        elseif ($player2Disconnected && !$player1Disconnected) {
            if (!$room->grace_period_started_at) {
                $room->update([
                    'grace_period_started_at' => $now,
                    'disconnected_player' => 'player2'
                ]);
            } elseif ($now->diffInSeconds($room->grace_period_started_at) >= $gracePeriod) {
                // Player1 gagne par forfait
                return $this->handleDisconnection($room, 'player2');
            }
        }
        // Cas 4: Les deux connectés - réinitialiser grace period si elle était active
        else {
            if ($room->grace_period_started_at) {
                $room->update([
                    'grace_period_started_at' => null,
                    'disconnected_player' => null
                ]);
            }
        }

        // Calculer le temps restant de grace period
        $gracePeriodRemaining = null;
        if ($room->grace_period_started_at) {
            $elapsed = $now->diffInSeconds($room->grace_period_started_at);
            $gracePeriodRemaining = max(0, $gracePeriod - $elapsed);
        }

        return response()->json([
            'player1_connected' => !$player1Disconnected,
            'player2_connected' => !$player2Disconnected,
            'disconnected_player' => $room->disconnected_player,
            'grace_period_active' => $room->grace_period_started_at !== null,
            'grace_period_remaining' => $gracePeriodRemaining,
            'room_status' => $room->status
        ]);
    }

    /**
     * Finaliser le match en cas de déconnexion
     */
    protected function handleDisconnection(JackpotRoom $room, string $disconnectedPlayer)
    {
        return DB::transaction(function () use ($room, $disconnectedPlayer) {
            $drawPoints = (int) JackpotSetting::get('jackpot_points_draw', 1);
            $winPoints = (int) JackpotSetting::get('jackpot_points_win', 3);

            if ($disconnectedPlayer === 'both') {
                // Les deux déconnectés: aucun point, room fermée
                $room->update([
                    'status' => 'finished',
                    'winner_id' => null,
                    'finished_at' => now()
                ]);

                // Aucun point attribué

                return response()->json([
                    'status' => 'finished',
                    'reason' => 'both_disconnected',
                    'message' => 'Match annulé - Les deux joueurs déconnectés'
                ]);
            } elseif ($disconnectedPlayer === 'player1') {
                // Player1 déconnecté: Player2 gagne par forfait
                $room->update([
                    'status' => 'finished',
                    'winner_id' => $room->player2_id,
                    'finished_at' => now()
                ]);

                WeeklyLeaderboard::addPoints($room->player2_id, $winPoints, 'win', $room->weekly_jackpot_id);
                WeeklyLeaderboard::addPoints($room->player1_id, 0, 'losse', $room->weekly_jackpot_id);

                return response()->json([
                    'status' => 'finished',
                    'reason' => 'player1_disconnected',
                    'winner_id' => $room->player2_id,
                    'message' => 'Victoire par forfait - Adversaire déconnecté'
                ]);
            } else { // player2 déconnecté
                // Player2 déconnecté: Player1 gagne par forfait
                $room->update([
                    'status' => 'finished',
                    'winner_id' => $room->player1_id,
                    'finished_at' => now()
                ]);

                WeeklyLeaderboard::addPoints($room->player1_id, $winPoints, 'win', $room->weekly_jackpot_id);
                WeeklyLeaderboard::addPoints($room->player2_id, 0, 'losse', $room->weekly_jackpot_id);

                return response()->json([
                    'status' => 'finished',
                    'reason' => 'player2_disconnected',
                    'winner_id' => $room->player1_id,
                    'message' => 'Victoire par forfait - Adversaire déconnecté'
                ]);
            }
        });
    }
}
