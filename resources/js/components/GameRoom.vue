<template>
  <div class="game-room">
    <!-- Header with Timer -->
    <div class="game-header">
      <button @click="leaveRoom" class="leave-btn">
        <span>←</span>
        <span class="leave-text">QUITTER</span>
      </button>

      <div class="room-info">
        <div v-if="roomCode" class="room-code-display">
          <span class="code-label">CODE:</span>
          <span class="code-value">{{ roomCode }}</span>
        </div>
        <div class="game-mode">{{ gameMode }} • {{ gridSize }}</div>
      </div>

      <div v-if="false" class="timer-display" :class="{ warning: timeLeft <= 10 }">
        <span class="timer-icon">⏱️</span>
        <span class="timer-value">{{ formatTime(timeLeft) }}</span>
      </div>

      <!-- Time Freeze Indicator -->
      <div v-if="freezeActive" class="freeze-indicator">
        <span class="freeze-icon">⏸️</span>
        <span class="freeze-text">Time Freeze</span>
        <span class="freeze-countdown">{{ freezeRemaining }}s</span>
      </div>
    </div>

    <!-- Main Game Area -->
    <div class="game-content">

      <!-- Players Section -->
      <div class="players-section">
        <div class="player-card" :class="{ active: currentTurn === 'X' }">
          <div class="player-avatar">
            <!-- Cercle de progression du timer - visible seulement si c'est MON tour -->
            <svg v-if="mySymbol === 'X' && currentTurn === 'X' && !gameOver" class="turn-timer-ring" viewBox="0 0 100 100">
              <circle class="turn-timer-ring-bg" cx="50" cy="50" r="46" />
              <circle
                class="turn-timer-ring-progress"
                :class="{ warning: turnTimeLeft <= 5 }"
                cx="50"
                cy="50"
                r="46"
                :style="{ strokeDashoffset: 289 * (1 - turnTimerProgress / 100) }"
              />
            </svg>
            <img :src="player1.avatar" alt="Player 1" />
            <div v-if="currentTurn === 'X' && !gameOver" class="turn-indicator">
              <span class="pulse-dot"></span>
            </div>
            <!-- Timer value overlay - visible seulement si c'est MON tour -->
            <div v-if="mySymbol === 'X' && currentTurn === 'X' && !gameOver" class="turn-timer-overlay">
              <span class="turn-timer-text" :class="{ warning: turnTimeLeft <= 5 }">{{ turnTimeLeft }}</span>
            </div>
          </div>
          <div class="player-info">
            <div class="player-name">{{ player1.name }}</div>
            <div class="player-symbol">{{ player1.symbol }}</div>
            <div class="player-bet">{{ player1.bet }} 💰</div>
          </div>
        </div>

        <div class="vs-divider">
          <span class="vs-text">VS</span>
          <div class="prize-pool">
            <span class="pool-label">PRIZE</span>
            <span class="pool-amount">{{ totalPrize }} 💰</span>
          </div>
        </div>

        <div class="player-card" :class="{ active: currentTurn === 'O', waiting: !player2.name }">
          <div class="player-avatar">
            <!-- Cercle de progression du timer - visible seulement si c'est MON tour -->
            <svg v-if="mySymbol === 'O' && currentTurn === 'O' && !gameOver && player2.name" class="turn-timer-ring" viewBox="0 0 100 100">
              <circle class="turn-timer-ring-bg" cx="50" cy="50" r="46" />
              <circle
                class="turn-timer-ring-progress"
                :class="{ warning: turnTimeLeft <= 5 }"
                cx="50"
                cy="50"
                r="46"
                :style="{ strokeDashoffset: 289 * (1 - turnTimerProgress / 100) }"
              />
            </svg>
            <img v-if="player2.name" :src="player2.avatar" alt="Player 2" />
            <div v-else class="waiting-avatar">
              <span class="waiting-icon">⏳</span>
            </div>
            <div v-if="currentTurn === 'O' && !gameOver" class="turn-indicator">
              <span class="pulse-dot"></span>
            </div>
            <!-- Timer value overlay - visible seulement si c'est MON tour -->
            <div v-if="mySymbol === 'O' && currentTurn === 'O' && !gameOver && player2.name" class="turn-timer-overlay">
              <span class="turn-timer-text" :class="{ warning: turnTimeLeft <= 5 }">{{ turnTimeLeft }}</span>
            </div>
          </div>
          <div class="player-info">
            <div class="player-name">{{ player2.name || 'En attente...' }}</div>
            <div v-if="player2.name" class="player-symbol">{{ player2.symbol }}</div>
            <div v-if="player2.bet" class="player-bet">{{ player2.bet }} 💰</div>
          </div>
        </div>
      </div>

      <!-- Game Grid -->
      <div class="game-grid-container">
        <div class="game-status" v-if="gameStatus">
          <span class="status-text">{{ gameStatus }}</span>
        </div>

        <!-- Radar Active Indicator -->
        <transition name="radar-fade">
          <div v-if="radarActive" class="radar-active-indicator">
            <div class="radar-icon">📡</div>
            <div class="radar-info">
              <div class="radar-title">RADAR ACTIF</div>
              <div class="radar-timer">{{ radarTimeRemaining }}s restantes</div>
            </div>
            <div class="radar-wave-animation"></div>
          </div>
        </transition>

        <!-- Upgrade Message -->
        <transition name="upgrade-fade">
          <div v-if="showUpgradeMessage" class="upgrade-notification">
            <div class="upgrade-icon">⬆️</div>
            <div class="upgrade-text">
              <div class="upgrade-title">UPGRADE !</div>
              <div class="upgrade-desc">Grille {{ gridSize }}×{{ gridSize }} - {{ requiredAlignment }} alignés</div>
            </div>
          </div>
        </transition>

        <div
          class="game-grid"
          :class="[`grid-${gridSize}x${gridSize}`, { disabled: !canPlay, 'selection-mode': selectionMode }]"
          :style="{ gridTemplateColumns: `repeat(${gridSize}, 1fr)` }"
        >
          <button
            v-for="(cell, index) in board"
            :key="index"
            @click="handleCellClick(index)"
            :class="['grid-cell', {
              filled: cell,
              'winning-cell': winningLine.includes(index),
              hover: !cell && (canPlay || selectionMode),
              'selectable': isPositionSelectable(cell, index),
              'selected': selectedPositions.includes(index),
              'highlighted': highlightedMoves.includes(index),
              'bomb-effect': bombingPosition === index && shieldBlockPosition !== index,
              'mine-explosion-effect': mineExplosionPosition === index,
              'shield-block-effect': shieldBlockPosition === index,
              'shield-gold-effect': shieldBlockPosition === index && shieldBlockType === 'gold',
              'has-mine': myMines.includes(index) && !cell,
              'radar-scanning': radarActive && !cell,
              'detected-mine': detectedMines.includes(index) && !cell,
              'has-shield-bronze': shieldTypes[index] === 'bronze',
              'has-shield-gold': shieldTypes[index] === 'gold',
              'has-shield-diamond': shieldTypes[index] === 'diamond'
            }]"
            :disabled="!isPositionSelectable(cell, index) && cell && !canPlay"
          >
            <span v-if="cell" class="cell-symbol" :class="cell">{{ cell }}</span>
            <div v-if="myMines.includes(index) && !cell" class="mine-indicator">💥</div>
            <div v-if="radarActive && !cell && !detectedMines.includes(index)" class="radar-scan-wave">📡</div>
            <div v-if="detectedMines.includes(index) && !cell" class="detected-mine-indicator">⚠️</div>
            <div v-if="bombingPosition === index" class="bomb-explosion">
              <span class="explosion-icon">💥</span>
            </div>
            <div v-if="mineExplosionPosition === index" class="mine-explosion">
              <span class="mine-explosion-icon">💥</span>
            </div>
            <div v-if="shieldBlockPosition === index" class="shield-block" :class="'shield-' + shieldBlockType">
              <span class="shield-block-icon">🛡️</span>
            </div>
          </button>
        </div>

        <div v-if="winner" class="game-result">
          <div class="result-content">
            <div class="result-icon">{{ winner === 'draw' ? '🤝' : '🏆' }}</div>
            <div class="result-text">
              {{ winner === 'draw' ? 'MATCH NUL !' : winner === mySymbol ? 'VICTOIRE !' : 'DÉFAITE' }}
            </div>
            <div v-if="winner !== 'draw'" class="result-details">
              <div class="alignment-badge">{{ alignmentLength }} alignés</div>
              <div class="result-reward">+{{ winAmount }} 💰</div>
            </div>
            <button @click="backToHome" class="result-btn">RETOUR</button>
          </div>
        </div>
      </div>

      <!-- Power-ups Section (Custom Mode Only) -->
      <div v-if="gameType === 'custom' && !gameOver" class="powerups-section">
        <h3 class="powerups-title">🎮 MES POWER-UPS</h3>

        <!-- Selection Mode Indicator -->
        <div v-if="selectionMode" class="selection-indicator">
          <div class="indicator-text">
            <span v-if="selectionMode === 'single'">
              🎯 Cliquez sur une case pour {{ selectedPowerUp.name }}
            </span>
            <span v-else-if="selectionMode === 'double'">
              🎯 Sélectionnez 2 cases vides ({{ selectedPositions.length }}/2)
            </span>
          </div>
          <button @click="cancelSelection" class="cancel-selection-btn">✖ Annuler</button>
        </div>

        <div v-if="loadingPowerUps" class="powerups-loading">Chargement...</div>
        <div v-else-if="myPowerUps.length === 0" class="powerups-empty">
          Aucun power-up disponible
        </div>
        <div v-else class="powerups-grid">
          <button
            v-for="powerUp in myPowerUps"
            :key="powerUp.id"
            @click="usePowerUp(powerUp)"
            :disabled="!canPlay || usingPowerUp || selectionMode"
            :class="['powerup-btn', powerUp.type]"
          >
            <span class="powerup-icon">{{ powerUp.icon }}</span>
            <span class="powerup-name">{{ powerUp.name }}</span>
            <span class="powerup-qty">x{{ powerUp.quantity }}</span>
          </button>
        </div>
      </div>

      <!-- Side Panel (Chat & History) -->
      <div class="side-panel">
        <div class="panel-tabs">
          <button
            @click="activeTab = 'chat'"
            :class="['tab-btn', { active: activeTab === 'chat' }]"
          >
            💬 CHAT
          </button>
          <button
            @click="activeTab = 'history'"
            :class="['tab-btn', { active: activeTab === 'history' }]"
          >
            📜 HISTORIQUE
          </button>
        </div>

        <!-- Chat -->
        <div v-show="activeTab === 'chat'" class="chat-section">
          <div class="chat-messages">
            <div
              v-for="(msg, index) in chatMessages"
              :key="index"
              :class="['chat-message', { own: msg.isOwn }]"
            >
              <span class="msg-author">{{ msg.author }}:</span>
              <span class="msg-text">{{ msg.text }}</span>
            </div>
          </div>
          <div class="chat-input">
            <input
              v-model="chatMessage"
              @keyup.enter="sendMessage"
              type="text"
              placeholder="Écrivez un message..."
              maxlength="100"
            />
            <button @click="sendMessage" class="send-btn">➤</button>
          </div>
        </div>

        <!-- History -->
        <div v-show="activeTab === 'history'" class="history-section">
          <div class="history-list">
            <div
              v-for="(move, index) in moveHistory"
              :key="index"
              class="history-item"
            >
              <span class="move-number">#{{ index + 1 }}</span>
              <span class="move-player">{{ move.player }}</span>
              <span class="move-symbol">{{ move.symbol }}</span>
              <span class="move-position">Case {{ move.position + 1 }}</span>
            </div>
          </div>
        </div>

        <!-- Abandon Button -->
        <button @click="confirmAbandon" class="abandon-btn">
          <span class="abandon-icon">🏳️</span>
          ABANDONNER
        </button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
  roomData: {
    type: Object,
    required: true
  }
});

