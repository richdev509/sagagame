# Solution Stripe - Guide de Dépannage

## 🔍 Problème Initial
**Erreur** : "Stripe n'est pas initialisé. Vérifiez la configuration"

---

## ✅ Solutions Appliquées

### 1. Configuration des Routes (CRITIQUE)

**Problème** : Route `/stripe/config` retournait 401 Unauthorized

**Cause** : La route était à l'intérieur du middleware `auth`

**Solution** : Déplacer la route `/stripe/config` **EN DEHORS** du middleware d'authentification

```php
// ❌ INCORRECT - Dans routes/web.php
Route::middleware(['auth'])->group(function () {
    Route::get('/stripe/config', [CoinShopController::class, 'getStripeConfig']);
});

// ✅ CORRECT - Hors du groupe auth
Route::middleware(['auth'])->group(function () {
    Route::get('/coin-shop', [CoinShopController::class, 'index']);
    Route::post('/coin-shop/purchase', [CoinShopController::class, 'purchase']);
    Route::post('/coin-shop/create-payment-intent', [CoinShopController::class, 'createPaymentIntent']);
    Route::post('/coin-shop/confirm-payment', [CoinShopController::class, 'confirmPayment']);
});

// Route publique (la clé publique Stripe n'est pas sensible)
Route::get('/stripe/config', [CoinShopController::class, 'getStripeConfig']);
```

**Justification** : La clé publique Stripe (`pk_live_...`) est conçue pour être exposée publiquement. Elle ne peut pas effectuer d'opérations sensibles.

---

### 2. Chargement Dynamique de Stripe.js (SOLUTION PRINCIPALE)

**Problème** : Race condition entre le chargement du script CDN et l'initialisation Vue

**Cause** : Le script `<script src="https://js.stripe.com/v3/"></script>` dans le HTML se charge de manière asynchrone, mais Vue essaie d'initialiser Stripe avant que le script soit prêt.

**Solution** : Charger Stripe.js dynamiquement **dans le composant Vue**

#### Fichier : `resources/js/components/CoinShopModal.vue`

```javascript
// 1. Variables de contrôle
let stripe = null;
let cardElement = null;
let stripeInitialized = false;
let stripeLoading = false;

// 2. Fonction de chargement dynamique du script
async function loadStripeScript() {
  // Si déjà chargé, retourner immédiatement
  if (window.Stripe) {
    console.log('✅ Stripe.js already loaded');
    return true;
  }

  console.log('📥 Loading Stripe.js from CDN...');
  
  // Créer et charger le script de manière programmatique
  return new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://js.stripe.com/v3/';
    
    script.onload = () => {
      console.log('✅ Stripe.js loaded from CDN');
      resolve(true);
    };
    
    script.onerror = () => {
      console.error('❌ Failed to load Stripe.js from CDN');
      reject(new Error('Failed to load Stripe.js'));
    };
    
    document.head.appendChild(script);
  });
}

// 3. Fonction d'initialisation refactorisée
async function initializeStripe() {
  // Éviter les initialisations multiples
  if (stripeInitialized || stripeLoading) {
    console.log('⏭️ Stripe already initialized or loading');
    return;
  }

  stripeLoading = true;
  console.log('🔄 Initializing Stripe...');

  try {
    // Étape 1 : Charger Stripe.js depuis le CDN
    await loadStripeScript();

    // Étape 2 : Récupérer la clé publique depuis la base de données
    console.log('🔄 Fetching Stripe config from /stripe/config...');
    const response = await fetch('/stripe/config', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      }
    });

    console.log('📡 Config response status:', response.status);

    if (!response.ok) {
      const errorText = await response.text();
      console.error('❌ Failed to fetch Stripe config:', {
        status: response.status,
        statusText: response.statusText,
        body: errorText
      });
      throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }

    const data = await response.json();
    console.log('📦 Config received:', {
      hasKey: !!data.publishable_key,
      keyLength: data.publishable_key?.length,
      keyPrefix: data.publishable_key?.substring(0, 7)
    });

    const { publishable_key } = data;

    if (!publishable_key || publishable_key.trim() === '') {
      console.error('❌ Stripe publishable key is empty');
      throw new Error('Stripe publishable key is empty');
    }

    // Étape 3 : Initialiser Stripe avec la clé
    stripe = window.Stripe(publishable_key);
    stripeInitialized = true;
    console.log('✅ Stripe initialized successfully');

    // Étape 4 : Initialiser les éléments si le modal est visible
    if (props.isVisible && paymentMethod.value === 'card') {
      await initializeStripeElements();
    }
  } catch (error) {
    console.error('❌ Failed to initialize Stripe:', error);
    showToast('Erreur lors de l\'initialisation du paiement', 'error');
  } finally {
    stripeLoading = false;
  }
}
```

#### Fichier : `resources/views/game.blade.php`

```html
<!-- ❌ NE PAS utiliser de balise script statique -->
<script src="https://js.stripe.com/v3/"></script>

<!-- ✅ LAISSER Vue charger le script dynamiquement -->
<!-- Pas de balise script Stripe nécessaire ici -->
```

---

### 3. Configuration Backend (Vérifiée)

#### Fichier : `app/Http/Controllers/CoinShopController.php`

```php
public function getStripeConfig()
{
    // Charge depuis la base de données en priorité, puis config en fallback
    $publishableKey = \App\Models\Setting::get('stripe_publishable_key') 
                      ?: config('services.stripe.key');
    
    return response()->json([
        'publishable_key' => $publishableKey ?? ''
    ]);
}
```

#### Fichier : `app/Models/Setting.php`

