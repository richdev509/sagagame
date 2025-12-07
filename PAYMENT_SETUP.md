# Configuration des Paiements JEXU

Ce document explique comment configurer les méthodes de paiement (Stripe et MonCash) pour l'achat de coins.

## 📋 Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Configuration Stripe](#configuration-stripe)
3. [Configuration MonCash](#configuration-moncash)
4. [Test en mode développement](#test-en-mode-développement)
5. [Déploiement en production](#déploiement-en-production)

---

## 🎯 Vue d'ensemble

Le système de paiement JEXU supporte deux méthodes :

- **Stripe** : Pour les paiements par carte bancaire (USD uniquement)
- **MonCash** : Pour les paiements mobile money en Haïti (HTG uniquement)

### Flux de paiement

1. Utilisateur sélectionne un forfait de coins
2. Choisit la devise (USD → Stripe, HTG → MonCash)
3. Clique sur "ACHETER"
4. Backend crée un enregistrement `coin_purchases` (status: pending)
5. Génère un `reference_id` unique
6. Redirige vers la page de paiement du provider
7. Provider traite le paiement
8. Callback vers `/payment/{provider}/callback/{reference_id}`
9. Backend vérifie le paiement avec l'API du provider
10. Met à jour `coin_purchases` (status: completed/failed)
11. Ajoute les coins au compte utilisateur
12. Redirige vers la page de résultat avec popup

---

## 💳 Configuration Stripe

### 1. Créer un compte Stripe

1. Aller sur [https://stripe.com](https://stripe.com)
2. Créer un compte ou se connecter
3. Activer le mode Test dans le dashboard

### 2. Récupérer les clés API

Dans le dashboard Stripe :

1. Aller dans **Developers** → **API keys**
2. Copier la **Secret key** (commence par `sk_test_` en mode test)
3. Aller dans **Developers** → **Webhooks**
4. Cliquer sur **Add endpoint**
5. URL : `https://votre-domaine.com/payment/stripe/webhook`
6. Événements à écouter : `checkout.session.completed`
7. Copier le **Signing secret** (commence par `whsec_`)

### 3. Configurer dans Laravel

Dans votre fichier `.env` :

```env
STRIPE_SECRET_KEY=sk_test_51ABC...xyz
STRIPE_WEBHOOK_SECRET=whsec_ABC...xyz
```

### 4. Tester avec Stripe CLI (optionnel)

Pour tester les webhooks localement :

```bash
# Installer Stripe CLI
# https://stripe.com/docs/stripe-cli

# Se connecter
stripe login

# Rediriger les webhooks vers votre serveur local
stripe listen --forward-to localhost:8000/payment/stripe/webhook
```

### 5. Cartes de test Stripe

Utilisez ces numéros de carte en mode test :

- **Succès** : `4242 4242 4242 4242`
- **Décliné** : `4000 0000 0000 0002`
- **3D Secure requis** : `4000 0027 6000 3184`

**Expiration** : N'importe quelle date future  
**CVC** : N'importe quel 3 chiffres  
**Code postal** : N'importe lequel

---

## 📱 Configuration MonCash

### 1. Créer un compte MonCash Business

1. Contacter Digicel Haïti pour un compte Business
2. Accéder au portail développeur MonCash
3. Créer une application

### 2. Récupérer les identifiants

Dans le portail MonCash :

1. Aller dans **Applications**
2. Récupérer le **Client ID** et **Client Secret**
3. Noter l'URL de base :
   - Sandbox : `https://sandbox.moncashbutton.digicelgroup.com`
   - Production : `https://moncashbutton.digicelgroup.com`

### 3. Configurer dans Laravel

Dans votre fichier `.env` :

```env
# Mode Sandbox (développement)
MONCASH_BASE_URL=https://sandbox.moncashbutton.digicelgroup.com
MONCASH_PAYMENT_URL=https://sandbox.moncashbutton.digicelgroup.com/Moncash-middleware/Payment/Redirect
MONCASH_CLIENT_ID=votre_client_id
MONCASH_CLIENT_SECRET=votre_client_secret
```

### 4. Configuration de production

Pour la production, remplacez par les URLs de production :

```env
MONCASH_BASE_URL=https://moncashbutton.digicelgroup.com
MONCASH_PAYMENT_URL=https://moncashbutton.digicelgroup.com/Moncash-middleware/Payment/Redirect
```

---

## 🧪 Test en mode développement

### 1. Configuration locale minimale

Pour tester le flux sans vraies API :

```env
# Dans .env
STRIPE_SECRET_KEY=sk_test_dummy_key_for_local_testing
STRIPE_WEBHOOK_SECRET=whsec_dummy_webhook_secret
MONCASH_CLIENT_ID=dummy_client_id
MONCASH_CLIENT_SECRET=dummy_client_secret
```

### 2. Tester le flux complet

1. Démarrer le serveur : `php artisan serve`
2. Compiler le frontend : `npm run dev` ou `npm run build`
3. Se connecter avec un utilisateur test
4. Cliquer sur le bouton `+` à côté des coins
5. Sélectionner un forfait
6. Observer la création de l'enregistrement en base :
   ```sql
   SELECT * FROM coin_purchases ORDER BY created_at DESC LIMIT 1;
   ```

### 3. Simuler un callback réussi

```bash
# Récupérer le reference_id depuis la base
# Ensuite, accéder manuellement à :
curl "http://localhost:8000/payment/stripe/callback/{reference_id}?session_id=test_session"
```

---

## 🚀 Déploiement en production

### 1. Checklist avant production

- [ ] Basculer Stripe en mode Live (clés `sk_live_...`)
- [ ] Configurer les webhooks Stripe avec l'URL de production
- [ ] Basculer MonCash en mode Production
- [ ] Tester les deux méthodes de paiement avec de vrais montants
- [ ] Vérifier les logs Laravel pour les erreurs
- [ ] Configurer un système d'alerte pour les paiements échoués

### 2. Variables d'environnement production

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.com

STRIPE_SECRET_KEY=sk_live_ABC...xyz
STRIPE_WEBHOOK_SECRET=whsec_ABC...xyz

MONCASH_BASE_URL=https://moncashbutton.digicelgroup.com
MONCASH_PAYMENT_URL=https://moncashbutton.digicelgroup.com/Moncash-middleware/Payment/Redirect
MONCASH_CLIENT_ID=production_client_id
MONCASH_CLIENT_SECRET=production_client_secret
```

### 3. Configuration serveur

Assurez-vous que votre serveur web autorise les callbacks :

**Nginx** :
```nginx
location /payment/ {
    try_files $uri $uri/ /index.php?$query_string;
}
```

**Apache** (déjà configuré via `.htaccess` Laravel)

### 4. Sécurité

- ✅ Toujours vérifier les signatures webhook (déjà implémenté)
- ✅ Utiliser HTTPS en production
- ✅ Ne jamais exposer les clés secrètes côté client
- ✅ Logger tous les paiements pour audit
- ✅ Implémenter l'idempotence (déjà fait : vérification `status === 'completed'`)

---

## 📊 Surveillance des paiements

### Logs Laravel

Les paiements sont loggés dans `storage/logs/laravel.log` :

```php
// Rechercher les logs de paiement
tail -f storage/logs/laravel.log | grep "payment"
```

### Base de données

Consulter la table `coin_purchases` :

```sql
-- Statistiques des paiements
SELECT 
    status,
    payment_method,
    COUNT(*) as count,
    SUM(price) as total_revenue,
    SUM(coins_amount) as total_coins
FROM coin_purchases
GROUP BY status, payment_method;

-- Paiements en attente depuis plus de 30 minutes
SELECT * FROM coin_purchases
WHERE status = 'pending'
AND created_at < NOW() - INTERVAL 30 MINUTE;

-- Taux de succès par méthode
SELECT 
    payment_method,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    ROUND(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as success_rate
FROM coin_purchases
GROUP BY payment_method;
```

---

## 🐛 Dépannage

### Erreur : "Stripe API key not found"

**Solution** : Vérifiez que `STRIPE_SECRET_KEY` est bien défini dans `.env` et que vous avez exécuté `php artisan config:clear`

### Erreur : "MonCash token request failed"

**Causes possibles** :
- Client ID ou Secret incorrect
- URL de base incorrecte (sandbox vs production)
- Compte MonCash non activé

**Solution** : Vérifier les logs Laravel pour plus de détails

### Les coins ne s'ajoutent pas après paiement

**Causes possibles** :
- Callback URL non accessible (firewall, DNS)
- Webhook signature invalide
- Transaction déjà traitée (idempotence)

**Solution** : 
1. Vérifier les logs Laravel
2. Consulter `coin_purchases` pour voir le `status`
3. Vérifier que les webhooks Stripe sont configurés

### Paiements restent en "pending"

**Solution** : Script de nettoyage automatique (à créer) :

```php
// Dans app/Console/Commands/CleanupPendingPayments.php
php artisan payments:cleanup
```

---

## 📞 Support

Pour toute question technique :
- **Stripe** : [https://stripe.com/docs](https://stripe.com/docs)
- **MonCash** : Contacter le support Digicel Haïti

---

## 🔄 Mises à jour futures

- [ ] Ajouter d'autres méthodes de paiement (PayPal, etc.)
- [ ] Interface admin pour gérer les paiements
- [ ] Emails de reçu automatiques
- [ ] Système de remboursement
- [ ] Support des coupons de réduction