const emit = defineEmits(['leave', 'backHome', 'refreshUser']);

// Real-time game state
const roomId = ref(props.roomData.id);
const roomCode = ref(props.roomData.code || null);
const gameMode = ref(
  props.roomData.game_type === 'advanced' ? 'AVANCÉ' :
  props.roomData.game_type === 'custom' ? 'PERSONNALISÉ' :
  'FACILE'
);
const gridSize = ref(props.roomData.current_grid_size || 3);
const board = ref(props.roomData.board || Array((props.roomData.current_grid_size || 3) * (props.roomData.current_grid_size || 3)).fill(null));
const currentTurn = ref('X');
const winner = ref(null);
const winningLine = ref([]);
const gameStatus = ref('En attente du joueur 2...');

// Timer - calcul immédiat du temps restant si la partie a déjà commencé
function calculateInitialTimeLeft() {
  const timeLimit = props.roomData.time_limit || 300;
  const startedAt = props.roomData.started_at;

  if (startedAt) {
    const elapsed = Math.floor((Date.now() - new Date(startedAt).getTime()) / 1000);
    const remaining = Math.max(0, timeLimit - elapsed);
    console.log(`⏱️ Timer initialisé: ${elapsed}s écoulées, ${remaining}s restantes sur ${timeLimit}s`);
    return remaining;
  }

  console.log(`⏱️ Timer initialisé: ${timeLimit}s (partie non démarrée)`);
  return timeLimit;
}

const timeLeft = ref(calculateInitialTimeLeft());

const showUpgradeMessage = ref(false);
const gameOver = ref(false);

// Advanced mode
const gameType = ref(props.roomData.game_type || 'easy');
const requiredAlignment = ref(getRequiredAlignmentValue(props.roomData.current_grid_size || 3));
const alignmentLength = ref(null);
const winAmount = ref(0);

function getRequiredAlignmentValue(size) {
  // Mode classic : 5 alignés sur grille 25×25
  if (gameType.value === 'classic') {
    return '5 alignés';
  }

  // Mode custom : alignement flexible mais COMPLET (consécutif)
  if (gameType.value === 'custom') {
    const requiredMap = {
      7: '5 alignés',
      8: '6 alignés',
      9: '7 alignés',
      10: '8 alignés'
    };
    return requiredMap[size] || `${size} alignés`;
  }

  // Mode advanced : règles complexes avec alternatives
  switch (size) {
    case 3: return "3 alignés";
    case 4: return "4 ou 3 sans coins";
    case 5: return "5 ou 3-4 sans coins";
    case 6: return "6 ou 3-5 sans coins";
    case 7: return "7 ou 3-6 sans coins";
    case 8: return "8 ou 3-7 sans coins";
    case 9: return "9 ou 3-8 sans coins";
    case 10: return "10 ou 3-9 sans coins";
    default: return "3 alignés";
  }
}

// User info
const myUserId = ref(null);
const mySymbol = ref(null);
const isMyTurn = ref(false);

// Polling
let pollingInterval = null;

// Players
const player1 = ref({
  id: null,
  name: 'Joueur 1',
  symbol: 'X',
  bet: props.roomData.bet_amount || 50,
  avatar: 'https://api.dicebear.com/7.x/avataaars/svg?seed=player1'
});

const player2 = ref({
  id: null,
  name: '',
  symbol: 'O',
  bet: props.roomData.bet_amount || 50,
  avatar: 'https://api.dicebear.com/7.x/avataaars/svg?seed=player2'
});

const totalPrize = computed(() => (props.roomData.bet_amount || 50) * 2);

// Chat & History
const activeTab = ref('chat');
const chatMessages = ref([
  { author: 'Système', text: 'En attente d\'un adversaire...', isOwn: false }
]);
const chatMessage = ref('');
const moveHistory = ref([]);

// Power-ups
const myPowerUps = ref([]);
const loadingPowerUps = ref(false);
const usingPowerUp = ref(false);

// Time Freeze
const freezeActive = ref(false);
const freezeEndTime = ref(null);
const freezeRemaining = ref(0);
const freezeUsedBy = ref([]); // Liste des user_id qui ont utilisé leur freeze

// Turn Timer (30 secondes par tour, 45s pour classic)
const turnTimeLeft = ref(30);
const turnTimerProgress = ref(100); // Pourcentage pour la barre circulaire

// Fonction pour obtenir la limite de temps d'un tour selon le type de jeu
function getTurnTimeLimit() {
  return gameType.value === 'classic' ? 45 : 30;
}

const selectedPowerUp = ref(null); // Power-up en attente de sélection
const selectionMode = ref(null); // 'single' | 'double' | null
const selectedPositions = ref([]); // Positions sélectionnées pour joker
const highlightedMoves = ref([]); // Meilleurs coups pour vision
const bombingPosition = ref(null); // Position en cours de bombardement
const mineExplosionPosition = ref(null); // Position en cours d'explosion de mine
const shieldBlockPosition = ref(null); // Position où le bouclier a bloqué une attaque
const shieldBlockType = ref(null); // Type de bouclier (bronze/gold/diamond)
const activeShields = ref([]); // Boucliers actifs { positions: [], type: 'bronze'|'gold'|'diamond' }
const previousBoard = ref(null); // Board précédent pour détecter les changements
const myMines = ref([]); // Mines placées par le joueur
const detectedMines = ref([]); // Mines adverses détectées par le radar
const radarActive = ref(false); // Le radar est-il actif
const radarEndTime = ref(null); // Timestamp de fin du radar
const radarTimeRemaining = ref(0); // Temps restant du radar en secondes

// Computed pour obtenir le type de bouclier pour chaque position
const shieldTypes = computed(() => {
  const types = {};
  for (const shield of activeShields.value) {
    if (shield.type === 'bronze' || shield.type === 'diamond') {
      if (shield.position !== undefined) {
        types[shield.position] = shield.type;
      }
    } else if (shield.type === 'gold') {
      if (shield.positions && Array.isArray(shield.positions)) {
        shield.positions.forEach(pos => {
          types[pos] = 'gold';
        });
      }
    }
  }
  return types;
});

// Timer
let timerInterval = null;
let heartbeatInterval = null;

onMounted(async () => {
  await getCurrentUser();
  await loadRoomData();

  // Charger les power-ups si mode custom
  if (gameType.value === 'custom') {
    await loadMyPowerUps();
  }

  startPolling();
  startHeartbeat(); // Démarrer le heartbeat

  // Si la partie a déjà commencé (après refresh), démarrer le timer
  if (props.roomData.started_at && props.roomData.player2) {
    console.log('⏱️ Redémarrage du timer après reconnexion');
    startTimer();
  }
});

onUnmounted(() => {
  stopPolling();
  stopHeartbeat();
  if (timerInterval) clearInterval(timerInterval);
});

// Watcher pour réinitialiser le turn timer quand le tour change
watch(currentTurn, (newTurn, oldTurn) => {
  if (newTurn !== oldTurn && newTurn && !gameOver.value) {
    // Nouveau tour détecté → réinitialiser immédiatement le timer
    const timeLimit = getTurnTimeLimit();
    turnTimeLeft.value = timeLimit;
    turnTimerProgress.value = 100;
    console.log(`🔄 Changement de tour détecté: ${oldTurn} → ${newTurn}, timer réinitialisé à ${timeLimit}s`);
  }
});

async function getCurrentUser() {
  try {
    const response = await fetch('/me', {
      credentials: 'same-origin'
    });

    if (response.ok) {
      const user = await response.json();
      myUserId.value = user.id;
    }
  } catch (error) {
    console.error('❌ Erreur user:', error);
  }
}

async function loadRoomData() {
  try {
    const response = await fetch(`/rooms/${roomId.value}`, {
      credentials: 'same-origin'
    });

    if (response.ok) {
      const data = await response.json();
      updateGameState(data);
    }
  } catch (error) {
    console.error('❌ Erreur chargement room:', error);
  }
}

