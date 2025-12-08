<template>
  <div v-if="!showGameRoom" class="home-page">
    <!-- Header -->
    <GameHeader :coins="userCoins" @back="handleBack" @buy-coins="openCoinShop" />

    <!-- Main Content -->
    <div class="home-content">

      <!-- Welcome Banner -->
      <div class="welcome-banner">
        <h1 class="welcome-title">Bienvenue, {{ userName }} ! 👋</h1>
        <p class="welcome-subtitle">Prêt à gagner des coins ?</p>
      </div>

      <!-- Stats Section -->
      <div class="stats-section">
        <StatCard
          icon="🏆"
          :value="stats.wins"
          label="Victoires"
          gradient="linear-gradient(135deg, #f093fb 0%, #f5576c 100%)"
        />
        <StatCard
          icon="😔"
          :value="stats.losses"
          label="Défaites"
          gradient="linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)"
        />
        <StatCard
          icon="📊"
          :value="stats.winRate + '%'"
          label="Taux victoire"
          gradient="linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)"
        />
        <StatCard
          icon="⭐"
          :value="'Niv. ' + stats.level"
          label="Niveau"
          gradient="linear-gradient(135deg, #fa709a 0%, #fee140 100%)"
        />
      </div>

      <!-- Main Actions -->
      <div class="main-actions">
        <button @click="createGame" class="action-btn create-room">
          <div class="btn-icon-wrapper">
            <span class="btn-icon">➕</span>
          </div>
          <div class="btn-content">
            <span class="btn-label">CRÉER</span>
            <span class="btn-text">ROOM</span>
          </div>
          <div class="btn-glow"></div>
        </button>

        <button @click="joinGame" class="action-btn join-room">
          <div class="btn-icon-wrapper">
            <span class="btn-icon">🚀</span>
          </div>
          <div class="btn-content">
            <span class="btn-label">REJOINDRE</span>
            <span class="btn-text">ROOM</span>
          </div>
          <div class="btn-glow"></div>
        </button>

        <button @click="viewGames" class="action-btn rooms-list">
          <div class="btn-icon-wrapper">
            <span class="btn-icon">🎮</span>
            <span class="badge">{{ availableGames }}</span>
          </div>
          <div class="btn-content">
            <span class="btn-label">ROOMS</span>
            <span class="btn-text">DISPONIBLES</span>
          </div>
          <div class="btn-glow"></div>
        </button>
      </div>

      <!-- Jackpot Section -->
      <div class="jackpot-banner" @click="openJackpotQueue">
        <div class="jackpot-glow"></div>
        <div class="jackpot-content">
          <div class="jackpot-icon">🏆</div>
          <div class="jackpot-info">
            <div class="jackpot-title">CAGNOTTE HEBDOMADAIRE</div>
            <div class="jackpot-amount">{{ formatCoins(jackpotPool) }}</div>
            <div class="jackpot-subtitle">Top 10 partagent le Prize Pool • Cliquez pour rejoindre !</div>
          </div>
        </div>
        <div class="jackpot-stats">
          <div class="jackpot-stat">
            <span class="stat-value">{{ jackpotMatches }}</span>
            <span class="stat-label">Matchs</span>
          </div>
          <div class="jackpot-stat">
            <span class="stat-value">{{ jackpotEntryFee }} 🪙</span>
            <span class="stat-label">Entrée</span>
          </div>
        </div>
      </div>

      <!-- Secondary Actions (Shop & Inventory) -->
      <div class="secondary-actions">
        <button @click="openShop" class="secondary-btn shop-btn">
          <span class="secondary-icon">🏪</span>
          <span class="secondary-label">BOUTIQUE</span>
        </button>

        <button @click="openInventory" class="secondary-btn inventory-btn">
          <span class="secondary-icon">🎒</span>
          <span class="secondary-label">INVENTAIRE</span>
          <span v-if="inventoryCount > 0" class="inventory-badge">{{ inventoryCount }}</span>
        </button>
      </div>

      <!-- Two Column Layout -->
      <div class="two-column-layout">

        <!-- Left Column -->
        <div class="left-column">

          <!-- Daily Bonus -->
          <DailyBonus
            :amount="50"
            :isClaimed="bonusClaimed"
            @claim="claimBonus"
          />

          <!-- Missions -->
          <div class="missions-section">
            <h3 class="section-title">🎯 Missions Quotidiennes</h3>
            <div class="missions-list">
              <MissionCard
                icon="🏆"
                title="Gagner 3 parties"
                :current="missions.wins.current"
                :target="missions.wins.target"
                :reward="100"
                :isCompleted="missions.wins.completed"
              />
              <MissionCard
                icon="🎮"
                title="Jouer 5 parties"
                :current="missions.plays.current"
                :target="missions.plays.target"
                :reward="50"
                :isCompleted="missions.plays.completed"
              />
              <MissionCard
                icon="🔥"
                title="Série de 3 victoires"
                :current="missions.streak.current"
                :target="missions.streak.target"
                :reward="200"
                :isCompleted="missions.streak.completed"
              />
            </div>
          </div>

        </div>

        <!-- Right Column -->
        <div class="right-column">
          <Leaderboard
            :topPlayers="topPlayers"
            @view-full="viewFullLeaderboard"
          />
        </div>

      </div>

    </div>

    <!-- Create Room Modal -->
    <CreateRoomModal
      :isVisible="showCreateModal"
      :userCoins="userCoins"
      @close="closeCreateModal"
      @create="handleCreateRoom"
    />

    <!-- Join Room Modal -->
    <JoinRoomModal
      :isVisible="showJoinModal"
      :userCoins="userCoins"
      :userName="userName"
      @close="closeJoinModal"
      @join="handleJoinRoom"
      @createInstead="handleCreateInstead"
    />

    <!-- Room List Modal -->
    <RoomListModal
      :isVisible="showRoomListModal"
      :userCoins="userCoins"
      @close="closeRoomListModal"
      @join="handleJoinRoomFromList"
      @createInstead="handleCreateInstead"
    />

    <!-- Shop Modal -->
    <ShopModal
      :isVisible="showShopModal"
      :userCoins="userCoins"
      @close="closeShopModal"
      @purchase-success="handlePurchaseSuccess"
      @open-inventory="switchToInventory"
    />

    <!-- Inventory Modal -->
    <InventoryModal
      :isVisible="showInventoryModal"
      @close="closeInventoryModal"
      @open-shop="switchToShop"
    />

    <!-- Coin Shop Modal -->
    <CoinShopModal
      :isVisible="showCoinShopModal"
      @close="closeCoinShop"
      @purchase-success="handleCoinPurchaseSuccess"
    />

    <!-- Jackpot Queue Modal -->
    <JackpotQueueModal
      :show="showJackpotQueueModal"
      :userCoins="userCoins"
      @close="closeJackpotQueue"
      @matched="handleJackpotMatched"
      @update-coins="fetchUserData"
    />
  </div>

  <!-- Game Room -->
  <GameRoom
    v-else-if="showGameRoom"
    :roomData="currentRoomData"
    @leave="handleLeaveRoom"
    @backHome="handleBackHome"
    @refreshUser="$emit('refreshUser')"
  />

  <!-- Jackpot Game Room -->
  <JackpotGameRoom
    v-else-if="showJackpotGameRoom"
    :roomId="jackpotRoomId"
  />
