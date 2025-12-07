<template>
  <div class="leaderboard-card">
    <div class="leaderboard-header">
      <h3 class="leaderboard-title">🏆 Top Joueurs</h3>
    </div>

    <div class="leaderboard-list">
      <div
        v-for="(player, index) in topPlayers"
        :key="player.id"
        class="player-item"
        :class="{
          'is-me': player.isMe,
          'rank-1': index === 0,
          'rank-2': index === 1,
          'rank-3': index === 2
        }"
      >
        <div class="rank">
          <span v-if="index < 3" class="medal">{{ getMedal(index) }}</span>
          <span v-else class="rank-number">#{{ index + 1 }}</span>
        </div>

        <div class="player-avatar" :style="{ backgroundColor: player.color }">
          {{ player.avatar }}
        </div>

        <div class="player-info">
          <div class="player-name">{{ player.name }}</div>
          <div class="player-stats">
            {{ player.wins }} victoires
          </div>
        </div>

        <div class="player-coins">
          <span class="coin-icon">🪙</span>
          <span class="coins-amount">{{ player.coins.toLocaleString() }}</span>
        </div>
      </div>
    </div>

    <button class="view-full-button" @click="$emit('view-full')">
      Voir le classement complet
    </button>
  </div>
</template>

<script>
export default {
  name: 'Leaderboard',
  props: {
    topPlayers: {
      type: Array,
      default: () => [
        { id: 1, name: 'ProGamer', avatar: '👑', color: '#ff6b6b', wins: 150, coins: 15000, isMe: false },
        { id: 2, name: 'Champion', avatar: '⚡', color: '#4ecdc4', wins: 120, coins: 12000, isMe: false },
        { id: 3, name: 'Master', avatar: '🔥', color: '#45b7d1', wins: 100, coins: 10000, isMe: false },
        { id: 4, name: 'Vous', avatar: '😎', color: '#f39c12', wins: 45, coins: 4500, isMe: true },
        { id: 5, name: 'Rookie', avatar: '🎮', color: '#9b59b6', wins: 30, coins: 3000, isMe: false }
      ]
    }
  },
  methods: {
    getMedal(index) {
      const medals = ['🥇', '🥈', '🥉'];
      return medals[index];
    }
  }
};
</script>

<style scoped>
.leaderboard-card {
  background: white;
  border-radius: 20px;
  padding: 25px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.leaderboard-header {
  margin-bottom: 20px;
}

.leaderboard-title {
  margin: 0;
  font-size: 1.3rem;
  color: #1a1a1a;
}

.leaderboard-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 20px;
}

.player-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border-radius: 12px;
  background: #f8f9fa;
  transition: all 0.3s ease;
}

.player-item:hover {
  background: #e9ecef;
  transform: translateX(5px);
}

.player-item.is-me {
  background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
  border: 2px solid #667eea;
}

.player-item.rank-1 {
  background: linear-gradient(135deg, rgba(255, 215, 0, 0.2) 0%, rgba(255, 165, 0, 0.2) 100%);
}

.player-item.rank-2 {
  background: linear-gradient(135deg, rgba(192, 192, 192, 0.2) 0%, rgba(169, 169, 169, 0.2) 100%);
}

.player-item.rank-3 {
  background: linear-gradient(135deg, rgba(205, 127, 50, 0.2) 0%, rgba(184, 115, 51, 0.2) 100%);
}

.rank {
  width: 35px;
  text-align: center;
  flex-shrink: 0;
}

.medal {
  font-size: 1.5rem;
}

.rank-number {
  font-weight: bold;
  color: #666;
  font-size: 1.1rem;
}

.player-avatar {
  width: 45px;
  height: 45px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  flex-shrink: 0;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.player-info {
  flex: 1;
  min-width: 0;
}

.player-name {
  font-weight: bold;
  color: #1a1a1a;
  font-size: 0.95rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.player-stats {
  font-size: 0.8rem;
  color: #666;
}

.player-coins {
  display: flex;
  align-items: center;
  gap: 5px;
  flex-shrink: 0;
}

.coin-icon {
  font-size: 1rem;
}

.coins-amount {
  font-weight: bold;
  color: #1a1a1a;
  font-size: 0.9rem;
}

.view-full-button {
  width: 100%;
  padding: 12px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  border-radius: 10px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
}

.view-full-button:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.view-full-button:active {
  transform: translateY(0);
}

@media (max-width: 768px) {
  .leaderboard-card {
    padding: 20px;
  }

  .player-item {
    padding: 10px;
    gap: 10px;
  }

  .player-avatar {
    width: 40px;
    height: 40px;
    font-size: 1.3rem;
  }

  .player-name {
    font-size: 0.85rem;
  }

  .coins-amount {
    font-size: 0.85rem;
  }
}
</style>