function updateGameState(data) {
  console.log('🔄 Update game state:', data);

  // Update board and grid size
  if (data.board) {
    // Détecter les changements du board (symboles détruits ou nouveaux coups)
    if (previousBoard.value && previousBoard.value.length === data.board.length) {
      for (let i = 0; i < data.board.length; i++) {
        // Si un symbole existait et a disparu → effet bombe
        if (previousBoard.value[i] !== null && data.board[i] === null) {
          console.log(`💣 Symbole détruit à la position ${i}`);
          bombingPosition.value = i;
          setTimeout(() => {
            bombingPosition.value = null;
          }, 800);
          break; // Un seul effet à la fois
        }
        // Si un nouveau symbole apparaît (coup de l'adversaire) → scroll automatique
        if (previousBoard.value[i] === null && data.board[i] !== null) {
          console.log(`🎯 Nouveau coup détecté à la position ${i}`);
          // Scroll vers la case si c'est une grille 25x25
          if (gridSize.value === 25) {
            setTimeout(() => {
              scrollToCell(i);
            }, 100);
          }
        }
      }
    }

    // Sauvegarder le board actuel
    previousBoard.value = [...data.board];
    board.value = data.board;
  }

  if (data.grid_size) {
    gridSize.value = data.grid_size;
  } else if (data.current_grid_size) {
    gridSize.value = data.current_grid_size;
  }

  if (data.game_type) {
    gameType.value = data.game_type;
    gameMode.value = data.game_type === 'advanced' ? 'AVANCÉ' : 'FACILE';
  }

  // Update required alignment based on grid size
  requiredAlignment.value = getRequiredAlignment(gridSize.value);

  console.log(`📊 Grille: ${gridSize.value}x${gridSize.value}, Alignement requis: ${requiredAlignment.value}, Type: ${gameType.value}`);

  // Charger les boucliers actifs depuis metadata
  activeShields.value = [];
  if (data.metadata && data.metadata.shields && Array.isArray(data.metadata.shields)) {
    console.log('🛡️ Metadata shields trouvés:', data.metadata.shields);
    activeShields.value = data.metadata.shields.filter(shield => {
      // Garder seulement les boucliers qui appartiennent au joueur actuel
      return shield.user_id === myUserId.value;
    });
    console.log('🛡️ Boucliers actifs pour le joueur:', activeShields.value);
  } else {
    console.log('🛡️ Aucun bouclier dans metadata');
  }

  // Charger les mines adverses si le radar est actif
  if (radarActive.value && data.metadata && data.metadata.mines && Array.isArray(data.metadata.mines)) {
    console.log('🔍 POLLING - Radar actif, metadata mines:', data.metadata.mines);
    // Vérifier que le radar n'a pas expiré
    if (radarEndTime.value && Date.now() < radarEndTime.value) {
      // Filtrer pour obtenir seulement les mines adverses (gérer ancien et nouveau format)
      const enemyMinePositions = [];

      data.metadata.mines.forEach(mine => {
        if (typeof mine === 'object' && mine.position !== undefined) {
          // Nouveau format: {position: X, user_id: Y}
          if (mine.user_id !== myUserId.value) {
            enemyMinePositions.push(mine.position);
          }
        } else if (typeof mine === 'number') {
          // Ancien format: juste la position (nombre)
          enemyMinePositions.push(mine);
        }
      });

      detectedMines.value = enemyMinePositions;
      console.log('📡 Radar actif - Mines adverses détectées:', detectedMines.value);
    } else {
      // Radar expiré
      radarActive.value = false;
      radarEndTime.value = null;
      detectedMines.value = [];
      console.log('📡 Radar expiré');
    }
  } else if (radarActive.value) {
    console.log('📡 Radar actif mais aucune mine dans metadata');
  }

  // Synchroniser myMines avec metadata pour retirer les mines déclenchées
  if (data.metadata && data.metadata.mines && Array.isArray(data.metadata.mines)) {
    // Extraire les positions des mines du joueur actuel depuis metadata
    const currentPlayerMines = [];
    data.metadata.mines.forEach(mine => {
      if (typeof mine === 'object' && mine.position !== undefined) {
        if (mine.user_id === myUserId.value) {
          currentPlayerMines.push(mine.position);
        }
      } else if (typeof mine === 'number') {
        // Ancien format - on ne peut pas savoir à qui appartient la mine
        currentPlayerMines.push(mine);
      }
    });

    // Mettre à jour myMines seulement avec les mines qui existent encore
    const removedMines = myMines.value.filter(pos => !currentPlayerMines.includes(pos));
    if (removedMines.length > 0) {
      console.log('💥 Mines déclenchées et retirées:', removedMines);
      myMines.value = currentPlayerMines;
    }
  }

  currentTurn.value = data.current_turn || 'X';

  // Update players
  if (data.player1) {
    player1.value.id = data.player1.id;
    player1.value.name = data.player1.username;

    // Determine my symbol
    if (myUserId.value === data.player1.id) {
      mySymbol.value = 'X';
    }
  }

  if (data.player2) {
    if (!player2.value.id) {
      chatMessages.value.push({
        author: 'Système',
        text: `${data.player2.username} a rejoint la partie !`,
        isOwn: false
      });
      chatMessages.value.push({
        author: 'Système',
        text: 'La partie commence !',
        isOwn: false
      });

      // Utiliser time_remaining du serveur
      if (data.time_remaining !== undefined) {
        timeLeft.value = Math.floor(data.time_remaining);
        console.log(`⏱️ Timer initial depuis serveur: ${Math.floor(data.time_remaining)}s`);
      }

      // Initialiser le turn timer
      if (data.turn_time_remaining !== undefined) {
        turnTimeLeft.value = Math.floor(data.turn_time_remaining);
        const timeLimit = getTurnTimeLimit();
        turnTimerProgress.value = (turnTimeLeft.value / timeLimit) * 100;
        console.log(`⏲️ Turn timer initial: ${turnTimeLeft.value}s sur ${timeLimit}s`);
      }

      // Démarrer le timer local
      startTimer();
    }
    player2.value.id = data.player2.id;
    player2.value.name = data.player2.username;

    // Determine my symbol
    if (myUserId.value === data.player2.id) {
      mySymbol.value = 'O';
    }
  }

  // Synchroniser Time Freeze depuis metadata
  if (data.metadata && data.metadata.time_freeze) {
    const freezeData = data.metadata.time_freeze;
    if (freezeData.active && freezeData.end_time) {
      const endTime = new Date(freezeData.end_time).getTime();
      if (Date.now() < endTime) {
        freezeActive.value = true;
        freezeEndTime.value = endTime;
        const remaining = Math.ceil((endTime - Date.now()) / 1000);
        freezeRemaining.value = Math.max(0, remaining);
        console.log(`⏸️ Time Freeze actif: ${remaining}s restantes`);
      } else {
        freezeActive.value = false;
        freezeEndTime.value = null;
        freezeRemaining.value = 0;
      }
    } else {
      freezeActive.value = false;
      freezeEndTime.value = null;
      freezeRemaining.value = 0;
    }

    // Synchroniser la liste des utilisateurs ayant utilisé leur freeze
    freezeUsedBy.value = data.metadata.freeze_used_by || [];
  }

  // Synchroniser le timer de tour avec la même logique que le timer du match
  if (data.turn_time_remaining !== undefined) {
    const serverTurnTime = Math.floor(data.turn_time_remaining);
    const diff = Math.abs(turnTimeLeft.value - serverTurnTime);

    // Synchroniser seulement si différence significative (> 2 secondes)
    if (diff > 2) {
      turnTimeLeft.value = serverTurnTime;
      const timeLimit = getTurnTimeLimit();
      turnTimerProgress.value = (serverTurnTime / timeLimit) * 100;
      console.log(`⏲️ Turn timer resynchronisé: ${serverTurnTime}s (écart: ${diff}s)`);
    }
  }

  // Resynchroniser avec le serveur (pour corriger dérives)
  if (data.time_remaining !== undefined) {
    const serverTime = Math.floor(data.time_remaining);
    const diff = Math.abs(timeLeft.value - serverTime);
    console.log(`🔍 POLLING - Serveur: ${serverTime}s, Local: ${timeLeft.value}s, Diff: ${diff}s, TimerActif: ${!!timerInterval}`);

    // Synchroniser seulement si différence significative (> 2 secondes)
    if (diff > 2) {
      timeLeft.value = serverTime;
      console.log(`⏱️ Timer resynchronisé: ${serverTime}s (diff: ${diff}s)`);
    }

    // Démarrer le timer s'il n'est pas déjà actif et que la partie est en cours
    if (!timerInterval && data.status === 'playing' && data.player2) {
      console.log('⏱️ Démarrage du timer via polling');
      startTimer();
    }
  } else {
    console.warn('⚠️ time_remaining non défini dans la réponse serveur!');
  }  // Check if it's my turn
  if (mySymbol.value) {
    isMyTurn.value = (currentTurn.value === mySymbol.value) && !gameOver.value;
  }

  // Update status
  if (data.status === 'finished') {
    gameOver.value = true;
    stopPolling();

    if (data.winner) {
      const winnerSymbol = data.winner.id === player1.value.id ? 'X' : 'O';
      winner.value = winnerSymbol;
      gameStatus.value = `${data.winner.username} a gagné !`;
      checkWinningLine();

      chatMessages.value.push({
        author: 'Système',
        text: `🏆 ${data.winner.username} remporte la victoire !`,
        isOwn: false
      });
    } else {
      winner.value = 'draw';
      gameStatus.value = 'Match nul !';

      chatMessages.value.push({
        author: 'Système',
        text: '🤝 Match nul ! Mises remboursées.',
        isOwn: false
      });
    }

    // Refresh user coins
    emit('refreshUser');
  } else if (data.status === 'playing' && player2.value.name) {
    if (isMyTurn.value) {
      gameStatus.value = 'À vous de jouer !';
    } else {
      const otherPlayer = currentTurn.value === 'X' ? player1.value.name : player2.value.name;
      gameStatus.value = `${otherPlayer} réfléchit...`;
    }
  } else {
    gameStatus.value = 'En attente du joueur 2...';
  }
}

function startPolling() {
  pollingInterval = setInterval(async () => {
    if (!gameOver.value) {
      await loadRoomData();
    }
  }, 2000); // Poll every 2 seconds
}

function stopPolling() {
  if (pollingInterval) {
    clearInterval(pollingInterval);
    pollingInterval = null;
  }
}

function startHeartbeat() {
  // Envoyer un heartbeat toutes les 10 secondes pour signaler que le joueur est actif
  heartbeatInterval = setInterval(async () => {
    if (!gameOver.value) {
      try {
        await fetch(`/rooms/${roomId.value}/heartbeat`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
          },
          credentials: 'same-origin'
        });
      } catch (error) {
        console.error('❌ Erreur heartbeat:', error);
      }
    }
  }, 10000); // Toutes les 10 secondes
}

function stopHeartbeat() {
  if (heartbeatInterval) {
    clearInterval(heartbeatInterval);
    heartbeatInterval = null;
  }
}

function startTimer() {
  // Démarrer le timer local pour décrémentation fluide
  if (timerInterval) {
    console.log('⚠️ Timer déjà actif, ignoré');
    return;
  }

  console.log('▶️ DÉMARRAGE du timer local');
  timerInterval = setInterval(() => {
    // Mettre à jour le compteur de freeze
    if (freezeActive.value && freezeEndTime.value) {
      const remaining = Math.ceil((freezeEndTime.value - Date.now()) / 1000);
      freezeRemaining.value = Math.max(0, remaining);

      // Désactiver le freeze s'il est terminé
      if (remaining <= 0) {
        freezeActive.value = false;
        freezeEndTime.value = null;
        freezeRemaining.value = 0;
        console.log('⏯️ Time Freeze terminé');
      }
    }

    // Décrémenter le turn timer SEULEMENT si freeze INACTIF et pas game over
    if (turnTimeLeft.value > 0 && !gameOver.value && !freezeActive.value) {
      turnTimeLeft.value--;
      const timeLimit = getTurnTimeLimit();
      turnTimerProgress.value = (turnTimeLeft.value / timeLimit) * 100;

      if (turnTimeLeft.value === 0) {
        console.log('⏰ Timeout du tour - le serveur va changer de joueur');
      }
    }

    // Décrémenter le timer SEULEMENT si freeze INACTIF
    if (timeLeft.value > 0 && !gameOver.value && !freezeActive.value) {
      timeLeft.value--;
      console.log(`⏱️ Timer local: ${timeLeft.value}s`);
    } else if (freezeActive.value) {
      console.log(`⏸️ Timer gelé à ${timeLeft.value}s`);
    } else {
      console.log(`⏸️ Timer arrêté (timeLeft: ${timeLeft.value}, gameOver: ${gameOver.value})`);
    }
  }, 1000);
}

function formatTime(seconds) {
  const totalSeconds = Math.floor(seconds);
  const mins = Math.floor(totalSeconds / 60);
  const secs = totalSeconds % 60;
  return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function handleTimeout() {
  gameStatus.value = 'Temps écoulé !';
}

const canPlay = computed(() => {
  return !gameOver.value && player2.value.name && isMyTurn.value;
});

async function makeMove(index) {
  if (!canPlay.value || board.value[index]) return;

  try {
    const response = await fetch(`/rooms/${roomId.value}/move`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({ position: index })
    });

    const data = await response.json();

    // Check for timeout
    if (data.timeout) {
      currentTurn.value = data.current_turn;
      gameStatus.value = data.message;
      console.log('⏰ Timeout du tour détecté côté serveur');
      return;
    }

    // Check for mine trigger (peut être dans une réponse 400)
    if (data.mine_triggered) {
      currentTurn.value = data.current_turn;
      board.value = data.board;
      // Afficher une explosion plus forte que la bombe
      mineExplosionPosition.value = index;
      await new Promise(resolve => setTimeout(resolve, 1500)); // Plus long que bombe (800ms)
      mineExplosionPosition.value = null;
      // Retirer la mine de la liste
      myMines.value = myMines.value.filter(pos => pos !== index);
      return;
    }

    if (response.ok) {
      console.log('✅ Réponse coup:', data);

      // Check for upgrade
      if (data.upgraded) {
        board.value = data.board;
        gridSize.value = data.new_grid_size;
        requiredAlignment.value = getRequiredAlignment(data.new_grid_size);
        currentTurn.value = data.current_turn;

        console.log(`⬆️ UPGRADE ! Nouvelle grille: ${data.new_grid_size}x${data.new_grid_size}`);

        // Show upgrade message
        showUpgradeMessage.value = true;
        gameStatus.value = data.message;

        chatMessages.value.push({
          author: 'Système',
          text: data.message,
          isOwn: false
        });

        setTimeout(() => {
          showUpgradeMessage.value = false;
        }, 3000);

        return;
      }

      // Update board immediately
      board.value = data.board;
      currentTurn.value = data.current_turn;

      // Add to history
      moveHistory.value.push({
        player: 'Vous',
        symbol: mySymbol.value,
        position: index
      });

      if (data.game_over) {
        gameOver.value = true;
        stopPolling();

        console.log('🏁 Partie terminée:', { winner: data.winner, alignment: data.alignment_length, amount: data.win_amount });

        if (data.winner) {
          winner.value = data.winner;
          alignmentLength.value = data.alignment_length || 3;
          winAmount.value = data.win_amount || totalPrize.value;
          gameStatus.value = data.message;
          checkWinningLine();

          console.log(`🏆 Gagnant: ${data.winner}, Alignement: ${alignmentLength.value}, Gain: ${winAmount.value} coins`);

          chatMessages.value.push({
            author: 'Système',
            text: data.message,
            isOwn: false
          });
        } else {
          winner.value = 'draw';
          gameStatus.value = 'Match nul !';

          chatMessages.value.push({
            author: 'Système',
            text: data.message || '🤝 Match nul ! Mises remboursées.',
            isOwn: false
          });
        }

        emit('refreshUser');
      } else {
        isMyTurn.value = false;
        const otherPlayer = currentTurn.value === 'X' ? player1.value.name : player2.value.name;
        gameStatus.value = `${otherPlayer} réfléchit...`;
      }
    } else {
      alert(data.message || 'Erreur lors du coup');
    }
  } catch (error) {
    console.error('❌ Erreur coup:', error);
    alert('Une erreur est survenue');
  }
}

