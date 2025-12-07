<template>
  <div class="player-card" :class="{ 'active': isActive, 'winner': isWinner }">
    <div class="player-avatar">
      <div class="avatar-circle" :style="{ backgroundColor: avatarColor }">
        {{ avatar }}
      </div>
      <div v-if="isActive" class="active-indicator"></div>
    </div>

    <div class="player-info">
      <h3 class="player-name">{{ name }}</h3>
      <div class="player-symbol">
        <span class="symbol">{{ symbol }}</span>
      </div>
    </div>

    <div v-if="isActive" class="turn-badge">
      ⚡ Votre tour
    </div>

    <div v-if="isWinner" class="winner-badge">
      🏆 Gagnant !
    </div>
  </div>
</template>

<script>
export default {
  name: 'PlayerCard',
  props: {
    name: {
      type: String,
      default: 'Joueur'
    },
    symbol: {
      type: String,
      required: true
    },
    avatar: {
      type: String,
      default: '👤'
    },
    avatarColor: {
      type: String,
      default: '#667eea'
    },
    isActive: {
      type: Boolean,
      default: false
    },
    isWinner: {
      type: Boolean,
      default: false
    }
  }
};
</script>

<style scoped>
.player-card {
  background: rgba(255, 255, 255, 0.9);
  backdrop-filter: blur(10px);
  border-radius: 15px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 15px;
  position: relative;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.player-card.active {
  background: rgba(102, 126, 234, 0.1);
  border: 2px solid #667eea;
  box-shadow: 0 0 25px rgba(102, 126, 234, 0.3);
  transform: scale(1.02);
}

.player-card.winner {
  background: linear-gradient(135deg, rgba(255, 215, 0, 0.2) 0%, rgba(255, 165, 0, 0.2) 100%);
  border: 2px solid #FFD700;
  box-shadow: 0 0 30px rgba(255, 215, 0, 0.5);
  animation: winnerPulse 1s infinite;
}

.player-avatar {
  position: relative;
}

.avatar-circle {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
  transition: all 0.3s ease;
}

.player-card.active .avatar-circle {
  box-shadow: 0 0 20px rgba(102, 126, 234, 0.5);
  animation: bounce 1s infinite;
}

.active-indicator {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 18px;
  height: 18px;
  background: #4ade80;
  border: 3px solid white;
  border-radius: 50%;
  animation: pulse 1.5s infinite;
}

.player-info {
  flex: 1;
}

.player-name {
  margin: 0 0 5px 0;
  font-size: 1.2rem;
  font-weight: bold;
  color: #1a1a1a;
}

.player-symbol {
  display: flex;
  align-items: center;
  gap: 5px;
}

.symbol {
  font-size: 1.5rem;
}

.turn-badge {
  background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
  color: white;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: bold;
  animation: slideIn 0.3s ease-out;
}

.winner-badge {
  background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
  color: #1a1a1a;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: bold;
  animation: scaleIn 0.5s ease-out;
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

@keyframes bounce {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-5px);
  }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(-10px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes scaleIn {
  from {
    opacity: 0;
    transform: scale(0.5);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes winnerPulse {
  0%, 100% {
    transform: scale(1.02);
  }
  50% {
    transform: scale(1.05);
  }
}

@media (max-width: 768px) {
  .player-card {
    padding: 15px;
    gap: 10px;
  }

  .avatar-circle {
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
  }

  .player-name {
    font-size: 1rem;
  }

  .symbol {
    font-size: 1.2rem;
  }

  .turn-badge,
  .winner-badge {
    font-size: 0.75rem;
    padding: 5px 10px;
  }
}
</style>
