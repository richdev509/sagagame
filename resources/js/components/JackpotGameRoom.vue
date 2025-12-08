<template>
  <div class="game-room jackpot-mode">
    <!-- Header with Jackpot Theme -->
    <div class="game-header jackpot-header">
      <button @click="leaveRoom" class="leave-btn">
        <span>←</span>
        <span class="leave-text">QUITTER</span>
      </button>

      <div class="room-info">
        <div class="jackpot-badge">
          <span class="trophy-icon">🏆</span>
          <span class="jackpot-label">CAGNOTTE ROOM</span>
        </div>
        <div v-if="roomCode" class="room-code-display">
          <span class="code-value">{{ roomCode }}</span>
        </div>
        <div class="game-mode">{{ gridSize }}×{{ gridSize }} • {{ requiredAlignment }} alignés</div>
      </div>

      <div class="turn-indicator-top" v-if="!gameOver">
        <span v-if="isMyTurn" class="my-turn-badge">🔥 Votre tour</span>
        <span v-else class="waiting-badge">⏳ Tour adverse</span>
      </div>
    </div>

    <!-- Main Game Area -->
    <div class="game-content">

      <!-- Players Section -->
      <div class="players-section">
        <div class="player-card" :class="{ active: currentTurn === 'X' }">
          <div class="player-avatar">
            <svg v-if="mySymbol === 'X' && currentTurn === 'X' && !gameOver" class="turn-timer-ring" viewBox="0 0 100 100">
              <circle class="turn-timer-ring-bg" cx="50" cy="50" r="46" />
              <circle class="turn-timer-ring-progress" :class="{ warning: turnTimeLeft <= 5 }" cx="50" cy="50" r="46" :style="{ strokeDashoffset: 289 * (1 - turnTimerProgress / 100) }" />
            </svg>
            <img :src="player1.avatar" alt="Player 1" />
            <div v-if="currentTurn === 'X' && !gameOver" class="turn-indicator">
              <span class="pulse-dot"></span>
            </div>
            <div v-if="mySymbol === 'X' && currentTurn === 'X' && !gameOver" class="turn-timer-overlay">
              <span class="turn-timer-text" :class="{ warning: turnTimeLeft <= 5 }">{{ turnTimeLeft }}</span>
            </div>
          </div>
          <div class="player-info">
            <div class="player-name">{{ player1.name }}</div>
            <div class="player-symbol">{{ player1.symbol }}</div>
          </div>
        </div>

        <div class="vs-divider jackpot-divider">
          <span class="vs-text">VS</span>
          <div class="jackpot-info">
            <span class="points-label">🏅 POINTS</span>
            <span class="points-desc">+3 Victoire • +1 Nul</span>
          </div>
        </div>

        <div class="player-card" :class="{ active: currentTurn === 'O' }">
          <div class="player-avatar">
            <svg v-if="mySymbol === 'O' && currentTurn === 'O' && !gameOver" class="turn-timer-ring" viewBox="0 0 100 100">
              <circle class="turn-timer-ring-bg" cx="50" cy="50" r="46" />
              <circle class="turn-timer-ring-progress" :class="{ warning: turnTimeLeft <= 5 }" cx="50" cy="50" r="46" :style="{ strokeDashoffset: 289 * (1 - turnTimerProgress / 100) }" />
            </svg>
            <img :src="player2.avatar" alt="Player 2" />
            <div v-if="currentTurn === 'O' && !gameOver" class="turn-indicator">
              <span class="pulse-dot"></span>
            </div>
            <div v-if="mySymbol === 'O' && currentTurn === 'O' && !gameOver" class="turn-timer-overlay">
              <span class="turn-timer-text" :class="{ warning: turnTimeLeft <= 5 }">{{ turnTimeLeft }}</span>
            </div>
          </div>
          <div class="player-info">
            <div class="player-name">{{ player2.name }}</div>
            <div class="player-symbol">{{ player2.symbol }}</div>
          </div>
        </div>
      </div>

      <!-- Disconnection Banner -->
      <div v-if="gracePeriodActive && !gameOver" class="disconnection-banner">
        <div class="banner-content">
          <span class="warning-icon">⚠️</span>
          <div class="banner-text">
            <div class="banner-title">
              {{ disconnectedPlayer === 'both' ? 'Les deux joueurs déconnectés' : 'Adversaire déconnecté' }}
            </div>
            <div class="banner-subtitle">
              {{ disconnectedPlayer === 'both' ? 'Match sera annulé dans' : 'Victoire par forfait dans' }}
              <strong>{{ Math.ceil(gracePeriodRemaining) }}s</strong>
            </div>
          </div>
        </div>
        <div class="grace-period-progress">
          <div class="progress-bar" :style="{ width: (gracePeriodRemaining / 60 * 100) + '%' }"></div>
        </div>
      </div>

      <!-- Game Grid -->
      <div class="game-grid-container">
        <div class="game-status" v-if="gameStatus">
          <span class="status-text">{{ gameStatus }}</span>
        </div>

        <div
          class="game-grid"
          :class="[`grid-${gridSize}x${gridSize}`, { disabled: !canPlay }]"
          :style="{ gridTemplateColumns: `repeat(${gridSize}, 1fr)` }"
        >
          <button
            v-for="(cell, index) in board"
            :key="index"
            @click="handleCellClick(index)"
            :class="['grid-cell', {
              filled: cell,
              'winning-cell': winningLine.includes(index),
              hover: !cell && canPlay,
              'last-move': index === lastMove
            }]"
            :disabled="cell || !canPlay"
          >
            <span v-if="cell" class="cell-symbol" :class="cell">{{ cell }}</span>
            <div v-if="index === lastMove && cell" class="last-move-indicator">
              <span class="move-pulse"></span>
            </div>
          </button>
        </div>
      </div>
    </div>

    <!-- Game Over Modal -->
    <div v-if="gameOver" class="modal-overlay">
      <div class="modal-content jackpot-result">
        <div class="result-header">
          <div v-if="winner" class="trophy-animation">
            <span v-if="isWinner" class="trophy-big">🏆</span>
            <span v-else class="sad-icon">😔</span>
          </div>
          <div v-else class="draw-icon">🤝</div>
        </div>

        <div class="result-body">
          <h2 v-if="winner" class="result-title" :class="{ winner: isWinner, loser: !isWinner }">
            {{ isWinner ? 'VICTOIRE !' : 'DÉFAITE' }}
          </h2>
          <h2 v-else class="result-title draw">MATCH NUL</h2>

          <div class="points-earned">
            <span v-if="winner && isWinner" class="points-value">+3 POINTS 🏅</span>
            <span v-else-if="!winner" class="points-value">+1 POINT 🏅</span>
            <span v-else class="points-value">0 POINT</span>
          </div>

          <div class="jackpot-reminder">
            <p class="reminder-text">Les gains seront distribués vendredi soir au top 10 !</p>
          </div>
        </div>

        <div class="modal-actions">
          <button @click="returnHome" class="btn-primary">
            Retour Accueil
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'JackpotGameRoom',
  props: {
    roomId: {
      type: [String, Number],
      required: true
    }
  },
  data() {
    return {
      board: Array(625).fill(null), // 25x25 = 625 cellules
      currentTurn: 'X',
      mySymbol: null,
      player1: { name: '', avatar: '', symbol: 'X' },
      player2: { name: '', avatar: '', symbol: 'O' },
      roomCode: '',
      gameOver: false,
      winner: null,
      winningLine: [],
      gameStatus: '',
      turnTimeLeft: 300,
      turnTimerInterval: null,
      turnStartedAt: null,
      pollInterval: null,
      activityCheckInterval: null,
      gridSize: 25,
      requiredAlignment: 5,
      lastMove: null, // Pour indiquer le dernier coup joué
      // Gestion déconnexion
      player1Connected: true,
      player2Connected: true,
      disconnectedPlayer: null,
      gracePeriodActive: false,
      gracePeriodRemaining: 0
    };
  },
  computed: {
    canPlay() {
      return !this.gameOver && this.isMyTurn;
    },
    isMyTurn() {
      return this.currentTurn === this.mySymbol;
    },
    isWinner() {
      return this.winner === this.mySymbol;
    },
    turnTimerProgress() {
      return (this.turnTimeLeft / 300) * 100;
    }
  },
  mounted() {
    this.loadRoom();
    this.startPolling();
    this.startActivityCheck();
  },
  beforeUnmount() {
    this.stopPolling();
    this.stopActivityCheck();
    if (this.turnTimerInterval) clearInterval(this.turnTimerInterval);
  },
  methods: {
    async loadRoom() {
      try {
        const response = await fetch(`/jackpot/room-data/${this.roomId}`);
        const data = await response.json();

        console.log('🎮 Data reçue:', data);

        const oldBoard = [...this.board];
        this.board = data.board; // Board est maintenant un tableau plat comme GameRoom
        this.currentTurn = data.current_turn === 1 ? 'X' : 'O';
        this.roomCode = data.code;

        // Détecter le dernier coup joué en comparant les plateaux
        let newMove = null;
        for (let i = 0; i < this.board.length; i++) {
          if (oldBoard[i] !== this.board[i] && this.board[i] !== null) {
            newMove = i;
            this.lastMove = i;
            break;
          }
        }

        if (data.player1) {
          this.player1.id = data.player1_id; // Important: définir l'ID
          this.player1.name = data.player1.username;
          this.player1.avatar = data.player1.avatar || '/images/default-avatar.png';
        }

        if (data.player2) {
          this.player2.id = data.player2_id; // Important: définir l'ID
          this.player2.name = data.player2.username;
          this.player2.avatar = data.player2.avatar || '/images/default-avatar.png';
        }

        // Déterminer mon symbole
        if (data.my_symbol !== undefined) {
          this.mySymbol = data.my_symbol === 1 ? 'X' : 'O';
          console.log('🎯 Mon symbole:', this.mySymbol, '| Tour actuel:', this.currentTurn, '| Puis-je jouer?', this.canPlay);
        }

        if (data.status === 'finished') {
          this.gameOver = true;
          this.stopPolling();

          // Déterminer le gagnant basé sur winner_id
          if (data.winner_id) {
            this.winner = data.winner_id === data.player1_id ? 'X' : 'O';

            // Vérifier si je suis le gagnant (comparer mon ID avec winner_id)
            const iAmWinner = data.my_id === data.winner_id;
            this.gameStatus = iAmWinner ? 'Vous avez gagné ! 🏆' : 'Défaite';
          } else {
            this.winner = null;
            this.gameStatus = 'Match nul ! 🤝';
          }

          if (data.winning_line) {
            this.winningLine = data.winning_line;
          }
        }

        if (data.turn_started_at) {
          this.updateTurnTimer(data.turn_started_at);
        }

        this.updateGameStatus();

        // Auto-scroll vers le dernier coup pour l'adversaire (pas pour le joueur qui vient de jouer)
        if (newMove !== null && this.mySymbol) {
          // Déterminer qui a joué le dernier coup
          const lastMoveSymbol = this.board[newMove];
          const wasMyMove = lastMoveSymbol === this.mySymbol;

          // Si ce n'était pas mon coup, scroller pour me montrer où l'adversaire a joué
          if (!wasMyMove) {
            this.$nextTick(() => {
              this.scrollToCell(newMove);
              console.log('📍 Adversaire a joué position:', newMove, '- Auto-scroll activé');
            });
          }
        }
      } catch (error) {
        console.error('Erreur lors du chargement de la room:', error);
      }
    },
    async getCurrentUser() {
      const response = await fetch('/me');
      return await response.json();
    },
    startPolling() {
      this.pollInterval = setInterval(() => {
        this.loadRoom();
      }, 2000);
    },
    stopPolling() {
      if (this.pollInterval) {
        clearInterval(this.pollInterval);
        this.pollInterval = null;
      }
    },
    startActivityCheck() {
      this.activityCheckInterval = setInterval(() => {
        this.checkPlayerActivity();
      }, 10000); // Vérifier toutes les 10 secondes
    },
    stopActivityCheck() {
      if (this.activityCheckInterval) {
        clearInterval(this.activityCheckInterval);
        this.activityCheckInterval = null;
      }
    },
    async checkPlayerActivity() {
      if (this.gameOver) return;

      try {
        const response = await fetch(`/jackpot/room/${this.roomId}/check-activity`);
        const data = await response.json();

        this.player1Connected = data.player1_connected;
        this.player2Connected = data.player2_connected;
        this.disconnectedPlayer = data.disconnected_player;
        this.gracePeriodActive = data.grace_period_active;
        this.gracePeriodRemaining = data.grace_period_remaining;

        // Si le match est terminé par déconnexion
        if (data.room_status === 'finished') {
          this.gameOver = true;
          this.stopPolling();
          this.stopActivityCheck();
          
          if (data.reason === 'both_disconnected') {
            this.gameStatus = 'Match annulé - Les deux joueurs déconnectés';
            this.winner = null;
          } else if (data.winner_id) {
            this.winner = data.winner_id === data.player1_id ? 'X' : 'O';
            const iAmWinner = data.my_id === data.winner_id;
            this.gameStatus = iAmWinner ? 'Victoire par forfait - Adversaire déconnecté 🏆' : 'Défaite par déconnexion';
          }
          
          // Recharger les données finales
          await this.loadRoom();
        }
      } catch (error) {
        console.error('Erreur vérification activité:', error);
      }
    },
    async handleCellClick(index) {
      if (!this.canPlay || this.board[index]) return;

      console.log('🎯 Clic sur cellule:', { index, mySymbol: this.mySymbol, currentTurn: this.currentTurn, canPlay: this.canPlay });

      try {
        const response = await fetch(`/jackpot/room/${this.roomId}/move`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
          },
          body: JSON.stringify({ position: index })
        });

        const data = await response.json();

        console.log('📨 Réponse du serveur:', data);

        if (data.success) {
          this.lastMove = index; // Marquer comme dernier coup
          this.board = data.board; // Board est un tableau plat

          // Scroll vers la cellule jouée
          this.$nextTick(() => {
            this.scrollToCell(index);
          });

          if (data.status === 'finished') {
            this.handleGameOver(data);
          }
        } else {
          console.error('❌ Erreur:', data);
          alert(data.error || 'Mouvement invalide');
        }
      } catch (error) {
        console.error('💥 Erreur:', error);
      }
    },
    handleGameOver(data) {
      this.gameOver = true;
      this.stopPolling();

      if (data.winner_id) {
        const currentUser = JSON.parse(localStorage.getItem('user'));
        this.winner = data.winner_id === this.player1.id ? 'X' : 'O';
        this.gameStatus = this.winner === this.mySymbol ? 'Vous avez gagné ! 🏆' : 'Défaite';
      } else {
        this.gameStatus = 'Match nul ! 🤝';
        this.winner = null;
      }

      if (data.alignment_length) {
        this.findWinningLine(data.alignment_length);
      }
    },
    findWinningLine(length) {
      const lines = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8],
        [0, 3, 6], [1, 4, 7], [2, 5, 8],
        [0, 4, 8], [2, 4, 6]
      ];

      for (const line of lines) {
        const values = line.map(i => this.board[i]);
        if (values[0] && values.every(v => v === values[0])) {
          this.winningLine = line;
          break;
        }
      }
    },
    updateTurnTimer(turnStartedAt) {
      if (this.turnTimerInterval) clearInterval(this.turnTimerInterval);

      const updateTimer = () => {
        if (!turnStartedAt) return;
        const elapsed = Math.floor((Date.now() - new Date(turnStartedAt).getTime()) / 1000);
        this.turnTimeLeft = Math.max(0, 300 - elapsed);
      };

      updateTimer();
      this.turnTimerInterval = setInterval(updateTimer, 1000);
    },
    updateGameStatus() {
      if (this.gameOver) {
        this.gameStatus = '';
      } else if (this.isMyTurn) {
        this.gameStatus = "C'est votre tour !";
      } else {
        this.gameStatus = "Tour de l'adversaire...";
      }
    },
    scrollToCell(index) {
      const gridElement = document.querySelector('.game-grid');
      if (!gridElement) return;

      // Calculer les coordonnées de la case
      const row = Math.floor(index / this.gridSize);
      const col = index % this.gridSize;

      // Taille d'une case (50px + gap 6px)
      const cellSize = 50;
      const gap = 6;

      // Calculer la position de scroll pour centrer la case
      const scrollLeft = (col * (cellSize + gap)) - (gridElement.clientWidth / 2) + (cellSize / 2);
      const scrollTop = (row * (cellSize + gap)) - (gridElement.clientHeight / 2) + (cellSize / 2);

      // Scroller avec animation fluide
      gridElement.scrollTo({
        left: Math.max(0, scrollLeft),
        top: Math.max(0, scrollTop),
        behavior: 'smooth'
      });

      console.log(`📍 Auto-scroll vers case ${index} (ligne ${row}, colonne ${col})`);
    },
    handleGameOver(data) {
      this.gameOver = true;
      this.stopPolling();

      // Déterminer le gagnant basé sur winner_id
      if (data.winner_id) {
        this.winner = data.winner_id === data.player1_id ? 'X' : 'O';

        // Vérifier si je suis le gagnant (comparer mon ID avec winner_id)
        const iAmWinner = data.my_id === data.winner_id;
        this.gameStatus = iAmWinner ? 'Vous avez gagné ! 🏆' : 'Défaite';

        console.log('🏆 Fin de match:', {
          winner_id: data.winner_id,
          my_id: data.my_id,
          i_am_winner: iAmWinner,
          winner_symbol: this.winner,
          my_symbol: this.mySymbol,
          status: this.gameStatus
        });
      } else {
        this.winner = null; // Match nul
        this.gameStatus = 'Match nul ! 🤝';
      }

      if (data.winning_line) {
        this.winningLine = data.winning_line;
      }
    },
    leaveRoom() {
      if (confirm('Voulez-vous vraiment quitter ? Vous perdrez cette partie.')) {
        // Redirection vers la page d'accueil
        window.location.href = '/';
      }
    },
    returnHome() {
      // Redirection vers la page d'accueil
      window.location.href = '/';
    }
  }
};
</script>