// Gérer le clic sur une case (coup normal ou sélection power-up)
function handleCellClick(index) {
  if (selectionMode.value) {
    handlePowerUpSelection(index);
  } else {
    makeMove(index);
  }
}

function getRequiredAlignment(size) {
  switch (size) {
    case 3: return "3 alignés";
    case 4: return "4 ou 3 sans coins";
    case 5: return "5 ou 3-4 sans coins";
    case 6: return "6 ou 3-5 sans coins";
    case 7: return "7 ou 3-6 sans coins";
    default: return "3 alignés";
  }
}

function makeAIMove() {
  // Removed - no more AI simulation
}

function checkWinner() {
  // Simplified for 3x3 grid only
  const winPatterns = [
    [0, 1, 2], [3, 4, 5], [6, 7, 8], // Rows
    [0, 3, 6], [1, 4, 7], [2, 5, 8], // Columns
    [0, 4, 8], [2, 4, 6]             // Diagonals
  ];

  for (const pattern of winPatterns) {
    const [a, b, c] = pattern;
    if (board.value[a] && board.value[a] === board.value[b] && board.value[a] === board.value[c]) {
      winner.value = board.value[a];
      winningLine.value = pattern;
      return;
    }
  }
}

function checkWinningLine() {
  // Called after game over to highlight winning line
  const winPatterns = [
    [0, 1, 2], [3, 4, 5], [6, 7, 8], // Rows
    [0, 3, 6], [1, 4, 7], [2, 5, 8], // Columns
    [0, 4, 8], [2, 4, 6]             // Diagonals
  ];

  for (const pattern of winPatterns) {
    const [a, b, c] = pattern;
    if (board.value[a] && board.value[a] === board.value[b] && board.value[a] === board.value[c]) {
      winningLine.value = pattern;
      return;
    }
  }
}

function getCorners(size) {
  // Removed - not needed for 3x3
}

function checkClassicAlignments(size) {
  // Removed - replaced by simplified checkWinner
}

function handleDraw() {
  // Removed - handled by backend
}

function canUpgradeGrid() {
  // Removed - 3x3 only
}

function upgradeGrid() {
  // Removed - 3x3 only
}

function sendMessage() {
  if (!chatMessage.value.trim()) return;

  chatMessages.value.push({
    author: mySymbol.value === 'X' ? player1.value.name : player2.value.name,
    text: chatMessage.value,
    isOwn: true
  });

  chatMessage.value = '';
}

function leaveRoom() {
  // Message différent selon si quelqu'un a rejoint ou non
  const hasPlayer2 = player2.value.id !== null;

  const message = hasPlayer2
    ? 'Voulez-vous vraiment quitter ? Vous perdrez la partie et votre mise.'
    : 'Voulez-vous annuler cette room ? Votre mise sera remboursée.';

  if (confirm(message)) {
    emit('leave');
  }
}

async function loadMyPowerUps() {
  loadingPowerUps.value = true;
  try {
    const response = await fetch('/api/power-ups/inventory', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    if (response.ok) {
      const data = await response.json();
      myPowerUps.value = data.inventory;
    }
  } catch (error) {
    console.error('❌ Erreur chargement power-ups:', error);
  } finally {
    loadingPowerUps.value = false;
  }
}

async function usePowerUp(powerUp) {
  if (!canPlay.value || usingPowerUp.value) return;

  // Vérifier si le joueur a déjà utilisé son Time Freeze
  if (powerUp.slug === 'time_freeze' && freezeUsedBy.value.includes(myUserId.value)) {
    gameStatus.value = '❌ Vous avez déjà utilisé votre Time Freeze !';
    setTimeout(() => {
      gameStatus.value = isMyTurn.value ? 'À vous de jouer !' : 'Au tour de l\'adversaire';
    }, 2000);
    return;
  }

  // Power-ups nécessitant une sélection de position simple
  const requiresSelection = ['bomb', 'shield_bronze', 'shield_diamond', 'swap', 'mine'].includes(powerUp.slug);
  // Power-ups nécessitant une double sélection
  const requiresDoubleSelection = ['drone', 'shield_gold'].includes(powerUp.slug);

  if (requiresSelection || requiresDoubleSelection) {
    // Entrer en mode sélection
    selectedPowerUp.value = powerUp;
    selectionMode.value = requiresDoubleSelection ? 'double' : 'single';
    selectedPositions.value = [];
    gameStatus.value = requiresDoubleSelection
      ? `${powerUp.icon} Sélectionnez 2 positions pour ${powerUp.name}`
      : `${powerUp.icon} Sélectionnez une position pour ${powerUp.name}`;
    return;
  }

  // Power-ups sans sélection (freeze, double_move, undo, vision, time_freeze, radar)
  await executePowerUp(powerUp);
}

// Gérer la sélection d'une position pour un power-up
function handlePowerUpSelection(position) {
  if (!selectionMode.value || !selectedPowerUp.value) return;

  if (selectionMode.value === 'single') {
    // Validation selon le type de power-up
    if (selectedPowerUp.value.slug === 'bomb') {
      // Bombe : doit cibler un symbole adverse
      const opponentSymbol = mySymbol.value === 'X' ? 'O' : 'X';
      if (board.value[position] !== opponentSymbol) {
        gameStatus.value = '❌ La bombe doit cibler un symbole adverse';
        return;
      }
    } else if (selectedPowerUp.value.slug.includes('shield')) {
      // Boucliers : doit cibler son propre symbole
      if (board.value[position] !== mySymbol.value) {
        gameStatus.value = '❌ Le bouclier doit protéger votre symbole';
        return;
      }
    } else if (selectedPowerUp.value.slug === 'swap') {
      // Échange : doit cibler un symbole adverse
      const opponentSymbol = mySymbol.value === 'X' ? 'O' : 'X';
      if (board.value[position] !== opponentSymbol) {
        gameStatus.value = '❌ L\'échange doit cibler un symbole adverse';
        return;
      }
    } else if (selectedPowerUp.value.slug === 'mine') {
      // Mine : doit cibler une case vide
      if (board.value[position] !== null) {
        gameStatus.value = '❌ La mine doit être placée sur une case vide';
        return;
      }
    }

    // Exécuter le power-up avec la position
    executePowerUp(selectedPowerUp.value, position);

  } else if (selectionMode.value === 'double') {
    // Drone ou Bouclier Or : sélectionner 2 positions
    const opponentSymbol = mySymbol.value === 'X' ? 'O' : 'X';

    if (selectedPowerUp.value.slug === 'drone') {
      // Drone : 2 symboles adverses
      if (board.value[position] !== opponentSymbol) {
        gameStatus.value = '❌ Le drone doit cibler des symboles adverses';
        return;
      }
    } else if (selectedPowerUp.value.slug === 'shield_gold') {
      // Bouclier Or : 2 symboles du joueur
      if (board.value[position] !== mySymbol.value) {
        gameStatus.value = '❌ Le bouclier Or doit protéger vos symboles';
        return;
      }
    }

    if (selectedPositions.value.includes(position)) {
      // Désélectionner
      selectedPositions.value = selectedPositions.value.filter(p => p !== position);
    } else {
      // Ajouter
      selectedPositions.value.push(position);
    }

    gameStatus.value = `${selectedPowerUp.value.icon} Sélectionnez 2 positions (${selectedPositions.value.length}/2)`;

    // Si 2 positions sélectionnées, exécuter
    if (selectedPositions.value.length === 2) {
      executePowerUp(selectedPowerUp.value, null, { positions: selectedPositions.value });
    }
  }
}

// Annuler la sélection en cours
function cancelSelection() {
  selectedPowerUp.value = null;
  selectionMode.value = null;
  selectedPositions.value = [];
  gameStatus.value = 'À votre tour !';
}

// Vérifier si une position est sélectionnable selon le power-up actif
function isPositionSelectable(cell, index) {
  if (!selectionMode.value || !selectedPowerUp.value) return false;

  const opponentSymbol = mySymbol.value === 'X' ? 'O' : 'X';

  if (selectionMode.value === 'single') {
    // Bombe : symbole adverse uniquement
    if (selectedPowerUp.value.slug === 'bomb') {
      return cell === opponentSymbol;
    }
    // Échange : symbole adverse uniquement
    if (selectedPowerUp.value.slug === 'swap') {
      return cell === opponentSymbol;
    }
    // Boucliers : propre symbole uniquement
    if (selectedPowerUp.value.slug.includes('shield')) {
      return cell === mySymbol.value;
    }
    // Mine : case vide uniquement
    if (selectedPowerUp.value.slug === 'mine') {
      return cell === null;
    }
  } else if (selectionMode.value === 'double') {
    // Drone : symboles adverses uniquement
    if (selectedPowerUp.value.slug === 'drone') {
      return cell === opponentSymbol;
    }
    // Bouclier Or : propres symboles uniquement
    if (selectedPowerUp.value.slug === 'shield_gold') {
      return cell === mySymbol.value;
    }
  }

  return false;
}

// Exécuter un power-up
async function executePowerUp(powerUp, targetPosition = null, actionData = null) {
  usingPowerUp.value = true;

  try {
    const requestBody = {
      room_id: roomId.value
    };

    if (targetPosition !== null) {
      requestBody.target_position = targetPosition;
    }

    if (actionData) {
      requestBody.action_data = actionData;
    }

    const response = await fetch(`/api/power-ups/${powerUp.id}/use`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify(requestBody)
    });

    const data = await response.json();

    if (response.ok) {
      // Vérifier si l'attaque a été bloquée par un bouclier
      if (data.shield_blocked && data.blocked_position !== undefined) {
        shieldBlockType.value = data.shield_type;

        // Pour le bouclier Or, afficher bombe + bouclier simultanément
        if (data.shield_type === 'gold' && powerUp.slug === 'bomb') {
          bombingPosition.value = data.blocked_position;
          shieldBlockPosition.value = data.blocked_position;
          await new Promise(resolve => setTimeout(resolve, 1500)); // Durée plus longue pour voir les 2 effets
          bombingPosition.value = null;
          shieldBlockPosition.value = null;
          shieldBlockType.value = null;
        } else {
          // Bronze et Diamond : seulement l'effet bouclier
          shieldBlockPosition.value = data.blocked_position;
          await new Promise(resolve => setTimeout(resolve, 1200));
          shieldBlockPosition.value = null;
          shieldBlockType.value = null;
        }
      } else if (powerUp.slug === 'bomb' && targetPosition !== null) {
        // Effet normal de la bombe si pas bloqué
        bombingPosition.value = targetPosition;
        await new Promise(resolve => setTimeout(resolve, 800)); // Durée de l'animation
        bombingPosition.value = null;
      }

      // Effet pour la mine
      if (data.mine_placed && data.mine_position !== undefined) {
        myMines.value.push(data.mine_position);
        gameStatus.value = `💥 Mine placée à la position ${data.mine_position}`;
      }

      // Réinitialiser le mode sélection
      cancelSelection();

      // Afficher le message de succès
      gameStatus.value = `${powerUp.icon} ${data.message}`;

      // Mettre à jour le board si fourni
      if (data.board) {
        // Mettre à jour previousBoard pour éviter la double animation
        previousBoard.value = [...data.board];
        board.value = data.board;
      }

      // Gérer les effets spéciaux
      if (data.effect_data) {
        if (data.effect_data.best_moves) {
          // Vision : afficher les meilleurs coups
          highlightedMoves.value = data.effect_data.best_moves;
          setTimeout(() => {
            highlightedMoves.value = [];
          }, 5000);
        }

        if (data.freeze_data) {
          // Time Freeze activé
          freezeActive.value = true;
          const endTime = new Date(data.freeze_data.end_time).getTime();
          freezeEndTime.value = endTime;
          freezeRemaining.value = data.freeze_data.duration;
          gameStatus.value = `⏸️ Time Freeze activé ! ${data.freeze_data.duration}s`;
          console.log('⏸️ Time Freeze activé:', data.freeze_data);
        }
      }

      // Gérer le radar - afficher les mines adverses détectées
      if (data.detected_mines && Array.isArray(data.detected_mines)) {
        console.log('🔍 RADAR ACTIVÉ - Données reçues:', data.detected_mines);
        detectedMines.value = data.detected_mines;
        radarActive.value = true;
        radarEndTime.value = Date.now() + 30000; // 30 secondes
        radarTimeRemaining.value = 30;

        console.log('🔍 État après activation:', {
          radarActive: radarActive.value,
          detectedMines: detectedMines.value,
          radarEndTime: new Date(radarEndTime.value)
        });

        const mineCount = data.detected_mines.length;
        gameStatus.value = mineCount > 0
          ? `📡 Radar activé ! ${mineCount} mine(s) détectée(s) !`
          : '📡 Radar activé ! Scan en cours...';

        console.log('📡 Radar activé pour 30 secondes', {
          mines: detectedMines.value,
          endTime: new Date(radarEndTime.value)
        });

        // Mettre à jour le compteur chaque seconde
        const radarInterval = setInterval(() => {
          if (radarEndTime.value) {
            const remaining = Math.ceil((radarEndTime.value - Date.now()) / 1000);
            radarTimeRemaining.value = Math.max(0, remaining);

            if (remaining <= 0) {
              clearInterval(radarInterval);
              radarActive.value = false;
              radarEndTime.value = null;
              radarTimeRemaining.value = 0;
              detectedMines.value = [];
              gameStatus.value = '📡 Radar désactivé';
              console.log('📡 Radar désactivé après 30 secondes');
            }
          }
        }, 1000);

        // Désactiver après 30 secondes (sécurité)
        setTimeout(() => {
          if (radarActive.value && Date.now() >= radarEndTime.value) {
            clearInterval(radarInterval);
            radarActive.value = false;
            radarEndTime.value = null;
            radarTimeRemaining.value = 0;
            detectedMines.value = [];
            gameStatus.value = '📡 Radar désactivé';
            console.log('📡 Radar désactivé après 30 secondes');
          }
        }, 30000);
      }

      // Mettre à jour l'inventaire
      const powerUpIndex = myPowerUps.value.findIndex(p => p.id === powerUp.id);
      if (powerUpIndex !== -1) {
        myPowerUps.value[powerUpIndex].quantity = data.remaining_quantity;

        // Retirer si quantité = 0
        if (myPowerUps.value[powerUpIndex].quantity === 0) {
          myPowerUps.value.splice(powerUpIndex, 1);
        }
      }

      // Rafraîchir l'état du jeu
      setTimeout(() => {
        loadRoomData();
      }, 500);

    } else {
      cancelSelection();
      alert(data.message || 'Erreur lors de l\'utilisation du power-up');
    }
  } catch (error) {
    console.error('❌ Erreur utilisation power-up:', error);
    cancelSelection();
    alert('Erreur lors de l\'utilisation du power-up');
  } finally {
    usingPowerUp.value = false;
  }
}

