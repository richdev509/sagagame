<?php

namespace App\Services;

use App\Models\CoinPurchase;
use App\Models\Setting;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Stripe\PaymentIntent;
use Stripe\Exception\ApiErrorException;
use Illuminate\Support\Facades\Log;

class StripePaymentService
{
    public function __construct()
    {
        $apiKey = Setting::get('stripe_secret_key') ?: config('services.stripe.secret');
        Stripe::setApiKey($apiKey);
    }

    public function createPaymentSession(CoinPurchase $purchase): string
    {
        try {
            $session = StripeSession::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => $purchase->coins_amount . ' Coins',
                            'description' => 'Purchase of ' . $purchase->coins_amount . ' coins for JEXU game',
                        ],
                        'unit_amount' => (int) ($purchase->price * 100), // Stripe uses cents
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('payment.stripe.callback', ['reference_id' => $purchase->reference_id]) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.cancelled', ['reference_id' => $purchase->reference_id]),
                'client_reference_id' => $purchase->reference_id,
                'metadata' => [
                    'reference_id' => $purchase->reference_id,
                    'user_id' => $purchase->user_id,
                    'coins_amount' => $purchase->coins_amount,
                ],
            ]);

            return $session->url;
        } catch (ApiErrorException $e) {
            Log::error('Stripe payment session creation failed', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function verifyPayment(string $sessionId): array
    {
        try {
            $session = StripeSession::retrieve($sessionId);

            return [
                'success' => $session->payment_status === 'paid',
                'transaction_id' => $session->payment_intent,
                'reference_id' => $session->client_reference_id,
                'metadata' => $session->metadata->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe payment verification failed', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        try {
            $webhookSecret = Setting::get('stripe_webhook_secret') ?: config('services.stripe.webhook_secret');

            \Stripe\Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );
            return true;
        } catch (\Exception $e) {
            Log::error('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Create Payment Intent for direct card payment (no redirect)
     */
    public function createPaymentIntent(CoinPurchase $purchase): ?PaymentIntent
    {
        try {
            $paymentIntent = PaymentIntent::create([
                'amount' => (int) ($purchase->price * 100), // Stripe uses cents
                'currency' => 'usd',
                'description' => 'Purchase of ' . $purchase->coins_amount . ' coins for JEXU game',
                'metadata' => [
                    'reference_id' => $purchase->reference_id,
                    'user_id' => $purchase->user_id,
                    'coins_amount' => $purchase->coins_amount,
                ],
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            return $paymentIntent;
        } catch (ApiErrorException $e) {
            Log::error('Stripe Payment Intent creation failed', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Verify Payment Intent status
     */
    public function verifyPaymentIntent(string $paymentIntentId): array
    {
        try {
            $paymentIntent = PaymentIntent::retrieve($paymentIntentId);

            return [
                'success' => true,
                'status' => $paymentIntent->status,
                'amount' => $paymentIntent->amount / 100,
                'metadata' => $paymentIntent->metadata->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Payment Intent verification failed', [
                'payment_intent_id' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
