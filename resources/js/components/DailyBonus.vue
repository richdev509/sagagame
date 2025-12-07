<template>
  <div class="daily-bonus-card" :class="{ 'claimed': isClaimed }">
    <div class="bonus-header">
      <div class="bonus-badge">🎁 BONUS QUOTIDIEN</div>
      <div v-if="!isClaimed" class="timer">⏰ {{ timeRemaining }}</div>
    </div>

    <div class="bonus-content">
      <div class="bonus-amount">
        <span class="coin-icon">🪙</span>
        <span class="amount">+{{ amount }}</span>
      </div>

      <button
        v-if="!isClaimed"
        @click="claimBonus"
        class="claim-button"
      >
        Récupérer
      </button>

      <div v-else class="claimed-message">
        ✅ Récupéré ! Revenez demain
      </div>
    </div>

    <div v-if="!isClaimed" class="bonus-footer">
      Disponible chaque jour !
    </div>
  </div>
</template>

<script>
export default {
  name: 'DailyBonus',
  props: {
    amount: {
      type: Number,
      default: 50
    },
    isClaimed: {
      type: Boolean,
      default: false
    }
  },
  data() {
    return {
      timeRemaining: '23:45:12'
    };
  },
  methods: {
    claimBonus() {
      this.$emit('claim');
    }
  }
};
</script>

<style scoped>
.daily-bonus-card {
  background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
  border-radius: 20px;
  padding: 25px;
  box-shadow: 0 8px 30px rgba(255, 215, 0, 0.4);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.daily-bonus-card::before {
  content: '';
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
  animation: shine 3s infinite;
}

.daily-bonus-card.claimed {
  background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.bonus-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.bonus-badge {
  background: rgba(0, 0, 0, 0.2);
  color: white;
  padding: 8px 15px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: bold;
}

.timer {
  color: rgba(255, 255, 255, 0.9);
  font-size: 0.9rem;
  font-weight: bold;
}

.bonus-content {
  text-align: center;
  margin-bottom: 15px;
}

.bonus-amount {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 20px;
}

.coin-icon {
  font-size: 3rem;
  animation: bounce 2s infinite;
}

.amount {
  font-size: 3rem;
  font-weight: bold;
  color: white;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.claim-button {
  background: white;
  color: #FFA500;
  border: none;
  padding: 15px 40px;
  border-radius: 25px;
  font-size: 1.1rem;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.claim-button:hover {
  transform: scale(1.05);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
}

.claim-button:active {
  transform: scale(0.98);
}

.claimed-message {
  color: white;
  font-size: 1.1rem;
  font-weight: bold;
  padding: 15px;
}

.bonus-footer {
  text-align: center;
  color: rgba(255, 255, 255, 0.9);
  font-size: 0.85rem;
}

@keyframes shine {
  0% {
    transform: translateX(-100%) translateY(-100%) rotate(45deg);
  }
  100% {
    transform: translateX(100%) translateY(100%) rotate(45deg);
  }
}

@keyframes bounce {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

@media (max-width: 768px) {
  .daily-bonus-card {
    padding: 20px;
  }

  .coin-icon {
    font-size: 2.5rem;
  }

  .amount {
    font-size: 2.5rem;
  }

  .claim-button {
    padding: 12px 30px;
    font-size: 1rem;
  }
}
</style>
