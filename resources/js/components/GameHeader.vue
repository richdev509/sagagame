<template>
  <div class="game-header-component">
    <div class="header-left">
      <button @click="$emit('back')" class="btn-icon">
        <span>←</span>
      </button>
      <h3 class="logo">TIC-TAC-TOE</h3>
    </div>

    <div class="header-right">
      <div class="coins-display">
        <span class="coin-icon">🪙</span>
        <span class="coin-amount">{{ coins.toLocaleString() }}</span>
        <button @click="$emit('buy-coins')" class="btn-add-coins" title="Acheter des coins">
          <span>+</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'GameHeader',
  props: {
    coins: {
      type: Number,
      default: 1000
    }
  }
};
</script>

<style scoped>
.game-header-component {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  padding: 15px 20px;
  border-radius: 15px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
  margin-bottom: 20px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 15px;
}

.btn-icon {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 10px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  transition: all 0.3s ease;
  box-shadow: 0 2px 10px rgba(102, 126, 234, 0.3);
}

.btn-icon:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-icon:active {
  transform: translateY(0);
}

.logo {
  font-size: 1.2rem;
  font-weight: bold;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  margin: 0;
}

.coins-display {
  background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
  padding: 10px 20px;
  border-radius: 25px;
  display: flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
  animation: pulse 2s infinite;
}

.coin-icon {
  font-size: 1.5rem;
  animation: rotate 3s linear infinite;
}

.coin-amount {
  font-size: 1.1rem;
  font-weight: bold;
  color: #1a1a1a;
}

.btn-add-coins {
  background: rgba(255, 255, 255, 0.9);
  border: 2px solid rgba(26, 26, 26, 0.2);
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 1.2rem;
  font-weight: bold;
  color: #1a1a1a;
  padding: 0;
  margin-left: 5px;
}

.btn-add-coins:hover {
  background: white;
  transform: scale(1.1);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
}

.btn-add-coins:active {
  transform: scale(0.95);
}

@keyframes pulse {
  0%, 100% {
    box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
  }
  50% {
    box-shadow: 0 4px 20px rgba(255, 215, 0, 0.5);
  }
}

@keyframes rotate {
  0%, 100% {
    transform: rotateY(0deg);
  }
  50% {
    transform: rotateY(180deg);
  }
}

@media (max-width: 768px) {
  .game-header-component {
    padding: 12px 15px;
  }

  .logo {
    font-size: 1rem;
  }

  .coins-display {
    padding: 8px 15px;
  }

  .coin-amount {
    font-size: 1rem;
  }
}
</style>
