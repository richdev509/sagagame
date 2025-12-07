<template>
  <div class="game-container">

    <!-- Header global avec solde -->
    <div v-if="currentView !== 'menu'" class="global-header">
      <div class="header-left">
        <button @click="backToMenu" class="btn-back-mini">
          <span class="icon">←</span>
        </button>
        <h3 class="game-logo">TIC-TAC-TOE</h3>
      </div>
      <div class="coins-display">
        <span class="coin-icon">🪙</span>
        <span class="coin-amount">{{ userCoins.toLocaleString() }}</span>
      </div>
    </div>

    <!-- Menu principal -->
    <div v-if="currentView === 'menu'" class="menu-screen">
      <div class="game-title">
        <h1>🎮 TIC-TAC-TOE</h1>
        <p class="subtitle">Jeu multijoueur en temps réel</p>
      </div>

      <div class="menu-buttons">
        <button @click="showCreateGame" class="btn btn-primary">
          <span class="icon">🎯</span>
          Créer une partie
        </button>
        <button @click="showJoinGame" class="btn btn-secondary">
          <span class="icon">🚪</span>
          Rejoindre une partie
        </button>
        <button @click="showRules" class="btn btn-info">
          <span class="icon">📖</span>
          Règles du jeu
        </button>
      </div>
    </div>

    <!-- Créer une partie -->
    <div v-if="currentView === 'create'" class="create-screen">
      <button @click="backToMenu" class="btn-back">← Retour</button>
      <div class="card">
        <h2>Créer une nouvelle partie</h2>
        <div class="player-info">
          <input
            v-model="playerName"
            type="text"
            placeholder="Votre pseudo"
            class="input-field"
            maxlength="20"
          />
        </div>
        <button @click="createGame" class="btn btn-primary" :disabled="!playerName.trim()">
          Créer la partie
        </button>
      </div>
    </div>

    <!-- Rejoindre une partie -->
    <div v-if="currentView === 'join'" class="join-screen">
      <button @click="backToMenu" class="btn-back">← Retour</button>
      <div class="card">
        <h2>Rejoindre une partie</h2>
        <div class="player-info">
          <input
            v-model="playerName"
            type="text"
            placeholder="Votre pseudo"
            class="input-field"
            maxlength="20"
          />
          <input
            v-model="roomId"
            type="text"
            placeholder="Code de la partie"
            class="input-field"
            maxlength="10"
          />
        </div>
        <button @click="joinGame" class="btn btn-primary" :disabled="!playerName.trim() || !roomId.trim()">
          Rejoindre
        </button>
      </div>
    </div>

    <!-- Salle d'attente -->
    <div v-if="currentView === 'waiting'" class="waiting-screen">
      <div class="card">
        <h2>En attente d'un adversaire...</h2>
        <div class="room-code">
          <p>Code de la partie :</p>
          <div class="code-display">{{ gameRoom }}</div>
          <button @click="copyRoomCode" class="btn btn-small">
            📋 Copier le code
          </button>
        </div>
        <div class="loading">
          <div class="spinner"></div>
          <p>Partagez ce code avec un ami !</p>
        </div>
        <button @click="cancelGame" class="btn btn-secondary">
          Annuler
        </button>
      </div>
    </div>

    <!-- Plateau de jeu -->
    <div v-if="currentView === 'game'" class="game-screen">
      <div class="game-header">
        <div class="player-indicator" :class="{ active: currentPlayer === 'X' }">
          <span class="symbol">❌</span>
          <span class="name">{{ player1Name }}</span>
        </div>
        <div class="game-status">
          <p v-if="!winner && !isDraw">{{ turnMessage }}</p>
          <p v-if="winner" class="winner-message">🎉 {{ winnerMessage }}</p>
          <p v-if="isDraw" class="draw-message">⚖️ Match nul !</p>
        </div>
        <div class="player-indicator" :class="{ active: currentPlayer === 'O' }">
          <span class="symbol">⭕</span>
          <span class="name">{{ player2Name }}</span>
        </div>
      </div>

      <div class="board">
        <div
          v-for="(cell, index) in board"
          :key="index"
          @click="makeMove(index)"
          class="cell"
          :class="{
            'cell-x': cell === 'X',
            'cell-o': cell === 'O',
            'disabled': cell !== null || winner || isDraw
          }"
        >
          <span v-if="cell === 'X'" class="symbol-x">❌</span>
          <span v-if="cell === 'O'" class="symbol-o">⭕</span>
        </div>
      </div>

      <div class="game-actions">
        <button @click="resetGame" class="btn btn-primary">
          🔄 Nouvelle partie
        </button>
        <button @click="leaveGame" class="btn btn-secondary">
          🚪 Quitter
        </button>
      </div>
    </div>

    <!-- Règles du jeu -->
    <div v-if="currentView === 'rules'" class="rules-screen">
      <button @click="backToMenu" class="btn-back">← Retour</button>
      <div class="card">
        <h2>📖 Règles du jeu</h2>
        <div class="rules-content">
          <div class="rule-item">
            <h3>🎯 Objectif</h3>
            <p>Aligner 3 symboles identiques (❌ ou ⭕) horizontalement, verticalement ou en diagonale.</p>
          </div>
          <div class="rule-item">
            <h3>🎮 Comment jouer</h3>
            <p>1. Créez une partie ou rejoignez-en une avec un code</p>
            <p>2. Attendez qu'un adversaire vous rejoigne</p>
            <p>3. Jouez chacun votre tour en cliquant sur une case vide</p>
            <p>4. Le premier à aligner 3 symboles gagne !</p>
          </div>
          <div class="rule-item">
            <h3>⚡ Temps réel</h3>
            <p>Les parties sont synchronisées en temps réel grâce à Socket.IO. Chaque mouvement est instantanément visible par les deux joueurs.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'TicTacToe',
  data() {
    return {
      currentView: 'menu', // menu, create, join, waiting, game, rules
      playerName: '',
      roomId: '',
      gameRoom: '',
      playerId: '',
      board: Array(9).fill(null),
      currentPlayer: 'X',
      player1Name: 'Joueur 1',
      player2Name: 'Joueur 2',
      mySymbol: '',
      winner: null,
      isDraw: false
    };
  },
  computed: {
    turnMessage() {
      if (this.mySymbol === this.currentPlayer) {
        return "C'est votre tour !";
      }
      return "Au tour de l'adversaire...";
    },
    winnerMessage() {
      if (this.winner === this.mySymbol) {
        return "🎉 Vous avez gagné !";
      }
      return "😔 Vous avez perdu...";
    }
  },
  methods: {
    showCreateGame() {
      this.currentView = 'create';
    },
    showJoinGame() {
      this.currentView = 'join';
    },
    showRules() {
      this.currentView = 'rules';
    },
    backToMenu() {
      this.currentView = 'menu';
      this.resetData();
    },
    createGame() {
      if (!this.playerName.trim()) return;

      // Générer un code de partie aléatoire
      this.gameRoom = Math.random().toString(36).substring(2, 8).toUpperCase();
      this.playerId = 'player_' + Date.now();
      this.player1Name = this.playerName;
      this.mySymbol = 'X';

      // TODO: Envoyer au serveur Socket.IO
      console.log('Création de la partie:', this.gameRoom);

      this.currentView = 'waiting';
    },
    joinGame() {
      if (!this.playerName.trim() || !this.roomId.trim()) return;

      this.gameRoom = this.roomId.toUpperCase();
      this.playerId = 'player_' + Date.now();
      this.player2Name = this.playerName;
      this.mySymbol = 'O';

      // TODO: Envoyer au serveur Socket.IO
      console.log('Rejoindre la partie:', this.gameRoom);

      this.currentView = 'game';
    },
    cancelGame() {
      // TODO: Annuler sur le serveur
      this.backToMenu();
    },
    leaveGame() {
      // TODO: Quitter sur le serveur
      this.backToMenu();
    },
    makeMove(index) {
      if (this.board[index] !== null || this.winner || this.isDraw) return;
      if (this.currentPlayer !== this.mySymbol) return;

      // Jouer le coup localement
      this.board[index] = this.currentPlayer;

      // TODO: Envoyer le coup au serveur Socket.IO
      console.log('Coup joué:', index);

      // Vérifier la victoire
      this.checkWinner();

      // Changer de joueur
      if (!this.winner && !this.isDraw) {
        this.currentPlayer = this.currentPlayer === 'X' ? 'O' : 'X';
      }
    },
    checkWinner() {
      const winPatterns = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8], // Lignes
        [0, 3, 6], [1, 4, 7], [2, 5, 8], // Colonnes
        [0, 4, 8], [2, 4, 6] // Diagonales
      ];

      for (const pattern of winPatterns) {
        const [a, b, c] = pattern;
        if (this.board[a] && this.board[a] === this.board[b] && this.board[a] === this.board[c]) {
          this.winner = this.board[a];
          return;
        }
      }

      // Vérifier le match nul
      if (this.board.every(cell => cell !== null)) {
        this.isDraw = true;
      }
    },
    resetGame() {
      this.board = Array(9).fill(null);
      this.currentPlayer = 'X';
      this.winner = null;
      this.isDraw = false;

      // TODO: Envoyer reset au serveur
    },
    copyRoomCode() {
      navigator.clipboard.writeText(this.gameRoom);
      alert('Code copié dans le presse-papier !');
    },
    resetData() {
      this.playerName = '';
      this.roomId = '';
      this.gameRoom = '';
      this.playerId = '';
      this.board = Array(9).fill(null);
      this.currentPlayer = 'X';
      this.winner = null;
      this.isDraw = false;
    }
  }
};
</script>