<style scoped>
.jackpot-mode {
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
}

.jackpot-header {
  background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
  border-bottom: 3px solid #fbbf24;
}

.jackpot-badge {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 20px;
  font-weight: bold;
}

.trophy-icon {
  font-size: 1.5rem;
}

.jackpot-label {
  font-size: 0.875rem;
  letter-spacing: 1px;
}

.game-mode {
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.9);
  font-weight: 600;
  margin-top: 4px;
}

.jackpot-divider .jackpot-info {
  margin-top: 8px;
  text-align: center;
}

.points-label {
  display: block;
  font-size: 0.875rem;
  font-weight: bold;
  color: #fbbf24;
}

.points-desc {
  display: block;
  font-size: 0.75rem;
  color: #9ca3af;
}

.jackpot-result {
  background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
  border: 3px solid #f59e0b;
}

.trophy-animation {
  animation: bounce 1s infinite;
}

@keyframes bounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-10px); }
}

.trophy-big {
  font-size: 5rem;
}

.sad-icon {
  font-size: 5rem;
}

.draw-icon {
  font-size: 5rem;
}

.points-earned {
  margin: 24px 0;
  padding: 20px;
  background: rgba(251, 191, 36, 0.1);
  border-radius: 12px;
  border: 2px solid #f59e0b;
}

