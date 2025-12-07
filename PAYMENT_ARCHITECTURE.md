# Architecture du Système de Paiement JEXU

## 📐 Architecture Technique

### Composants Principaux

```
Frontend (Vue.js)
    ↓
CoinShopController (Laravel)
    ↓
[StripePaymentService | MonCashPaymentService]
    ↓
CoinPurchase Model (Database)
    ↓
Payment Provider (Stripe/MonCash)
    ↓
PaymentCallbackController (Webhook/Callback)
    ↓
Update User Coins + Purchase Status
```

---

## 🗂️ Structure des Fichiers

### Backend

```
app/
├── Models/
│   └── CoinPurchase.php                    # Modèle pour coin_purchases table
├── Services/
│   ├── CurrencyService.php                 # Forfaits et conversion USD/HTG
│   ├── StripePaymentService.php            # Intégration Stripe
│   └── MonCashPaymentService.php           # Intégration MonCash
├── Http/Controllers/
│   ├── CoinShopController.php              # Endpoints API boutique coins
│   └── PaymentCallbackController.php       # Gestion callbacks/webhooks

database/migrations/
└── 2025_12_07_015405_create_coin_purchases_table.php

routes/
├── api.php                                  # Routes API (GET/POST coin-shop)
└── web.php                                  # Routes callbacks (publiques)

config/
└── services.php                             # Configuration Stripe & MonCash
```

### Frontend

```
resources/js/
├── components/
│   ├── CoinShopModal.vue                   # Modal d'achat de coins
│   └── GameHeader.vue                       # Bouton "+" pour ouvrir modal
├── pages/
│   └── PaymentResult.vue                    # Page de résultat (non utilisée, modal JS inline)
└── app.js                                   # Gestion popup résultat paiement
```

---

## 🔄 Flux de Paiement Détaillé

### 1. Initiation du Paiement

**Action utilisateur** : Clic sur "ACHETER" dans `CoinShopModal.vue`

```javascript
// CoinShopModal.vue
const paymentMethod = selectedCurrency.value === 'USD' ? 'stripe' : 'moncash';

const response = await fetch('/api/coin-shop/purchase', {
  method: 'POST',
  body: JSON.stringify({
    coins: 1000,
    currency: 'USD',
    payment_method: 'stripe'
  })
});

// Redirection vers payment_url
window.location.href = data.payment_url;
```

**Backend** : `CoinShopController::purchase()`

```php
// 1. Valider le forfait
$package = $this->currencyService->getPackageByCoins($coinsAmount);

// 2. Créer l'enregistrement
$purchase = CoinPurchase::create([
    'reference_id' => Str::uuid()->toString(),
    'user_id' => $user->id,
    'coins_amount' => 1000,
    'price' => 9.00,
    'currency' => 'USD',
    'payment_method' => 'stripe',
    'status' => 'pending',
]);

// 3. Générer l'URL de paiement
if ($paymentMethod === 'stripe') {
    $paymentUrl = $this->stripeService->createPaymentSession($purchase);
} else {
    $paymentUrl = $this->monCashService->createPayment($purchase);
}

// 4. Sauvegarder l'URL et retourner
$purchase->update(['payment_url' => $paymentUrl]);
return ['success' => true, 'payment_url' => $paymentUrl];
```

### 2. Traitement du Paiement

**Stripe** : `StripePaymentService::createPaymentSession()`

```php
use Stripe\Checkout\Session as StripeSession;

$session = StripeSession::create([
    'payment_method_types' => ['card'],
    'line_items' => [[
        'price_data' => [
            'currency' => 'usd',
            'product_data' => [
                'name' => '1000 Coins',
            ],
            'unit_amount' => 900, // $9.00 en cents
        ],
        'quantity' => 1,
    ]],
    'mode' => 'payment',
    'success_url' => route('payment.stripe.callback', ['reference_id' => $purchase->reference_id]) . '?session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => route('payment.cancelled', ['reference_id' => $purchase->reference_id]),
    'client_reference_id' => $purchase->reference_id,
]);

return $session->url; // Stripe Checkout URL
```

**MonCash** : `MonCashPaymentService::createPayment()`

```php
// 1. Obtenir un token d'accès
$token = Http::withBasicAuth($clientId, $clientSecret)
    ->asForm()
    ->post($baseUrl . '/oauth/token', [
        'grant_type' => 'client_credentials',
        'scope' => 'read,write',
    ])
    ->json('access_token');

// 2. Créer le paiement
$response = Http::withToken($token)
    ->post($baseUrl . '/Api/v1/CreatePayment', [
        'amount' => 1188, // HTG
        'orderId' => $purchase->reference_id,
        'currency' => 'HTG',
    ]);

$paymentToken = $response->json('payment_token');

// 3. Construire l'URL de paiement
return $paymentUrl . '?payment_token=' . $paymentToken;
```

