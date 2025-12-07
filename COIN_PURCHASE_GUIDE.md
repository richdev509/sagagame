# Système d'Achat de Coins - Guide Utilisateur

## 🎯 Nouveau Système de Paiement Flexible

Au lieu des forfaits prédéfinis, les utilisateurs peuvent maintenant **choisir leur propre montant de coins**.

---

## 📋 Processus d'Achat

### 1. **Ouverture du Modal**
L'utilisateur clique sur le bouton **+** (Acheter des coins) dans l'interface.

### 2. **Choix de la Méthode de Paiement**
Deux options disponibles :
- 💳 **Carte bancaire** (via Stripe)
- 📱 **Paiement mobile** (via MonCash)

### 3. **Saisie du Montant**
- **Minimum requis** : 500 coins
- **Incréments suggérés** : 100 coins
- Le prix est calculé automatiquement en temps réel

### 4. **Calcul Automatique du Prix**

#### Pour Carte Bancaire (Stripe - USD) :
```
Prix USD = Coins / 132
Exemple : 500 coins = $3.79 USD
          1000 coins = $7.58 USD
          5000 coins = $37.88 USD
```

#### Pour Paiement Mobile (MonCash - HTG) :
```
Prix HTG = Coins × 1
Exemple : 500 coins = 500 HTG
          1000 coins = 1,000 HTG
          5000 coins = 5,000 HTG
```

### 5. **Validation et Redirection**

#### 🎴 **Si Carte Bancaire sélectionnée** :
1. L'utilisateur clique sur **ACHETER**
2. Redirection vers **Stripe Checkout** (page sécurisée)
3. L'utilisateur entre ses informations de carte sur Stripe
4. Après paiement : retour automatique vers JEXU
5. Les coins sont ajoutés instantanément

#### 📱 **Si Paiement Mobile sélectionné** :
1. L'utilisateur clique sur **ACHETER**
2. Redirection vers **MonCash** (gateway de paiement)
3. L'utilisateur finalise le paiement via MonCash
4. Après paiement : retour automatique vers JEXU
5. Les coins sont ajoutés instantanément

---

## 🔒 Sécurité

### Pour Stripe (Carte) :
- ✅ Aucune information de carte n'est stockée sur nos serveurs
- ✅ Redirection vers Stripe Checkout (certifié PCI-DSS)
- ✅ Formulaire de paiement entièrement géré par Stripe
- ✅ Retour sécurisé avec validation de signature

### Pour MonCash (Mobile) :
- ✅ Redirection vers le gateway officiel MonCash
- ✅ Paiement via l'application MonCash
- ✅ Retour sécurisé avec vérification de transaction

---

## 💡 Avantages du Nouveau Système

### Pour les Utilisateurs :
- 🎯 **Flexibilité** : Acheter exactement le montant souhaité
- 💰 **Transparent** : Prix calculé en temps réel
- 🚀 **Rapide** : Moins d'étapes, plus direct
- 🔒 **Sécurisé** : Pas de saisie de carte sur notre site

### Pour l'Administration :
- 📊 **Conversion optimale** : Pas de forfaits rigides
- 💳 **Stripe Checkout** : Formulaire professionnel et optimisé
- 📱 **MonCash simple** : Pas besoin d'API OAuth complexe
- 🔧 **Configuration facile** : Tout dans le dashboard admin

---

## 🎨 Interface Utilisateur

### Sections du Modal :

1. **Header** :
   - Titre : "💰 ACHETER DES COINS"
   - Bouton fermer (X)

2. **Sélecteur de Méthode** :
   - Deux boutons : Carte / Mobile
   - Actif : Fond violet dégradé
   - Inactif : Fond gris clair

3. **Saisie du Montant** :
   - Champ numérique centré
   - Affichage du prix calculé en temps réel
   - Message d'erreur si < 500 coins

4. **Message Informatif** :
   - Pour Carte : "Vous serez redirigé vers Stripe..."
   - Pour Mobile : "Vous serez redirigé vers MonCash..."

5. **Bouton d'Achat** :
   - Vert dégradé
   - État désactivé si montant invalide
   - Texte : "ACHETER" / "Traitement..."

6. **Footer** :
   - Icône cadenas
   - Indication du système de paiement actif

---

## 🧪 Test du Système

### Cartes de Test Stripe :
```
Numéro : 4242 4242 4242 4242
Expiration : 12/25 (n'importe quelle date future)
CVC : 123 (n'importe quel 3 chiffres)
Nom : Test User
```

### MonCash Test :
Nécessite un compte MonCash de test fourni par votre partenaire MonCash.

---

## 📝 Configuration Admin

Les URLs de paiement sont configurables dans le **Dashboard Admin** :
- `/admin/settings`

### Stripe :
- `stripe_enabled` : Activer/Désactiver
- `stripe_secret_key` : Clé secrète API
- `stripe_webhook_secret` : Secret pour webhooks

### MonCash :
- `moncash_enabled` : Activer/Désactiver
- `moncash_payment_url` : URL du gateway MonCash
- `moncash_merchant_id` : ID marchand

---

## 🔄 Flux Technique

```
1. Utilisateur saisit 1000 coins + sélectionne "Carte"
2. Frontend calcule : $7.58 USD
3. POST /api/coin-shop/purchase {coins: 1000, currency: USD, payment_method: stripe}
4. Backend crée CoinPurchase (status: pending)
5. Backend crée Stripe Checkout Session
6. Backend retourne {success: true, payment_url: "https://checkout.stripe.com/..."}
7. Frontend redirige vers payment_url
8. Utilisateur entre carte sur Stripe
9. Stripe traite le paiement
10. Stripe redirige vers /payment/stripe/callback?session_id=XXX
11. Backend vérifie session Stripe
12. Backend marque CoinPurchase as completed
13. Backend ajoute 1000 coins à l'utilisateur
14. Frontend affiche succès
```

---

## 🐛 Gestion d'Erreurs

### Erreurs Frontend :
- Montant < 500 coins → Message rouge
- Erreur réseau → Toast notification rouge
- Paiement annulé → Redirection vers page d'annulation

### Erreurs Backend :
- Stripe API error → Log + retour JSON error
- MonCash invalide → Log + retour JSON error
- Session expirée → Message d'erreur approprié

---

## 📊 Traçabilité

Chaque achat enregistre :
- `reference_id` : UUID unique
- `user_id` : ID utilisateur
- `coins_amount` : Coins demandés
- `price` : Prix calculé
- `currency` : USD ou HTG
- `payment_method` : stripe ou moncash
- `status` : pending, completed, failed, cancelled
- `metadata` : IP, user agent, prix calculé
- `created_at` / `updated_at`

---

## ✅ Checklist Avant Production

- [ ] Configurer vraies clés Stripe (mode production)
- [ ] Configurer URL MonCash production
- [ ] Tester paiement Stripe avec vraie carte
- [ ] Tester paiement MonCash avec vrai compte
- [ ] Vérifier webhook Stripe configuré
- [ ] Tester retour après paiement réussi
- [ ] Tester retour après paiement annulé
- [ ] Vérifier ajout des coins au compte utilisateur
- [ ] Tester avec différents montants (500, 1000, 5000, 10000)
- [ ] Vérifier logs des transactions dans admin dashboard

---

**Date de mise à jour** : Décembre 2025
**Version** : 2.0 (Système flexible)