.points-value {
  font-size: 1.75rem;
  font-weight: bold;
  color: #fbbf24;
}

.jackpot-reminder {
  margin-top: 16px;
  padding: 16px;
  background: rgba(59, 130, 246, 0.1);
  border-radius: 8px;
  border-left: 4px solid #3b82f6;
}

.reminder-text {
  font-size: 0.875rem;
  color: #93c5fd;
  margin: 0;
}

/* Réutiliser les styles de GameRoom.vue pour le plateau et les joueurs */
.game-room {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.game-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
  color: white;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
}

.leave-btn {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  background: rgba(255, 255, 255, 0.2);
  border: none;
  border-radius: 12px;
  color: white;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.leave-btn:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: translateY(-2px);
}

.room-info {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}

.room-code-display {
  background: rgba(255, 255, 255, 0.2);
  padding: 0.5rem 1rem;
  border-radius: 8px;
  font-size: 1.25rem;
  font-weight: bold;
  letter-spacing: 2px;
}

.game-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 2rem;
  gap: 2rem;
}

.players-section {
  display: flex;
  align-items: center;
  gap: 2rem;
  width: 100%;
  max-width: 900px;
  justify-content: center;
}

.player-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 16px;
  border: 2px solid transparent;
  transition: all 0.3s ease;
}