function backToHome() {
  emit('backHome');
}

// Fonction pour scroller vers une case spécifique (pour grille 25x25)
function scrollToCell(position) {
  const gridElement = document.querySelector('.game-grid');
  if (!gridElement || gridSize.value !== 25) return;

  // Calculer les coordonnées de la case
  const row = Math.floor(position / 25);
  const col = position % 25;

  // Taille d'une case (35px sur mobile, 50px sur desktop)
  const isMobile = window.innerWidth <= 768;
  const cellSize = isMobile ? 35 : 50;
  const gap = isMobile ? 4 : 8;

  // Calculer la position de scroll pour centrer la case
  const scrollLeft = (col * (cellSize + gap)) - (gridElement.clientWidth / 2) + (cellSize / 2);
  const scrollTop = (row * (cellSize + gap)) - (gridElement.clientHeight / 2) + (cellSize / 2);

  // Scroller avec animation fluide
  gridElement.scrollTo({
    left: Math.max(0, scrollLeft),
    top: Math.max(0, scrollTop),
    behavior: 'smooth'
  });

  console.log(`📍 Scroll vers case ${position} (ligne ${row}, colonne ${col})`);
}
</script>

<style scoped>
.game-room {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 15px;
}

/* Header */
.game-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: rgba(0, 0, 0, 0.3);
  padding: 15px 20px;
  border-radius: 15px;
  margin-bottom: 20px;
  backdrop-filter: blur(10px);
}

.leave-btn {
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 10px 20px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  transition: all 0.3s;
  font-weight: 700;
}

.leave-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: translateX(-3px);
}

.room-info {
  text-align: center;
}

.room-code-display {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 5px;
}

.code-label {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.8rem;
  font-weight: 600;
}

.code-value {
  color: white;
  font-size: 1.2rem;
  font-weight: 900;
  letter-spacing: 2px;
  font-family: 'Courier New', monospace;
}

.game-mode {
  color: rgba(255, 255, 255, 0.8);
  font-size: 0.85rem;
  font-weight: 600;
}

.timer-display {
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  padding: 10px 20px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 900;
  color: white;
  font-size: 1.2rem;
}

.timer-display.warning {
  background: rgba(255, 71, 87, 0.2);
  border-color: #ff4757;
  animation: pulse-warning 1s infinite;
}

@keyframes pulse-warning {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); }
}

/* Time Freeze Indicator */
.freeze-indicator {
  position: absolute;
  top: 80px;
  right: 20px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border: 2px solid rgba(255, 255, 255, 0.3);
  padding: 12px 20px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 10px;
  color: white;
  font-weight: 700;
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
  animation: freeze-pulse 2s infinite;
  z-index: 100;
}

.freeze-icon {
  font-size: 1.5rem;
}

.freeze-text {
  font-size: 1rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.freeze-countdown {
  background: rgba(255, 255, 255, 0.2);
  padding: 4px 12px;
  border-radius: 8px;
  font-size: 1.1rem;
  font-weight: 900;
  min-width: 45px;
  text-align: center;
}

@keyframes freeze-pulse {
  0%, 100% {
    transform: scale(1);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
  }
  50% {
    transform: scale(1.02);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
  }
}

/* Game Content */
.game-content {
  display: grid;
  grid-template-columns: 1fr 600px 350px;
  gap: 20px;
  max-width: 1600px;
  margin: 0 auto;
}

/* Players Section */
.players-section {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.player-card {
  background: rgba(0, 0, 0, 0.3);
  border: 3px solid rgba(255, 255, 255, 0.1);
  border-radius: 15px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 15px;
  transition: all 0.3s;
}

.player-card.active {
  border-color: #00f260;
  box-shadow: 0 0 30px rgba(0, 242, 96, 0.4);
  background: rgba(0, 242, 96, 0.1);
}

.player-card.waiting {
  opacity: 0.6;
}

.player-avatar {
  position: relative;
  width: 70px;
  height: 70px;
  border-radius: 50%;
  overflow: hidden;
  border: 3px solid rgba(255, 255, 255, 0.3);
}

.player-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* Turn Timer Ring - Cercle de progression autour de l'avatar */
.turn-timer-ring {
  position: absolute;
  top: -5px;
  left: -5px;
  width: 80px;
  height: 80px;
  transform: rotate(-90deg);
  z-index: 5;
  pointer-events: none;
}

.turn-timer-ring-bg {
  fill: none;
  stroke: rgba(255, 255, 255, 0.1);
  stroke-width: 4;
}

.turn-timer-ring-progress {
  fill: none;
  stroke: #00f260;
  stroke-width: 4;
  stroke-linecap: round;
  stroke-dasharray: 289;
  transition: stroke-dashoffset 0.5s linear, stroke 0.3s;
  filter: drop-shadow(0 0 8px rgba(0, 242, 96, 0.6));
}

.turn-timer-ring-progress.warning {
  stroke: #ff4757;
  filter: drop-shadow(0 0 12px rgba(255, 71, 87, 0.8));
  animation: pulse-ring 0.5s infinite;
}

@keyframes pulse-ring {
  0%, 100% {
    stroke-width: 4;
    filter: drop-shadow(0 0 8px rgba(255, 71, 87, 0.6));
  }
  50% {
    stroke-width: 5;
    filter: drop-shadow(0 0 15px rgba(255, 71, 87, 1));
  }
}

/* Timer value overlay on avatar */
.turn-timer-overlay {
  position: absolute;
  bottom: -8px;
  left: 50%;
  transform: translateX(-50%);
  background: rgba(0, 0, 0, 0.8);
  border: 2px solid #00f260;
  border-radius: 12px;
  padding: 2px 8px;
  z-index: 10;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
}

.turn-timer-text {
  font-size: 0.9rem;
  font-weight: 900;
  color: #00f260;
  text-shadow: 0 0 8px rgba(0, 242, 96, 0.8);
  transition: all 0.3s;
}

.turn-timer-text.warning {
  color: #ff4757;
  border-color: #ff4757;
  text-shadow: 0 0 10px rgba(255, 71, 87, 1);
  animation: pulse-text 0.5s infinite;
}

@keyframes pulse-text {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.15); }
}

.waiting-avatar {
  width: 100%;
  height: 100%;
  background: rgba(255, 255, 255, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
}

.turn-indicator {
  position: absolute;
  top: -5px;
  right: -5px;
  width: 20px;
  height: 20px;
  background: #00f260;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 3px solid white;
}

.pulse-dot {
  width: 100%;
  height: 100%;
  background: #00f260;
  border-radius: 50%;
  animation: pulse-dot 1.5s infinite;
}

@keyframes pulse-dot {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.5); opacity: 0.5; }
}

.player-info {
  flex: 1;
}

.player-name {
  color: white;
  font-size: 1.1rem;
  font-weight: 700;
  margin-bottom: 5px;
}

.player-symbol {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.9rem;
  margin-bottom: 5px;
}

