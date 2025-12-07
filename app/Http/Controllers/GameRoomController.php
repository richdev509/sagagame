<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GameRoom;
use App\Models\Setting;
use App\Models\User;
use App\Services\LevelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GameRoomController extends Controller
{
    /**
     * Liste des rooms publiques disponibles
     */
    public function index()
    {
        $rooms = GameRoom::with(['creator', 'player1', 'player2'])
            ->where('status', 'waiting')
            ->where('privacy', 'public')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($room) {
                return [
                    'id' => $room->id,
                    'code' => $room->code,
                    'name' => $room->name,
                    'creator_username' => $room->creator->username,
                    'bet_amount' => $room->bet_amount,
                    'players_count' => ($room->player1_id ? 1 : 0) + ($room->player2_id ? 1 : 0),
                    'status' => $room->status,
                    'created_at' => $room->created_at->diffForHumans()
                ];
            });

        return response()->json($rooms);
    }

    /**
     * Obtenir la partie active du joueur
     */
    public function getActiveRoom()
    {
        $user = Auth::user();

        // Chercher une room où le joueur est player1 ou player2 et qui n'est pas terminée
        $room = GameRoom::with(['player1', 'player2'])
            ->where(function ($query) use ($user) {
                $query->where('player1_id', $user->id)
                      ->orWhere('player2_id', $user->id);
            })
            ->whereIn('status', ['waiting', 'playing'])
            ->first();

        if (!$room) {
            return response()->json(['room' => null]);
        }

        return response()->json([
            'room' => [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'bet_amount' => $room->bet_amount,
                'status' => $room->status,
                'game_type' => $room->game_type,
                'current_grid_size' => $room->current_grid_size,
                'time_limit' => $room->time_limit,
                'started_at' => $room->started_at,
                'player1' => $room->player1 ? ['id' => $room->player1->id, 'username' => $room->player1->username] : null,
                'player2' => $room->player2 ? ['id' => $room->player2->id, 'username' => $room->player2->username] : null,
                'board' => $room->board
            ]
        ]);
    }

    /**
     * Créer une nouvelle room
     */
    public function store(Request $request)
    {
        // Charger les limites depuis la DB
        $minBet = Setting::get('room_min_bet', 0);
        $maxBet = Setting::get('room_max_bet', 1000);
        $minTime = Setting::get('min_turn_time_limit', 60);
        $maxTime = Setting::get('max_turn_time_limit', 600);
        $defaultTime = Setting::get('default_turn_time_limit', 300);

        $request->validate([
            'name' => 'required|string|max:255',
            'bet_amount' => "nullable|integer|min:{$minBet}|max:{$maxBet}",
            'privacy' => 'required|in:public,private',
            'game_type' => 'required|in:easy,advanced,custom,classic',
            'custom_grid_size' => 'nullable|integer|min:7|max:10',
            'time_limit' => "nullable|integer|min:{$minTime}|max:{$maxTime}"
        ]);

        $user = Auth::user();

        // Restrictions pour le mode personnalisé
        if ($request->game_type === 'custom') {
            // Vérifier que le joueur possède au moins 1 power-up
            $minPowerUps = Setting::get('custom_mode_powerup_required', 1);
            $powerUpCount = $user->powerUps()->sum('quantity');
            if ($powerUpCount < $minPowerUps) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le mode personnalisé nécessite au moins ' . $minPowerUps . ' objet(s). Visitez la boutique pour en acheter.'
                ], 403);
            }
        }

        // Définir la mise selon le type de room (valeurs depuis la DB)
        $defaultBets = [
            'easy' => Setting::get('room_entry_fee_easy', 20),
            'advanced' => Setting::get('room_entry_fee_advanced', 50),
            'classic' => Setting::get('room_entry_fee_classic', 30),
            'custom' => Setting::get('room_entry_fee_custom', 0)
        ];

        $betAmount = $request->bet_amount ?? ($defaultBets[$request->game_type] ?? 20);

        // Vérifier que l'utilisateur a assez de coins si mise > 0
        if ($betAmount > 0 && $user->coins < $betAmount) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'avez pas assez de coins pour cette mise'
            ], 400);
        }

        // Déterminer la taille de grille initiale
        $initialGridSize = 3;
        $customGridSize = null;

        if ($request->game_type === 'custom') {
            $customGridSize = $request->custom_grid_size ?? 7;
            $initialGridSize = $customGridSize;
        } elseif ($request->game_type === 'classic') {
            $initialGridSize = 25;
            $customGridSize = 25;
        }

        $room = GameRoom::create([
            'code' => GameRoom::generateCode(),
            'name' => $request->name,
            'creator_id' => $user->id,
            'player1_id' => $user->id,
            'bet_amount' => $betAmount,
            'privacy' => $request->privacy,
            'game_type' => $request->game_type,
            'time_limit' => $request->time_limit ?? $defaultTime,
            'current_grid_size' => $initialGridSize,
            'custom_grid_size' => $customGridSize,
            'status' => 'waiting'
        ]);

        $room->initializeBoard();

        // Déduire les coins uniquement si mise > 0
        if ($betAmount > 0) {
            $user->decrement('coins', $betAmount);
        }

        return response()->json([
            'success' => true,
            'message' => 'Room créée avec succès',
            'room' => [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'bet_amount' => $room->bet_amount,
                'privacy' => $room->privacy,
                'game_type' => $room->game_type,
                'current_grid_size' => $room->current_grid_size,
                'time_limit' => $room->time_limit,
                'player1' => $user->username
            ]
        ], 201);
    }

    /**
     * Rejoindre une room
     */
    public function join(Request $request, $id)
    {
        $room = GameRoom::find($id);

        if (!$room || $room->status !== 'waiting') {
            return response()->json(['success' => false, 'message' => 'Room indisponible'], 400);
        }

        $user = Auth::user();

        if ($room->player1_id === $user->id) {
            return response()->json(['success' => false, 'message' => 'Vous êtes déjà dans cette room'], 400);
        }

        // Vérifier l'accès au mode personnalisé
        if ($room->game_type === 'custom') {
            $minPowerUps = Setting::get('custom_mode_powerup_required', 1);
            $powerUpCount = $user->powerUps()->sum('quantity');
            if ($powerUpCount < $minPowerUps) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le mode personnalisé nécessite au moins ' . $minPowerUps . ' objet(s). Visitez la boutique pour en acheter.'
                ], 403);
            }
        }

        if ($user->coins < $room->bet_amount) {
            return response()->json(['success' => false, 'message' => 'Pas assez de coins'], 400);
        }

        $room->update([
            'player2_id' => $user->id,
            'status' => 'playing',
            'started_at' => now(),
            'turn_started_at' => now(),
            'player1_last_activity' => now(),
            'player2_last_activity' => now()
        ]);

        // Déduire les coins uniquement si mise > 0
        if ($room->bet_amount > 0) {
            $user->decrement('coins', $room->bet_amount);
        }

        return response()->json([
            'success' => true,
            'message' => 'Room rejointe',
            'room' => [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'bet_amount' => $room->bet_amount,
                'game_type' => $room->game_type,
                'current_grid_size' => $room->current_grid_size,
                'time_limit' => $room->time_limit,
                'started_at' => $room->started_at,
                'player1' => $room->player1->username,
                'player2' => $user->username,
                'board' => $room->board,
                'current_turn' => $room->current_turn
            ]
        ]);
    }

    /**
     * Détails d'une room
     */
    public function show($id)
    {
        $room = GameRoom::with(['creator', 'player1', 'player2', 'winner'])->find($id);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room introuvable'], 404);
        }

        // Vérifier le timeout si la partie est en cours
        if ($room->status === 'playing' && $room->started_at) {
            $elapsedTime = now()->diffInSeconds($room->started_at);
            if ($elapsedTime > $room->time_limit) {
                // Temps écoulé - Match nul
                $result = $this->handleTimeout($room);

                // Recharger la room après le traitement du timeout
                $room = GameRoom::with(['creator', 'player1', 'player2', 'winner'])->find($id);
            }

            // Vérifier le timeout du tour (15s standard, 45s pour classic)
            if ($room->turn_started_at && $room->status === 'playing') {
                $turnStartedAt = \Carbon\Carbon::parse($room->turn_started_at);
                $now = now();
                $turnElapsed = (int) $turnStartedAt->diffInSeconds($now, false);
                $turnTimeLimit = ($room->game_type === 'classic') ? 45 : 30;

                \Log::info("🔍 CHECK TIMEOUT - Tour: {$room->current_turn}, Écoulé: {$turnElapsed}s, Limite: {$turnTimeLimit}s, Started: {$room->turn_started_at}");

                // Vérifier si Time Freeze est actif
                $metadata = is_array($room->metadata) ? $room->metadata : [];
                $freezeActive = isset($metadata['time_freeze']) && $metadata['time_freeze']['active'];

                \Log::info("🔍 Freeze actif: " . ($freezeActive ? 'OUI' : 'NON'));

                // Si freeze inactif ET timeout du tour dépassé → passer le tour
                if (!$freezeActive && $turnElapsed >= $turnTimeLimit) {
                    \Log::info("⏰ TIMEOUT DU TOUR DÉTECTÉ - Tour actuel: {$room->current_turn}, Temps écoulé: {$turnElapsed}s >= {$turnTimeLimit}s");

                    // Passer au joueur suivant
                    $previousTurn = $room->current_turn;
                    $room->current_turn = ($room->current_turn === 'X') ? 'O' : 'X';
                    $room->turn_started_at = now();
                    $saved = $room->save();

                    \Log::info("✅ Tour changé et sauvegardé (success: " . ($saved ? 'OUI' : 'NON') . "): {$previousTurn} → {$room->current_turn}");

                    // Recharger la room pour avoir les données à jour
                    $room = GameRoom::with(['creator', 'player1', 'player2', 'winner'])->find($id);
                }
            }

            // Vérifier déconnexion (30 secondes sans activité = déconnecté)
            $disconnectionTimeout = 30;
            $this->checkPlayerDisconnection($room, $disconnectionTimeout);

            // Recharger si la room a été modifiée
            if ($room->wasChanged()) {
                $room = GameRoom::with(['creator', 'player1', 'player2', 'winner'])->find($id);
            }
        }

        // Calculer le temps restant côté serveur
        $timeRemaining = $room->time_limit;
        if ($room->status === 'playing' && $room->started_at) {
            // Calculer le temps écoulé depuis started_at jusqu'à maintenant
            $startedAt = \Carbon\Carbon::parse($room->started_at);
            $now = now();
            $elapsedSeconds = (int) $startedAt->diffInSeconds($now, false);

            // Vérifier si un Time Freeze est actif ou a été utilisé
            $metadata = is_array($room->metadata) ? $room->metadata : [];
            $totalFreezeDuration = 0;

            if (isset($metadata['time_freeze'])) {
                $freezeData = $metadata['time_freeze'];
                $freezeEndTime = \Carbon\Carbon::parse($freezeData['end_time']);
                $freezeStartTime = \Carbon\Carbon::parse($freezeData['started_at']);

                if ($freezeData['active'] && $now->lessThan($freezeEndTime)) {
                    // Le freeze est toujours actif
                    // Retourner le temps au moment où le freeze a commencé (figé)
                    $elapsedBeforeFreeze = (int) $startedAt->diffInSeconds($freezeStartTime, false);
                    $timeRemaining = (int) max(0, $room->time_limit - $elapsedBeforeFreeze);
                } else {
                    // Le freeze est terminé ou n'est plus actif
                    if ($freezeData['active']) {
                        // Désactiver le freeze
                        $metadata['time_freeze']['active'] = false;
                        $room->metadata = $metadata;
                        $room->save();
                    }

                    // Calculer le temps en excluant TOUTE la durée du freeze
                    // Temps écoulé = (now - started_at) - durée_freeze
                    $freezeDuration = (int) ($freezeData['duration'] ?? 30);
                    $elapsedWithoutFreeze = $elapsedSeconds - $freezeDuration;
                    $timeRemaining = (int) max(0, $room->time_limit - $elapsedWithoutFreeze);
                }
            } else {
                // Pas de freeze actif ou utilisé
                $timeRemaining = (int) max(0, $room->time_limit - $elapsedSeconds);
            }
        }

        // Calculer le temps restant pour le tour actuel (30s standard, 45s pour classic)
        $turnTimeLimit = ($room->game_type === 'classic') ? 45 : 30;
        $turnTimeRemaining = $turnTimeLimit;
        if ($room->status === 'playing' && $room->turn_started_at) {
            $turnStartedAt = \Carbon\Carbon::parse($room->turn_started_at);
            $turnElapsed = (int) $turnStartedAt->diffInSeconds($now ?? now(), false);

            // Vérifier si Time Freeze est actif
            $metadata = is_array($room->metadata) ? $room->metadata : [];
            $freezeActive = isset($metadata['time_freeze']) && $metadata['time_freeze']['active'];

            if ($freezeActive) {
                // Si freeze actif, retourner le temps au moment du freeze
                $freezeStartTime = \Carbon\Carbon::parse($metadata['time_freeze']['started_at']);
                $turnElapsedBeforeFreeze = (int) $turnStartedAt->diffInSeconds($freezeStartTime, false);
                $turnTimeRemaining = (int) max(0, $turnTimeLimit - $turnElapsedBeforeFreeze);
            } else {
                // Calculer normalement en excluant la durée de freeze passée
                if (isset($metadata['time_freeze']) && !$metadata['time_freeze']['active']) {
                    $freezeDuration = (int) ($metadata['time_freeze']['duration'] ?? 30);
                    // Si le freeze a eu lieu pendant ce tour, ajuster
                    $freezeStartTime = \Carbon\Carbon::parse($metadata['time_freeze']['started_at']);
                    if ($turnStartedAt->lessThan($freezeStartTime)) {
                        // Le freeze a eu lieu pendant ce tour
                        $turnElapsed = max(0, $turnElapsed - $freezeDuration);
                    }
                }
                $turnTimeRemaining = (int) max(0, $turnTimeLimit - $turnElapsed);
            }
        }

        return response()->json([
            'id' => $room->id,
            'code' => $room->code,
            'name' => $room->name,
            'bet_amount' => $room->bet_amount,
            'status' => $room->status,
            'game_type' => $room->game_type,
            'current_grid_size' => $room->current_grid_size,
            'time_limit' => $room->time_limit,
            'time_remaining' => $timeRemaining,
            'turn_time_remaining' => $turnTimeRemaining,
            'started_at' => $room->started_at,
            'turn_started_at' => $room->turn_started_at,
            'board' => $room->board,
            'current_turn' => $room->current_turn,
            'metadata' => $room->metadata,
            'player1' => $room->player1 ? ['id' => $room->player1->id, 'username' => $room->player1->username] : null,
            'player2' => $room->player2 ? ['id' => $room->player2->id, 'username' => $room->player2->username] : null,
            'winner' => $room->winner ? ['id' => $room->winner->id, 'username' => $room->winner->username] : null
        ]);
    }

    /**
     * Heartbeat - Signaler que le joueur est toujours actif
     */
    public function heartbeat($id)
    {
        $room = GameRoom::find($id);
        $user = Auth::user();

        if (!$room || $room->status !== 'playing') {
            return response()->json(['success' => false, 'message' => 'Room indisponible'], 400);
        }

        $isPlayer1 = $room->player1_id === $user->id;
        $isPlayer2 = $room->player2_id === $user->id;

        if (!$isPlayer1 && !$isPlayer2) {
            return response()->json(['success' => false, 'message' => 'Vous n\'êtes pas dans cette room'], 403);
        }

        // Mettre à jour l'activité du joueur
        if ($isPlayer1) {
            $room->player1_last_activity = now();
        } else {
            $room->player2_last_activity = now();
        }

        $room->save();

        return response()->json(['success' => true]);
    }

    /**
     * Quitter/Supprimer une room
     */
    public function leave($id)
    {
        $room = GameRoom::find($id);
        $user = Auth::user();

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room introuvable'], 404);
        }

        // Si en attente (personne n'a encore rejoint) : remboursement sans pénalité
        if ($room->status === 'waiting' && $room->player1_id === $user->id) {
            $user->coins += $room->bet_amount;
            $user->save();
            $room->delete();
            return response()->json(['success' => true, 'message' => 'Room annulée - Mise remboursée']);
        }

        // Si en jeu (quelqu'un a rejoint) : celui qui quitte perd
        if ($room->status === 'playing') {
            $winnerId = ($room->player1_id === $user->id) ? $room->player2_id : $room->player1_id;
            $winner = User::find($winnerId);
            $loser = $user;

            // Le gagnant récupère le pot - frais (pas de multiplicateur ni bonus en cas d'abandon)
            $pot = $room->bet_amount * 2;
            $tableFee = $this->calculateTableFee($room->bet_amount, false, $room->game_type);
            $winAmount = $pot - $tableFee;

            $winner->coins += $winAmount;
            $winner->wins++;
            $winner->total_games++;
            $winner->save();

            // Le perdant perd sa mise
            $loser->losses++;
            $loser->total_games++;
            $loser->save();

            $room->update(['status' => 'finished', 'winner_id' => $winnerId, 'finished_at' => now()]);

            return response()->json(['success' => true, 'message' => 'Abandon - Défaite']);
        }

        return response()->json(['success' => false, 'message' => 'Impossible de quitter'], 400);
    }

    /**
     * Faire un coup
     */
    public function makeMove(Request $request, $id)
    {
        $room = GameRoom::find($id);
        $user = Auth::user();

        if (!$room || $room->status !== 'playing') {
            return response()->json(['success' => false, 'message' => 'Room indisponible'], 400);
        }

        $gridSize = $room->current_grid_size;
        $maxPosition = ($gridSize * $gridSize) - 1;

        $request->validate([
            'position' => "required|integer|min:0|max:{$maxPosition}"
        ]);

        // Vérifier que c'est le tour du joueur
        $isPlayer1 = $room->player1_id === $user->id;
        $isPlayer2 = $room->player2_id === $user->id;

        if (!$isPlayer1 && !$isPlayer2) {
            return response()->json(['success' => false, 'message' => 'Vous n\'êtes pas dans cette room'], 403);
        }

        $playerSymbol = $isPlayer1 ? 'X' : 'O';

        if ($room->current_turn !== $playerSymbol) {
            return response()->json(['success' => false, 'message' => 'Ce n\'est pas votre tour'], 400);
        }

        // Vérifier le timeout du tour AVANT de permettre le coup
        if ($room->turn_started_at) {
            $turnStartedAt = \Carbon\Carbon::parse($room->turn_started_at);
            $turnElapsed = (int) $turnStartedAt->diffInSeconds(now(), false);
            $turnTimeLimit = ($room->game_type === 'classic') ? 45 : 30;

            // Vérifier si Time Freeze est actif
            $metadata = is_array($room->metadata) ? $room->metadata : [];
            $freezeActive = isset($metadata['time_freeze']) && $metadata['time_freeze']['active'];

            // Si le tour a expiré et freeze inactif, refuser le coup
            if (!$freezeActive && $turnElapsed >= $turnTimeLimit) {
                \Log::info("⏰ COUP REFUSÉ - Timeout du tour dépassé: {$turnElapsed}s >= {$turnTimeLimit}s");

                // Forcer le changement de tour
                $room->current_turn = ($playerSymbol === 'X') ? 'O' : 'X';
                $room->turn_started_at = now();
                $room->save();

                return response()->json([
                    'success' => false,
                    'message' => 'Votre temps est écoulé ! Le tour est passé à l\'adversaire.',
                    'timeout' => true,
                    'current_turn' => $room->current_turn
                ], 400);
            }
        }

        // Vérifier le temps
        $elapsedTime = now()->diffInSeconds($room->started_at);
        if ($elapsedTime > $room->time_limit) {
            return $this->handleTimeout($room);
        }

        // Vérifier que la position est valide
        $board = $room->board;
        if ($board[$request->position] !== null) {
            return response()->json(['success' => false, 'message' => 'Case déjà occupée'], 400);
        }

        // Vérifier les mines
        $metadata = is_array($room->metadata) ? $room->metadata : [];
        $mines = $metadata['mines'] ?? [];

        // Vérifier si la position contient une mine (gérer ancien et nouveau format)
        $mineTriggered = false;
        $triggeredMineIndex = null;

        foreach ($mines as $index => $mine) {
            $minePosition = is_array($mine) ? $mine['position'] : $mine;
            if ($minePosition === $request->position) {
                $mineTriggered = true;
                $triggeredMineIndex = $index;
                break;
            }
        }

        if ($mineTriggered) {
            // Mine déclenchée ! Le joueur perd son tour et son symbole n'est pas placé
            // Retirer la mine
            unset($mines[$triggeredMineIndex]);
            $metadata['mines'] = array_values($mines);
            $room->metadata = $metadata;
            $room->current_turn = ($playerSymbol === 'X') ? 'O' : 'X'; // Changer de tour
            $room->turn_started_at = now(); // Reset timer du tour
            $room->save();

            return response()->json([
                'success' => false,
                'message' => '💥 MINE ! Vous avez déclenché une mine et perdu votre tour !',
                'mine_triggered' => true,
                'board' => $board,
                'current_turn' => $room->current_turn
            ], 400);
        }

        // Placer le symbole
        $board[$request->position] = $playerSymbol;
        $room->board = $board;
        $room->move_count++;
        $room->current_turn = ($playerSymbol === 'X') ? 'O' : 'X';
        $room->turn_started_at = now(); // Reset timer du tour
        $room->save();

        // Vérifier victoire selon les règles d'alignement
        $winResult = $this->checkAdvancedWinner($board, $gridSize, $room->game_type);

        if ($winResult) {
            return $this->handleWin($room, $winResult['winner'], $winResult['alignment_length'], $board);
        }

        // Vérifier match nul
        $totalCells = $gridSize * $gridSize;
        $filledCells = count(array_filter($board, fn($cell) => $cell !== null));

        Log::info("Match nul check", [
            'game_type' => $room->game_type,
            'grid_size' => $gridSize,
            'total_cells' => $totalCells,
            'filled_cells' => $filledCells,
            'should_upgrade' => ($room->game_type === 'advanced' && $gridSize < 7)
        ]);

        if ($filledCells >= $totalCells) {
            // Mode avancé : upgrade la grille (pas en mode custom)
            if ($room->game_type === 'advanced' && $gridSize < 7) {
                Log::info("Upgrading grid from {$gridSize} to " . ($gridSize + 1));
                return $this->upgradeGrid($room, $board);
            }

            // Match nul final (mode easy ou custom ou advanced à 7x7)
            Log::info("Match nul final - game over");
            return $this->handleDraw($room, $board);
        }

        return response()->json([
            'success' => true,
            'game_over' => false,
            'board' => $board,
            'current_turn' => $room->current_turn,
            'move_count' => $room->move_count,
            'grid_size' => $gridSize,
            'elapsed_time' => $elapsedTime
        ]);
    }

    /**
     * Vérifier victoire avec règles avancées
     */
    private function checkAdvancedWinner($board, $gridSize, $gameType)
    {
        if ($gameType === 'easy') {
            // Mode facile : 3 alignés sur 3x3
            $winner = $this->checkAlignment($board, 3, 3, false);
            return $winner ? ['winner' => $winner, 'alignment_length' => 3] : null;
        }

        if ($gameType === 'classic') {
            // Mode classic 25×25 : 5 alignés pour gagner
            $winner = $this->checkAlignment($board, 25, 5, false);
            return $winner ? ['winner' => $winner, 'alignment_length' => 5] : null;
        }

        if ($gameType === 'custom') {
            // Mode custom : alignement flexible MAIS COMPLET
            // L'alignement doit être consécutif sur toute sa longueur
            // 7×7 = 5 alignés consécutifs, 8×8 = 6, 9×9 = 7, 10×10 = 8
            // Objectif : plus de possibilités qu'avec alignement complet, mais power-ups restent essentiels
            $requiredLength = match($gridSize) {
                7 => 5,
                8 => 6,
                9 => 7,
                10 => 8,
                default => $gridSize
            };

            // checkAlignment vérifie automatiquement la continuité des alignements
            $winner = $this->checkAlignment($board, $gridSize, $requiredLength, false);
            return $winner ? ['winner' => $winner, 'alignment_length' => $requiredLength] : null;
        }

        // Mode avancé : règles complexes avec alternatives "sans coins"
        $corners = $this->getCorners($gridSize);

        switch ($gridSize) {
            case 3:
                // 3×3 : 3 alignés classiques
                $winner = $this->checkAlignment($board, 3, 3, false);
                return $winner ? ['winner' => $winner, 'alignment_length' => 3] : null;

            case 4:
                // 4×4 : 4 alignés classiques OU 3 alignés sans coins
                // Essayer d'abord 4 alignés classiques
                $winner = $this->checkAlignment($board, 4, 4, false);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 4];
                }
                // Ensuite 3 alignés sans coins
                $winner = $this->checkAlignment($board, 4, 3, true, $corners);
                return $winner ? ['winner' => $winner, 'alignment_length' => 3] : null;

            case 5:
                // 5×5 : 5 alignés classiques OU 3-4 alignés sans coins
                $winner = $this->checkAlignment($board, 5, 5, false);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 5];
                }
                $winner = $this->checkAlignment($board, 5, 4, true, $corners);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 4];
                }
                $winner = $this->checkAlignment($board, 5, 3, true, $corners);
                return $winner ? ['winner' => $winner, 'alignment_length' => 3] : null;

            case 6:
                // 6×6 : 6 alignés classiques OU 3-4-5 alignés sans coins
                $winner = $this->checkAlignment($board, 6, 6, false);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 6];
                }
                $winner = $this->checkAlignment($board, 6, 5, true, $corners);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 5];
                }
                $winner = $this->checkAlignment($board, 6, 4, true, $corners);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 4];
                }
                $winner = $this->checkAlignment($board, 6, 3, true, $corners);
                return $winner ? ['winner' => $winner, 'alignment_length' => 3] : null;

            case 7:
                // 7×7 : pareil que 6×6
                $winner = $this->checkAlignment($board, 7, 7, false);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 7];
                }
                $winner = $this->checkAlignment($board, 7, 6, true, $corners);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 6];
                }
                $winner = $this->checkAlignment($board, 7, 5, true, $corners);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 5];
                }
                $winner = $this->checkAlignment($board, 7, 4, true, $corners);
                if ($winner) {
                    return ['winner' => $winner, 'alignment_length' => 4];
                }
                $winner = $this->checkAlignment($board, 7, 3, true, $corners);
                return $winner ? ['winner' => $winner, 'alignment_length' => 3] : null;

            case 8:
                // 8×8 : 8 alignés classiques OU 3-7 alignés sans coins
                $winner = $this->checkAlignment($board, 8, 8, false);
                if ($winner) return ['winner' => $winner, 'alignment_length' => 8];

                for ($len = 7; $len >= 3; $len--) {
                    $winner = $this->checkAlignment($board, 8, $len, true, $corners);
                    if ($winner) return ['winner' => $winner, 'alignment_length' => $len];
                }
                return null;

            case 9:
                // 9×9 : 9 alignés classiques OU 3-8 alignés sans coins
                $winner = $this->checkAlignment($board, 9, 9, false);
                if ($winner) return ['winner' => $winner, 'alignment_length' => 9];

                for ($len = 8; $len >= 3; $len--) {
                    $winner = $this->checkAlignment($board, 9, $len, true, $corners);
                    if ($winner) return ['winner' => $winner, 'alignment_length' => $len];
                }
                return null;

            case 10:
                // 10×10 : 10 alignés classiques OU 3-9 alignés sans coins
                $winner = $this->checkAlignment($board, 10, 10, false);
                if ($winner) return ['winner' => $winner, 'alignment_length' => 10];

                for ($len = 9; $len >= 3; $len--) {
                    $winner = $this->checkAlignment($board, 10, $len, true, $corners);
                    if ($winner) return ['winner' => $winner, 'alignment_length' => $len];
                }
                return null;

            default:
                return null;
        }
    }

    /**
     * Obtenir les positions des coins
     */
    private function getCorners($gridSize)
    {
        return [
            0,                              // Coin haut-gauche
            $gridSize - 1,                  // Coin haut-droite
            $gridSize * ($gridSize - 1),    // Coin bas-gauche
            ($gridSize * $gridSize) - 1     // Coin bas-droite
        ];
    }

    /**
     * Obtenir l'alignement requis selon la taille (pour affichage)
     */
    private function getRequiredAlignment($gridSize)
    {
        switch ($gridSize) {
            case 3: return "3 alignés";
            case 4: return "4 ou 3 sans coins";
            case 5: return "5 ou 3-4 sans coins";
            case 6: return "6 ou 3-5 sans coins";
            case 7: return "7 ou 3-6 sans coins";
            case 8: return "8 ou 3-7 sans coins";
            case 9: return "9 ou 3-8 sans coins";
            case 10: return "10 ou 3-9 sans coins";
            default: return "3 alignés";
        }
    }

    /**
     * Vérifier alignement
     */
    private function checkAlignment($board, $gridSize, $requiredLength, $excludeCorners = false, $corners = [])
    {
        // Vérifier lignes
        for ($row = 0; $row < $gridSize; $row++) {
            for ($col = 0; $col <= $gridSize - $requiredLength; $col++) {
                $positions = [];
                for ($i = 0; $i < $requiredLength; $i++) {
                    $positions[] = $row * $gridSize + $col + $i;
                }

                if ($this->checkLine($board, $positions, $corners)) {
                    return $board[$positions[0]];
                }
            }
        }

        // Vérifier colonnes
        for ($col = 0; $col < $gridSize; $col++) {
            for ($row = 0; $row <= $gridSize - $requiredLength; $row++) {
                $positions = [];
                for ($i = 0; $i < $requiredLength; $i++) {
                    $positions[] = ($row + $i) * $gridSize + $col;
                }

                if ($this->checkLine($board, $positions, $corners)) {
                    return $board[$positions[0]];
                }
            }
        }

        // Vérifier diagonales ↘
        for ($row = 0; $row <= $gridSize - $requiredLength; $row++) {
            for ($col = 0; $col <= $gridSize - $requiredLength; $col++) {
                $positions = [];
                for ($i = 0; $i < $requiredLength; $i++) {
                    $positions[] = ($row + $i) * $gridSize + ($col + $i);
                }

                if ($this->checkLine($board, $positions, $corners)) {
                    return $board[$positions[0]];
                }
            }
        }

        // Vérifier diagonales ↙
        for ($row = 0; $row <= $gridSize - $requiredLength; $row++) {
            for ($col = $requiredLength - 1; $col < $gridSize; $col++) {
                $positions = [];
                for ($i = 0; $i < $requiredLength; $i++) {
                    $positions[] = ($row + $i) * $gridSize + ($col - $i);
                }

                if ($this->checkLine($board, $positions, $corners)) {
                    return $board[$positions[0]];
                }
            }
        }

        return null;
    }

    /**
     * Vérifier une ligne spécifique
     */
    private function checkLine($board, $positions, $corners)
    {
        $firstSymbol = $board[$positions[0]];

        if (!$firstSymbol) {
            return false;
        }

        foreach ($positions as $pos) {
            if (in_array($pos, $corners) || $board[$pos] !== $firstSymbol) {
                return false;
            }
        }

        return true;
    }

    /**
     * Gérer la victoire
     */
    private function handleWin($room, $winner, $alignmentLength, $board)
    {
        $winnerId = ($winner === 'X') ? $room->player1_id : $room->player2_id;
        $loserId = ($winner === 'X') ? $room->player2_id : $room->player1_id;

        $winnerUser = User::find($winnerId);
        $loserUser = User::find($loserId);

        // Calcul du gain selon l'alignement (depuis paramètres configurables)
        $pot = $room->bet_amount * 2; // Pot total (2 joueurs ont misé)
        $multiplier = Setting::get("alignment_multiplier_{$alignmentLength}", $alignmentLength);
        $grossWin = $pot * $multiplier; // Gain brut = pot × multiplicateur

        // Frais de table dynamiques selon la mise
        $tableFee = $this->calculateTableFee($room->bet_amount, false, $room->game_type);

        // Bonus de niveau via LevelService
        $levelService = new LevelService();
        $levelBonus = $levelService->getWinBonus($winnerUser->level);

        // Gain net = gain brut - frais + bonus
        $netWinAmount = $grossWin - $tableFee + $levelBonus;

        $levelUpData = null;

        DB::transaction(function () use ($winnerUser, $loserUser, $netWinAmount, $room, $winnerId, $alignmentLength, $levelService, &$levelUpData) {
            $winnerUser->coins += $netWinAmount;
            $winnerUser->wins++;
            $winnerUser->total_games++;
            $winnerUser->save();

            // Vérifier montée de niveau
            $levelUpData = $levelService->checkLevelUp($winnerUser);

            $loserUser->losses++;
            $loserUser->total_games++;
            $loserUser->save();

            $room->status = 'finished';
            $room->winner_id = $winnerId;
            $room->alignment_length = $alignmentLength;
            $room->finished_at = now();
            $room->save();
        });

        $response = [
            'success' => true,
            'game_over' => true,
            'winner' => $winner,
            'winner_username' => $winnerUser->username,
            'alignment_length' => $alignmentLength,
            'win_amount' => $netWinAmount,
            'level_bonus' => $levelBonus,
            'table_fee' => $tableFee,
            'board' => $board,
            'grid_size' => $room->current_grid_size,
            'message' => "{$winnerUser->username} gagne avec un alignement de {$alignmentLength} ! (+{$netWinAmount} coins)"
        ];

        // Ajouter infos de montée de niveau si applicable
        if ($levelUpData && $levelUpData['leveled_up']) {
            $response['level_up'] = $levelUpData;
        }

        return response()->json($response);
    }

    /**
     * Gérer le match nul
     */
    private function handleDraw($room, $board)
    {
        // Frais de table dynamiques pour match nul selon la mise
        $tableFee = $this->calculateTableFee($room->bet_amount, true, $room->game_type);
        $refundAmount = $room->bet_amount - $tableFee;

        DB::transaction(function () use ($room, $refundAmount) {
            $room->player1->coins += $refundAmount;
            $room->player1->draws++;
            $room->player1->total_games++;
            $room->player1->save();

            $room->player2->coins += $refundAmount;
            $room->player2->draws++;
            $room->player2->total_games++;
            $room->player2->save();

            $room->status = 'finished';
            $room->finished_at = now();
            $room->save();
        });

        return response()->json([
            'success' => true,
            'game_over' => true,
            'winner' => null,
            'board' => $board,
            'grid_size' => $room->current_grid_size,
            'refund_amount' => $refundAmount,
            'table_fee' => $tableFee,
            'message' => "Match nul ! Remboursement de {$refundAmount} coins (- {$tableFee} coin de frais de table)"
        ]);
    }

    /**
     * Upgrade la grille au prochain niveau
     */
    private function upgradeGrid($room, $oldBoard)
    {
        $newSize = $room->current_grid_size + 1;
        $oldSize = $room->current_grid_size;

        // Créer nouvelle grille
        $newBoard = array_fill(0, $newSize * $newSize, null);

        // Copier les anciens symboles
        for ($row = 0; $row < $oldSize; $row++) {
            for ($col = 0; $col < $oldSize; $col++) {
                $oldIndex = $row * $oldSize + $col;
                $newIndex = $row * $newSize + $col;
                $newBoard[$newIndex] = $oldBoard[$oldIndex];
            }
        }

        $room->board = $newBoard;
        $room->current_grid_size = $newSize;
        $room->save();

        return response()->json([
            'success' => true,
            'game_over' => false,
            'upgraded' => true,
            'new_grid_size' => $newSize,
            'board' => $newBoard,
            'current_turn' => $room->current_turn,
            'move_count' => $room->move_count,
            'message' => "⬆️ UPGRADE ! Grille {$newSize}×{$newSize} - {$this->getRequiredAlignment($newSize)} alignés pour gagner !"
        ]);
    }

    /**
     * Calculer les frais de table en fonction de la mise
     */
    private function calculateTableFee($betAmount, $isDraw = false, $gameType = 'easy')
    {
        // Mode personnalisé : pas de frais sur victoire, seulement sur match nul
        if ($gameType === 'custom' && !$isDraw) {
            return 0;
        }

        if ($isDraw) {
            // Frais pour match nul (depuis paramètres configurables)
            if ($betAmount >= 700) {
                return Setting::get('draw_table_fee_700_plus', 75);
            } elseif ($betAmount >= 400) {
                return Setting::get('draw_table_fee_400_699', 40);
            } elseif ($betAmount >= 200) {
                return Setting::get('draw_table_fee_200_399', 20);
            } elseif ($betAmount >= 100) {
                return Setting::get('draw_table_fee_100_199', 10);
            } elseif ($betAmount >= 50) {
                return Setting::get('draw_table_fee_50_99', 5);
            } else {
                return Setting::get('draw_table_fee_0_49', 3);
            }
        } else {
            // Frais pour victoire (depuis paramètres configurables)
            if ($betAmount >= 700) {
                return Setting::get('table_fee_700_plus', 150);
            } elseif ($betAmount >= 400) {
                return Setting::get('table_fee_400_699', 80);
            } elseif ($betAmount >= 200) {
                return Setting::get('table_fee_200_399', 40);
            } elseif ($betAmount >= 100) {
                return Setting::get('table_fee_100_199', 20);
            } elseif ($betAmount >= 50) {
                return Setting::get('table_fee_50_99', 10);
            } else {
                return Setting::get('table_fee_0_49', 5);
            }
        }
    }

    /**
     * Gérer le timeout
     */
    private function handleTimeout($room)
    {
        // Temps écoulé sans gagnant = Match nul
        Log::info("⏱️ Timeout atteint pour room {$room->id} - Match nul");
        return $this->handleDraw($room, $room->board);
    }

    /**
     * Vérifier si un joueur est déconnecté
     */
    private function checkPlayerDisconnection($room, $timeoutSeconds = 30)
    {
        if ($room->status !== 'playing') {
            return;
        }

        // Vérifier d'abord si le temps de jeu est écoulé
        $elapsedTime = now()->diffInSeconds($room->started_at);
        $gameTimeExpired = $elapsedTime > $room->time_limit;

        // Si le temps n'est PAS écoulé, le joueur peut revenir - ne pas terminer la partie
        if (!$gameTimeExpired) {
            return;
        }

        // Le temps est écoulé - vérifier qui est encore actif
        $now = now();
        $player1Active = false;
        $player2Active = false;

        // Vérifier si player1 est actif (heartbeat récent)
        if ($room->player1_last_activity) {
            $inactiveDuration = $now->diffInSeconds($room->player1_last_activity);
            $player1Active = $inactiveDuration <= $timeoutSeconds;
        }

        // Vérifier si player2 est actif (heartbeat récent)
        if ($room->player2_last_activity) {
            $inactiveDuration = $now->diffInSeconds($room->player2_last_activity);
            $player2Active = $inactiveDuration <= $timeoutSeconds;
        }

        // Temps écoulé : celui qui est resté connecté gagne
        if ($player1Active && !$player2Active) {
            Log::info("🏆 Temps écoulé - Player1 gagne (Player2 n'est pas revenu)");
            $this->handleWin($room, 'X', 3, $room->board);
        } elseif ($player2Active && !$player1Active) {
            Log::info("🏆 Temps écoulé - Player2 gagne (Player1 n'est pas revenu)");
            $this->handleWin($room, 'O', 3, $room->board);
        } elseif (!$player1Active && !$player2Active) {
            Log::info("⚠️ Temps écoulé - Aucun joueur actif - Match nul");
            $this->handleDraw($room, $room->board);
        }
        // Si les deux sont actifs, le match nul sera géré par handleTimeout
    }

    /**
     * Vérifier s'il y a un gagnant (ancienne méthode pour mode facile)
     */
    private function checkWinner($board)
    {
        $winPatterns = [
            [0, 1, 2], [3, 4, 5], [6, 7, 8], // Lignes
            [0, 3, 6], [1, 4, 7], [2, 5, 8], // Colonnes
            [0, 4, 8], [2, 4, 6]             // Diagonales
        ];

        foreach ($winPatterns as $pattern) {
            [$a, $b, $c] = $pattern;
            if ($board[$a] && $board[$a] === $board[$b] && $board[$a] === $board[$c]) {
                return $board[$a];
            }
        }

        return null;
    }
}

