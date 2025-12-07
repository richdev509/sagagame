# Dashboard Admin JEXU

## 🔐 Accès Admin

### Connexion
- **URL**: `/admin/login`
- **Username par défaut**: `admin`
- **Password par défaut**: `admin123`

⚠️ **IMPORTANT**: Changez ce mot de passe en production !

---

## 📊 Fonctionnalités

### 1. Dashboard
- **Statistiques en temps réel**
  - Total utilisateurs (actifs/total)
  - Nombre de parties (en cours/complétées)
  - Revenus totaux et par méthode de paiement
  - Coins en circulation

- **Achats récents**
  - Liste des 10 derniers achats
  - Statut, montant, méthode de paiement
  - Informations utilisateur

- **Méthodes de paiement**
  - Stripe: Nombre de transactions, total, moyenne
  - MonCash: Nombre de transactions, total, moyenne

### 2. Paramètres de paiement
- **Stripe**
  - Activer/Désactiver
  - Clé secrète API (sk_test_... ou sk_live_...)
  - Secret webhook (whsec_...)

- **MonCash**
  - Activer/Désactiver
  - URL de paiement personnalisée
  - ID Marchand

- **Paramètres généraux**
  - Nom de l'application
  - Mode maintenance

---

## 🔧 Configuration MonCash

### Structure de redirection
Lorsque MonCash est activé, le système construit l'URL ainsi :

```
{moncash_payment_url}?merchant_id={merchant_id}&amount={price}&currency=HTG&order_id={reference_id}&return_url={callback}&cancel_url={cancel}
```

### Exemple d'URL générée
```
https://votre-domaine-moncash.com/pay?merchant_id=MERCH123&amount=1188&currency=HTG&order_id=uuid-123&return_url=https://jexu.com/payment/moncash/callback/uuid-123&cancel_url=https://jexu.com/payment/cancelled/uuid-123
```

### Paramètres de callback attendus
Votre système MonCash doit rediriger vers `return_url` avec ces paramètres :

- `status` ou `transaction_status`: SUCCESS, COMPLETED, APPROVED, PAID
- `transaction_id` ou `transactionId`: ID de la transaction
- `order_id` ou `orderId`: Le reference_id original

Exemple :
```
https://jexu.com/payment/moncash/callback/uuid-123?status=SUCCESS&transaction_id=TRANS123&order_id=uuid-123
```

---

## 💾 Base de données

### Table `settings`
Stocke tous les paramètres configurables :

```sql
SELECT * FROM settings WHERE `group` = 'payment';
```

| key | value | type | group |
|-----|-------|------|-------|
| stripe_enabled | true/false | boolean | payment |
| stripe_secret_key | sk_test_... | string | payment |
| stripe_webhook_secret | whsec_... | string | payment |
| moncash_enabled | true/false | boolean | payment |
| moncash_payment_url | https://... | string | payment |
| moncash_merchant_id | MERCH123 | string | payment |

### Utilisation dans le code

```php
use App\Models\Setting;

// Récupérer une valeur
$stripeEnabled = Setting::get('stripe_enabled', false);

// Définir une valeur
Setting::set('stripe_enabled', true);

// Récupérer un groupe complet
$paymentSettings = Setting::getGroup('payment');
```

---

## 🚀 Workflow de paiement

### 1. Configuration admin
1. Connectez-vous à `/admin/login`
2. Allez dans Paramètres
3. Activez Stripe et/ou MonCash
4. Renseignez les clés/URLs
5. Cliquez sur "Enregistrer les modifications"

### 2. Frontend utilisateur
1. Utilisateur clique sur le bouton "+"
2. Sélectionne un forfait et une devise
3. USD → Redirige vers Stripe
4. HTG → Redirige vers votre URL MonCash configurée

### 3. Traitement
- Les paramètres sont récupérés depuis la table `settings`
- L'URL de paiement est construite dynamiquement
- L'achat est enregistré avec status `pending`
- Redirection vers le provider

### 4. Callback
- Provider redirige vers `/payment/{provider}/callback/{reference_id}`
- Vérification du paiement
- Mise à jour status → `completed`
- Ajout des coins au compte utilisateur
- Affichage du résultat

---

## 🔒 Sécurité

### Middleware Admin
Toutes les routes admin sont protégées par le middleware `admin` :

```php
Route::middleware('admin')->group(function () {
    // Routes protégées
});
```

Vérifie :
- Utilisateur authentifié
- `is_admin = true`

### Protection CSRF
Tous les formulaires incluent le token CSRF :

```javascript
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
```

---

## 📝 Commandes utiles

### Créer un nouvel admin
```php
php artisan tinker
```

```php
$user = User::create([
    'username' => 'superadmin',
    'email' => 'super@jexu.com',
    'password' => Hash::make('password123'),
    'is_admin' => true,
    'coins' => 0,
]);
```

### Promouvoir un utilisateur existant
```php
$user = User::where('username', 'johndoe')->first();
$user->is_admin = true;
$user->save();
```

### Révoquer les droits admin
```php
$user = User::find(5);
$user->is_admin = false;
$user->save();
```

---

## 🐛 Dépannage

### "Accès non autorisé"
- Vérifiez que l'utilisateur a `is_admin = true`
- Vérifiez la session Laravel (cookies activés)

### Paramètres non sauvegardés
- Vérifiez les logs Laravel : `storage/logs/laravel.log`
- Vérifiez la connexion à la base de données
- Vérifiez le token CSRF

### Paiements ne fonctionnent pas après configuration
1. Videz le cache : `php artisan config:clear`
2. Vérifiez que les settings sont bien en base :
   ```sql
   SELECT * FROM settings WHERE `key` LIKE '%stripe%' OR `key` LIKE '%moncash%';
   ```
3. Vérifiez les logs des services de paiement

---

## 📊 Monitoring

### Requêtes SQL utiles

**Revenus du jour**
```sql
SELECT 
    SUM(price) as revenue_today,
    COUNT(*) as transactions
FROM coin_purchases
WHERE status = 'completed'
AND DATE(completed_at) = CURDATE();
```

**Top utilisateurs par dépenses**
```sql
SELECT 
    u.username,
    COUNT(cp.id) as purchases,
    SUM(cp.coins_amount) as total_coins,
    SUM(cp.price) as total_spent
FROM users u
JOIN coin_purchases cp ON cp.user_id = u.id
WHERE cp.status = 'completed'
GROUP BY u.id
ORDER BY total_spent DESC
LIMIT 10;
```

**Taux de conversion par méthode**
```sql
SELECT 
    payment_method,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    ROUND(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as success_rate
FROM coin_purchases
GROUP BY payment_method;
```

---

## 🔄 Mises à jour futures

- [ ] Dashboard avec graphiques (Chart.js)
- [ ] Gestion des utilisateurs (bannir, récompenser)
- [ ] Logs d'activité admin
- [ ] Export CSV des transactions
- [ ] Système de notifications admin
- [ ] Gestion des power-ups (prix, disponibilité)
- [ ] Statistiques de jeu avancées