.player-bet {
  color: #ffd700;
  font-size: 1rem;
  font-weight: 700;
}

.vs-divider {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  gap: 10px;
  padding: 15px;
}

.vs-text {
  color: white;
  font-size: 2rem;
  font-weight: 900;
  text-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
}

.prize-pool {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  padding: 10px 20px;
  border-radius: 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  box-shadow: 0 4px 15px rgba(240, 147, 251, 0.4);
}

.pool-label {
  color: white;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 1px;
}

.pool-amount {
  color: white;
  font-size: 1.3rem;
  font-weight: 900;
}

/* Game Grid */
.game-grid-container {
  position: relative;
}

.game-status {
  text-align: center;
  margin-bottom: 15px;
  background: rgba(0, 0, 0, 0.3);
  padding: 12px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

.status-text {
  color: white;
  font-size: 1.1rem;
  font-weight: 700;
}

/* Upgrade Notification */
.upgrade-notification {
  position: absolute;
  top: -80px;
  left: 50%;
  transform: translateX(-50%);
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  padding: 20px 30px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  gap: 15px;
  box-shadow: 0 10px 40px rgba(240, 147, 251, 0.6);
  z-index: 100;
  animation: upgrade-slide 0.5s ease;
}

/* Radar Active Indicator */
.radar-active-indicator {
  position: absolute;
  top: -90px;
  right: 0;
  background: linear-gradient(135deg, #00d2ff 0%, #3a47d5 100%);
  padding: 15px 25px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 12px;
  box-shadow: 0 8px 32px rgba(0, 210, 255, 0.5);
  z-index: 99;
  animation: radar-appear 0.4s ease;
  border: 2px solid rgba(0, 255, 255, 0.6);
  overflow: hidden;
}

.radar-wave-animation {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(90deg,
    transparent 0%,
    rgba(0, 255, 255, 0.3) 50%,
    transparent 100%);
  animation: radar-sweep 2s linear infinite;
  pointer-events: none;
}

@keyframes radar-sweep {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}

@keyframes radar-appear {
  0% {
    opacity: 0;
    transform: translateY(-20px) scale(0.8);
  }
  100% {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.radar-fade-enter-active, .radar-fade-leave-active {
  transition: all 0.4s ease;
}

.radar-fade-enter-from, .radar-fade-leave-to {
  opacity: 0;
  transform: translateY(-20px) scale(0.8);
}

.radar-icon {
  font-size: 2rem;
  animation: radar-spin 3s linear infinite;
  filter: drop-shadow(0 0 10px rgba(0, 255, 255, 0.8));
}

@keyframes radar-spin {
  0%, 100% { transform: rotate(0deg); }
  50% { transform: rotate(360deg); }
}

.radar-info {
  display: flex;
  flex-direction: column;
  gap: 3px;
  z-index: 1;
}

.radar-title {
  font-size: 1.1rem;
  font-weight: 900;
  color: white;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
  letter-spacing: 1px;
}

.radar-timer {
  font-size: 1.3rem;
  font-weight: 700;
  color: #00ffff;
  text-shadow: 0 0 10px rgba(0, 255, 255, 0.8);
  animation: timer-pulse 1s ease-in-out infinite;
}

@keyframes timer-pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

@keyframes upgrade-slide {
  0% {
    opacity: 0;
    transform: translateX(-50%) translateY(-20px);
  }
  100% {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
  }
}

.upgrade-fade-enter-active, .upgrade-fade-leave-active {
  transition: all 0.5s ease;
}

.upgrade-fade-enter-from, .upgrade-fade-leave-to {
  opacity: 0;
  transform: translateX(-50%) translateY(-20px);
}

.upgrade-icon {
  font-size: 2.5rem;
  animation: upgrade-bounce 0.6s ease infinite;
}

@keyframes upgrade-bounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-10px); }
}

.upgrade-text {
  color: white;
}

.upgrade-title {
  font-size: 1.3rem;
  font-weight: 900;
  letter-spacing: 2px;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.upgrade-desc {
  font-size: 0.9rem;
  opacity: 0.9;
  margin-top: 3px;
}

.upgrade-badge {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
  padding: 5px 12px;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: 900;
  letter-spacing: 0.5px;
  animation: badge-bounce 0.5s ease;
}

@keyframes badge-bounce {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.2); }
}

.game-grid {
  display: grid;
  gap: 10px;
  background: rgba(0, 0, 0, 0.3);
  padding: 20px;
  border-radius: 15px;
  backdrop-filter: blur(10px);
}

.game-grid.grid-3x3 {
  grid-template-columns: repeat(3, 1fr);
}

.game-grid.grid-3x3 .grid-cell {
  font-size: 3rem;
}

.game-grid.grid-4x4 {
  grid-template-columns: repeat(4, 1fr);
}

.game-grid.grid-4x4 .grid-cell {
  font-size: 2.5rem;
}

.game-grid.grid-5x5 {
  grid-template-columns: repeat(5, 1fr);
}

.game-grid.grid-5x5 .grid-cell {
  font-size: 2rem;
}

.game-grid.grid-6x6 {
  grid-template-columns: repeat(6, 1fr);
}

.game-grid.grid-6x6 .grid-cell {
  font-size: 1.8rem;
}

.game-grid.grid-7x7 {
  grid-template-columns: repeat(7, 1fr);
}

.game-grid.grid-7x7 .grid-cell {
  font-size: 1.5rem;
}

.game-grid.grid-8x8 {
  grid-template-columns: repeat(8, 1fr);
}

.game-grid.grid-8x8 .grid-cell {
  font-size: 1.4rem;
}

.game-grid.grid-9x9 {
  grid-template-columns: repeat(9, 1fr);
}

.game-grid.grid-9x9 .grid-cell {
  font-size: 1.3rem;
}

.game-grid.grid-10x10 {
  grid-template-columns: repeat(10, 1fr);
}

.game-grid.grid-10x10 .grid-cell {
  font-size: 1.2rem;
}

.game-grid.grid-25x25 {
  grid-template-columns: repeat(25, 50px);
  max-width: 100%;
  overflow-x: auto;
  overflow-y: auto;
  max-height: 600px;
  padding: 10px;
  scrollbar-width: thin;
  scrollbar-color: rgba(0, 242, 96, 0.5) rgba(255, 255, 255, 0.1);
}

.game-grid.grid-25x25::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.game-grid.grid-25x25::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 4px;
}

.game-grid.grid-25x25::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  border-radius: 4px;
}

.game-grid.grid-25x25::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, #0575e6 0%, #00f260 100%);
}

.game-grid.grid-25x25 .grid-cell {
  font-size: 1rem;
  min-width: 50px;
  min-height: 50px;
}

.game-grid.upgrading {
  animation: grid-upgrade 0.5s ease;
}

@keyframes grid-upgrade {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); opacity: 0.8; }
}

.grid-cell {
  aspect-ratio: 1;
  background: rgba(255, 255, 255, 0.1);
  border: 3px solid rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s;
  font-weight: 900;
}

.grid-cell.hover:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: scale(1.05);
  box-shadow: 0 5px 20px rgba(255, 255, 255, 0.3);
}

.grid-cell.filled {
  cursor: not-allowed;
}

.grid-cell.winning-cell {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  animation: winning-cell 1s infinite;
}

/* Selection Mode Styles */
.game-grid.selection-mode .grid-cell.selectable:not(.filled) {
  cursor: crosshair;
  border-color: rgba(255, 215, 0, 0.6);
  animation: pulse-border 1s infinite;
}

.grid-cell.selected {
  background: rgba(255, 215, 0, 0.3) !important;
  border-color: #ffd700 !important;
  box-shadow: 0 0 20px rgba(255, 215, 0, 0.5);
}

.grid-cell.highlighted {
  background: rgba(0, 255, 127, 0.3) !important;
  border-color: #00ff7f !important;
  box-shadow: 0 0 20px rgba(0, 255, 127, 0.5);
  animation: glow 1s infinite;
}

@keyframes pulse-border {
  0%, 100% { border-color: rgba(255, 215, 0, 0.3); }
  50% { border-color: rgba(255, 215, 0, 0.8); }
}

@keyframes glow {
  0%, 100% { box-shadow: 0 0 15px rgba(0, 255, 127, 0.5); }
  50% { box-shadow: 0 0 30px rgba(0, 255, 127, 0.9); }
}

@keyframes winning-cell {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

/* Bomb Effect */
.grid-cell.bomb-effect {
  position: relative;
  animation: bomb-shake 0.8s ease;
}

/* Boucliers actifs - Effets lumineux permanents */
.grid-cell.has-shield-bronze {
  position: relative;
  box-shadow: 0 0 15px rgba(192, 192, 192, 0.6),
              inset 0 0 10px rgba(255, 255, 255, 0.4);
  border-color: rgba(192, 192, 192, 0.8) !important;
  animation: shield-bronze-glow 2s ease-in-out infinite;
}

.grid-cell.has-shield-gold {
  position: relative;
  box-shadow: 0 0 20px rgba(255, 215, 0, 0.7),
              0 0 35px rgba(255, 193, 7, 0.5),
              inset 0 0 15px rgba(255, 215, 0, 0.5);
  border-color: rgba(255, 215, 0, 0.9) !important;
  animation: shield-gold-glow 2s ease-in-out infinite;
}

.grid-cell.has-shield-diamond {
  position: relative;
  box-shadow: 0 0 20px rgba(0, 255, 150, 0.7),
              0 0 35px rgba(0, 255, 127, 0.5),
              inset 0 0 15px rgba(0, 255, 150, 0.5);
  border-color: rgba(0, 255, 150, 0.9) !important;
  animation: shield-diamond-glow 2s ease-in-out infinite;
}

@keyframes shield-bronze-glow {
  0%, 100% {
    box-shadow: 0 0 12px rgba(192, 192, 192, 0.5),
                inset 0 0 8px rgba(255, 255, 255, 0.3);
  }
  50% {
    box-shadow: 0 0 20px rgba(192, 192, 192, 0.8),
                0 0 30px rgba(255, 255, 255, 0.5),
                inset 0 0 15px rgba(255, 255, 255, 0.5);
  }
}

@keyframes shield-gold-glow {
  0%, 100% {
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.6),
                0 0 25px rgba(255, 193, 7, 0.4),
                inset 0 0 10px rgba(255, 215, 0, 0.4);
  }
  50% {
    box-shadow: 0 0 25px rgba(255, 215, 0, 0.9),
                0 0 40px rgba(255, 193, 7, 0.7),
                0 0 55px rgba(255, 165, 0, 0.5),
                inset 0 0 20px rgba(255, 215, 0, 0.6);
  }
}

@keyframes shield-diamond-glow {
  0%, 100% {
    box-shadow: 0 0 15px rgba(0, 255, 150, 0.6),
                0 0 25px rgba(0, 255, 127, 0.4),
                inset 0 0 10px rgba(0, 255, 150, 0.4);
  }
  50% {
    box-shadow: 0 0 25px rgba(0, 255, 150, 0.9),
                0 0 40px rgba(0, 255, 127, 0.7),
                0 0 55px rgba(0, 255, 100, 0.5),
                inset 0 0 20px rgba(0, 255, 150, 0.6);
  }
}

/* Mine Indicator */
.grid-cell.has-mine {
  position: relative;
  background: rgba(255, 165, 0, 0.15) !important;
  border-color: rgba(255, 165, 0, 0.5) !important;
  animation: mine-pulse 2s infinite;
}

/* Radar Scanning Effect */
.grid-cell.radar-scanning {
  position: relative;
  animation: radar-scan 3s ease-in-out infinite;
}