.player-card.active {
  border-color: #fbbf24;
  box-shadow: 0 0 20px rgba(251, 191, 36, 0.3);
}

.player-avatar {
  position: relative;
  width: 80px;
  height: 80px;
}

.player-avatar img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  border: 3px solid #4b5563;
}

.turn-timer-ring {
  position: absolute;
  top: -5px;
  left: -5px;
  width: calc(100% + 10px);
  height: calc(100% + 10px);
  transform: rotate(-90deg);
}

.turn-timer-ring-bg {
  fill: none;
  stroke: rgba(255, 255, 255, 0.1);
  stroke-width: 3;
}

.turn-timer-ring-progress {
  fill: none;
  stroke: #fbbf24;
  stroke-width: 3;
  stroke-dasharray: 289;
  transition: stroke-dashoffset 0.3s ease;
}

.turn-timer-ring-progress.warning {
  stroke: #ef4444;
}

.turn-timer-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.5);
  border-radius: 50%;
}

.turn-timer-text {
  font-size: 1.25rem;
  font-weight: bold;
  color: #fbbf24;
}

.turn-timer-text.warning {
  color: #ef4444;
  animation: pulse 1s infinite;
}

.turn-indicator {
  position: absolute;
  top: -5px;
  right: -5px;
  width: 20px;
  height: 20px;
  background: #10b981;
  border-radius: 50%;
  border: 2px solid white;
}

