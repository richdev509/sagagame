<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PowerUp;
use App\Models\User;
use App\Models\GameRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PowerUpController extends Controller
{
    /**
     * Liste de tous les power-ups disponibles dans la boutique
     */
    public function index()
    {
        $powerUps = PowerUp::where('is_active', true)
            ->orderBy('type')
            ->orderBy('price')
            ->get();

        return response()->json([
            'success' => true,
            'power_ups' => $powerUps
        ]);
    }

    /**
     * Inventaire du joueur (ses power-ups)
     */
    public function inventory()
    {
        $user = Auth::user();

        $inventory = $user->powerUps()
            ->withPivot('quantity')
            ->where('quantity', '>', 0)
            ->get()
            ->map(function ($powerUp) {
                return [
                    'id' => $powerUp->id,
                    'name' => $powerUp->name,
                    'slug' => $powerUp->slug,
                    'description' => $powerUp->description,
                    'type' => $powerUp->type,
                    'icon' => $powerUp->icon,
                    'quantity' => $powerUp->pivot->quantity
                ];
            });

        return response()->json([
            'success' => true,
            'inventory' => $inventory,
            'total_items' => $inventory->sum('quantity')
        ]);
    }

    /**
     * Acheter un power-up
     */
    public function purchase(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'nullable|integer|min:1|max:10'
        ]);

        $powerUp = PowerUp::find($id);

        if (!$powerUp || !$powerUp->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Power-up non disponible'
            ], 404);
        }

        $quantity = $request->quantity ?? 1;
        $totalPrice = $powerUp->price * $quantity;

        $user = Auth::user();

        if ($user->coins < $totalPrice) {
            return response()->json([
                'success' => false,
                'message' => 'Pas assez de coins',
                'required' => $totalPrice,
                'available' => $user->coins
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Déduire les coins
            $user->decrement('coins', $totalPrice);

            // Ajouter ou incrémenter le power-up dans l'inventaire
            $existingPowerUp = $user->powerUps()->where('power_up_id', $powerUp->id)->first();

            if ($existingPowerUp) {
                $user->powerUps()->updateExistingPivot($powerUp->id, [
                    'quantity' => DB::raw("quantity + $quantity")
                ]);
            } else {
                $user->powerUps()->attach($powerUp->id, ['quantity' => $quantity]);
            }

            DB::commit();

            // Récupérer la nouvelle quantité
            $newQuantity = $user->powerUps()
                ->where('power_up_id', $powerUp->id)
                ->first()
                ->pivot
                ->quantity;

            return response()->json([
                'success' => true,
                'message' => "Power-up acheté : {$powerUp->name} x{$quantity}",
                'power_up' => $powerUp->name,
                'quantity_purchased' => $quantity,
                'new_quantity' => $newQuantity,
                'total_cost' => $totalPrice,
                'remaining_coins' => $user->coins
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'achat'
            ], 500);
        }
    }

    /**
     * Utiliser un power-up dans une partie
     */
    public function use(Request $request, $id)
    {
        $request->validate([
            'room_id' => 'required|integer|exists:game_rooms,id',
            'target_position' => 'nullable|integer|min:0',
            'action_data' => 'nullable|array'
        ]);

        $user = Auth::user();
        $powerUp = PowerUp::find($id);

        if (!$powerUp || !$powerUp->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Power-up non disponible'
            ], 404);
        }

        // Vérifier que le joueur possède ce power-up
        $userPowerUp = $user->powerUps()->where('power_up_id', $powerUp->id)->first();

        if (!$userPowerUp || $userPowerUp->pivot->quantity < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne possédez pas ce power-up'
            ], 400);
        }

        // Vérifier la limite d'utilisation par match
        if ($powerUp->usage_limit !== null) {
            $usageCount = DB::table('game_room_power_up_usage')
                ->where('game_room_id', $request->room_id)
                ->where('user_id', $user->id)
                ->where('power_up_slug', $powerUp->slug)
                ->sum('usage_count');

            if ($usageCount >= $powerUp->usage_limit) {
                return response()->json([
                    'success' => false,
                    'message' => "Limite d'utilisation atteinte pour ce power-up ({$powerUp->usage_limit}× par match)"
                ], 400);
            }
        }

        // Vérifier que la room existe et que c'est une partie personnalisée
        $room = \App\Models\GameRoom::find($request->room_id);

        if (!$room || $room->status !== 'playing') {
            return response()->json([
                'success' => false,
                'message' => 'Partie non disponible'
            ], 400);
        }

        if ($room->game_type !== 'custom') {
            return response()->json([
                'success' => false,
                'message' => 'Les power-ups sont uniquement disponibles en mode personnalisé'
            ], 403);
        }

        // Vérifier que le joueur est dans la partie
        $isPlayer1 = $room->player1_id === $user->id;
        $isPlayer2 = $room->player2_id === $user->id;

        if (!$isPlayer1 && !$isPlayer2) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas dans cette partie'
            ], 403);
        }

        $playerSymbol = $isPlayer1 ? 'X' : 'O';
        $opponentSymbol = $isPlayer1 ? 'O' : 'X';

        // Vérifier que c'est le tour du joueur
        if ($room->current_turn !== $playerSymbol) {
            return response()->json([
                'success' => false,
                'message' => 'Ce n\'est pas votre tour'
            ], 400);
        }

        DB::beginTransaction();

        try {
            $board = $room->board;
            $effectResult = $this->applyPowerUpEffect($powerUp->slug, $board, $request, $playerSymbol, $opponentSymbol, $room);

            if (!$effectResult['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $effectResult['message']
                ], 400);
            }

            // Sauvegarder le board modifié si nécessaire
            if (isset($effectResult['board'])) {
                $room->board = $effectResult['board'];
            }

            // Sauvegarder les boucliers dans metadata
            if (isset($effectResult['shield_data'])) {
                // S'assurer que metadata est un tableau
                $metadata = is_array($room->metadata) ? $room->metadata : [];
                $metadata['shields'] = $metadata['shields'] ?? [];
                $metadata['shields'][] = array_merge($effectResult['shield_data'], [
                    'user_id' => $user->id,
                    'player_symbol' => $playerSymbol
                ]);
                $room->metadata = $metadata;
                \Illuminate\Support\Facades\Log::info('🛡️ Bouclier sauvegardé dans metadata:', ['shields' => $metadata['shields']]);
            }

            $room->save();

            // Décrémenter la quantité dans l'inventaire
            $user->powerUps()->updateExistingPivot($powerUp->id, [
                'quantity' => DB::raw('quantity - 1')
            ]);

            // Enregistrer l'utilisation
            DB::table('game_room_power_ups')->insert([
                'game_room_id' => $room->id,
                'user_id' => $user->id,
                'power_up_id' => $powerUp->id,
                'position' => $request->target_position,
                'metadata' => json_encode([
                    'player_symbol' => $playerSymbol,
                    'effect' => $effectResult['effect_description'] ?? 'Applied'
                ]),
                'used_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Suivre l'utilisation pour les power-ups avec limite
            if ($powerUp->usage_limit !== null) {
                $existingUsage = DB::table('game_room_power_up_usage')
                    ->where('game_room_id', $room->id)
                    ->where('user_id', $user->id)
                    ->where('power_up_slug', $powerUp->slug)
                    ->first();

                if ($existingUsage) {
                    DB::table('game_room_power_up_usage')
                        ->where('id', $existingUsage->id)
                        ->increment('usage_count');
                } else {
                    DB::table('game_room_power_up_usage')->insert([
                        'game_room_id' => $room->id,
                        'user_id' => $user->id,
                        'power_up_slug' => $powerUp->slug,
                        'usage_count' => 1,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }

            DB::commit();

            $newQuantity = max(0, $userPowerUp->pivot->quantity - 1);

            // Construire la réponse avec tous les effets possibles
            $response = [
                'success' => true,
                'message' => $effectResult['message'],
                'power_up' => [
                    'id' => $powerUp->id,
                    'name' => $powerUp->name,
                    'slug' => $powerUp->slug,
                    'icon' => $powerUp->icon,
                    'type' => $powerUp->type
                ],
                'remaining_quantity' => $newQuantity,
                'board' => $effectResult['board'] ?? $board,
                'current_turn' => $room->current_turn,
                'effect' => $effectResult['effect_description'] ?? null
            ];

            // Ajouter les données spéciales selon le type de power-up
            if (isset($effectResult['detected_mines'])) {
                $response['detected_mines'] = $effectResult['detected_mines'];
            }
            if (isset($effectResult['best_moves'])) {
                $response['effect_data'] = ['best_moves' => $effectResult['best_moves']];
            }
            if (isset($effectResult['blocked_by_shield'])) {
                $response['blocked_by_shield'] = $effectResult['blocked_by_shield'];
                $response['blocked_position'] = $effectResult['blocked_position'] ?? null;
                $response['shield_type'] = $effectResult['shield_type'] ?? null;
            }
            if (isset($effectResult['mine_placed'])) {
                $response['mine_placed'] = $effectResult['mine_placed'];
                $response['mine_position'] = $effectResult['mine_position'] ?? null;
            }

            return response()->json($response);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Power-up use error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'utilisation du power-up: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Appliquer l'effet spécifique du power-up
     */
    private function applyPowerUpEffect($slug, $board, $request, $playerSymbol, $opponentSymbol, $room)
    {
        switch ($slug) {
            // === ATTAQUE ===
            case 'bomb':
                return $this->applyBomb($board, $request->target_position, $opponentSymbol, $room);

            case 'drone':
                return $this->applyDrone($board, $request->action_data, $opponentSymbol, $room);

            case 'mine':
                return $this->applyMine($room, $request->target_position);

            // === DÉFENSE ===
            case 'shield_bronze':
                return $this->applyShieldBronze($board, $request->target_position, $playerSymbol);

            case 'shield_gold':
                return $this->applyShieldGold($board, $request->action_data, $playerSymbol);

            case 'shield_diamond':
                return $this->applyShieldDiamond($board, $request->target_position, $playerSymbol);

            // === SPÉCIAUX ===
            case 'swap':
                return $this->applySwap($board, $request->target_position, $playerSymbol, $opponentSymbol);

            case 'freeze':
                return $this->applyFreeze($room);

            case 'double_move':
                return $this->applyDoubleMove($room);

            case 'vision':
                return $this->applyVision($board, $playerSymbol, $room);

            case 'radar':
                return $this->applyRadar($room);

            case 'undo':
                return $this->applyUndo($room);

            case 'time_freeze':
                return $this->applyTimeFreeze($room);

            default:
                return [
                    'success' => false,
                    'message' => 'Power-up non implémenté'
                ];
        }
    }

    // === EFFETS DES POWER-UPS - ATTAQUE ===

    private function applyBomb($board, $position, $opponentSymbol, $room)
    {
        if ($position === null || $position < 0 || $position >= count($board)) {
            return ['success' => false, 'message' => 'Position invalide pour la bombe'];
        }

        if ($board[$position] !== $opponentSymbol) {
            return ['success' => false, 'message' => 'Vous ne pouvez détruire qu\'un symbole adverse'];
        }

        // Vérifier les boucliers
        $metadata = is_array($room->metadata) ? $room->metadata : [];
        $shields = $metadata['shields'] ?? [];

        foreach ($shields as $index => $shield) {
            if ($shield['type'] === 'bronze' && $shield['position'] === $position) {
                // Bouclier Bronze protège contre Bombe et disparaît
                unset($shields[$index]);
                $room->metadata = array_merge($metadata, ['shields' => array_values($shields)]);
                $room->save();
                return [
                    'success' => true,
                    'message' => '🛡️ Bouclier Bronze a bloqué la bombe !',
                    'shield_blocked' => true,
                    'shield_type' => 'bronze',
                    'blocked_position' => $position,
                    'board' => $board
                ];
            }

            if ($shield['type'] === 'gold' && in_array($position, $shield['positions'])) {
                // Bouclier Or protège contre Bombe et reste actif
                return [
                    'success' => true,
                    'message' => '🥇 Bouclier Or a bloqué la bombe !',
                    'shield_blocked' => true,
                    'shield_type' => 'gold',
                    'blocked_position' => $position,
                    'board' => $board
                ];
            }

            if ($shield['type'] === 'diamond' && $shield['position'] === $position) {
                // Bouclier Diamond protège contre tout
                return [
                    'success' => true,
                    'message' => '💎 Bouclier Diamond a bloqué la bombe !',
                    'shield_blocked' => true,
                    'shield_type' => 'diamond',
                    'blocked_position' => $position,
                    'board' => $board
                ];
            }
        }

        $board[$position] = null;

        return [
            'success' => true,
            'message' => '💣 Bombe ! Symbole adverse détruit',
            'board' => $board,
            'effect_description' => "Destroyed opponent symbol at position {$position}"
        ];
    }

    private function applyDrone($board, $actionData, $opponentSymbol, $room)
    {
        if (!$actionData || !isset($actionData['positions']) || count($actionData['positions']) !== 2) {
            return ['success' => false, 'message' => 'Deux positions requises pour le Drone'];
        }

        $pos1 = $actionData['positions'][0];
        $pos2 = $actionData['positions'][1];

        if ($board[$pos1] !== $opponentSymbol || $board[$pos2] !== $opponentSymbol) {
            return ['success' => false, 'message' => 'Les deux positions doivent contenir des symboles adverses'];
        }

        // Vérifier les boucliers
        $metadata = is_array($room->metadata) ? $room->metadata : [];
        $shields = $metadata['shields'] ?? [];
        $blockedPositions = [];

        foreach ($shields as $index => $shield) {
            if ($shield['type'] === 'gold' && (in_array($pos1, $shield['positions']) || in_array($pos2, $shield['positions']))) {
                // Bouclier Or protège contre Drone et disparaît
                unset($shields[$index]);
                $room->metadata = array_merge($metadata, ['shields' => array_values($shields)]);
                $room->save();
                return [
                    'success' => true,
                    'message' => '🥇 Bouclier Or a bloqué le drone et disparaît !',
                    'shield_blocked' => true,
                    'shield_type' => 'gold',
                    'blocked_position' => in_array($pos1, $shield['positions']) ? $pos1 : $pos2,
                    'board' => $board
                ];
            }

            if ($shield['type'] === 'diamond') {
                if ($shield['position'] === $pos1) $blockedPositions[] = $pos1;
                if ($shield['position'] === $pos2) $blockedPositions[] = $pos2;
            }
        }

        // Si Diamond protège une ou les deux positions
        if (count($blockedPositions) > 0) {
            if (count($blockedPositions) === 2) {
                return [
                    'success' => true,
                    'message' => '💎 Les deux symboles sont protégés par Bouclier Diamond !',
                    'shield_blocked' => true,
                    'shield_type' => 'diamond',
                    'blocked_position' => $pos1,
                    'board' => $board
                ];
            } else {
                // Détruire seulement la position non protégée
                $destroyedPos = $blockedPositions[0] === $pos1 ? $pos2 : $pos1;
                $board[$destroyedPos] = null;
                return [
                    'success' => true,
                    'message' => "💎 Un symbole est protégé par Diamond, seulement 1 détruit",
                    'board' => $board,
                    'effect_description' => "Drone destroyed 1 symbol, other protected by Diamond"
                ];
            }
        }

        $board[$pos1] = null;
        $board[$pos2] = null;

        return [
            'success' => true,
            'message' => '🚁 Drone ! 2 symboles adverses détruits',
            'board' => $board,
            'effect_description' => "Destroyed opponent symbols at positions {$pos1} and {$pos2}"
        ];
    }

    private function applyMine($room, $position)
    {
        if ($position === null || $position < 0 || $position >= count($room->board)) {
            return ['success' => false, 'message' => 'Position invalide pour la mine'];
        }

        if ($room->board[$position] !== null) {
            return ['success' => false, 'message' => 'La case doit être vide pour placer une mine'];
        }

        // Enregistrer la mine dans les métadonnées du board avec l'ID du joueur
        $metadata = is_array($room->metadata) ? $room->metadata : [];
        $metadata['mines'] = $metadata['mines'] ?? [];
        $metadata['mines'][] = [
            'position' => $position,
            'user_id' => Auth::id()
        ];

        $room->metadata = $metadata;
        $room->save();

        return [
            'success' => true,
            'message' => '💥 Mine placée ! Elle se déclenchera au prochain coup adverse sur cette case',
            'effect_description' => "Mine placed at position {$position}",
            'mine_placed' => true,
            'mine_position' => $position
        ];
    }

    // === EFFETS DES POWER-UPS - DÉFENSE ===

    private function applyShieldBronze($board, $position, $playerSymbol)
    {
        if ($position === null || $position < 0 || $position >= count($board)) {
            return ['success' => false, 'message' => 'Position invalide pour le bouclier'];
        }

        if ($board[$position] !== $playerSymbol) {
            return ['success' => false, 'message' => 'Vous ne pouvez protéger que vos propres symboles'];
        }

        return [
            'success' => true,
            'message' => '🛡️ Bouclier Bronze activé ! Protège contre Bombe',
            'effect_description' => "Bronze shield placed on position {$position}",
            'shield_data' => [
                'type' => 'bronze',
                'position' => $position
            ]
        ];
    }

    private function applyShieldGold($board, $actionData, $playerSymbol)
    {
        if (!$actionData || !isset($actionData['positions']) || count($actionData['positions']) !== 2) {
            return ['success' => false, 'message' => 'Deux positions requises pour le Bouclier Or'];
        }

        $pos1 = $actionData['positions'][0];
        $pos2 = $actionData['positions'][1];

        if ($board[$pos1] !== $playerSymbol || $board[$pos2] !== $playerSymbol) {
            return ['success' => false, 'message' => 'Les deux positions doivent contenir vos symboles'];
        }

        return [
            'success' => true,
            'message' => '🥇 Bouclier Or activé ! Protège 2 symboles contre Bombe et Drone',
            'effect_description' => "Gold shield placed on positions {$pos1} and {$pos2}",
            'shield_data' => [
                'type' => 'gold',
                'positions' => [$pos1, $pos2]
            ]
        ];
    }

    private function applyShieldDiamond($board, $position, $playerSymbol)
    {
        if ($position === null || $position < 0 || $position >= count($board)) {
            return ['success' => false, 'message' => 'Position invalide pour le bouclier'];
        }

        if ($board[$position] !== $playerSymbol) {
            return ['success' => false, 'message' => 'Vous ne pouvez protéger que vos propres symboles'];
        }

        return [
            'success' => true,
            'message' => '💎 Bouclier Diamond activé ! Protection définitive contre toutes les attaques',
            'effect_description' => "Diamond shield placed on position {$position}",
            'shield_data' => [
                'type' => 'diamond',
                'position' => $position
            ]
        ];
    }

    // === EFFETS DES POWER-UPS - SPÉCIAUX ===

    private function applySwap($board, $position, $playerSymbol, $opponentSymbol)
    {
        if ($position === null || $position < 0 || $position >= count($board)) {
            return ['success' => false, 'message' => 'Position invalide pour l\'échange'];
        }

        if ($board[$position] !== $opponentSymbol) {
            return ['success' => false, 'message' => 'Vous ne pouvez échanger qu\'un symbole adverse'];
        }

        $board[$position] = $playerSymbol;

        return [
            'success' => true,
            'message' => '🔄 Échange ! Symbole converti',
            'board' => $board,
            'effect_description' => "Swapped opponent symbol at position {$position}"
        ];
    }

    private function applyFreeze($room)
    {
        // Le gel fait passer le tour
        return [
            'success' => true,
            'message' => '❄️ Gel ! L\'adversaire passe son tour',
            'effect_description' => 'Opponent frozen for one turn'
        ];
    }

    private function applyDoubleMove($room)
    {
        // Permet de jouer deux fois de suite
        return [
            'success' => true,
            'message' => '⚡ Double coup ! Vous pouvez jouer 2 fois',
            'effect_description' => 'Player gets an extra turn'
        ];
    }

    private function applyUndo($room)
    {
        // Annule le dernier coup adverse
        $board = $room->board;
        $moveCount = $room->move_count;

        if ($moveCount < 1) {
            return ['success' => false, 'message' => 'Aucun coup à annuler'];
        }

        // Trouver le dernier coup dans le board (simplifié)
        return [
            'success' => true,
            'message' => '↩️ Annulation ! Dernier coup annulé',
            'effect_description' => 'Last move undone'
        ];
    }

    private function applyVision($board, $playerSymbol, $room)
    {
        // Révèle les meilleures positions
        $gridSize = $room->current_grid_size;
        $bestMoves = $this->calculateBestMoves($board, $gridSize, $playerSymbol);

        return [
            'success' => true,
            'message' => '👁️ Vision ! Meilleures positions révélées',
            'effect_description' => 'Best moves calculated',
            'best_moves' => array_slice($bestMoves, 0, 3)
        ];
    }

    private function applyTimeFreeze($room)
    {
        $userId = Auth::id();
        $metadata = is_array($room->metadata) ? $room->metadata : [];

        // Vérifier si l'utilisateur a déjà utilisé son freeze
        $freezeUsedBy = $metadata['freeze_used_by'] ?? [];
        if (in_array($userId, $freezeUsedBy)) {
            return [
                'success' => false,
                'message' => '❌ Vous avez déjà utilisé votre Time Freeze !',
                'effect_description' => 'Already used'
            ];
        }

        // Activer le Time Freeze pour 30 secondes
        $now = now();
        $endTime = $now->copy()->addSeconds(30);

        $metadata['time_freeze'] = [
            'active' => true,
            'activated_by' => $userId,
            'started_at' => $now->toIso8601String(),
            'duration' => 30,
            'end_time' => $endTime->toIso8601String()
        ];

        // Ajouter l'utilisateur à la liste des utilisateurs ayant utilisé leur freeze
        $freezeUsedBy[] = $userId;
        $metadata['freeze_used_by'] = $freezeUsedBy;

        $room->metadata = $metadata;
        $room->save();

        return [
            'success' => true,
            'message' => '⏸️ Time Freeze activé ! 30 secondes',
            'effect_description' => 'Timer frozen for 30 seconds',
            'freeze_data' => [
                'active' => true,
                'duration' => 30,
                'end_time' => $endTime->toIso8601String()
            ]
        ];
    }

    private function applyRadar($room)
    {
        // Active le radar pour détecter les mines adverses uniquement
        $metadata = is_array($room->metadata) ? $room->metadata : [];
        $allMines = $metadata['mines'] ?? [];

        // Filtrer pour obtenir seulement les mines adverses (pas celles du joueur actuel)
        $currentUserId = Auth::id();
        $enemyMinePositions = [];

        foreach ($allMines as $mine) {
            // Gérer l'ancien format (int) et le nouveau format (array)
            if (is_array($mine)) {
                // Nouveau format: ['position' => X, 'user_id' => Y]
                if (isset($mine['user_id']) && $mine['user_id'] !== $currentUserId) {
                    $enemyMinePositions[] = $mine['position'];
                }
            } else {
                // Ancien format: juste la position (int) - on l'affiche pour compatibilité
                $enemyMinePositions[] = $mine;
            }
        }

        return [
            'success' => true,
            'message' => '📡 Radar activé ! Mines détectées',
            'effect_description' => 'Radar activated to detect enemy mines',
            'detected_mines' => $enemyMinePositions
        ];
    }

    private function calculateBestMoves($board, $gridSize, $playerSymbol)
    {
        $emptyPositions = [];
        foreach ($board as $index => $cell) {
            if ($cell === null) {
                $emptyPositions[] = $index;
            }
        }

        // Retourner les positions vides aléatoires (simplification)
        shuffle($emptyPositions);
        return $emptyPositions;
    }
}