@keyframes radar-scan {
  0% {
    box-shadow: 0 0 5px rgba(0, 255, 255, 0.3),
                inset 0 0 5px rgba(0, 255, 255, 0.2);
    background: rgba(0, 255, 255, 0.05) !important;
  }
  25% {
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.6),
                0 0 25px rgba(0, 200, 255, 0.4),
                inset 0 0 10px rgba(0, 255, 255, 0.3);
    background: rgba(0, 255, 255, 0.15) !important;
  }
  50% {
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.8),
                0 0 35px rgba(0, 200, 255, 0.6),
                inset 0 0 15px rgba(0, 255, 255, 0.4);
    background: rgba(0, 255, 255, 0.2) !important;
    border-color: rgba(0, 255, 255, 0.7) !important;
  }
  75% {
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.6),
                0 0 25px rgba(0, 200, 255, 0.4),
                inset 0 0 10px rgba(0, 255, 255, 0.3);
    background: rgba(0, 255, 255, 0.15) !important;
  }
  100% {
    box-shadow: 0 0 5px rgba(0, 255, 255, 0.3),
                inset 0 0 5px rgba(0, 255, 255, 0.2);
    background: rgba(0, 255, 255, 0.05) !important;
  }
}

.radar-scan-wave {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  font-size: 1.2rem;
  opacity: 0.7;
  animation: radar-wave-pulse 2s ease-in-out infinite;
  pointer-events: none;
  filter: drop-shadow(0 0 8px rgba(0, 255, 255, 0.8));
}

@keyframes radar-wave-pulse {
  0%, 100% {
    opacity: 0.3;
    transform: translate(-50%, -50%) scale(0.8) rotate(0deg);
  }
  50% {
    opacity: 0.9;
    transform: translate(-50%, -50%) scale(1.2) rotate(180deg);
  }
}

/* Mines détectées par le radar */
.grid-cell.detected-mine {
  position: relative;
  background: rgba(255, 0, 0, 0.2) !important;
  border-color: rgba(255, 0, 0, 0.7) !important;
  animation: detected-mine-pulse 1.5s infinite !important;
}

@keyframes detected-mine-pulse {
  0%, 100% {
    box-shadow: 0 0 10px rgba(255, 0, 0, 0.5),
                inset 0 0 8px rgba(255, 0, 0, 0.3);
    background: rgba(255, 0, 0, 0.15) !important;
  }
  50% {
    box-shadow: 0 0 25px rgba(255, 0, 0, 0.9),
                0 0 40px rgba(255, 69, 0, 0.7),
                inset 0 0 20px rgba(255, 0, 0, 0.5);
    background: rgba(255, 0, 0, 0.3) !important;
  }
}

.detected-mine-indicator {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  font-size: 1.8rem;
  opacity: 0.9;
  animation: detected-mine-blink 1s infinite;
  pointer-events: none;
  filter: drop-shadow(0 0 5px rgba(255, 0, 0, 0.8));
}

@keyframes detected-mine-blink {
  0%, 100% {
    opacity: 0.6;
    transform: translate(-50%, -50%) scale(1);
  }
  50% {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1.2);
  }
}

.mine-indicator {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  font-size: 1.5rem;
  opacity: 0.7;
  animation: mine-blink 1.5s infinite;
  pointer-events: none;
}

@keyframes mine-pulse {
  0%, 100% {
    box-shadow: 0 0 10px rgba(255, 165, 0, 0.3);
    border-color: rgba(255, 165, 0, 0.4);
  }
  50% {
    box-shadow: 0 0 20px rgba(255, 165, 0, 0.6);
    border-color: rgba(255, 165, 0, 0.7);
  }
}

@keyframes mine-blink {
  0%, 100% { opacity: 0.4; }
  50% { opacity: 0.8; }
}

@keyframes bomb-shake {
  0%, 100% { transform: translate(0, 0); }
  10%, 30%, 50%, 70%, 90% { transform: translate(-5px, -5px); }
  20%, 40%, 60%, 80% { transform: translate(5px, 5px); }
}

/* Mine Explosion - Plus forte que la bombe */
.grid-cell.mine-explosion-effect {
  position: relative;
  animation: mine-explosion-shake 1.5s cubic-bezier(0.36, 0.07, 0.19, 0.97);
}

@keyframes mine-explosion-shake {
  0%, 100% { transform: translate(0, 0) scale(1); }
  5%, 15%, 25%, 35%, 45%, 55%, 65%, 75%, 85%, 95% {
    transform: translate(-10px, -10px) scale(1.15) rotate(-5deg);
  }
  10%, 20%, 30%, 40%, 50%, 60%, 70%, 80%, 90% {
    transform: translate(10px, 10px) scale(1.15) rotate(5deg);
  }
}

.mine-explosion {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle,
    rgba(255, 0, 0, 0.95) 0%,
    rgba(255, 69, 0, 0.85) 20%,
    rgba(255, 140, 0, 0.75) 40%,
    rgba(255, 215, 0, 0.6) 60%,
    transparent 80%);
  animation: mine-explosion-blast 1.5s cubic-bezier(0.36, 0.07, 0.19, 0.97);
  pointer-events: none;
  z-index: 15;
}

.mine-explosion-icon {
  font-size: 5rem;
  animation: mine-explosion-icon-scale 1.5s cubic-bezier(0.36, 0.07, 0.19, 0.97);
  filter: drop-shadow(0 0 20px rgba(255, 0, 0, 0.9));
}

@keyframes mine-explosion-blast {
  0% {
    transform: scale(0);
    opacity: 0;
  }
  30% {
    transform: scale(2);
    opacity: 1;
  }
  70% {
    transform: scale(2.5);
    opacity: 0.8;
  }
  100% {
    transform: scale(3);
    opacity: 0;
  }
}

@keyframes mine-explosion-icon-scale {
  0% {
    transform: scale(0) rotate(0deg);
    opacity: 0;
  }
  20% {
    transform: scale(1.5) rotate(90deg);
    opacity: 1;
  }
  50% {
    transform: scale(2) rotate(270deg);
    opacity: 1;
  }
  80% {
    transform: scale(2.5) rotate(450deg);
    opacity: 0.8;
  }
  100% {
    transform: scale(3) rotate(720deg);
    opacity: 0;
  }
}

/* Shield Block Effect - Effet lumineux bleu */
.grid-cell.shield-block-effect {
  position: relative;
  z-index: 10;
}

.grid-cell.shield-block-effect:not(.shield-gold-effect) {
  animation: shield-block-pulse 1.2s ease-in-out;
}

/* Animation spéciale pour bouclier Or - plus persistante et dorée */
.grid-cell.shield-gold-effect {
  animation: shield-gold-pulse 1.5s ease-in-out !important;
  z-index: 11;
}

@keyframes shield-block-pulse {
  0% {
    transform: scale(1);
    box-shadow: 0 0 0 rgba(0, 191, 255, 0);
    background-color: transparent;
  }
  20% {
    transform: scale(1.1);
    box-shadow: 0 0 30px rgba(0, 191, 255, 1),
                0 0 60px rgba(0, 191, 255, 0.8),
                inset 0 0 20px rgba(0, 191, 255, 0.8);
    background-color: rgba(0, 191, 255, 0.3);
  }
  40% {
    transform: scale(1.05);
    box-shadow: 0 0 50px rgba(0, 191, 255, 0.9),
                0 0 80px rgba(0, 191, 255, 0.6),
                inset 0 0 30px rgba(0, 191, 255, 0.6);
    background-color: rgba(0, 191, 255, 0.4);
  }
  60% {
    transform: scale(1.1);
    box-shadow: 0 0 40px rgba(0, 191, 255, 1),
                0 0 70px rgba(0, 191, 255, 0.7),
                inset 0 0 25px rgba(0, 191, 255, 0.7);
    background-color: rgba(0, 191, 255, 0.35);
  }
  80% {
    transform: scale(1.05);
    box-shadow: 0 0 20px rgba(0, 191, 255, 0.7),
                0 0 40px rgba(0, 191, 255, 0.5),
                inset 0 0 15px rgba(0, 191, 255, 0.4);
    background-color: rgba(0, 191, 255, 0.2);
  }
  100% {
    transform: scale(1);
    box-shadow: 0 0 0 rgba(0, 191, 255, 0);
    background-color: transparent;
  }
}

@keyframes shield-gold-pulse {
  0% {
    transform: scale(1);
    box-shadow: 0 0 0 rgba(255, 215, 0, 0);
    background-color: transparent;
  }
  15% {
    transform: scale(1.15);
    box-shadow: 0 0 40px rgba(255, 215, 0, 1),
                0 0 60px rgba(255, 193, 7, 0.9),
                0 0 80px rgba(255, 165, 0, 0.7),
                inset 0 0 30px rgba(255, 215, 0, 0.9);
    background-color: rgba(255, 215, 0, 0.4);
  }
  30% {
    transform: scale(1.08);
    box-shadow: 0 0 55px rgba(255, 193, 7, 0.95),
                0 0 75px rgba(255, 165, 0, 0.8),
                0 0 95px rgba(255, 140, 0, 0.6),
                inset 0 0 40px rgba(255, 215, 0, 0.8);
    background-color: rgba(255, 215, 0, 0.5);
  }
  50% {
    transform: scale(1.12);
    box-shadow: 0 0 50px rgba(255, 215, 0, 1),
                0 0 70px rgba(255, 193, 7, 0.9),
                0 0 90px rgba(255, 165, 0, 0.7),
                inset 0 0 35px rgba(255, 215, 0, 0.85);
    background-color: rgba(255, 215, 0, 0.45);
  }
  70% {
    transform: scale(1.1);
    box-shadow: 0 0 45px rgba(255, 193, 7, 0.9),
                0 0 65px rgba(255, 165, 0, 0.8),
                0 0 85px rgba(255, 140, 0, 0.6),
                inset 0 0 30px rgba(255, 215, 0, 0.7);
    background-color: rgba(255, 215, 0, 0.4);
  }
  85% {
    transform: scale(1.08);
    box-shadow: 0 0 35px rgba(255, 215, 0, 0.8),
                0 0 55px rgba(255, 193, 7, 0.7),
                0 0 70px rgba(255, 165, 0, 0.5),
                inset 0 0 20px rgba(255, 215, 0, 0.5);
    background-color: rgba(255, 215, 0, 0.3);
  }
  100% {
    transform: scale(1);
    box-shadow: 0 0 0 rgba(255, 215, 0, 0);
    background-color: transparent;
  }
}

.shield-block {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  animation: shield-block-flash 1.2s ease-in-out;
  pointer-events: none;
  z-index: 12;
}

/* Bouclier Bronze/Diamond - Bleu */
.shield-block:not(.shield-gold) {
  background: radial-gradient(circle,
    rgba(0, 191, 255, 0.6) 0%,
    rgba(0, 149, 255, 0.5) 30%,
    rgba(30, 144, 255, 0.4) 50%,
    rgba(65, 105, 225, 0.3) 70%,
    transparent 90%);
}

.shield-block:not(.shield-gold) .shield-block-icon {
  filter: drop-shadow(0 0 15px rgba(0, 191, 255, 1))
          drop-shadow(0 0 25px rgba(0, 149, 255, 0.8));
}

/* Bouclier Or - Doré lumineux qui persiste */
.shield-block.shield-gold {
  background: radial-gradient(circle,
    rgba(255, 215, 0, 0.7) 0%,
    rgba(255, 193, 7, 0.6) 25%,
    rgba(255, 165, 0, 0.5) 45%,
    rgba(255, 140, 0, 0.4) 65%,
    rgba(218, 165, 32, 0.3) 80%,
    transparent 95%);
  animation: shield-gold-persist 1.5s ease-in-out;
}