.pulse-dot {
  display: block;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: #10b981;
  animation: pulse 1.5s ease-in-out infinite;
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
    transform: scale(1);
  }
  50% {
    opacity: 0.7;
    transform: scale(1.1);
  }
}

.player-info {
  text-align: center;
}

.player-name {
  font-size: 1.125rem;
  font-weight: 600;
  color: white;
}

.player-symbol {
  font-size: 2rem;
  font-weight: bold;
  color: #fbbf24;
}

.vs-divider {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}

.vs-text {
  font-size: 2rem;
  font-weight: bold;
  color: #fbbf24;
}

.game-grid-container {
  width: 100%;
  max-width: 1400px;
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.game-status {
  text-align: center;
  margin-bottom: 1rem;
}

.status-text {
  font-size: 1.25rem;
  font-weight: 600;
  color: #fbbf24;
}

.game-grid {
  display: grid;
  gap: 8px;
  background: rgba(0, 0, 0, 0.3);
  padding: 20px;
  border-radius: 15px;
  backdrop-filter: blur(10px);
}

/* Grille 25x25 scrollable */
.game-grid.grid-25x25 {
  grid-template-columns: repeat(25, 50px);
  max-width: 100%;
  overflow-x: auto;
  overflow-y: auto;
  max-height: 600px;
  padding: 10px;
  gap: 6px;
  scrollbar-width: thin;
  scrollbar-color: rgba(251, 191, 36, 0.5) rgba(255, 255, 255, 0.1);
}

.game-grid.grid-25x25::-webkit-scrollbar {
  width: 10px;
  height: 10px;
}

.game-grid.grid-25x25::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 5px;
}

