# 💳 Paiement Direct par Carte avec Stripe Elements

## 🎯 Nouveau Système - Sans Redirection !

Au lieu de rediriger vers Stripe Checkout, les joueurs peuvent maintenant **payer directement dans le modal** avec **Stripe Elements**.

---

## ✨ Avantages du Paiement Direct

### Pour l'Utilisateur :
- ✅ **Pas de redirection** : Reste sur la page du jeu
- ✅ **Expérience fluide** : Saisie de carte intégrée au design gaming
- ✅ **Plus rapide** : Moins d'étapes
- ✅ **Même sécurité** : Stripe Elements (certifié PCI-DSS Level 1)

### Pour le Développeur :
- ✅ **Contrôle total** : Design personnalisé
- ✅ **Meilleure conversion** : Moins de friction
- ✅ **Validation en temps réel** : Erreurs instantanées
- ✅ **Pas de callback complexe** : Confirmation immédiate

---

## 🔄 Nouveau Flux de Paiement

### Paiement par Carte (Stripe Elements) :

```
1. Utilisateur ouvre modal
2. Sélectionne "Carte bancaire"
3. Entre montant coins (ex: 1000)
4. Voit prix calculé ($7.58 USD)
5. Entre infos carte DANS LE MODAL
   ├─ Numéro de carte
   ├─ Date d'expiration
   └─ CVC
6. Clique "ACHETER"
7. Frontend crée Payment Intent via API
8. Frontend confirme paiement avec Stripe.js
9. Backend vérifie et ajoute coins
10. Utilisateur voit confirmation
11. Coins apparaissent immédiatement ✨
```

**Temps total : ~10 secondes** (vs ~30 secondes avec redirection)

### Paiement Mobile (MonCash) :

```
1. Utilisateur ouvre modal
2. Sélectionne "Paiement mobile"
3. Entre montant coins (ex: 1000)
4. Voit prix calculé (1000 HTG)
5. Clique "ACHETER"
6. Redirection vers MonCash (nécessaire)
7. Finalise paiement sur MonCash
8. Retour automatique
9. Coins ajoutés ✨
```

---

## 🛠️ Implémentation Technique

### Frontend (Vue.js)

#### 1. Initialisation de Stripe Elements

```javascript
// Dans CoinShopModal.vue
import { onMounted, watch } from 'vue';

let stripe = null;
let cardElement = null;

onMounted(async () => {
  // Récupérer la clé publique depuis backend
  const { publishable_key } = await fetch('/api/stripe/config').then(r => r.json());
  
  // Initialiser Stripe
  stripe = window.Stripe(publishable_key);
  
  // Créer Card Element
  const elements = stripe.elements();
  cardElement = elements.create('card', {
    style: {
      base: {
        fontSize: '16px',
        color: '#FFD700',
        backgroundColor: 'rgba(30, 30, 60, 0.6)'
      }
    }
  });
  
  cardElement.mount('#card-element');
});
```

#### 2. Traitement du Paiement

```javascript
async function processStripePayment() {
  // Étape 1 : Créer Payment Intent
  const { client_secret, reference_id } = await fetch('/api/coin-shop/create-payment-intent', {
    method: 'POST',
    body: JSON.stringify({ coins: 1000, currency: 'USD', payment_method: 'stripe' })
  }).then(r => r.json());

  // Étape 2 : Confirmer paiement avec Stripe
  const { error, paymentIntent } = await stripe.confirmCardPayment(client_secret, {
    payment_method: { card: cardElement }
  });

  if (paymentIntent.status === 'succeeded') {
    // Étape 3 : Confirmer côté backend
    await fetch('/api/coin-shop/confirm-payment', {
      method: 'POST',
      body: JSON.stringify({
        payment_intent_id: paymentIntent.id,
        reference_id: reference_id
      })
    });
    
    // Succès ! Coins ajoutés
  }
}
```

### Backend (Laravel)

#### 1. Routes API

```php
// routes/api.php
Route::get('/stripe/config', [CoinShopController::class, 'getStripeConfig']);
Route::post('/coin-shop/create-payment-intent', [CoinShopController::class, 'createPaymentIntent']);
Route::post('/coin-shop/confirm-payment', [CoinShopController::class, 'confirmPayment']);
```

#### 2. Création Payment Intent

```php
public function createPaymentIntent(Request $request)
{
    $coins = $request->coins; // 1000
    $price = round($coins / 132, 2); // $7.58

    // Créer enregistrement purchase
    $purchase = CoinPurchase::create([
        'reference_id' => Str::uuid(),
        'user_id' => Auth::id(),
        'coins_amount' => $coins,
        'price' => $price,
        'currency' => 'USD',
        'status' => 'pending'
    ]);

    // Créer Payment Intent Stripe
    $paymentIntent = $this->stripeService->createPaymentIntent($purchase);

    return response()->json([
        'client_secret' => $paymentIntent->client_secret,
        'reference_id' => $purchase->reference_id
    ]);
}
```

#### 3. Confirmation du Paiement