.shield-block.shield-gold .shield-block-icon {
  font-size: 5rem;
  filter: drop-shadow(0 0 20px rgba(255, 215, 0, 1))
          drop-shadow(0 0 35px rgba(255, 193, 7, 0.9))
          drop-shadow(0 0 50px rgba(255, 165, 0, 0.7));
  animation: shield-gold-icon-glow 1.5s ease-in-out;
}

@keyframes shield-gold-persist {
  0% {
    transform: scale(0.6);
    opacity: 0;
  }
  15% {
    transform: scale(1.4);
    opacity: 1;
  }
  30% {
    transform: scale(1.1);
    opacity: 0.95;
  }
  50% {
    transform: scale(1.3);
    opacity: 1;
  }
  70% {
    transform: scale(1.15);
    opacity: 0.9;
  }
  85% {
    transform: scale(1.25);
    opacity: 0.8;
  }
  100% {
    transform: scale(1.5);
    opacity: 0;
  }
}

@keyframes shield-gold-icon-glow {
  0% {
    transform: scale(0) rotate(-180deg);
    opacity: 0;
  }
  15% {
    transform: scale(1.6) rotate(0deg);
    opacity: 1;
  }
  30% {
    transform: scale(1.3) rotate(15deg);
    opacity: 1;
  }
  50% {
    transform: scale(1.5) rotate(-10deg);
    opacity: 1;
  }
  70% {
    transform: scale(1.4) rotate(10deg);
    opacity: 1;
  }
  85% {
    transform: scale(1.5) rotate(-5deg);
    opacity: 0.9;
  }
  100% {
    transform: scale(1.7) rotate(0deg);
    opacity: 0;
  }
}

@keyframes shield-block-flash {
  0% {
    transform: scale(0.5);
    opacity: 0;
  }
  20% {
    transform: scale(1.3);
    opacity: 1;
  }
  40% {
    transform: scale(1);
    opacity: 0.9;
  }
  60% {
    transform: scale(1.2);
    opacity: 1;
  }
  80% {
    transform: scale(1.1);
    opacity: 0.7;
  }
  100% {
    transform: scale(1.4);
    opacity: 0;
  }
}

@keyframes shield-block-icon-scale {
  0% {
    transform: scale(0) rotate(-90deg);
    opacity: 0;
  }
  20% {
    transform: scale(1.5) rotate(0deg);
    opacity: 1;
  }
  40% {
    transform: scale(1.2) rotate(10deg);
    opacity: 1;
  }
  60% {
    transform: scale(1.4) rotate(-10deg);
    opacity: 1;
  }
  80% {
    transform: scale(1.3) rotate(5deg);
    opacity: 0.8;
  }
  100% {
    transform: scale(1.5) rotate(0deg);
    opacity: 0;
  }
}

/* Icône par défaut pour Bronze/Diamond */
.shield-block:not(.shield-gold) .shield-block-icon {
  font-size: 4.5rem;
  animation: shield-block-icon-scale 1.2s ease-in-out;
}

.bomb-explosion {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle, rgba(255, 69, 0, 0.8) 0%, rgba(255, 140, 0, 0.6) 40%, transparent 70%);
  animation: explosion 0.8s ease-out;
  pointer-events: none;
  z-index: 10;
}

.explosion-icon {
  font-size: 4rem;
  animation: explosion-scale 0.8s ease-out;
}

@keyframes explosion {
  0% {
    transform: scale(0);
    opacity: 0;
  }
  50% {
    transform: scale(1.5);
    opacity: 1;
  }
  100% {
    transform: scale(2);
    opacity: 0;
  }
}

@keyframes explosion-scale {
  0% {
    transform: scale(0) rotate(0deg);
    opacity: 0;
  }
  50% {
    transform: scale(1.2) rotate(180deg);
    opacity: 1;
  }
  100% {
    transform: scale(1.5) rotate(360deg);
    opacity: 0;
  }
}

.cell-symbol {
  color: white;
  text-shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
  animation: symbol-appear 0.3s ease;
}

@keyframes symbol-appear {
  0% { transform: scale(0) rotate(-180deg); opacity: 0; }
  100% { transform: scale(1) rotate(0); opacity: 1; }
}

.game-result {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.9);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 15px;
  z-index: 10;
  animation: result-appear 0.5s ease;
}

@keyframes result-appear {
  0% { opacity: 0; transform: scale(0.8); }
  100% { opacity: 1; transform: scale(1); }
}

.result-content {
  text-align: center;
}

.result-icon {
  font-size: 5rem;
  margin-bottom: 20px;
  animation: bounce 1s infinite;
}

@keyframes bounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-20px); }
}

.result-text {
  color: white;
  font-size: 2.5rem;
  font-weight: 900;
  margin-bottom: 15px;
  text-shadow: 0 4px 20px rgba(255, 255, 255, 0.5);
}

.result-details {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 15px;
  margin-bottom: 20px;
}

.alignment-badge {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
  padding: 8px 20px;
  border-radius: 20px;
  font-size: 1rem;
  font-weight: 900;
  box-shadow: 0 4px 15px rgba(79, 172, 254, 0.5);
}

.result-reward {
  color: #ffd700;
  font-size: 2rem;
  font-weight: 900;
}

.result-btn {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  color: white;
  border: none;
  padding: 15px 50px;
  border-radius: 12px;
  font-size: 1.2rem;
  font-weight: 900;
  cursor: pointer;
  transition: all 0.3s;
}

.result-btn:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 30px rgba(0, 242, 96, 0.5);
}

/* Power-ups Section */
.powerups-section {
  background: rgba(0, 0, 0, 0.3);
  border-radius: 15px;
  padding: 20px;
  backdrop-filter: blur(10px);
}

.powerups-title {
  color: white;
  font-size: 1.1rem;
  font-weight: 700;
  margin: 0 0 15px 0;
  text-align: center;
}

.powerups-loading,
.powerups-empty {
  color: rgba(255, 255, 255, 0.6);
  text-align: center;
  padding: 20px;
  font-size: 0.9rem;
}

.powerups-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 10px;
}

/* Selection Indicator */
.selection-indicator {
  background: rgba(255, 215, 0, 0.2);
  border: 2px solid rgba(255, 215, 0, 0.5);
  border-radius: 10px;
  padding: 12px;
  margin-bottom: 15px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  animation: pulse-bg 1.5s infinite;
}

@keyframes pulse-bg {
  0%, 100% { background: rgba(255, 215, 0, 0.15); }
  50% { background: rgba(255, 215, 0, 0.25); }
}

.indicator-text {
  color: white;
  font-size: 0.9rem;
  font-weight: 600;
  flex: 1;
}

.cancel-selection-btn {
  background: rgba(255, 71, 87, 0.8);
  border: none;
  color: white;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.cancel-selection-btn:hover {
  background: rgba(255, 71, 87, 1);
  transform: scale(1.05);
}

.powerup-btn {
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  padding: 12px;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  position: relative;
}

.powerup-btn:hover:not(:disabled) {
  transform: translateY(-3px);
  background: rgba(255, 255, 255, 0.15);
  border-color: rgba(255, 255, 255, 0.4);
}

.powerup-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.powerup-btn.attack {
  border-color: rgba(255, 71, 87, 0.5);
}

.powerup-btn.attack:hover:not(:disabled) {
  border-color: rgba(255, 71, 87, 0.8);
  background: rgba(255, 71, 87, 0.2);
}

.powerup-btn.defense {
  border-color: rgba(67, 233, 123, 0.5);
}

.powerup-btn.defense:hover:not(:disabled) {
  border-color: rgba(67, 233, 123, 0.8);
  background: rgba(67, 233, 123, 0.2);
}

.powerup-btn.special {
  border-color: rgba(240, 147, 251, 0.5);
}

.powerup-btn.special:hover:not(:disabled) {
  border-color: rgba(240, 147, 251, 0.8);
  background: rgba(240, 147, 251, 0.2);
}

.powerup-icon {
  font-size: 2rem;
}

.powerup-name {
  color: white;
  font-size: 0.75rem;
  font-weight: 600;
  text-align: center;
}

.powerup-qty {
  position: absolute;
  top: 5px;
  right: 5px;
  background: rgba(102, 126, 234, 0.9);
  color: white;
  padding: 2px 6px;
  border-radius: 10px;
  font-size: 0.7rem;
  font-weight: 700;
}

/* Side Panel */
.side-panel {
  background: rgba(0, 0, 0, 0.3);
  border-radius: 15px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  height: fit-content;
  backdrop-filter: blur(10px);
}

.panel-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-bottom: 15px;
}

.tab-btn {
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 10px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s;
  font-weight: 700;
  font-size: 0.85rem;
}

.tab-btn.active {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  border-color: rgba(255, 255, 255, 0.3);
}

.chat-section, .history-section {
  min-height: 400px;
  max-height: 500px;
  display: flex;
  flex-direction: column;
}

.chat-messages {
  flex: 1;
  overflow-y: auto;
  margin-bottom: 15px;
  padding-right: 10px;
}

.chat-message {
  background: rgba(255, 255, 255, 0.1);
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 8px;
  color: white;
  font-size: 0.9rem;
}

.chat-message.own {
  background: rgba(0, 242, 96, 0.2);
  border-left: 3px solid #00f260;
}

.msg-author {
  font-weight: 700;
  margin-right: 5px;
}

.chat-input {
  display: flex;
  gap: 8px;
}

.chat-input input {
  flex: 1;
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 10px;
  border-radius: 8px;
  font-size: 0.9rem;
}

.send-btn {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  border: none;
  color: white;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 1.2rem;
  transition: all 0.3s;
}

.send-btn:hover {
  transform: scale(1.1);
}

.history-list {
  overflow-y: auto;
  padding-right: 10px;
}

.history-item {
  background: rgba(255, 255, 255, 0.1);
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 8px;
  color: white;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.85rem;
}

.move-number {
  font-weight: 900;
  color: #00f260;
}

.abandon-btn {
  margin-top: 15px;
  background: rgba(255, 71, 87, 0.2);
  border: 2px solid #ff4757;
  color: white;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.3s;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.abandon-btn:hover {
  background: rgba(255, 71, 87, 0.3);
  transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 1200px) {
  .game-content {
    grid-template-columns: 1fr;
  }

  .players-section {
    flex-direction: row;
    justify-content: space-around;
  }

  .vs-divider {
    flex-direction: row;
  }

  .side-panel {
    max-width: 600px;
    margin: 0 auto;
  }
}

@media (max-width: 768px) {
  .game-header {
    flex-wrap: wrap;
    gap: 10px;
  }

  .leave-text {
    display: none;
  }

  .players-section {
    flex-direction: column;
  }

  .game-grid {
    padding: 15px;
    gap: 8px;
  }

  .grid-cell {
    font-size: 2rem;
  }

  .game-grid.grid-5x5 .grid-cell,
  .game-grid.grid-6x6 .grid-cell {
    font-size: 1.5rem;
  }

  /* Grille 25x25 sur mobile - cases plus petites et scrollable */
  .game-grid.grid-25x25 {
    grid-template-columns: repeat(25, 35px);
    max-width: 100%;
    width: 100%;
    overflow-x: auto;
    overflow-y: auto;
    max-height: 500px;
    padding: 8px;
    gap: 4px;
  }

  .game-grid.grid-25x25 .grid-cell {
    font-size: 0.75rem;
    min-width: 35px;
    min-height: 35px;
    border-width: 2px;
    border-radius: 6px;
  }

  .game-grid-container {
    width: 100%;
    overflow: hidden;
  }
}
</style>