### 3. Callback après Paiement

**Stripe** : Route `GET /payment/stripe/callback/{reference_id}`

```php
// PaymentCallbackController::stripeCallback()

// 1. Récupérer l'achat
$purchase = CoinPurchase::where('reference_id', $referenceId)->first();

// 2. Vérifier si déjà traité (idempotence)
if ($purchase->status === 'completed') {
    return redirect(...); // Déjà complété
}

// 3. Vérifier le paiement avec Stripe
$verification = $this->stripeService->verifyPayment($sessionId);

if ($verification['success']) {
    DB::transaction(function () use ($purchase, $verification) {
        // Marquer comme complété
        $purchase->markAsCompleted($verification['transaction_id']);
        
        // Ajouter les coins
        $user = $purchase->user;
        $user->coins += $purchase->coins_amount;
        $user->save();
    });
    
    return redirect(config('app.frontend_url') . '/payment-result?success=true&coins=' . $purchase->coins_amount);
}
```

**MonCash** : Route `GET /payment/moncash/callback/{reference_id}`

```php
// PaymentCallbackController::monCashCallback()

// 1. Récupérer le transactionId depuis les query params
$transactionId = $request->query('transactionId');

// 2. Récupérer l'achat
$purchase = CoinPurchase::where('reference_id', $referenceId)->first();

// 3. Vérifier le paiement avec MonCash API
$verification = $this->monCashService->verifyPayment($transactionId);

if ($verification['success']) {
    // Même logique que Stripe : transaction DB + ajout coins
}
```

### 4. Affichage du Résultat

**Frontend** : `app.js::checkPaymentResult()`

```javascript
// Détecte les query params
const urlParams = new URLSearchParams(window.location.search);
const success = urlParams.get('success');
const coins = urlParams.get('coins');

// Affiche une modal avec le résultat
showPaymentResult(success === 'true', message, coins);

// Rafraîchit les données utilisateur
refreshUserData();

// Nettoie l'URL
window.history.replaceState({}, document.title, window.location.pathname);
```

---

## 🛡️ Sécurité

### 1. Idempotence

Empêche le double-creditage des coins :

```php
if ($purchase->status === 'completed') {
    return redirect(...); // Déjà traité, ne pas re-créditer
}
```

### 2. Vérification côté serveur

**CRITIQUE** : Toujours vérifier le paiement avec l'API du provider :

```php
// ❌ JAMAIS faire ça (confiance aveugle au client)
if ($request->query('status') === 'success') {
    $user->coins += 1000; // DANGER
}

// ✅ Toujours vérifier avec l'API
$verification = $stripeService->verifyPayment($sessionId);
if ($verification['success']) {
    // OK, le paiement est confirmé par Stripe
}
```

### 3. Signature Webhook (Stripe)

Vérifie que les webhooks viennent bien de Stripe :

```php
public function stripeWebhook(Request $request)
{
    $signature = $request->header('Stripe-Signature');
    $payload = $request->getContent();
    
    if (!$this->stripeService->verifyWebhookSignature($payload, $signature)) {
        return response()->json(['error' => 'Invalid signature'], 400);
    }
    
    // Traiter l'événement
}
```

### 4. Transaction atomique

Garantit que le statut et les coins sont mis à jour ensemble :

```php
DB::transaction(function () use ($purchase) {
    $purchase->markAsCompleted($transactionId);
    
    $user = $purchase->user;
    $user->coins += $purchase->coins_amount;
    $user->save();
    
    // Si une erreur survient ici, tout est rollback
});
```

---

## 📊 Modèle de Données

### Table `coin_purchases`