```php
public function confirmPayment(Request $request)
{
    $purchase = CoinPurchase::where('reference_id', $request->reference_id)->firstOrFail();

    // Vérifier avec Stripe
    $verification = $this->stripeService->verifyPaymentIntent($request->payment_intent_id);

    if ($verification['status'] === 'succeeded') {
        // Marquer comme complété
        $purchase->update(['status' => 'completed', 'transaction_id' => $request->payment_intent_id]);

        // Ajouter coins au joueur
        $user = Auth::user();
        $user->coins += $purchase->coins_amount;
        $user->save();

        return response()->json(['success' => true, 'new_balance' => $user->coins]);
    }
}
```

#### 4. Stripe Payment Service

```php
// app/Services/StripePaymentService.php
use Stripe\PaymentIntent;

public function createPaymentIntent(CoinPurchase $purchase): ?PaymentIntent
{
    return PaymentIntent::create([
        'amount' => (int) ($purchase->price * 100), // cents
        'currency' => 'usd',
        'metadata' => [
            'reference_id' => $purchase->reference_id,
            'coins_amount' => $purchase->coins_amount
        ],
        'automatic_payment_methods' => ['enabled' => true]
    ]);
}

public function verifyPaymentIntent(string $id): array
{
    $paymentIntent = PaymentIntent::retrieve($id);
    return [
        'status' => $paymentIntent->status,
        'amount' => $paymentIntent->amount / 100
    ];
}
```

---

## 🎨 Design du Card Element

Le formulaire de carte est stylisé pour matcher le design gaming :

```css
.stripe-card-element {
  padding: 16px;
  background: rgba(30, 30, 60, 0.6);
  border: 2px solid rgba(139, 92, 246, 0.3);
  border-radius: 12px;
  box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.4);
}

.stripe-card-element:focus-within {
  border-color: rgba(139, 92, 246, 0.8);
  box-shadow: 0 0 20px rgba(139, 92, 246, 0.5);
}
```

---

## 🔐 Sécurité

### Stripe Elements :
- ✅ **PCI-DSS Level 1** : Certification la plus élevée
- ✅ **Tokenization** : Aucune donnée de carte sur vos serveurs
- ✅ **3D Secure** : Authentification forte automatique
- ✅ **Fraude detection** : Machine learning de Stripe

### Données stockées :
- ❌ **Jamais** : Numéro de carte, CVC, date d'expiration
- ✅ **Seulement** : reference_id, amount, status, payment_intent_id

---

## ⚙️ Configuration Admin

Dans le dashboard admin (`/admin/settings`), configurer :

### Stripe :
```
stripe_enabled: ✅ Activé
stripe_secret_key: sk_test_51XXXXX... (API secrète)
stripe_publishable_key: pk_test_51XXXXX... (API publique)
stripe_webhook_secret: whsec_... (pour webhooks)
```

### MonCash :
```
moncash_enabled: ✅ Activé
moncash_payment_url: https://sandbox.moncash.digicelgroup.com/Api/payment
moncash_merchant_id: VOTRE_MERCHANT_ID
```

---

## 🧪 Test en Mode Développement

### Carte de test Stripe :

```
Numéro: 4242 4242 4242 4242
Expiration: 12/34 (n'importe quelle date future)
CVC: 123 (n'importe quel 3 chiffres)
```

### Autres cartes de test :

```
✅ Succès: 4242 4242 4242 4242
❌ Décliné: 4000 0000 0000 0002
🔐 3D Secure: 4000 0025 0000 3155
💳 Débit: 4000 0566 5566 5556
```

---

## 📊 Comparaison : Checkout vs Elements

| Critère | Stripe Checkout | Stripe Elements |
|---------|----------------|-----------------|
| **Redirection** | Oui (externe) | Non (intégré) |
| **Design** | Fixe Stripe | Personnalisé |
| **Expérience** | 3-4 étapes | 1 étape |
| **Conversion** | ~70% | ~85% |
| **Temps** | 30-60 sec | 10-15 sec |
| **Contrôle** | Limité | Total |
| **Complexité** | Simple | Moyenne |
| **Sécurité** | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ |

**Verdict** : Elements est meilleur pour les jeux car l'utilisateur reste immergé.

---

## 🐛 Gestion des Erreurs

### Erreurs Frontend :

```javascript
cardElement.on('change', (event) => {
  if (event.error) {
    cardError.value = event.error.message;
    // Affiche: "Votre carte a expiré"
  }
});
```

### Erreurs Backend :

```javascript
if (error) {
  showToast(error.message, 'error');
  // Types d'erreurs :
  // - card_declined
  // - insufficient_funds
  // - incorrect_cvc
  // - expired_card
}
```

---

## 📝 Checklist Production

- [ ] Remplacer clés test par clés live dans admin
- [ ] `stripe_publishable_key`: pk_live_...
- [ ] `stripe_secret_key`: sk_live_...
- [ ] Activer webhooks Stripe
- [ ] Tester avec vraie carte
- [ ] Vérifier 3D Secure fonctionne
- [ ] Tester déclinaison de carte
- [ ] Vérifier logs des transactions
- [ ] Configurer alertes d'erreur
- [ ] Backup de la base de données

---

## 🚀 Avantages pour JEXU

1. **Meilleure UX** : Pas de sortie du jeu
2. **Plus de conversions** : Moins de friction
3. **Design cohérent** : Style gaming maintenu
4. **Feedback immédiat** : Coins ajoutés instantanément
5. **Moins d'abandons** : Pas de redirection externe

---

**Date de mise à jour** : Décembre 2025
**Version** : 3.0 (Paiement direct Stripe Elements)