<style scoped>
* {
  box-sizing: border-box;
}

.game-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Menu principal */
.menu-screen {
  text-align: center;
  animation: fadeIn 0.5s ease-in;
}

.game-title h1 {
  font-size: clamp(2.5rem, 8vw, 4rem);
  color: white;
  margin: 0;
  text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.3);
  animation: bounceIn 1s ease-out;
}

.subtitle {
  color: rgba(255, 255, 255, 0.9);
  font-size: clamp(1rem, 3vw, 1.2rem);
  margin-top: 10px;
}

.menu-buttons {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-top: 50px;
  max-width: 400px;
}

/* Boutons */
.btn {
  padding: 18px 40px;
  font-size: clamp(1rem, 2.5vw, 1.2rem);
  border: none;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: bold;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
}

.btn:active {
  transform: translateY(0);
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
}

.btn-secondary {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
}

.btn-info {
  background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
  color: white;
}

.btn-small {
  padding: 10px 20px;
  font-size: 0.9rem;
}

.btn-back {
  background: rgba(255, 255, 255, 0.2);
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  margin-bottom: 20px;
  font-size: 1rem;
  backdrop-filter: blur(10px);
  transition: all 0.3s ease;
}

.btn-back:hover {
  background: rgba(255, 255, 255, 0.3);
}

