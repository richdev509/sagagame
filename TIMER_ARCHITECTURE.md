# Architecture du Timer du Match

## Vue d'ensemble
Le timer du match utilise une architecture hybride avec le serveur comme source de vérité et une décrémentation locale pour un affichage fluide.

---

## 1. Backend - Source de Vérité (GameRoomController.php)

### Calcul du temps restant
```php
// Ligne 262-268
$timeRemaining = $room->time_limit;
if ($room->status === 'playing' && $room->started_at) {
    $startedAt = \Carbon\Carbon::parse($room->started_at);
    $elapsedSeconds = (int) $startedAt->diffInSeconds(now(), false);
    $timeRemaining = (int) max(0, $room->time_limit - $elapsedSeconds);
}
```

**Formule :** `time_remaining = time_limit - (now - started_at)`

### Données envoyées
```php
'time_limit' => $room->time_limit,        // Ex: 300 secondes (5 minutes)
'time_remaining' => $timeRemaining,       // Ex: 248 secondes
'started_at' => $room->started_at         // ISO timestamp
```

---

## 2. Frontend - Affichage Fluide (GameRoom.vue)

### Variables réactives
```javascript
const timeLeft = ref(300);  // Temps affiché (décrémenté localement)
let timerInterval = null;   // Intervalle pour le timer local
```

### Timer Local (Ligne 775-803)
```javascript
function startTimer() {
  if (timerInterval) return;
  
  timerInterval = setInterval(() => {
    // Décrémente chaque seconde
    if (timeLeft.value > 0 && !gameOver.value) {
      timeLeft.value--;
      console.log(`⏱️ Timer local: ${timeLeft.value}s`);
    }
  }, 1000);
}
```

**Comportement :**
- Décrémente `timeLeft` chaque seconde
- Affichage fluide sans saut
- S'arrête si `gameOver` ou `timeLeft <= 0`

---

## 3. Synchronisation Serveur-Client

### Polling (Toutes les 2 secondes)
```javascript
// Ligne 693-698
function startPolling() {
  pollingInterval = setInterval(async () => {
    if (!gameOver.value) {
      await loadRoomData();  // Récupère time_remaining du serveur
    }
  }, 2000);
}
```

### Resynchronisation Intelligente (Ligne 628-650)
```javascript
if (data.time_remaining !== undefined) {
  const serverTime = Math.floor(data.time_remaining);
  const diff = Math.abs(timeLeft.value - serverTime);
  
  // Synchroniser SEULEMENT si différence > 2 secondes
  if (diff > 2) {
    timeLeft.value = serverTime;
    console.log(`⏱️ Timer resynchronisé: ${serverTime}s (diff: ${diff}s)`);
  }
}
```

**Logique :**
- Timer local : décrémente en continu
- Serveur : envoie la valeur autoritaire toutes les 2s
- Correction : uniquement si écart > 2 secondes

---

## 4. Protection Anti-Décimales

### Backend
```php
$elapsedSeconds = (int) $startedAt->diffInSeconds(now(), false);
$timeRemaining = (int) max(0, $room->time_limit - $elapsedSeconds);
```
Cast en `(int)` pour éliminer les microsecondes.

### Frontend
```javascript
const serverTime = Math.floor(data.time_remaining);
```
`Math.floor()` pour garantir un entier.

### Affichage
```javascript
function formatTime(seconds) {
  const totalSeconds = Math.floor(seconds);  // Double protection
  const mins = Math.floor(totalSeconds / 60);
  const secs = totalSeconds % 60;
  return `${mins}:${secs.toString().padStart(2, '0')}`;
}
```

---

## 5. Flux de Données

```
[SERVEUR]
   ↓
started_at: 2024-12-06T10:00:00Z
time_limit: 300
   ↓
Calcul: now - started_at = 52s écoulées
   ↓
time_remaining: 248s
   ↓
[POLLING - Toutes les 2s]
   ↓
[CLIENT]
   ↓
timeLeft.value = 248s
   ↓
[TIMER LOCAL - Chaque 1s]
   ↓
timeLeft-- → 247s → 246s → 245s...
   ↓
[RESYNC si diff > 2s]
```

---

## 6. Scénarios de Démarrage

### A. Création de partie
1. Player 1 crée la room → `started_at = null`
2. Player 2 rejoint → `started_at = now()`
3. Frontend : `startTimer()` appelé
4. Timer local démarre

### B. Reconnexion
1. `onMounted()` vérifie si partie en cours
2. Si `started_at` existe → `startTimer()`
3. Polling synchronise immédiatement

### C. Polling détecte partie en cours
1. `loadRoomData()` reçoit `time_remaining`
2. Si `!timerInterval` → `startTimer()`
3. Timer local démarre

---

## 7. Points Clés

✅ **Source unique de vérité** : Le serveur calcule toujours le temps exact  
✅ **Affichage fluide** : Décrémentation locale sans saut  
✅ **Auto-correction** : Resynchronisation si dérive > 2s  
✅ **Robustesse** : Protection anti-décimales à tous les niveaux  
✅ **Synchronisation** : Les deux joueurs voient le même temps (±1-2s max)  

---

## 8. État Actuel (Avant Time Freeze)

**Backend :** Calcul simple basé sur temps écoulé  
**Frontend :** Timer décrémente sans interruption  
**Metadata :** Aucune donnée de freeze stockée  

**Structure metadata actuelle :**
```json
{
  "shields": [...],
  "mines": [...],
  "vision_highlight": [...],
  "detected_mines": [...]
}
```

---

## 9. Prochaine Étape : Time Freeze

Pour implémenter le freeze sans affecter la structure :

1. **Frontend** : Ajouter condition `if (!freezeActive)` avant décrémentation
2. **Backend** : Modifier calcul pour exclure la durée du freeze
3. **Metadata** : Ajouter `time_freeze` avec timestamps

Le timer continuera de fonctionner normalement, mais sera "pausé" visuellement et dans les calculs serveur.
