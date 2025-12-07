# Test du Radar - Détection des Mines Adverses

## 🔍 Modifications effectuées

### Backend (PowerUpController.php)
✅ Filtrage des mines adverses uniquement
- Le radar ne montre que les mines de l'adversaire
- Utilise `Auth::id()` pour identifier le joueur actuel
- Retourne seulement les positions des mines adverses

### Frontend (GameRoom.vue)
✅ Filtrage dans le polling
- Lors du refresh toutes les 2 secondes, filtre `data.metadata.mines` pour exclure les mines du joueur
- Met à jour `detectedMines` avec les positions adverses uniquement

✅ Affichage visuel
- Classe CSS `.detected-mine` : fond rouge pulsant
- Indicateur `⚠️` avec animation de clignotement
- Animation rouge intense avec box-shadow

## 📋 Procédure de test

### 1. Prérequis
- Deux joueurs dans une partie en mode custom
- Chaque joueur doit avoir acheté :
  - 💣 Mine (pour placer des mines)
  - 📡 Radar (pour détecter)

### 2. Étapes de test

**Joueur 1 (Place une mine) :**
1. Sélectionner le power-up Mine (💥)
2. Cliquer sur une case vide pour placer la mine
3. La case devrait avoir un indicateur orange 💥 (visible uniquement pour vous)

**Joueur 2 (Utilise le radar) :**
1. Sélectionner le power-up Radar (📡)
2. Le radar s'active automatiquement (pas besoin de cliquer sur une case)
3. Message : "📡 Radar activé ! X mine(s) détectée(s) !"

### 3. Vérifications visuelles attendues

**Si des mines adverses existent :**
- ✅ Cases avec mines adverses : fond **rouge pulsant**
- ✅ Icône **⚠️** rouge qui clignote et grossit
- ✅ Animation `detected-mine-pulse` pendant 30 secondes
- ✅ Box-shadow rouge intense

**Console (F12) :**
```javascript
📡 Radar activé pour 30 secondes
  { mines: [12, 45], endTime: ... }

// Toutes les 2 secondes pendant 30s :
📡 Radar actif - Mines adverses détectées: [12, 45]

// Après 30 secondes :
📡 Radar expiré
```

### 4. Test de détection en temps réel

**Pendant que le radar est actif (30 secondes) :**
1. L'adversaire place une **nouvelle mine**
2. Dans les **2 secondes** suivantes, la nouvelle mine doit apparaître en rouge ⚠️
3. Ceci prouve que le polling fonctionne

### 5. Vérification metadata

**Console Backend (Laravel log) :**
```php
// Structure attendue de metadata :
{
  "mines": [
    {"position": 12, "user_id": 1},
    {"position": 45, "user_id": 2}
  ],
  "shields": [...]
}
```

**API Response (Network tab) :**
```json
{
  "metadata": {
    "mines": [...],
    "shields": [...]
  }
}
```

## 🐛 Debugging

### Si les mines ne s'affichent pas :

1. **Vérifier dans la console :**
   - `detectedMines.value` contient-il des positions ?
   - `radarActive.value` est-il à `true` ?

2. **Vérifier metadata :**
   - Ouvrir Network → XHR → game-rooms/{id}
   - Vérifier que `metadata.mines` existe et contient des objets avec `user_id` et `position`

3. **Vérifier CSS :**
   - Inspecter une case vide avec F12
   - La classe `.detected-mine` est-elle appliquée ?
   - Les animations sont-elles présentes dans le CSS compilé ?

4. **Vérifier le filtrage :**
   ```javascript
   // Dans la console du navigateur :
   console.log('My User ID:', myUserId.value);
   console.log('All mines:', data.metadata.mines);
   console.log('Detected:', detectedMines.value);
   ```

### Si le radar ne détecte pas les nouvelles mines :

1. Vérifier que `radarActive.value === true`
2. Vérifier que le polling s'exécute (console log toutes les 2s)
3. Vérifier que `radarEndTime.value > Date.now()`

## ✅ Résultat attendu

- ✅ Radar s'active automatiquement sans sélection de case
- ✅ Affiche uniquement les mines adverses (pas les vôtres)
- ✅ Effet visuel rouge intense avec ⚠️
- ✅ Détecte les nouvelles mines pendant 30 secondes
- ✅ Se désactive automatiquement après 30 secondes
- ✅ Fonctionne avec le système de polling (refresh toutes les 2s)

## 🎨 CSS Classes utilisées

- `.detected-mine` : Fond rouge + bordure + animation pulse
- `.detected-mine-indicator` : Icône ⚠️ avec animation blink
- `@keyframes detected-mine-pulse` : Pulsation rouge
- `@keyframes detected-mine-blink` : Clignotement + scale de l'icône
