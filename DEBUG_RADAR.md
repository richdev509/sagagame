# 🔍 DEBUG RADAR - Guide de test

## Étapes de test avec console ouverte (F12)

### 1️⃣ Test d'activation du radar

**Action :** Cliquer sur le power-up Radar (📡)

**Logs attendus dans la console :**
```javascript
🔍 RADAR ACTIVÉ - Données reçues: [12, 45]  // ou [] si aucune mine
🔍 État après activation: {
  radarActive: true,
  detectedMines: [12, 45],
  radarEndTime: Sat Dec 06 2025 ...
}
📡 Radar activé pour 30 secondes { mines: [...], endTime: ... }
```

**Visuels attendus :**
- ✅ Indicateur radar apparaît en haut à droite (fond bleu, icône 📡 qui tourne)
- ✅ Compteur "30s restantes" visible
- ✅ Toutes les cases vides ont un effet cyan pulsant
- ✅ Cases avec mines adverses : fond rouge + ⚠️

---

### 2️⃣ Vérifier le backend

**Ouvrir :** Network → XHR → Trouver la requête `/api/power-ups/use`

**Response attendue :**
```json
{
  "success": true,
  "message": "📡 Radar activé ! Mines détectées",
  "detected_mines": [12, 45],  // Positions des mines adverses
  "board": [...],
  "current_turn": "O"
}
```

**Si `detected_mines` est vide `[]` :**
- C'est normal si l'adversaire n'a pas placé de mines
- Pour tester : Adversaire doit d'abord placer une mine (💥)

---

### 3️⃣ Vérifier metadata

**Ouvrir :** Network → XHR → Requête `/api/game-rooms/{id}`

**Response attendue :**
```json
{
  "id": 1,
  "board": [...],
  "metadata": {
    "mines": [
      {"position": 12, "user_id": 1},
      {"position": 45, "user_id": 2}
    ],
    "shields": [...]
  }
}
```

**Vérifications :**
- ✅ `metadata.mines` existe et est un tableau
- ✅ Chaque mine a `position` et `user_id`
- ✅ Les mines ont des `user_id` différents (les 2 joueurs)

---

### 4️⃣ Test de polling en temps réel

**Action pendant que radar est actif :**
1. L'adversaire place une nouvelle mine
2. Attendre max 2 secondes (intervalle de polling)

**Logs attendus toutes les 2 secondes :**
```javascript
🔍 POLLING - Radar actif, metadata mines: [{position: 12, user_id: 1}, ...]
📡 Radar actif - Mines adverses détectées: [12, 45, 78]  // nouvelle mine 78
```

**Visuel attendu :**
- ✅ La nouvelle mine (78) apparaît en rouge avec ⚠️ dans les 2 secondes

---

### 5️⃣ Vérifier les classes CSS

**Inspecter une case vide (F12 → Elements) :**
```html
<button class="grid-cell radar-scanning">
  <div class="radar-scan-wave">📡</div>
</button>
```

**Inspecter une case avec mine détectée :**
```html
<button class="grid-cell detected-mine">
  <div class="detected-mine-indicator">⚠️</div>
</button>
```

**Vérifier dans Computed styles :**
- `.radar-scanning` → `animation: radar-scan 3s ease-in-out infinite`
- `.detected-mine` → `animation: detected-mine-pulse 1.5s infinite !important`

---

### 6️⃣ Problèmes possibles

#### ❌ Aucun effet visuel
**Causes possibles :**
1. `radarActive.value` reste à `false`
   - Vérifier logs "RADAR ACTIVÉ"
   - Vérifier response backend `detected_mines`

2. Classes CSS non appliquées
   - Inspecter l'élément HTML
   - Vérifier que `radarActive` et `detectedMines` ne sont pas vides dans Vue DevTools

3. CSS non compilé
   - Re-run `npm run build`
   - Vider le cache du navigateur (Ctrl+Shift+R)

#### ❌ Indicateur radar n'apparaît pas
**Debug :**
```javascript
// Dans la console du navigateur
console.log('radarActive:', radarActive.value)
console.log('radarTimeRemaining:', radarTimeRemaining.value)
```

#### ❌ Mines ne s'affichent pas en rouge
**Debug :**
```javascript
// Dans la console
console.log('detectedMines:', detectedMines.value)
console.log('myUserId:', myUserId.value)
console.log('metadata.mines:', data.metadata.mines)
```

**Vérifier :**
- Les mines ont bien un `user_id` différent du vôtre
- Le filtrage fonctionne correctement

---

### 7️⃣ Test complet

**Scénario :**
1. Joueur A place une mine en position 12
2. Joueur B active le radar
3. Joueur B voit :
   - ✅ Indicateur radar actif (30s → 29s → 28s...)
   - ✅ Toutes cases vides : cyan pulsant + 📡
   - ✅ Case 12 : rouge intense + ⚠️
4. Joueur A place une 2ème mine en position 45
5. Dans les 2 secondes, Joueur B voit :
   - ✅ Case 45 passe en rouge + ⚠️
6. Après 30 secondes :
   - ✅ Indicateur disparaît
   - ✅ Effets cyan et rouge s'arrêtent
   - ✅ Log "Radar désactivé"

---

## 🐛 Checklist de debug

- [ ] `npm run build` exécuté
- [ ] Cache navigateur vidé (Ctrl+Shift+R)
- [ ] Console ouverte (F12)
- [ ] Network tab ouvert pour voir les requêtes
- [ ] Vue DevTools installé (optionnel mais utile)
- [ ] Au moins une mine placée par l'adversaire
- [ ] Radar acheté dans la boutique
- [ ] C'est votre tour de jouer

---

## 📋 Commandes de debug rapide

**Dans la console du navigateur :**
```javascript
// Vérifier l'état du radar
console.log({
  radarActive: radarActive.value,
  radarEndTime: radarEndTime.value,
  radarTimeRemaining: radarTimeRemaining.value,
  detectedMines: detectedMines.value
})

// Forcer l'activation (test seulement)
radarActive.value = true
radarTimeRemaining.value = 30
detectedMines.value = [0, 1, 2]  // Test visuel
```