.game-grid.grid-25x25::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
  border-radius: 5px;
}

.game-grid.grid-25x25::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);
}

.game-grid.grid-25x25 .grid-cell {
  font-size: 1.1rem;
  min-width: 50px;
  min-height: 50px;
  aspect-ratio: 1;
}

.grid-cell {
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;
}

.grid-cell:not(.filled):hover {
  background: rgba(251, 191, 36, 0.3);
  border-color: #fbbf24;
  transform: scale(1.05);
  box-shadow: 0 0 15px rgba(251, 191, 36, 0.4);
}

.grid-cell.filled {
  cursor: not-allowed;
  background: rgba(255, 255, 255, 0.15);
}

.grid-cell.last-move {
  animation: last-move-pulse 1.5s ease-in-out infinite;
  border-color: #fbbf24;
  box-shadow: 0 0 20px rgba(251, 191, 36, 0.6);
}

.last-move-indicator {
  position: absolute;
  top: 2px;
  right: 2px;
  width: 10px;
  height: 10px;
  pointer-events: none;
}

.move-pulse {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: #fbbf24;
  border-radius: 50%;
  animation: pulse-indicator 1.5s ease-in-out infinite;
}

@keyframes last-move-pulse {
  0%, 100% {
    box-shadow: 0 0 15px rgba(251, 191, 36, 0.4);
  }
  50% {
    box-shadow: 0 0 30px rgba(251, 191, 36, 0.8);
  }
}

