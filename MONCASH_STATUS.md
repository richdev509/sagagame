# État de l'intégration MonCash

## ✅ Ce qui est configuré et fonctionne :

1. **Base de données** : 
   - `moncash_enabled` = `true` ✅
   - `moncash_payment_url` = `https://mykaypa.com/pay` ✅
   - `moncash_merchant_id` = `null` ⚠️ **MANQUANT**

2. **Frontend (CoinShopModal.vue)** :
   - ✅ Sélection paiement mobile
   - ✅ Fonction `processMonCashPayment()`
   - ✅ Redirection vers MonCash après création

3. **Backend** :
   - ✅ Route API `/api/coin-shop/purchase`
   - ✅ `CoinShopController@purchase()` - Gère MonCash et Stripe
   - ✅ `MonCashPaymentService` - Crée URL de paiement
   - ✅ Routes de callback :
     - `/payment/moncash/callback/{reference_id}`
     - `/payment/cancelled/{reference_id}`
   - ✅ `PaymentCallbackController` - Traite les retours MonCash

4. **Logique métier** :
   - ✅ Conversion : 1 coin = 1 HTG
   - ✅ Minimum 500 coins (donc 500 HTG)
   - ✅ Création de `CoinPurchase` avec statut `pending`
   - ✅ URL de paiement avec paramètres (amount, order_id, return_url, etc.)
   - ✅ Vérification au callback et ajout des coins

## ⚠️ Ce qui manque :

### Configuration requise :
Le `merchant_id` MonCash doit être configuré dans le dashboard admin.

**Comment l'obtenir :**
1. Créer un compte marchand sur https://moncash.digicelgroup.com/
2. Aller dans les paramètres du compte marchand
3. Copier le **Merchant ID** (identifiant unique)
4. Le configurer dans **Admin → Paramètres → MonCash**

## 📋 Flux complet MonCash :

1. **Utilisateur clique "Acheter"** avec méthode "Paiement mobile"
2. **Frontend** envoie requête à `/api/coin-shop/purchase`
3. **Backend** crée `CoinPurchase` et construit URL MonCash :
   ```
   https://mykaypa.com/pay?
     merchant_id=VOTRE_MERCHANT_ID&
     amount=500&
     currency=HTG&
     order_id=abc-123-def&
     return_url=https://votre-site.com/payment/moncash/callback/abc-123-def&
     cancel_url=https://votre-site.com/payment/cancelled/abc-123-def
   ```
4. **Redirection** vers MonCash
5. **Utilisateur paie** sur MonCash
6. **MonCash redirige** vers `return_url` avec paramètres
7. **Backend** vérifie le paiement et ajoute les coins

## 🎯 Action requise :

**Configurer le Merchant ID :**
1. Aller sur `/admin`
2. Cliquer sur **Paramètres**
3. Section **MonCash (Haïti)**
4. Activer MonCash (déjà fait ✅)
5. **Entrer votre Merchant ID** obtenu depuis MonCash
6. Sauvegarder

Une fois configuré, le paiement mobile fonctionnera parfaitement !