.icon {
  font-size: 1.5rem;
}

/* Cartes */
.card {
  background: white;
  border-radius: 20px;
  padding: 40px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
  max-width: 500px;
  width: 100%;
  animation: slideUp 0.5s ease-out;
}

.card h2 {
  color: #667eea;
  margin-top: 0;
  font-size: clamp(1.5rem, 4vw, 2rem);
}

/* Formulaires */
.player-info {
  display: flex;
  flex-direction: column;
  gap: 15px;
  margin: 30px 0;
}

.input-field {
  padding: 15px;
  font-size: 1rem;
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  transition: all 0.3s ease;
}

.input-field:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Salle d'attente */
.waiting-screen {
  animation: fadeIn 0.5s ease-in;
}

.room-code {
  text-align: center;
  margin: 30px 0;
}

.room-code p {
  color: #666;
  margin-bottom: 10px;
}

.code-display {
  font-size: 2rem;
  font-weight: bold;
  color: #667eea;
  background: #f0f0f0;
  padding: 20px;
  border-radius: 10px;
  letter-spacing: 5px;
  margin: 15px 0;
}

.loading {
  text-align: center;
  margin: 30px 0;
}

.spinner {
  width: 50px;
  height: 50px;
  border: 5px solid #f3f3f3;
  border-top: 5px solid #667eea;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 20px;
}