@keyframes pulse-indicator {
  0% {
    transform: scale(0.8);
    opacity: 1;
  }
  50% {
    transform: scale(1.2);
    opacity: 0.7;
  }
  100% {
    transform: scale(0.8);
    opacity: 1;
  }
}

.grid-cell.winning-cell {
  background: rgba(16, 185, 129, 0.3);
  border-color: #10b981;
  animation: winning-glow 1s ease-in-out infinite;
}

@keyframes winning-glow {
  0%, 100% {
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
  }
  50% {
    box-shadow: 0 0 20px rgba(16, 185, 129, 0.8);
  }
}

.cell-symbol {
  color: white;
  text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
}

.cell-symbol.X {
  color: #3b82f6;
}

.cell-symbol.O {
  color: #ef4444;
}

.game-grid.disabled {
  opacity: 0.6;
}

.game-grid.disabled .grid-cell {
  pointer-events: none; /* Bloquer seulement les cellules, pas le scroll */
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: #1f2937;
  border-radius: 24px;
  padding: 2rem;
  max-width: 500px;
  width: 90%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
}

.result-header {
  text-align: center;
  margin-bottom: 1.5rem;
}

.result-body {
  text-align: center;
}

.result-title {
  font-size: 2.5rem;
  font-weight: bold;
  margin-bottom: 1rem;
}

.result-title.winner {
  color: #10b981;
}

.result-title.loser {
  color: #ef4444;
}

.result-title.draw {
  color: #fbbf24;
}

.modal-actions {
  margin-top: 2rem;
  display: flex;
  gap: 1rem;
  justify-content: center;
}

.btn-primary {
  padding: 1rem 2rem;
  background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
  border: none;
  border-radius: 12px;
  color: white;
  font-size: 1.125rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3);
}

.turn-indicator-top {
  padding: 0.5rem 1rem;
  border-radius: 20px;
  font-weight: 600;
}

.my-turn-badge {
  color: #10b981;
  animation: pulse 2s infinite;
}

.waiting-badge {
  color: #9ca3af;
}

/* Disconnection Banner */
.disconnection-banner {
  position: fixed;
  top: 80px;
  left: 50%;
  transform: translateX(-50%);
  background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
  border-radius: 12px;
  padding: 1rem 2rem;
  box-shadow: 0 10px 30px rgba(251, 191, 36, 0.4);
  z-index: 1000;
  min-width: 400px;
  animation: slideDown 0.3s ease;
}

.banner-content {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.warning-icon {
  font-size: 2rem;
  animation: pulse 1.5s infinite;
}

.banner-text {
  flex: 1;
}

.banner-title {
  font-weight: 700;
  font-size: 1.1rem;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.banner-subtitle {
  font-size: 0.9rem;
  color: #374151;
}

.banner-subtitle strong {
  font-weight: 700;
  font-size: 1.1rem;
  color: #dc2626;
}

.grace-period-progress {
  height: 4px;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 2px;
  overflow: hidden;
}

.progress-bar {
  height: 100%;
  background: linear-gradient(90deg, #10b981 0%, #059669 100%);
  transition: width 1s linear;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translate(-50%, -20px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, 0);
  }
}
</style>
