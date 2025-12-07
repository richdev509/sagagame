<?php

namespace App\Http\Controllers;

use App\Services\CurrencyService;
use App\Services\StripePaymentService;
use App\Services\MonCashPaymentService;
use App\Models\CoinPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CoinShopController extends Controller
{
    protected $currencyService;
    protected $stripeService;
    protected $monCashService;

    public function __construct(
        CurrencyService $currencyService,
        StripePaymentService $stripeService,
        MonCashPaymentService $monCashService
    ) {
        $this->currencyService = $currencyService;
        $this->stripeService = $stripeService;
        $this->monCashService = $monCashService;
    }

    /**
     * Liste des forfaits de coins disponibles
     */
    public function index()
    {
        $packages = $this->currencyService->getCoinPackages();
        $usdToHtgRate = $this->currencyService->getUSDToHTGRate();

        return response()->json([
            'packages' => $packages,
            'conversion_rate' => $usdToHtgRate,
            'info' => [
                'coin_value' => '1 coin = 1 HTG',
                'usd_to_htg' => "1 USD = {$usdToHtgRate} HTG"
            ]
        ]);
    }

    /**
     * Initier l'achat de coins avec gateway de paiement
     */
    public function purchase(Request $request)
    {
        $request->validate([
            'coins' => 'required|integer|min:500',
            'currency' => 'required|in:USD,HTG',
            'payment_method' => 'required|in:stripe,moncash',
        ]);

        $user = Auth::user();
        $coinsAmount = $request->coins;
        $currency = $request->currency;
        $paymentMethod = $request->payment_method;

        // Calcul du prix selon le montant de coins
        // 132 coins = 1 USD ou 1 coin = 1 HTG
        if ($paymentMethod === 'stripe') {
            // Stripe utilise USD
            $finalCurrency = 'USD';
            $price = round($coinsAmount / 132, 2); // 132 coins = 1 USD
        } else {
            // MonCash utilise HTG
            $finalCurrency = 'HTG';
            $price = $coinsAmount; // 1 coin = 1 HTG
        }

        try {
            // Créer l'enregistrement de l'achat
            $purchase = CoinPurchase::create([
                'reference_id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'coins_amount' => $coinsAmount,
                'price' => $price,
                'currency' => $finalCurrency,
                'payment_method' => $paymentMethod,
                'status' => 'pending',
                'metadata' => [
                    'coins_requested' => $coinsAmount,
                    'calculated_price' => $price,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]
            ]);

            // Générer l'URL de paiement selon la méthode
            $paymentUrl = null;

            if ($paymentMethod === 'stripe') {
                $paymentUrl = $this->stripeService->createPaymentSession($purchase);
            } else {
                $paymentUrl = $this->monCashService->createPayment($purchase);
            }

            if (!$paymentUrl) {
                $purchase->markAsFailed();
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création du paiement'
                ], 500);
            }

            // Sauvegarder l'URL de paiement
            $purchase->update(['payment_url' => $paymentUrl]);

            return response()->json([
                'success' => true,
                'payment_url' => $paymentUrl,
                'reference_id' => $purchase->reference_id,
            ]);

        } catch (\Exception $e) {
            Log::error('Purchase initiation failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'initiation du paiement'
            ], 500);
        }
    }

    /**
     * Get Stripe publishable key for frontend
     */
    public function getStripeConfig()
    {
        $publishableKey = \App\Models\Setting::get('stripe_publishable_key') ?: config('services.stripe.key');

        \Log::info('Stripe config requested', [
            'publishable_key_empty' => empty($publishableKey),
            'publishable_key_length' => strlen($publishableKey ?? ''),
            'starts_with_pk' => str_starts_with($publishableKey ?? '', 'pk_')
        ]);

        return response()->json([
            'publishable_key' => $publishableKey ?? ''
        ]);
    }

    /**
     * Create Stripe Payment Intent for direct card payment
     */
    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'coins' => 'required|integer|min:500',
            'currency' => 'required|in:USD',
            'payment_method' => 'required|in:stripe',
        ]);

        $user = Auth::user();
        $coinsAmount = $request->coins;
        $price = round($coinsAmount / 132, 2); // 132 coins = 1 USD

        try {
            // Create purchase record
            $purchase = CoinPurchase::create([
                'reference_id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'coins_amount' => $coinsAmount,
                'price' => $price,
                'currency' => 'USD',
                'payment_method' => 'stripe',
                'status' => 'pending',
                'metadata' => [
                    'coins_requested' => $coinsAmount,
                    'calculated_price' => $price,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]
            ]);

            // Create Stripe Payment Intent
            $paymentIntent = $this->stripeService->createPaymentIntent($purchase);

            if (!$paymentIntent) {
                $purchase->markAsFailed();
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création du Payment Intent'
                ], 500);
            }

            return response()->json([
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'reference_id' => $purchase->reference_id,
                'amount' => $price
            ]);

        } catch (\Exception $e) {
            Log::error('Payment Intent creation failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du paiement'
            ], 500);
        }
    }

    /**
     * Confirm payment after Stripe processes it
     */
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
            'reference_id' => 'required|string',
        ]);

        $user = Auth::user();

        try {
            // Find purchase
            $purchase = CoinPurchase::where('reference_id', $request->reference_id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Verify payment with Stripe
            $verification = $this->stripeService->verifyPaymentIntent($request->payment_intent_id);

            if ($verification['success'] && $verification['status'] === 'succeeded') {
                // Mark purchase as completed
                $purchase->update([
                    'status' => 'completed',
                    'transaction_id' => $request->payment_intent_id,
                    'metadata' => array_merge($purchase->metadata ?? [], [
                        'payment_intent' => $request->payment_intent_id,
                        'completed_at' => now()->toISOString()
                    ])
                ]);

                // Add coins to user
                $user->increment('coins', $purchase->coins_amount);

                Log::info('Payment completed successfully', [
                    'user_id' => $user->id,
                    'purchase_id' => $purchase->id,
                    'coins' => $purchase->coins_amount
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Paiement confirmé',
                    'coins_added' => $purchase->coins_amount,
                    'new_balance' => $user->coins
                ]);
            } else {
                $purchase->markAsFailed();
                return response()->json([
                    'success' => false,
                    'message' => 'Le paiement n\'a pas été confirmé'
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Payment confirmation failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la confirmation du paiement'
            ], 500);
        }
    }
}