/* Plateau de jeu */
.game-screen {
  max-width: 600px;
  width: 100%;
  animation: fadeIn 0.5s ease-in;
}

.game-header {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: 15px;
  margin-bottom: 30px;
  align-items: center;
}

.player-indicator {
  background: rgba(255, 255, 255, 0.2);
  padding: 15px;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  backdrop-filter: blur(10px);
  transition: all 0.3s ease;
}

.player-indicator.active {
  background: rgba(255, 255, 255, 0.4);
  box-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
  transform: scale(1.05);
}

.player-indicator .symbol {
  font-size: 2rem;
}

.player-indicator .name {
  color: white;
  font-weight: bold;
  font-size: 0.9rem;
  text-align: center;
}

.game-status {
  text-align: center;
  color: white;
  font-size: clamp(1rem, 3vw, 1.2rem);
  font-weight: bold;
}

.winner-message {
  color: #ffd700;
  animation: pulse 1s infinite;
}

.draw-message {
  color: #ffeb3b;
}

/* Grille de jeu */
.board {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 15px;
  margin: 30px 0;
  background: rgba(255, 255, 255, 0.1);
  padding: 15px;
  border-radius: 15px;
  backdrop-filter: blur(10px);
}

.cell {
  aspect-ratio: 1;
  background: white;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: clamp(2rem, 8vw, 4rem);
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.cell:hover:not(.disabled) {
  transform: scale(0.95);
  background: #f0f0f0;
}

.cell.disabled {
  cursor: not-allowed;
}

.cell-x {
  background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
}

.cell-o {
  background: linear-gradient(135deg, #a29bfe 0%, #6c5ce7 100%);
}

.symbol-x, .symbol-o {
  animation: popIn 0.3s ease-out;
}

/* Actions du jeu */
.game-actions {
  display: flex;
  gap: 15px;
  flex-wrap: wrap;
}

.game-actions .btn {
  flex: 1;
  min-width: 150px;
}

/* Règles */
.rules-screen {
  animation: fadeIn 0.5s ease-in;
}

.rules-content {
  text-align: left;
}

.rule-item {
  margin-bottom: 25px;
}

.rule-item h3 {
  color: #667eea;
  font-size: 1.2rem;
  margin-bottom: 10px;
}

.rule-item p {
  color: #666;
  line-height: 1.6;
  margin: 5px 0;
}

/* Animations */
@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes bounceIn {
  0% {
    opacity: 0;
    transform: scale(0.3);
  }
  50% {
    transform: scale(1.05);
  }
  70% {
    transform: scale(0.9);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

@keyframes popIn {
  0% {
    transform: scale(0);
  }
  50% {
    transform: scale(1.2);
  }
  100% {
    transform: scale(1);
  }
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

/* Responsive */
@media (max-width: 768px) {
  .game-container {
    padding: 10px;
  }

  .card {
    padding: 25px;
  }

  .game-header {
    grid-template-columns: 1fr;
    gap: 10px;
  }

  .player-indicator {
    flex-direction: row;
    justify-content: center;
  }

  .board {
    gap: 10px;
    padding: 10px;
  }

  .game-actions {
    flex-direction: column;
  }

  .game-actions .btn {
    width: 100%;
  }
}

@media (max-width: 480px) {
  .menu-buttons {
    max-width: 100%;
  }

  .btn {
    padding: 15px 30px;
  }

  .code-display {
    font-size: 1.5rem;
    letter-spacing: 3px;
  }
}
</style>
