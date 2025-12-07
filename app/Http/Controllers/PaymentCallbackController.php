<?php

namespace App\Http\Controllers;

use App\Models\CoinPurchase;
use App\Services\StripePaymentService;
use App\Services\MonCashPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    protected $stripeService;
    protected $monCashService;

    public function __construct(
        StripePaymentService $stripeService,
        MonCashPaymentService $monCashService
    ) {
        $this->stripeService = $stripeService;
        $this->monCashService = $monCashService;
    }

    /**
     * Callback pour les paiements Stripe
     */
    public function stripeCallback(Request $request, string $referenceId)
    {
        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            return redirect(config('app.frontend_url') . '/payment-result?success=false&message=Session invalide');
        }

        // Récupérer l'achat
        $purchase = CoinPurchase::where('reference_id', $referenceId)
            ->where('payment_method', 'stripe')
            ->first();

        if (!$purchase) {
            return redirect(config('app.frontend_url') . '/payment-result?success=false&message=Achat introuvable');
        }

        // Vérifier si déjà traité (idempotence)
        if ($purchase->status === 'completed') {
            return redirect(config('app.frontend_url') . '/payment-result?success=true&message=Paiement déjà traité&coins=' . $purchase->coins_amount);
        }

        try {
            // Vérifier le paiement avec Stripe
            $verification = $this->stripeService->verifyPayment($sessionId);

            if ($verification['success']) {
                // Traiter le paiement
                DB::transaction(function () use ($purchase, $verification) {
                    // Marquer l'achat comme complété
                    $purchase->markAsCompleted($verification['transaction_id']);

                    // Ajouter les coins au compte utilisateur
                    $user = $purchase->user;
                    $user->coins += $purchase->coins_amount;
                    $user->save();

                    Log::info('Stripe payment completed', [
                        'purchase_id' => $purchase->id,
                        'user_id' => $user->id,
                        'coins_amount' => $purchase->coins_amount,
                    ]);
                });

                return redirect(config('app.frontend_url') . '/payment-result?success=true&message=Paiement réussi !&coins=' . $purchase->coins_amount);
            } else {
                // Paiement échoué
                $purchase->markAsFailed();

                Log::warning('Stripe payment failed', [
                    'purchase_id' => $purchase->id,
                    'session_id' => $sessionId,
                ]);

                return redirect(config('app.frontend_url') . '/payment-result?success=false&message=Paiement échoué');
            }
        } catch (\Exception $e) {
            Log::error('Stripe callback exception', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
            ]);

            return redirect(config('app.frontend_url') . '/payment-result?success=false&message=Erreur lors de la vérification');
        }
    }

    /**
     * Webhook pour Stripe (pour les événements asynchrones)
     */
    public function stripeWebhook(Request $request)
    {
        $signature = $request->header('Stripe-Signature');
        $payload = $request->getContent();

        // Vérifier la signature
        if (!$this->stripeService->verifyWebhookSignature($payload, $signature)) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);

        // Traiter les événements Stripe
        if ($event['type'] === 'checkout.session.completed') {
            $session = $event['data']['object'];
            $referenceId = $session['client_reference_id'] ?? null;

            if ($referenceId) {
                $purchase = CoinPurchase::where('reference_id', $referenceId)->first();

                if ($purchase && $purchase->status === 'pending') {
                    DB::transaction(function () use ($purchase, $session) {
                        $purchase->markAsCompleted($session['payment_intent']);

                        $user = $purchase->user;
                        $user->coins += $purchase->coins_amount;
                        $user->save();
                    });
                }
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * Callback pour les paiements MonCash
     */
    public function monCashCallback(Request $request, string $referenceId)
    {
        // Récupérer tous les paramètres de callback
        $callbackParams = $request->all();

        // Récupérer l'achat
        $purchase = CoinPurchase::where('reference_id', $referenceId)
            ->where('payment_method', 'moncash')
            ->first();

        if (!$purchase) {
            return redirect(config('app.frontend_url', '/') . '?success=false&message=Achat introuvable');
        }

        // Vérifier si déjà traité
        if ($purchase->status === 'completed') {
            return redirect(config('app.frontend_url', '/') . '?success=true&message=Paiement déjà traité&coins=' . $purchase->coins_amount);
        }

        try {
            // Vérifier le paiement avec les paramètres de callback
            $verification = $this->monCashService->verifyPayment($callbackParams);

            if ($verification['success']) {
                // Traiter le paiement
                DB::transaction(function () use ($purchase, $verification) {
                    $purchase->markAsCompleted($verification['transaction_id'] ?? null);

                    $user = $purchase->user;
                    $user->coins += $purchase->coins_amount;
                    $user->save();

                    Log::info('MonCash payment completed', [
                        'purchase_id' => $purchase->id,
                        'user_id' => $user->id,
                        'coins_amount' => $purchase->coins_amount,
                    ]);
                });

                return redirect(config('app.frontend_url', '/') . '?success=true&message=Paiement réussi !&coins=' . $purchase->coins_amount);
            } else {
                $purchase->markAsFailed();

                Log::warning('MonCash payment failed', [
                    'purchase_id' => $purchase->id,
                    'status' => $verification['status'] ?? 'UNKNOWN',
                    'params' => $callbackParams,
                ]);

                return redirect(config('app.frontend_url', '/') . '?success=false&message=Paiement échoué');
            }
        } catch (\Exception $e) {
            Log::error('MonCash callback exception', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
            ]);

            return redirect(config('app.frontend_url', '/') . '?success=false&message=Erreur lors de la vérification');
        }
    }

    /**
     * Page d'annulation de paiement
     */
    public function cancelled(string $referenceId)
    {
        $purchase = CoinPurchase::where('reference_id', $referenceId)->first();

        if ($purchase && $purchase->status === 'pending') {
            $purchase->markAsCancelled();

            Log::info('Payment cancelled', [
                'purchase_id' => $purchase->id,
                'reference_id' => $referenceId,
            ]);
        }

        return redirect(config('app.frontend_url') . '/payment-result?success=false&message=Paiement annulé');
    }
}
