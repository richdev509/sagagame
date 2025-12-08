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

        // Vérifier si déjà en queue
        $existing = JackpotQueue::where('user_id', $user->id)
            ->where('status', 'waiting')
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'in_queue' => true,
                'message' => 'Déjà en file d\'attente'
            ]);
        }

        return DB::transaction(function () use ($user, $entryFee) {
            // Ajouter à la queue
            $queueEntry = JackpotQueue::create([
                'user_id' => $user->id,
                'status' => 'waiting',
                'joined_at' => now()
            ]);

            // Chercher un adversaire en ligne
            $opponent = JackpotQueue::findOpponent($user->id);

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

                // Marquer les deux entrées comme matchées
                $queueEntry->markMatched();
                $opponent->markMatched();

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

        $queueEntry = JackpotQueue::where('user_id', $user->id)
            ->where('status', 'matched')
            ->first();

        if ($queueEntry) {
            // Trouver la room créée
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
        }

        return response()->json(['matched' => false]);
    }

    /**
     * Créer un match entre deux joueurs
     */
    private function createMatch($player1, $player2, int $entryFee)
    {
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
}