</template>

<script>
import GameHeader from './GameHeader.vue';
import StatCard from './StatCard.vue';
import DailyBonus from './DailyBonus.vue';
import MissionCard from './MissionCard.vue';
import Leaderboard from './Leaderboard.vue';
import CreateRoomModal from './CreateRoomModal.vue';
import JoinRoomModal from './JoinRoomModal.vue';
import RoomListModal from './RoomListModal.vue';
import ShopModal from './ShopModal.vue';
import InventoryModal from './InventoryModal.vue';
import CoinShopModal from './CoinShopModal.vue';
import JackpotQueueModal from './JackpotQueueModal.vue';
import GameRoom from './GameRoom.vue';
import JackpotGameRoom from './JackpotGameRoom.vue';

export default {
  name: 'HomePage',
  props: {
    userName: {
      type: String,
      required: true
    },
    userCoins: {
      type: Number,
      required: true
    },
    userLevel: {
      type: Number,
      default: 1
    },
    userWins: {
      type: Number,
      default: 0
    },
    userLosses: {
      type: Number,
      default: 0
    },
    userDraws: {
      type: Number,
      default: 0
    }
  },
  components: {
    GameHeader,
    StatCard,
    DailyBonus,
    MissionCard,
    Leaderboard,
    CreateRoomModal,
    JoinRoomModal,
    RoomListModal,
    ShopModal,
    InventoryModal,
    CoinShopModal,
    JackpotQueueModal,
    GameRoom,
    JackpotGameRoom
  },
  data() {
    return {
      bonusClaimed: false,
      availableGames: 8,
      showCreateModal: false,
      showJoinModal: false,
      showRoomListModal: false,
      showShopModal: false,
      showInventoryModal: false,
      showCoinShopModal: false,
      showJackpotQueueModal: false,
      showJackpotGameRoom: false,
      jackpotRoomId: null,
      jackpotPool: 0,
      jackpotMatches: 0,
      jackpotEntryFee: 50,
      inventoryCount: 0,
      showGameRoom: false,
      currentRoomData: null,
      missions: {
        wins: { current: 2, target: 3, completed: false },
        plays: { current: 5, target: 5, completed: true },
        streak: { current: 1, target: 3, completed: false }
      },
      topPlayers: [
        { id: 1, name: 'ProGamer', avatar: '👑', color: '#ff6b6b', wins: 150, coins: 15000, isMe: false },
        { id: 2, name: 'Champion', avatar: '⚡', color: '#4ecdc4', wins: 120, coins: 12000, isMe: false },
        { id: 3, name: 'Master', avatar: '🔥', color: '#45b7d1', wins: 100, coins: 10000, isMe: false },
        { id: 4, name: 'Vous', avatar: '😎', color: '#f39c12', wins: 45, coins: 1250, isMe: true },
        { id: 5, name: 'Rookie', avatar: '🎮', color: '#9b59b6', wins: 30, coins: 3000, isMe: false }
      ]
    };
  },
  computed: {
    stats() {
      const totalGames = this.userWins + this.userLosses + this.userDraws;
      const winRate = totalGames > 0 ? Math.round((this.userWins / totalGames) * 100) : 0;

      return {
        wins: this.userWins,
        losses: this.userLosses,
        winRate: winRate,
        level: this.userLevel
      };
    }
  },
  mounted() {
    this.fetchJackpotInfo();
    // Vérifier si le joueur a une partie en cours au chargement
    this.checkActiveGame();
    // Charger le compteur d'inventaire
    this.loadInventoryCount();
  },
  methods: {
    async checkActiveGame() {
      try {
        const response = await fetch('/rooms/active', {
          credentials: 'same-origin'
        });

        if (response.ok) {
          const data = await response.json();

          if (data.room) {
            console.log('🎮 Partie en cours détectée:', data.room);

            // Reconnecter automatiquement à la partie
            this.currentRoomData = {
              id: data.room.id,
              code: data.room.code,
              name: data.room.name,
              bet_amount: data.room.bet_amount,
              game_type: data.room.game_type,
              current_grid_size: data.room.current_grid_size,
              time_limit: data.room.time_limit,
              started_at: data.room.started_at,
              player2: data.room.player2,
              board: data.room.board
            };

            this.showGameRoom = true;
          }
        }
      } catch (error) {
        console.error('❌ Erreur vérification partie active:', error);
      }
    },
    handleBack() {
      this.$emit('logout');
    },
    createGame() {
      this.showCreateModal = true;
    },
    async handleCreateRoom(roomData) {
      try {
        const requestBody = {
          name: 'Room de ' + this.userName,
          bet_amount: roomData.bet,
          privacy: roomData.isPrivate ? 'private' : 'public',
          game_type: roomData.gameType,
          time_limit: roomData.timeLimit || 300
        };

        // Ajouter customGridSize si mode custom
        if (roomData.gameType === 'custom' && roomData.customGridSize) {
          requestBody.custom_grid_size = roomData.customGridSize;
        }

        const response = await fetch('/rooms', {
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
          console.log('✅ Room créée:', data.room);
          this.currentRoomData = {
            ...data.room,
            roomCode: data.room.code
          };
          this.showCreateModal = false;
          this.showGameRoom = true;

          // Rafraîchir les coins de l'utilisateur
          this.$emit('refreshUser');
        } else {
          alert(data.message || 'Erreur lors de la création de la room');
        }
      } catch (error) {
        console.error('❌ Erreur création room:', error);
        alert('Une erreur est survenue');
      }
    },
    closeCreateModal() {
      this.showCreateModal = false;
    },
    async handleLeaveRoom() {
      if (this.currentRoomData && this.currentRoomData.id) {
        try {
          const response = await fetch(`/rooms/${this.currentRoomData.id}/leave`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            credentials: 'same-origin'
          });

          const data = await response.json();

          if (response.ok) {
            console.log('✅ Room quittée');
            this.$emit('refreshUser');
          }
        } catch (error) {
          console.error('❌ Erreur quitter room:', error);
        }
      }

      this.showGameRoom = false;
      this.currentRoomData = null;
    },
    handleBackHome() {
      this.showGameRoom = false;
      this.currentRoomData = null;
    },
    joinGame() {
      this.showJoinModal = true;
    },
    closeJoinModal() {
      this.showJoinModal = false;
    },
    async handleJoinRoom(joinData) {
      try {
        // Rechercher la room par code
        const response = await fetch('/rooms', {
          credentials: 'same-origin'
        });

        const rooms = await response.json();
        const room = rooms.find(r => r.code === joinData.roomCode);

        if (!room) {
          alert('Room introuvable avec ce code');
          return;
        }

        // Rejoindre la room
        const joinResponse = await fetch(`/rooms/${room.id}/join`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
          },
          credentials: 'same-origin'
        });

        const joinResult = await joinResponse.json();

        if (joinResponse.ok) {
          console.log('✅ Room rejointe:', joinResult.room);
          this.currentRoomData = joinResult.room;
          this.showJoinModal = false;
          this.showGameRoom = true;
          this.$emit('refreshUser');
        } else {
          alert(joinResult.message || 'Impossible de rejoindre la room');
        }
      } catch (error) {
        console.error('❌ Erreur rejoindre room:', error);
        alert('Une erreur est survenue');
      }
    },
    handleCreateInstead() {
      this.showJoinModal = false;
      this.showRoomListModal = false;
      this.showCreateModal = true;
    },
    viewGames() {
      this.showRoomListModal = true;
    },
    closeRoomListModal() {
      this.showRoomListModal = false;
    },
    async handleJoinRoomFromList(room) {
      try {
        // Rejoindre la room directement
        const joinResponse = await fetch(`/rooms/${room.id}/join`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
          },
          credentials: 'same-origin'
        });

        const joinResult = await joinResponse.json();

        if (joinResponse.ok) {
          console.log('✅ Room rejointe:', joinResult.room);
          this.currentRoomData = joinResult.room;
          this.showRoomListModal = false;
          this.showGameRoom = true;
          this.$emit('refreshUser');
        } else {
          alert(joinResult.message || 'Impossible de rejoindre la room');
        }
      } catch (error) {
        console.error('❌ Erreur rejoindre room:', error);
        alert('Une erreur est survenue');
      }
    },
    async claimBonus() {
      try {
        const response = await fetch('/daily-bonus', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
          },
          credentials: 'same-origin'
        });

        const data = await response.json();

        if (response.ok) {
          this.bonusClaimed = true;
          alert(`🎉 +${data.bonus_amount} coins reçus ! Nouveau solde: ${data.new_balance}`);

          // Rafraîchir les données utilisateur
          this.$emit('refreshUser');
        } else {
          alert(data.message || 'Erreur lors de la réclamation du bonus');
        }
      } catch (error) {
        console.error('Erreur bonus:', error);
        alert('Une erreur est survenue');
      }
    },
    viewFullLeaderboard() {
      alert('Classement complet');
    },
    openShop() {
      this.showShopModal = true;
    },
    closeShopModal() {
      this.showShopModal = false;
    },
    handlePurchaseSuccess(data) {
      // Rafraîchir les coins et le compteur d'inventaire
      this.$emit('refreshUser');
      this.loadInventoryCount();
    },
    openInventory() {
      this.showInventoryModal = true;
    },
    closeInventoryModal() {
      this.showInventoryModal = false;
    },
    switchToShop() {
      this.showInventoryModal = false;
      this.showShopModal = true;
    },
    switchToInventory() {
      this.showShopModal = false;
      this.showInventoryModal = true;
    },
    openCoinShop() {
      this.showCoinShopModal = true;
    },
    closeCoinShop() {
      this.showCoinShopModal = false;
    },
    handleCoinPurchaseSuccess(data) {
      // Rafraîchir les coins du joueur
      this.$emit('refreshUser');
    },
    async loadInventoryCount() {
      try {
        const response = await fetch('/api/power-ups/inventory', {
          credentials: 'same-origin'
        });
        if (response.ok) {
          const data = await response.json();
          this.inventoryCount = data.total_items;
        }
      } catch (error) {
        console.error('Erreur chargement inventaire:', error);
      }
    },
    openJackpotQueue() {
      this.showJackpotQueueModal = true;
    },
    closeJackpotQueue() {
      this.showJackpotQueueModal = false;
    },
    handleJackpotMatched(roomId) {
      console.log('=== MATCH TROUVÉ ===');
      console.log('Match trouvé! Room ID:', roomId);
      console.log('Type de roomId:', typeof roomId);

      if (!roomId) {
        console.error('❌ Room ID est undefined ou null!');
        alert('Erreur: ID de room manquant');
        return;
      }

      console.log('✅ Configuration de la room jackpot...');

      // Fermer d'abord le modal de queue
      this.showJackpotQueueModal = false;

      // Puis ouvrir la room avec un léger délai pour s'assurer que Vue a mis à jour
      this.$nextTick(() => {
        this.jackpotRoomId = roomId;
        this.showJackpotGameRoom = true;
        console.log('✅ Room jackpot ouverte avec ID:', this.jackpotRoomId);
        console.log('✅ showJackpotGameRoom:', this.showJackpotGameRoom);
      });
    },
    async fetchJackpotInfo() {
      try {
        const response = await fetch('/jackpot/current');
        const data = await response.json();
        this.jackpotPool = data.total_pool;
        this.jackpotMatches = data.total_matches;
        this.jackpotEntryFee = data.entry_fee;
      } catch (error) {
        console.error('Erreur chargement jackpot:', error);
      }
    },
    async fetchUserData() {
      this.$emit('refreshUser');
    },
    formatCoins(amount) {
      return amount.toLocaleString() + ' 🪙';
    }
  }
};
</script>

