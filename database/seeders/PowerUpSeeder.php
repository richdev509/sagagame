<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PowerUp;

class PowerUpSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $powerUps = [
            // ========== ATTAQUE ==========
            [
                'name' => 'Bombe',
                'slug' => 'bomb',
                'description' => 'Détruit un symbole adverse de ton choix',
                'type' => 'attack',
                'price' => 5,
                'icon' => '💣',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],
            [
                'name' => 'Drone',
                'slug' => 'drone',
                'description' => 'Détruit 2 symboles adverses',
                'type' => 'attack',
                'price' => 25,
                'icon' => '🚁',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],
            [
                'name' => 'Mine',
                'slug' => 'mine',
                'description' => 'Place une mine sur une case qui détruit n\'importe quel symbole qui joue dessus',
                'type' => 'attack',
                'price' => 10,
                'icon' => '💥',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],

            // ========== DÉFENSE ==========
            [
                'name' => 'Bouclier Bronze',
                'slug' => 'shield_bronze',
                'description' => 'Protège 1 symbole contre uniquement Bombe',
                'type' => 'defense',
                'price' => 10,
                'icon' => '🛡️',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],
            [
                'name' => 'Bouclier Or',
                'slug' => 'shield_gold',
                'description' => 'Protège 2 symboles contre Bombe et Drone. Reste actif après Bombe, disparaît après Drone',
                'type' => 'defense',
                'price' => 20,
                'icon' => '🥇',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],
            [
                'name' => 'Bouclier Diamond',
                'slug' => 'shield_diamond',
                'description' => 'Protection complète définitive contre toutes les attaques',
                'type' => 'defense',
                'price' => 100,
                'icon' => '💎',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],

            // ========== SPÉCIAUX ==========
            [
                'name' => 'Échange',
                'slug' => 'swap',
                'description' => 'Convertit un symbole adverse en tien (1× par match)',
                'type' => 'special',
                'price' => 250,
                'icon' => '🔄',
                'usage_limit' => 1, // 1× par match
                'is_active' => false // À venir
            ],
            [
                'name' => 'Gel',
                'slug' => 'freeze',
                'description' => 'Passe ton tour stratégiquement (1× par match)',
                'type' => 'special',
                'price' => 250,
                'icon' => '❄️',
                'usage_limit' => 1, // 1× par match
                'is_active' => false // À venir
            ],
            [
                'name' => 'Double Coup',
                'slug' => 'double_move',
                'description' => 'Joue 2 fois d\'affilée ce tour (1× par match)',
                'type' => 'special',
                'price' => 300,
                'icon' => '⚡',
                'usage_limit' => 1, // 1× par match
                'is_active' => false // À venir
            ],
            [
                'name' => 'Vision',
                'slug' => 'vision',
                'description' => 'Révèle les 3 meilleurs coups possibles (1× par match)',
                'type' => 'special',
                'price' => 500,
                'icon' => '👁️',
                'usage_limit' => 1, // 1× par match
                'is_active' => false // À venir
            ],
            [
                'name' => 'Radar',
                'slug' => 'radar',
                'description' => 'Détecte les mines placées. Actif pendant 30s puis permanent',
                'type' => 'special',
                'price' => 25,
                'icon' => '📡',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],
            [
                'name' => 'Annulation',
                'slug' => 'undo',
                'description' => 'Active avant le tour adverse. Annule automatiquement son prochain coup',
                'type' => 'special',
                'price' => 150,
                'icon' => '⏮️',
                'usage_limit' => null, // Illimité
                'is_active' => false // À venir
            ],
            [
                'name' => 'Time Freeze',
                'slug' => 'time_freeze',
                'description' => 'Gèle le timer pendant 30 secondes',
                'type' => 'special',
                'price' => 25,
                'icon' => '⏸️',
                'usage_limit' => null, // Illimité
                'is_active' => true // ✅ ACTIF
            ],
        ];

        foreach ($powerUps as $powerUp) {
            PowerUp::updateOrCreate(
                ['slug' => $powerUp['slug']], // Clé unique
                $powerUp // Données à créer ou mettre à jour
            );
        }
    }
}
