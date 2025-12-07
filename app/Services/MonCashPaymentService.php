<?php

namespace App\Services;

use App\Models\CoinPurchase;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class MonCashPaymentService
{
    /**
     * Créer une URL de paiement MonCash avec paramètres
     */
    public function createPayment(CoinPurchase $purchase): ?string
    {
        try {
            // Récupérer l'URL configurée depuis la base
            $baseUrl = Setting::get('moncash_payment_url');
            $merchantId = Setting::get('moncash_merchant_id');

            if (!$baseUrl || !$merchantId) {
                Log::error('MonCash configuration manquante', [
                    'base_url' => $baseUrl,
                    'merchant_id' => $merchantId,
                ]);
                return null;
            }

            // Construire l'URL avec les paramètres
            $params = [
                'merchant_id' => $merchantId,
                'amount' => $purchase->price,
                'currency' => 'HTG',
                'order_id' => $purchase->reference_id,
                'return_url' => route('payment.moncash.callback', ['reference_id' => $purchase->reference_id]),
                'cancel_url' => route('payment.cancelled', ['reference_id' => $purchase->reference_id]),
            ];

            $paymentUrl = $baseUrl . '?' . http_build_query($params);

            Log::info('MonCash payment URL created', [
                'purchase_id' => $purchase->id,
                'reference_id' => $purchase->reference_id,
                'amount' => $purchase->price,
            ]);

            return $paymentUrl;
        } catch (\Exception $e) {
            Log::error('MonCash payment creation exception', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Vérifier le paiement MonCash via les paramètres de callback
     */
    public function verifyPayment(array $callbackParams): array
    {
        try {
            // MonCash renvoie généralement : status, transaction_id, order_id
            $status = $callbackParams['status'] ?? $callbackParams['transaction_status'] ?? '';
            $transactionId = $callbackParams['transaction_id'] ?? $callbackParams['transactionId'] ?? '';
            $orderId = $callbackParams['order_id'] ?? $callbackParams['orderId'] ?? '';

            // Vérifier si le paiement est réussi
            $isSuccess = in_array(strtoupper($status), ['SUCCESS', 'COMPLETED', 'APPROVED', 'PAID']);

            if ($isSuccess && $transactionId) {
                return [
                    'success' => true,
                    'transaction_id' => $transactionId,
                    'reference_id' => $orderId,
                    'status' => $status,
                ];
            }

            Log::warning('MonCash payment verification failed', [
                'status' => $status,
                'transaction_id' => $transactionId,
                'params' => $callbackParams,
            ]);

            return [
                'success' => false,
                'status' => $status,
                'error' => 'Payment not successful',
            ];
        } catch (\Exception $e) {
            Log::error('MonCash payment verification exception', [
                'error' => $e->getMessage(),
                'params' => $callbackParams,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