<style scoped>
.home-page {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
}

.home-content {
  max-width: 1400px;
  margin: 0 auto;
}

/* Welcome Banner */
.welcome-banner {
  text-align: center;
  margin-bottom: 30px;
  animation: fadeIn 0.6s ease-out;
}

.welcome-title {
  color: white;
  font-size: 2.5rem;
  margin: 0 0 10px 0;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.welcome-subtitle {
  color: rgba(255, 255, 255, 0.9);
  font-size: 1.2rem;
  margin: 0;
}

/* Stats Section */
.stats-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

@media (max-width: 768px) {
  .stats-section {
    display: flex;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    gap: 12px;
    padding-bottom: 10px;
    margin-bottom: 25px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
  }

  .stats-section::-webkit-scrollbar {
    display: none;
  }
}

/* Main Actions */
.main-actions {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 20px;
}

/* Secondary Actions (Shop & Inventory) */
.secondary-actions {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 15px;
  margin-bottom: 30px;
}

.secondary-btn {
  position: relative;
  padding: 18px;
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border: 2px solid rgba(255, 255, 255, 0.2);
  border-radius: 15px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  font-size: 1rem;
  font-weight: 700;
  color: white;
}

.secondary-btn:hover {
  transform: translateY(-3px);
  background: rgba(255, 255, 255, 0.15);
  border-color: rgba(255, 255, 255, 0.4);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.secondary-icon {
  font-size: 1.5rem;
}

.secondary-label {
  font-size: 0.95rem;
  letter-spacing: 1px;
}

.shop-btn:hover {
  background: linear-gradient(135deg, rgba(240, 147, 251, 0.2) 0%, rgba(245, 87, 108, 0.2) 100%);
  border-color: rgba(240, 147, 251, 0.5);
}

.inventory-btn {
  position: relative;
}

.inventory-btn:hover {
  background: linear-gradient(135deg, rgba(102, 126, 234, 0.2) 0%, rgba(118, 75, 162, 0.2) 100%);
  border-color: rgba(102, 126, 234, 0.5);
}

.inventory-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: linear-gradient(135deg, #ff4757 0%, #ff6348 100%);
  color: white;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.7rem;
  font-weight: 700;
  box-shadow: 0 2px 8px rgba(255, 71, 87, 0.4);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.1);
  }
}