```sql
CREATE TABLE coin_purchases (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    reference_id VARCHAR(255) UNIQUE NOT NULL,      -- UUID généré par Laravel
    user_id BIGINT UNSIGNED NOT NULL,               -- Foreign key vers users
    coins_amount INT NOT NULL,                       -- Nombre de coins achetés
    price DECIMAL(10,2) NOT NULL,                    -- Montant payé (USD ou HTG)
    currency ENUM('USD', 'HTG') NOT NULL,            -- Devise du paiement
    payment_method ENUM('stripe', 'moncash') NOT NULL,
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    transaction_id VARCHAR(255) NULL,                -- ID de transaction du provider
    payment_url TEXT NULL,                           -- URL de paiement générée
    metadata JSON NULL,                              -- Données supplémentaires
    completed_at TIMESTAMP NULL,                     -- Date de complétion
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_reference_id (reference_id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Modèle Eloquent

```php
class CoinPurchase extends Model
{
    protected $fillable = [
        'reference_id', 'user_id', 'coins_amount', 'price', 
        'currency', 'payment_method', 'status', 'transaction_id', 
        'payment_url', 'metadata', 'completed_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'coins_amount' => 'integer',
        'metadata' => 'array',
        'completed_at' => 'datetime',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopePending($query) {
        return $query->where('status', 'pending');
    }

    // Méthodes
    public function markAsCompleted(string $transactionId = null): void {
        $this->update([
            'status' => 'completed',
            'transaction_id' => $transactionId,
            'completed_at' => now(),
        ]);
    }
}
```

---

## 🧪 Tests

### Test manuel du flux complet

```bash
# 1. Démarrer le serveur
php artisan serve

# 2. Compiler le frontend
npm run build

# 3. Se connecter avec un utilisateur test

# 4. Ouvrir la console navigateur (F12)

# 5. Cliquer sur le bouton "+" → Choisir un forfait

# 6. Observer la redirection vers Stripe/MonCash

# 7. Utiliser une carte de test Stripe :
#    4242 4242 4242 4242
#    Expiration : 12/25
#    CVC : 123

# 8. Vérifier la redirection de retour avec popup

# 9. Consulter la base de données :
SELECT * FROM coin_purchases ORDER BY created_at DESC LIMIT 1;
SELECT coins FROM users WHERE id = 1; -- Vérifier l'ajout des coins
```

### Test de l'idempotence

```bash
# 1. Effectuer un paiement réussi
# 2. Récupérer le reference_id depuis coin_purchases
# 3. Rejouer le callback manuellement :

curl "http://localhost:8000/payment/stripe/callback/{reference_id}?session_id=test_session"

# 4. Vérifier que les coins ne sont PAS ajoutés une 2ème fois
```

---

## 🔍 Monitoring & Logs

### Logs Laravel

```bash
# Suivre les logs en temps réel
tail -f storage/logs/laravel.log | grep -i payment

# Rechercher les erreurs
grep "ERROR" storage/logs/laravel.log | grep -i payment
```

### Requêtes SQL utiles

```sql
-- Statistiques générales
SELECT 
    COUNT(*) as total_purchases,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'completed' THEN price ELSE 0 END) as total_revenue
FROM coin_purchases;

-- Revenus par méthode de paiement
SELECT 
    payment_method,
    currency,
    COUNT(*) as transactions,
    SUM(price) as revenue,
    AVG(price) as avg_transaction
FROM coin_purchases
WHERE status = 'completed'
GROUP BY payment_method, currency;

-- Paiements suspects (en pending depuis > 1h)
SELECT * FROM coin_purchases
WHERE status = 'pending'
AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR);
```

---

## 📈 Métriques Importantes

### KPIs à surveiller

1. **Taux de conversion** :
   ```sql
   SELECT 
       ROUND(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as conversion_rate
   FROM coin_purchases;
   ```

2. **Panier moyen** :
   ```sql
   SELECT AVG(price) as avg_basket
   FROM coin_purchases
   WHERE status = 'completed';
   ```

3. **Temps moyen de paiement** :
   ```sql
   SELECT AVG(TIMESTAMPDIFF(SECOND, created_at, completed_at)) as avg_payment_time_seconds
   FROM coin_purchases
   WHERE status = 'completed';
   ```

---

## 🚨 Alertes à Configurer

1. **Taux d'échec élevé** : Si > 10% des paiements échouent
2. **Paiements bloqués** : Si des purchases restent en `pending` > 1h
3. **Erreurs API** : Logs d'erreur sur les services Stripe/MonCash
4. **Webhook Stripe down** : Si aucun webhook reçu pendant 1h

---

## 📝 TODO / Améliorations Futures

- [ ] Command Artisan pour nettoyer les `pending` expirés
- [ ] Interface admin pour consulter les paiements
- [ ] Emails de reçu automatiques après achat réussi
- [ ] Système de remboursement
- [ ] Support des webhooks MonCash (si disponible)
- [ ] Tests unitaires pour les services de paiement
- [ ] Rate limiting sur les endpoints de paiement
- [ ] Gestion des disputes/chargebacks Stripe
- [ ] Export CSV des transactions pour comptabilité
