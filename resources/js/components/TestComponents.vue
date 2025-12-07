<template>
  <div class="test-container">
    <GameHeader :coins="userCoins" @back="handleBack" />

    <div class="test-content">
      <h2 class="test-title">Test des Composants</h2>

      <div class="players-section">
        <PlayerCard
          name="Joueur 1"
          symbol="❌"
          avatar="😎"
          avatarColor="#ff6b6b"
          :isActive="currentPlayer === 1"
          :isWinner="winner === 1"
        />

        <PlayerCard
          name="Joueur 2"
          symbol="⭕"
          avatar="🤖"
          avatarColor="#4ecdc4"
          :isActive="currentPlayer === 2"
          :isWinner="winner === 2"
        />
      </div>

      <div class="test-controls">
        <button @click="togglePlayer" class="btn-test">
          Changer de joueur
        </button>
        <button @click="setWinner" class="btn-test">
          Définir gagnant
        </button>
        <button @click="addCoins" class="btn-test">
          Ajouter 100 coins
        </button>
        <button @click="reset" class="btn-test secondary">
          Réinitialiser
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import GameHeader from './GameHeader.vue';
import PlayerCard from './PlayerCard.vue';

export default {
  name: 'TestComponents',
  components: {
    GameHeader,
    PlayerCard
  },
  data() {
    return {
      userCoins: 1000,
      currentPlayer: 1,
      winner: null
    };
  },
  methods: {
    handleBack() {
      alert('Retour au menu');
    },
    togglePlayer() {
      this.currentPlayer = this.currentPlayer === 1 ? 2 : 1;
    },
    setWinner() {
      this.winner = this.currentPlayer;
    },
    addCoins() {
      this.userCoins += 100;
    },
    reset() {
      this.currentPlayer = 1;
      this.winner = null;
      this.userCoins = 1000;
    }
  }
};
</script>

<style scoped>
.test-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
}

.test-content {
  max-width: 800px;
  margin: 0 auto;
}

.test-title {
  color: white;
  text-align: center;
  font-size: 2rem;
  margin: 30px 0;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.players-section {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-bottom: 30px;
}

.test-controls {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 15px;
}

.btn-test {
  padding: 15px 25px;
  font-size: 1rem;
  border: none;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: bold;
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.btn-test:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
}

.btn-test:active {
  transform: translateY(0);
}

.btn-test.secondary {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

@media (max-width: 768px) {
  .test-controls {
    grid-template-columns: 1fr;
  }

  .test-title {
    font-size: 1.5rem;
  }
}
</style>