@media (max-width: 768px) {
  .secondary-actions {
    gap: 12px;
  }

  .secondary-btn {
    padding: 15px;
    font-size: 0.9rem;
  }

  .secondary-icon {
    font-size: 1.3rem;
  }
}


.action-btn {
  padding: 0;
  border: none;
  border-radius: 15px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 15px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
  position: relative;
  overflow: hidden;
  min-height: 80px;
  padding: 20px;
}

.action-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transition: left 0.5s;
}

.action-btn:hover::before {
  left: 100%;
}

.action-btn:hover {
  transform: translateY(-5px) scale(1.02);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
}

.action-btn:active {
  transform: translateY(-2px) scale(0.98);
}

.btn-icon-wrapper {
  position: relative;
  width: 50px;
  height: 50px;
  border-radius: 12px;
  background: rgba(0, 0, 0, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3);
}

.btn-icon {
  font-size: 1.8rem;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
}

.btn-content {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  flex: 1;
}

.btn-label {
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 1px;
  opacity: 0.8;
  color: white;
}

.btn-text {
  font-size: 1.3rem;
  font-weight: 900;
  letter-spacing: 0.5px;
  color: white;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.btn-glow {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 100px;
  height: 100px;
  border-radius: 50%;
  opacity: 0;
  transition: opacity 0.3s;
  pointer-events: none;
}

.action-btn:hover .btn-glow {
  opacity: 0.3;
  animation: pulse-glow 1.5s infinite;
}

.action-btn.create-room {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.action-btn.create-room .btn-glow {
  background: radial-gradient(circle, rgba(0, 242, 96, 0.8), transparent);
}

.action-btn.join-room {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.action-btn.join-room .btn-glow {
  background: radial-gradient(circle, rgba(240, 147, 251, 0.8), transparent);
}

.action-btn.rooms-list {
  background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.action-btn.rooms-list .btn-glow {
  background: radial-gradient(circle, rgba(250, 112, 154, 0.8), transparent);
}

.badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: linear-gradient(135deg, #ff4757, #ff6b81);
  color: white;
  min-width: 26px;
  height: 26px;
  padding: 0 6px;
  border-radius: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 900;
  box-shadow: 0 3px 10px rgba(255, 71, 87, 0.5);
  border: 2px solid white;
  animation: badge-pulse 2s infinite;
}

@keyframes pulse-glow {
  0%, 100% {
    transform: translate(-50%, -50%) scale(1);
  }
  50% {
    transform: translate(-50%, -50%) scale(1.5);
  }
}

@keyframes badge-pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.1);
  }
}

/* Two Column Layout */
.two-column-layout {
  display: grid;
  grid-template-columns: 1fr 400px;
  gap: 20px;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.right-column {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

/* Missions Section */
.missions-section {
  background: white;
  border-radius: 20px;
  padding: 25px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.section-title {
  margin: 0 0 20px 0;
  font-size: 1.3rem;
  color: #1a1a1a;
}

.missions-list {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

/* Animations */
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Responsive */
@media (max-width: 1200px) {
  .two-column-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .home-page {
    padding: 15px;
  }

  .welcome-title {
    font-size: 2rem;
  }

  .welcome-subtitle {
    font-size: 1rem;
  }

  .main-actions {
    grid-template-columns: 1fr;
    gap: 15px;
  }

  .action-btn {
    min-height: 70px;
    padding: 15px;
    gap: 12px;
  }

  .btn-icon-wrapper {
    width: 45px;
    height: 45px;
  }

  .btn-icon {
    font-size: 1.5rem;
  }

  .btn-label {
    font-size: 0.7rem;
  }

  .btn-text {
    font-size: 1.1rem;
  }

  .missions-section {
    padding: 20px;
  }
}

/* Jackpot Banner Styles */
.jackpot-banner {
  position: relative;
  margin: 2rem 0;
  padding: 2rem;
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
  border-radius: 24px;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 10px 30px rgba(245, 158, 11, 0.3);
}

.jackpot-banner:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 40px rgba(245, 158, 11, 0.5);
}

.jackpot-glow {
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(circle, rgba(255, 255, 255, 0.3) 0%, transparent 70%);
  animation: jackpot-glow 3s ease-in-out infinite;
}

@keyframes jackpot-glow {
  0%, 100% { transform: translate(0, 0); opacity: 0.3; }
  50% { transform: translate(10%, 10%); opacity: 0.6; }
}

.jackpot-content {
  position: relative;
  display: flex;
  align-items: center;
  gap: 1.5rem;
  z-index: 1;
}

.jackpot-icon {
  font-size: 4rem;
  animation: bounce 2s infinite;
}

.jackpot-info {
  flex: 1;
}

.jackpot-title {
  font-size: 1.5rem;
  font-weight: bold;
  color: white;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
  margin-bottom: 0.5rem;
  letter-spacing: 2px;
}

.jackpot-amount {
  font-size: 2.5rem;
  font-weight: bold;
  color: #fff;
  text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.4);
  margin-bottom: 0.5rem;
}

.jackpot-subtitle {
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.9);
  text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.jackpot-stats {
  display: flex;
  gap: 2rem;
  position: relative;
  z-index: 1;
}

.jackpot-stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0.75rem 1.5rem;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  backdrop-filter: blur(10px);
}

.stat-value {
  font-size: 1.25rem;
  font-weight: bold;
  color: white;
}

.stat-label {
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.8);
  text-transform: uppercase;
  letter-spacing: 1px;
}


</style>
