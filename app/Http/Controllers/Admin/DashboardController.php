<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\CoinPurchase;
use App\Models\GameRoom;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Statistiques générales du dashboard
     */
    public function index()
    {
        // Statistiques utilisateurs
        $totalUsers = User::count();
        $activeUsers = User::where('updated_at', '>=', now()->subDays(7))->count();
        $adminUsers = User::where('is_admin', true)->count();

        // Statistiques de jeu
        $totalGames = GameRoom::count();
        $completedGames = GameRoom::whereNotNull('winner_id')->count();
        $activeGames = GameRoom::whereNull('winner_id')->where('status', 'in_progress')->count();

        // Statistiques de paiement
        $totalPurchases = CoinPurchase::where('status', 'completed')->count();
        $totalRevenue = CoinPurchase::where('status', 'completed')->sum('price');
        $pendingPurchases = CoinPurchase::where('status', 'pending')->count();

        // Revenus par méthode de paiement
        $revenueByMethod = CoinPurchase::where('status', 'completed')
            ->select('payment_method',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(price) as total'),
                DB::raw('AVG(price) as average'))
            ->groupBy('payment_method')
            ->get();

        // Revenus par devise
        $revenueByCurrency = CoinPurchase::where('status', 'completed')
            ->select('currency',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(price) as total'))
            ->groupBy('currency')
            ->get();

        // Achats récents
        $recentPurchases = CoinPurchase::with('user:id,username,email')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Utilisateurs récents
        $recentUsers = User::orderBy('created_at', 'desc')
            ->limit(10)
            ->select('id', 'username', 'email', 'coins', 'level', 'wins', 'losses', 'created_at')
            ->get();

        // Statistiques de coins
        $totalCoins = User::sum('coins');
        $coinsDistributed = CoinPurchase::where('status', 'completed')->sum('coins_amount');

        return response()->json([
            'success' => true,
            'stats' => [
                'users' => [
                    'total' => $totalUsers,
                    'active' => $activeUsers,
                    'admins' => $adminUsers,
                ],
                'games' => [
                    'total' => $totalGames,
                    'completed' => $completedGames,
                    'active' => $activeGames,
                ],
                'payments' => [
                    'total_purchases' => $totalPurchases,
                    'total_revenue' => round($totalRevenue, 2),
                    'pending' => $pendingPurchases,
                    'by_method' => $revenueByMethod,
                    'by_currency' => $revenueByCurrency,
                ],
                'coins' => [
                    'total_in_circulation' => $totalCoins,
                    'total_distributed' => $coinsDistributed,
                ],
            ],
            'recent' => [
                'purchases' => $recentPurchases,
                'users' => $recentUsers,
            ]
        ]);
    }

    /**
     * Statistiques de paiement détaillées
     */
    public function paymentStats(Request $request)
    {
        $period = $request->get('period', '30'); // jours

        $purchases = CoinPurchase::where('created_at', '>=', now()->subDays($period))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed'),
                DB::raw('SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed'),
                DB::raw('SUM(CASE WHEN status = "completed" THEN price ELSE 0 END) as revenue')
            )
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'period' => $period,
            'data' => $purchases
        ]);
    }
}