```php
public static function get(string $key, $default = null)
{
    $setting = self::where('key', $key)->first();
    
    if (!$setting) {
        return $default;
    }
    
    return self::castValue($setting->value, $setting->type);
}
```

---

## 🗄️ Configuration Base de Données

### Table : `settings`

Les clés Stripe doivent être stockées dans la table `settings` :

| key | value | type | description |
|-----|-------|------|-------------|
| `stripe_publishable_key` | `pk_live_51QAiGU...` (107 chars) | `string` | Clé publique Stripe |
| `stripe_secret_key` | `rk_live_51QAiGU...` (107 chars) | `string` | Clé secrète Stripe |
| `stripe_enabled` | `true` | `boolean` | Activer/désactiver Stripe |
| `stripe_mode` | `live` | `string` | Mode (live ou test) |

---

## 🧪 Tests de Vérification

### Test 1 : Vérifier les Clés dans la Base de Données

```php
php -r "
require 'vendor/autoload.php';
\$app = require_once 'bootstrap/app.php';
\$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

\$key = App\Models\Setting::get('stripe_publishable_key');
echo 'Stripe Key: ' . substr(\$key, 0, 20) . '... (' . strlen(\$key) . ' chars)' . PHP_EOL;
"
```

**Résultat attendu** : `Stripe Key: pk_live_51QAiGUGPt6a... (107 chars)`

### Test 2 : Tester la Route `/stripe/config`

```php
// Créer un fichier test_stripe_route.php à la racine
<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create('/stripe/config', 'GET');
$response = $kernel->handle($request);

echo "Status: " . $response->getStatusCode() . PHP_EOL;
echo "Response: " . $response->getContent() . PHP_EOL;
```

```bash
php test_stripe_route.php
```

**Résultat attendu** :
```
Status: 200
Response: {"publishable_key":"pk_live_51QAiGU..."}
```

### Test 3 : Console du Navigateur

Ouvrir DevTools (F12) → Console, puis ouvrir le modal de la boutique :

**Séquence attendue** :
```
📥 Loading Stripe.js from CDN...
✅ Stripe.js loaded from CDN
🔄 Initializing Stripe...
🔄 Fetching Stripe config from /stripe/config...
📡 Config response status: 200
📦 Config received: {hasKey: true, keyLength: 107, keyPrefix: "pk_live"}
✅ Stripe initialized successfully
```

---

## 🚨 Problèmes Courants et Solutions

### Problème : "Stripe n'est pas initialisé"

**Vérifications** :
1. ✅ Route `/stripe/config` est **hors** du middleware `auth`
2. ✅ Clé `stripe_publishable_key` existe dans la table `settings`
3. ✅ Fonction `loadStripeScript()` est présente dans `CoinShopModal.vue`
4. ✅ `npm run build` exécuté après modification
5. ✅ Cache du navigateur vidé (Ctrl+F5)

### Problème : 401 Unauthorized sur `/stripe/config`

**Solution** : Déplacer la route hors du groupe `middleware(['auth'])`

### Problème : Stripe.js ne se charge pas

**Vérifications** :
1. Onglet Network → Chercher `js.stripe.com/v3/` → Status 200
2. Console → Vérifier message `✅ Stripe.js loaded from CDN`
3. Vérifier qu'aucun bloqueur de publicité ne bloque Stripe

### Problème : Clé publique vide

**Solution** : Vérifier la base de données
```sql
SELECT * FROM settings WHERE `key` = 'stripe_publishable_key';
```

Si vide, insérer :
```sql
INSERT INTO settings (`key`, `value`, `type`, `description`) 
VALUES ('stripe_publishable_key', 'pk_live_VOTRE_CLE', 'string', 'Clé publique Stripe');
```

---

## 📋 Checklist de Déploiement

Avant de déployer les changements Stripe :

- [ ] Clés Stripe ajoutées dans la table `settings` (pas dans `.env`)
- [ ] Route `/stripe/config` placée **hors** du middleware `auth` dans `routes/web.php`
- [ ] Fonction `loadStripeScript()` présente dans `CoinShopModal.vue`
- [ ] Fonction `initializeStripe()` refactorisée pour utiliser `loadStripeScript()`
- [ ] Variables `stripeInitialized` et `stripeLoading` déclarées
- [ ] `npm run build` exécuté
- [ ] Tests navigateur effectués (console logs)
- [ ] Test de paiement réel effectué en mode test

---

## 🔧 Commandes Utiles

### Rebuild Frontend
```bash
npm run build
```

### Vider le Cache Laravel
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### Vérifier les Routes
```bash
php artisan route:list | findstr stripe
```

**Résultat attendu** :
```
GET|HEAD  stripe/config ... CoinShopController@getStripeConfig
```

---

## 📖 Ressources

- [Documentation Stripe.js](https://stripe.com/docs/js)
- [Stripe Elements Guide](https://stripe.com/docs/payments/elements)
- [Stripe Security Best Practices](https://stripe.com/docs/security)

---

## 🎯 Points Clés à Retenir

1. **Route publique** : `/stripe/config` doit être accessible sans authentification
2. **Chargement dynamique** : Toujours charger Stripe.js depuis Vue, pas depuis HTML
3. **Base de données** : Les clés doivent venir de `settings`, pas de `.env`
4. **Clé publique** : Peut être exposée publiquement (par design Stripe)
5. **Clé secrète** : Doit rester côté serveur uniquement (jamais dans JS)

---

**Date de création** : 7 décembre 2025  
**Dernière mise à jour** : 7 décembre 2025  
**Statut** : ✅ Solution testée et validée
