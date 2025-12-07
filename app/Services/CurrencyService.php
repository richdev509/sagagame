<?php

namespace App\Services;

class CurrencyService
{
    /**
     * Taux de conversion
     * 1 USD = 132 HTG
     * 132 coins = 1 USD = 132 HTG
     */
    private const USD_TO_HTG = 132;
    private const COINS_TO_USD = 132; // 132 coins = 1 USD

    /**
     * Forfaits de coins disponibles
     */
    private const COIN_PACKAGES = [
        [
            'coins' => 500,
            'usd' => 5,
            'htg' => 660,  // 5 × 132
            'popular' => false
        ],
        [
            'coins' => 1000,
            'usd' => 9,
            'htg' => 1188, // 9 × 132
            'popular' => true,
            'discount' => 10 // 10% réduction
        ],
        [
            'coins' => 2500,
            'usd' => 20,
            'htg' => 2640, // 20 × 132
            'popular' => false,
            'discount' => 20 // 20% réduction
        ],
        [
            'coins' => 5000,
            'usd' => 35,
            'htg' => 4620, // 35 × 132
            'popular' => false,
            'discount' => 30 // 30% réduction
        ],
        [
            'coins' => 10000,
            'usd' => 60,
            'htg' => 7920, // 60 × 132
            'popular' => false,
            'discount' => 40 // 40% réduction
        ]
    ];

    /**
     * Obtenir tous les forfaits de coins
     */
    public function getCoinPackages(): array
    {
        return self::COIN_PACKAGES;
    }

    /**
     * Convertir coins en USD
     */
    public function coinsToUSD(int $coins): float
    {
        return round($coins / self::COINS_TO_USD, 2);
    }

    /**
     * Convertir coins en HTG
     */
    public function coinsToHTG(int $coins): float
    {
        return round($coins, 2); // 1 coin = 1 HTG
    }

    /**
     * Convertir USD en coins
     */
    public function usdToCoins(float $usd): int
    {
        return (int) ($usd * self::COINS_TO_USD);
    }

    /**
     * Convertir HTG en coins
     */
    public function htgToCoins(float $htg): int
    {
        return (int) $htg; // 1 HTG = 1 coin
    }

    /**
     * Obtenir le taux de conversion USD → HTG
     */
    public function getUSDToHTGRate(): int
    {
        return self::USD_TO_HTG;
    }

    /**
     * Obtenir un forfait spécifique par coins
     */
    public function getPackageByCoins(int $coins): ?array
    {
        foreach (self::COIN_PACKAGES as $package) {
            if ($package['coins'] === $coins) {
                return $package;
            }
        }
        return null;
    }

    /**
     * Formater le prix avec devise
     */
    public function formatPrice(float $amount, string $currency): string
    {
        switch ($currency) {
            case 'USD':
                return '$' . number_format($amount, 2);
            case 'HTG':
                return number_format($amount, 0) . ' HTG';
            case 'COINS':
                return number_format($amount, 0) . ' 💰';
            default:
                return (string) $amount;
        }
    }
}
