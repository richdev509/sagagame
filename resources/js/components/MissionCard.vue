<template>
  <div class="mission-card" :class="{ 'completed': isCompleted }">
    <div class="mission-icon">{{ icon }}</div>

    <div class="mission-content">
      <h4 class="mission-title">{{ title }}</h4>
      <div class="mission-progress">
        <div class="progress-bar">
          <div class="progress-fill" :style="{ width: progressPercent + '%' }"></div>
        </div>
        <span class="progress-text">{{ current }}/{{ target }}</span>
      </div>
    </div>

    <div class="mission-reward">
      <span class="coin-icon">🪙</span>
      <span class="reward-amount">{{ reward }}</span>
    </div>

    <div v-if="isCompleted" class="completed-badge">✓</div>
  </div>
</template>

<script>
export default {
  name: 'MissionCard',
  props: {
    icon: {
      type: String,
      default: '🎯'
    },
    title: {
      type: String,
      required: true
    },
    current: {
      type: Number,
      default: 0
    },
    target: {
      type: Number,
      required: true
    },
    reward: {
      type: Number,
      required: true
    },
    isCompleted: {
      type: Boolean,
      default: false
    }
  },
  computed: {
    progressPercent() {
      return Math.min((this.current / this.target) * 100, 100);
    }
  }
};
</script>

<style scoped>
.mission-card {
  background: white;
  border-radius: 15px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 15px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.mission-card:hover {
  transform: translateX(5px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

.mission-card.completed {
  background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
  border: 2px solid #28a745;
}

.mission-icon {
  font-size: 2.5rem;
  flex-shrink: 0;
}

.mission-content {
  flex: 1;
}

.mission-title {
  margin: 0 0 10px 0;
  font-size: 1rem;
  font-weight: bold;
  color: #1a1a1a;
}

.mission-progress {
  display: flex;
  align-items: center;
  gap: 10px;
}

.progress-bar {
  flex: 1;
  height: 8px;
  background: #e0e0e0;
  border-radius: 10px;
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
  border-radius: 10px;
  transition: width 0.5s ease;
}

.mission-card.completed .progress-fill {
  background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
}

.progress-text {
  font-size: 0.85rem;
  font-weight: bold;
  color: #666;
  white-space: nowrap;
}

.mission-reward {
  display: flex;
  align-items: center;
  gap: 5px;
  background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
  padding: 8px 15px;
  border-radius: 20px;
  flex-shrink: 0;
}

.coin-icon {
  font-size: 1.2rem;
}

.reward-amount {
  font-weight: bold;
  color: #1a1a1a;
  font-size: 0.95rem;
}

.completed-badge {
  position: absolute;
  top: 10px;
  right: 10px;
  width: 30px;
  height: 30px;
  background: #28a745;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  font-weight: bold;
  animation: checkmark 0.5s ease-out;
}

@keyframes checkmark {
  0% {
    transform: scale(0) rotate(0deg);
  }
  50% {
    transform: scale(1.2) rotate(180deg);
  }
  100% {
    transform: scale(1) rotate(360deg);
  }
}

@media (max-width: 768px) {
  .mission-card {
    padding: 15px;
    gap: 10px;
  }

  .mission-icon {
    font-size: 2rem;
  }

  .mission-title {
    font-size: 0.9rem;
  }

  .mission-reward {
    padding: 6px 12px;
  }

  .reward-amount {
    font-size: 0.85rem;
  }
}
</style>
