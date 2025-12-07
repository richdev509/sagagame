# Guide des Paramètres de Jeu - JEXU

## 📋 Table des Matières

1. [Vue d'ensemble](#vue-densemble)
2. [Bonus Quotidien](#bonus-quotidien)
3. [Frais d'Entrée des Rooms](#frais-dentrée-des-rooms)
4. [Récompenses de Victoire](#récompenses-de-victoire)
5. [Récompenses de Défaite & Match Nul](#récompenses-de-défaite--match-nul)
6. [Limites de Temps](#limites-de-temps)
7. [Système de Progression](#système-de-progression)
8. [Power-ups](#power-ups)
9. [Configuration Technique](#configuration-technique)

---

## 🎯 Vue d'ensemble

Le système de paramétrage de JEXU permet aux administrateurs de configurer dynamiquement tous les aspects économiques et de gameplay du jeu depuis l'interface d'administration, sans toucher au code.

### Accès à l'Administration

1. Accéder à `/admin/login`
2. Se connecter avec le compte admin
3. Naviguer vers **Paramètres** → **🎮 Paramètres de jeu**

---

## 💰 Bonus Quotidien

Récompense journalière offerte aux joueurs pour les encourager à revenir.

### Paramètres

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Montant de base** | `daily_bonus_base` | 50 | Coins reçus quotidiennement (niveau 1) |
| **Bonus par niveau** | `daily_bonus_per_level` | 5 | Coins supplémentaires par niveau |
| **Maximum quotidien** | `daily_bonus_max` | 100 | Plafond du bonus quotidien |

### Calcul du Bonus

```
bonus = min(daily_bonus_base + (niveau * daily_bonus_per_level), daily_bonus_max)
```

**Exemples :**
- Niveau 1 : `50 + (1 × 5) = 55 coins`
- Niveau 5 : `50 + (5 × 5) = 75 coins`
- Niveau 10 : `50 + (10 × 5) = 100 coins` (plafond atteint)

### Utilisation dans le Code

```php
// AuthController.php - claimDailyBonus()
$bonusBase = Setting::get('daily_bonus_base', 50);
$bonusPerLevel = Setting::get('daily_bonus_per_level', 5);
$bonusMax = Setting::get('daily_bonus_max', 100);

$bonusAmount = min($bonusBase + ($user->level * $bonusPerLevel), $bonusMax);
```

---

## 🚪 Frais d'Entrée des Rooms

Mise par défaut requise pour créer ou rejoindre une room selon son type.

### Paramètres par Type de Room

| Type de Room | Clé DB | Valeur par défaut | Description |
|--------------|--------|-------------------|-------------|
| **Easy** | `room_entry_fee_easy` | 20 | Grille 3×3, 3 alignés |
| **Advanced** | `room_entry_fee_advanced` | 50 | Grille évolutive 3→7, règles complexes |
| **Classic** | `room_entry_fee_classic` | 30 | Grille 25×25, 5 alignés |
| **Custom** | `room_entry_fee_custom` | 0 | Grille personnalisée avec power-ups |

### Limites de Mise

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Mise minimale** | `room_min_bet` | 0 | Montant minimum que peut miser un joueur |
| **Mise maximale** | `room_max_bet` | 1000 | Montant maximum que peut miser un joueur |

### Utilisation dans le Code

```php
// GameRoomController.php - store()
$defaultBets = [
    'easy' => Setting::get('room_entry_fee_easy', 20),
    'advanced' => Setting::get('room_entry_fee_advanced', 50),
    'classic' => Setting::get('room_entry_fee_classic', 30),
    'custom' => Setting::get('room_entry_fee_custom', 0)
];

$betAmount = $request->bet_amount ?? $defaultBets[$request->game_type];
```

---

## 🏆 Récompenses de Victoire

Gains et récompenses accordés au gagnant d'une partie.

### Paramètres

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Pourcentage de gain** | `win_reward_percentage` | 180 | % de la mise totale remportée (180 = 180%) |
| **Bonus coins** | `win_bonus_coins` | 10 | Coins bonus ajoutés à chaque victoire |
| **XP par victoire** | `win_xp_reward` | 50 | Points d'expérience gagnés |

### Calcul des Gains

```
gain_total = (mise × 2 × win_reward_percentage / 100) + win_bonus_coins
```

**Exemple :**
- Mise : 50 coins
- Pot total : 100 coins (50 × 2)
- Gain : `(100 × 180 / 100) + 10 = 180 + 10 = 190 coins`

### Multiplicateurs d'Alignement

Le multiplicateur dépend de la longueur de l'alignement gagnant :

| Alignement | Multiplicateur | Exemple (mise 50) |
|------------|----------------|-------------------|
| 3 alignés | 3× | 150 coins |
| 4 alignés | 4× | 200 coins |
| 5 alignés | 5× | 250 coins |
| 6 alignés | 6× | 300 coins |
| 7 alignés | 7× | 350 coins |

---

## 😢 Récompenses de Défaite & Match Nul

Consolation pour le perdant et remboursement en cas de match nul.

### Paramètres de Défaite

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **XP par défaite** | `lose_xp_reward` | 10 | Points d'expérience pour le perdant |
| **Coins de consolation** | `lose_consolation_coins` | 5 | Coins offerts au perdant |

### Paramètres de Match Nul

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Remboursement** | `draw_coins_return` | 100 | % de la mise retournée (100 = remboursement complet) |
| **XP par match nul** | `draw_xp_reward` | 20 | Points d'expérience pour les deux joueurs |

### Calcul du Remboursement

```
remboursement = mise × (draw_coins_return / 100)
```

**Exemples :**
- Mise 50 coins, remboursement 100% → 50 coins remboursés
- Mise 50 coins, remboursement 80% → 40 coins remboursés

---

## ⏱️ Limites de Temps

Configuration des temps de jeu par tour.

### Paramètres

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Temps par défaut** | `default_turn_time_limit` | 300 | Durée par défaut d'un tour (secondes) |
| **Temps minimum** | `min_turn_time_limit` | 60 | Durée minimale sélectionnable (secondes) |
| **Temps maximum** | `max_turn_time_limit` | 600 | Durée maximale sélectionnable (secondes) |

### Utilisation

```php
// GameRoomController.php - store()
$minTime = Setting::get('min_turn_time_limit', 60);
$maxTime = Setting::get('max_turn_time_limit', 600);
$defaultTime = Setting::get('default_turn_time_limit', 300);

$request->validate([
    'time_limit' => "nullable|integer|min:{$minTime}|max:{$maxTime}"
]);
```

---

## 📈 Système de Progression

Configuration du système de niveaux et de la progression des joueurs.

### Paramètres

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Bonus d'inscription** | `registration_bonus` | 100 | Coins offerts à la création du compte |
| **XP par niveau** | `xp_per_level` | 100 | Points d'XP nécessaires pour monter de niveau |
| **Récompense de niveau** | `level_up_coin_reward` | 50 | Coins gagnés à chaque montée de niveau |

### Calcul de Niveau

```
niveau = floor(xp_total / xp_per_level) + 1
```

**Exemples :**
- 0-99 XP → Niveau 1
- 100-199 XP → Niveau 2
- 200-299 XP → Niveau 3
- etc.

### Utilisation

```php
// AuthController.php - register()
$registrationBonus = Setting::get('registration_bonus', 100);

$user = User::create([
    'coins' => $registrationBonus,
    'level' => 1,
    'xp' => 0
]);
```

---

## ⚡ Power-ups

Configuration des conditions d'accès aux power-ups.

### Paramètres

| Paramètre | Clé DB | Valeur par défaut | Description |
|-----------|--------|-------------------|-------------|
| **Power-ups requis (Custom)** | `custom_mode_powerup_required` | 1 | Nombre minimum de power-ups pour jouer en mode Custom |

### Vérification d'Accès

```php
// GameRoomController.php
$minPowerUps = Setting::get('custom_mode_powerup_required', 1);
$powerUpCount = $user->powerUps()->sum('quantity');

if ($powerUpCount < $minPowerUps) {
    return response()->json([
        'message' => 'Le mode personnalisé nécessite au moins ' . $minPowerUps . ' objet(s).'
    ], 403);
}
```

---

## 🔧 Configuration Technique

### Base de Données

Tous les paramètres sont stockés dans la table `settings` :

```sql
CREATE TABLE settings (
    id BIGINT PRIMARY KEY,
    `key` VARCHAR(255) UNIQUE,
    value TEXT,
    type VARCHAR(50),
    `group` VARCHAR(50),
    description TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Modèle Setting

```php
// app/Models/Setting.php
class Setting extends Model
{
    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        if (!$setting) return $default;
        return self::castValue($setting->value, $setting->type);
    }
}
```

### Seeders

```bash
# Initialiser tous les paramètres
php artisan db:seed --class=GameSettingsSeeder

# Ou via DatabaseSeeder
php artisan db:seed
```

### Migration

```bash
# La migration crée la structure settings (déjà existante)
php artisan migrate
```

---

## 📊 Tableau Récapitulatif

| Catégorie | Nombre de paramètres | Impact |
|-----------|---------------------|--------|
| **Bonus quotidien** | 3 | Rétention des joueurs |
| **Frais de room** | 6 | Économie du jeu |
| **Récompenses victoire** | 3 | Motivation à jouer |
| **Défaite & match nul** | 4 | Expérience joueur |
| **Limites de temps** | 3 | Rythme de jeu |
| **Progression** | 3 | Engagement long terme |
| **Power-ups** | 1 | Équilibrage gameplay |
| **TOTAL** | **23 paramètres** | |

---

## 🎮 Cas d'Usage

### 1. Événement "Double Coins"

Augmenter temporairement les gains :

```
win_reward_percentage: 180 → 360
win_bonus_coins: 10 → 20
```

### 2. Période d'Essai Gratuite

Réduire les barrières d'entrée :

```
room_entry_fee_easy: 20 → 0
room_entry_fee_advanced: 50 → 10
registration_bonus: 100 → 500
```

### 3. Encourager le Mode Custom

```
custom_mode_powerup_required: 1 → 0
room_entry_fee_custom: 0 (inchangé)
```

### 4. Réduire le Temps de Jeu

Accélérer les parties :

```
default_turn_time_limit: 300 → 120
min_turn_time_limit: 60 → 30
max_turn_time_limit: 600 → 300
```

---

## ⚠️ Recommandations

### Équilibrage Économique

1. **Ratio gains/pertes** : Le `win_reward_percentage` devrait être au moins 150% pour motiver les joueurs
2. **Bonus quotidien** : Doit être suffisant pour jouer 2-3 parties gratuites par jour
3. **Progression** : `xp_per_level` doit augmenter la difficulté progressivement

### Tests Recommandés

Avant de modifier en production :

1. ✅ Tester sur un compte test
2. ✅ Simuler 10-20 parties avec les nouvelles valeurs
3. ✅ Vérifier l'impact sur l'économie (inflation/déflation)
4. ✅ Obtenir des retours des joueurs bêta

### Backup

Avant toute modification majeure :

```bash
# Exporter les paramètres actuels
php artisan db:table settings --dump > settings_backup.sql
```

---

## 🔗 Liens Utiles

- [Documentation Admin](./ADMIN_GUIDE.md)
- [Architecture Paiement](./PAYMENT_ARCHITECTURE.md)
- [Guide Power-ups](./POWER_UP_IMPLEMENTATION.md)
- [Liste des Features](./FEATURES_LIST.md)

---

**Date de création** : 7 décembre 2025  
**Dernière mise à jour** : 7 décembre 2025  
**Version** : 1.0  
**Statut** : ✅ Système opérationnel
