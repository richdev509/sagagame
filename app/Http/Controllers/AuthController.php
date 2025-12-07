<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Inscription d'un nouvel utilisateur
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|min:3|max:20|alpha_num|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'username.required' => 'Le pseudo est obligatoire',
            'username.min' => 'Le pseudo doit contenir au moins 3 caractères',
            'username.max' => 'Le pseudo ne peut pas dépasser 20 caractères',
            'username.alpha_num' => 'Le pseudo ne peut contenir que des lettres et chiffres',
            'username.unique' => 'Ce pseudo est déjà pris',
            'email.required' => 'L\'email est obligatoire',
            'email.email' => 'L\'email doit être valide',
            'email.unique' => 'Cet email est déjà utilisé',
            'password.required' => 'Le mot de passe est obligatoire',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères',
            'password.confirmed' => 'Les mots de passe ne correspondent pas',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Bonus d'inscription depuis la DB
            $registrationBonus = Setting::get('registration_bonus', 100);

            $user = User::create([
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'coins' => $registrationBonus,
                'last_active' => now(),
            ]);

            // Créer le token d'authentification
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Inscription réussie ! Bienvenue sur JEXU !',
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'coins' => $user->coins,
                    'level' => $user->level,
                    'wins' => $user->wins,
                    'losses' => $user->losses,
                    'draws' => $user->draws,
                    'total_games' => $user->total_games,
                ],
                'token' => $token
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l\'inscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Connexion d'un utilisateur
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'L\'email est obligatoire',
            'email.email' => 'L\'email doit être valide',
            'password.required' => 'Le mot de passe est obligatoire',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email ou mot de passe incorrect'
                ], 401);
            }

            // Mettre à jour la dernière activité
            $user->update(['last_active' => now()]);

            // Créer le token d'authentification
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Connexion réussie ! Bon retour sur JEXU !',
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'coins' => $user->coins,
                    'level' => $user->level,
                    'wins' => $user->wins,
                    'losses' => $user->losses,
                    'draws' => $user->draws,
                    'total_games' => $user->total_games,
                    'win_streak' => $user->win_streak,
                    'max_win_streak' => $user->max_win_streak,
                    'daily_bonus_claimed' => $user->daily_bonus_claimed,
                    'last_daily_bonus' => $user->last_daily_bonus,
                ],
                'token' => $token
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la connexion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Déconnexion d'un utilisateur
     */
    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Déconnexion réussie'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la déconnexion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les informations de l'utilisateur connecté
     */
    public function me(Request $request)
    {
        try {
            $user = $request->user();

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'coins' => $user->coins,
                    'level' => $user->level,
                    'xp' => $user->xp,
                    'wins' => $user->wins,
                    'losses' => $user->losses,
                    'draws' => $user->draws,
                    'total_games' => $user->total_games,
                    'win_streak' => $user->win_streak,
                    'max_win_streak' => $user->max_win_streak,
                    'total_coins_won' => $user->total_coins_won,
                    'total_coins_lost' => $user->total_coins_lost,
                    'daily_bonus_claimed' => $user->daily_bonus_claimed,
                    'last_daily_bonus' => $user->last_daily_bonus,
                    'last_active' => $user->last_active,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer les informations utilisateur',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Réclamer le bonus quotidien
     */
    public function claimDailyBonus(Request $request)
    {
        try {
            $user = $request->user();

            // Vérifier si le bonus a déjà été réclamé aujourd'hui
            if ($user->last_daily_bonus && $user->last_daily_bonus->isToday()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous avez déjà réclamé votre bonus quotidien aujourd\'hui',
                    'next_bonus_in' => $user->last_daily_bonus->addDay()->diffForHumans()
                ], 400);
            }

            // Ajouter le bonus (valeurs depuis la DB)
            $bonusBase = Setting::get('daily_bonus_base', 50);
            $bonusPerLevel = Setting::get('daily_bonus_per_level', 5);
            $bonusMax = Setting::get('daily_bonus_max', 100);

            $bonusAmount = min($bonusBase + ($user->level * $bonusPerLevel), $bonusMax);
            $user->increment('coins', $bonusAmount);
            $user->update([
                'daily_bonus_claimed' => true,
                'last_daily_bonus' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bonus quotidien réclamé avec succès !',
                'bonus_amount' => $bonusAmount,
                'new_balance' => $user->coins
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * WEB ROUTES - Inscription avec session
     */
    public function webRegister(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|min:3|max:20|alpha_num|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'username.required' => 'Le pseudo est obligatoire',
            'username.min' => 'Le pseudo doit contenir au moins 3 caractères',
            'username.max' => 'Le pseudo ne peut pas dépasser 20 caractères',
            'username.alpha_num' => 'Le pseudo ne peut contenir que des lettres et des chiffres',
            'username.unique' => 'Ce pseudo est déjà utilisé',
            'email.required' => 'L\'email est obligatoire',
            'email.email' => 'L\'email n\'est pas valide',
            'email.unique' => 'Cet email est déjà utilisé',
            'password.required' => 'Le mot de passe est obligatoire',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères',
            'password.confirmed' => 'Les mots de passe ne correspondent pas'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::create([
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'coins' => 500, // Bonus de bienvenue
            ]);

            // Connecter l'utilisateur automatiquement
            Auth::login($user);

            return response()->json([
                'success' => true,
                'message' => 'Inscription réussie !',
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'coins' => $user->coins,
                    'level' => $user->level,
                    'wins' => $user->wins,
                    'losses' => $user->losses,
                    'draws' => $user->draws,
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l\'inscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * WEB ROUTES - Connexion avec session
     */
    public function webLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => 'L\'email est obligatoire',
            'email.email' => 'L\'email n\'est pas valide',
            'password.required' => 'Le mot de passe est obligatoire'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $request->session()->regenerate();

            $user = Auth::user();
            $user->update(['last_active' => now()]);

            return response()->json([
                'success' => true,
                'message' => 'Connexion réussie !',
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'coins' => $user->coins,
                    'level' => $user->level,
                    'wins' => $user->wins,
                    'losses' => $user->losses,
                    'draws' => $user->draws,
                ]
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ], 401);
    }

    /**
     * WEB ROUTES - Déconnexion
     */
    public function webLogout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Déconnexion réussie'
        ], 200);
    }

    /**
     * WEB ROUTES - Informations utilisateur
     */
    public function webMe()
    {
        $user = Auth::user();

        return response()->json([
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'coins' => $user->coins,
            'level' => $user->level,
            'wins' => $user->wins,
            'losses' => $user->losses,
            'draws' => $user->draws,
            'total_games' => $user->total_games,
            'win_streak' => $user->win_streak,
        ], 200);
    }

    /**
     * WEB ROUTES - Bonus quotidien
     */
    public function webClaimDailyBonus(Request $request)
    {
        try {
            $user = Auth::user();

            if ($user->last_daily_bonus && $user->last_daily_bonus->isToday()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bonus quotidien déjà réclamé aujourd\'hui'
                ], 400);
            }

            $bonusAmount = 50 + ($user->level * 10);
            $user->coins += $bonusAmount;

            $user->update([
                'coins' => $user->coins,
                'daily_bonus_claimed' => true,
                'last_daily_bonus' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bonus quotidien réclamé avec succès !',
                'bonus_amount' => $bonusAmount,
                'new_balance' => $user->coins
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue'
            ], 500);
        }
    }
}

