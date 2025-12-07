<template>
  <transition name="modal-fade">
    <div v-if="isVisible" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <!-- Header -->
        <div class="modal-header">
          <h2 class="modal-title">🚀 REJOINDRE UNE ROOM</h2>
          <button @click="closeModal" class="close-btn">✕</button>
        </div>

        <!-- Body -->
        <div class="modal-body">

          <!-- Join Mode Selection -->
          <div v-if="!modeSelected" class="mode-selection">
            <h3 class="section-title">CHOISISSEZ VOTRE MODE</h3>

            <button @click="selectMode('auto')" class="mode-card">
              <div class="mode-icon">🎲</div>
              <div class="mode-content">
                <div class="mode-name">AUTOMATIQUE</div>
                <div class="mode-desc">Rejoindre une room aléatoire disponible</div>
              </div>
              <div class="mode-arrow">→</div>
            </button>

            <button @click="selectMode('code')" class="mode-card">
              <div class="mode-icon">🔑</div>
              <div class="mode-content">
                <div class="mode-name">PAR CODE</div>
                <div class="mode-desc">Entrer le code d'une room spécifique</div>
              </div>
              <div class="mode-arrow">→</div>
            </button>
          </div>

          <!-- Code Input Mode -->
          <div v-if="modeSelected === 'code' && !roomFound" class="code-mode">
            <button @click="backToModeSelection" class="btn-back">
              ← Retour
            </button>

            <div class="form-group">
              <label class="form-label">
                <span class="label-icon">🔑</span>
                CODE DE LA ROOM
              </label>
              <input
                v-model="roomCode"
                type="text"
                class="form-input code-input"
                placeholder="Entrez le code à 6 caractères..."
                maxlength="6"
                @input="roomCode = roomCode.toUpperCase()"
              />
              <div class="info-box">
                <span class="info-icon">ℹ️</span>
                <span class="info-text">
                  Le montant de la mise sera prélevé automatiquement si vous avez assez de coins
                </span>
              </div>
            </div>
          </div>

          <!-- Auto Mode -->
          <div v-if="modeSelected === 'auto' && !isSearching && !roomFound" class="auto-mode">
            <button @click="backToModeSelection" class="btn-back">
              ← Retour
            </button>

            <div class="form-group">
              <label class="form-label">
                <span class="label-icon">💰</span>
                MISE MAXIMUM À RISQUER
              </label>
              <input
                v-model.number="maxBet"
                type="number"
                class="form-input"
                placeholder="Entrez votre mise maximum..."
                min="10"
                :max="userCoins"
              />
              <div class="balance-info">
                <span class="available">Disponible: {{ userCoins }} 💰</span>
                <span v-if="maxBet > userCoins" class="error-text">Solde insuffisant !</span>
              </div>
              <div class="info-box">
                <span class="info-icon">ℹ️</span>
                <span class="info-text">
                  Le système trouvera une room disponible avec une mise inférieure ou égale à votre maximum.
                </span>
              </div>
            </div>
          </div>

          <!-- Status Message -->
          <div v-if="searchStatus" class="status-message" :class="statusType">
            <span class="status-icon">{{ statusIcon }}</span>
            <span class="status-text">{{ searchStatus }}</span>
          </div>

          <!-- Room Found Details -->
          <div v-if="roomFound" class="room-details">
            <div class="room-card">
              <div class="room-header-info">
                <span class="room-badge">ROOM TROUVÉE</span>
                <span class="room-status">🟢 EN ATTENTE</span>
              </div>

              <div class="room-info-grid">
                <div class="info-item">
                  <span class="info-label">Mise</span>
                  <span class="info-value">{{ foundRoom.bet }} 💰</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Type</span>
                  <span class="info-value">{{ foundRoom.gameType === 'quick' ? '⚡ RAPIDE' : '🎯 NORMAL' }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Grille</span>
                  <span class="info-value">{{ foundRoom.gridSize }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Adversaire</span>
                  <span class="info-value">{{ foundRoom.playerName }}</span>
                </div>
              </div>

              <div class="prize-display">
                <span class="prize-label">PRIZE POOL</span>
                <span class="prize-value">{{ foundRoom.bet * 2 }} 💰</span>
              </div>
            </div>
          </div>

        </div>

        <!-- Footer -->
        <div class="modal-footer">
          <!-- Mode Selection Footer -->
          <button
            v-if="!modeSelected"
            @click="closeModal"
            class="btn-cancel"
          >
            FERMER
          </button>

          <!-- Code Mode Footer -->
          <button
            v-if="modeSelected === 'code' && !roomFound"
            @click="closeModal"
            class="btn-cancel"
          >
            ANNULER
          </button>

          <button
            v-if="modeSelected === 'code' && !roomFound"
            @click="searchByCode"
            :disabled="!isCodeValid"
            class="btn-search"
          >
            <span class="btn-icon">🔍</span>
            <span class="btn-text">RECHERCHER</span>
          </button>

          <!-- Auto Mode Footer -->
          <button
            v-if="modeSelected === 'auto' && !isSearching && !roomFound"
            @click="closeModal"
            class="btn-cancel"
          >
            ANNULER
          </button>

          <button
            v-if="modeSelected === 'auto' && !isSearching && !roomFound"
            @click="searchRoom"
            :disabled="!isFormValid"
            class="btn-search"
          >
            <span class="btn-icon">🔍</span>
            <span class="btn-text">CHERCHER UNE ROOM</span>
          </button>

          <button
            v-if="isSearching"
            class="btn-searching"
            disabled
          >
            <span class="spinner"></span>
            <span class="btn-text">RECHERCHE EN COURS...</span>
          </button>

          <div v-if="roomFound" class="found-actions">
            <button @click="closeModal" class="btn-cancel">ANNULER</button>
            <button @click="joinFoundRoom" class="btn-join">
              <span class="btn-icon">🎮</span>
              <span class="btn-text">REJOINDRE</span>
            </button>
          </div>

          <div v-if="noRoomFound" class="no-room-actions">
            <button @click="resetSearch" class="btn-retry">
              <span class="btn-icon">🔄</span>
              RÉESSAYER
            </button>
            <button @click="goToCreate" class="btn-create-instead">
              <span class="btn-icon">➕</span>
              CRÉER UNE ROOM
            </button>
          </div>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  isVisible: {
    type: Boolean,
    default: false
  },
  userCoins: {
    type: Number,
    default: 500
  },
  userName: {
    type: String,
    default: 'Joueur'
  }
});

const emit = defineEmits(['close', 'join', 'createInstead']);

const modeSelected = ref(null); // 'auto' or 'code'
const roomCode = ref('');
const maxBet = ref(100);
const isSearching = ref(false);
const roomFound = ref(false);
const noRoomFound = ref(false);
const foundRoom = ref(null);
const searchStatus = ref('');
const statusType = ref('');

function selectMode(mode) {
  modeSelected.value = mode;
}

function backToModeSelection() {
  modeSelected.value = null;
  roomCode.value = '';
  resetSearch();
}

// Simuler des rooms disponibles (à remplacer par API)
const availableRooms = ref([
  {
    id: 1,
    playerName: 'Jean',
    bet: 50,
    gameType: 'quick',
    gridSize: '3x3',
    symbol: 'X',
    createdAt: new Date()
  },
  {
    id: 2,
    playerName: 'Marie',
    bet: 150,
    gameType: 'normal',
    gridSize: '4x4',
    symbol: 'O',
    createdAt: new Date()
  },
  {
    id: 3,
    playerName: 'Paul',
    bet: 300,
    gameType: 'quick',
    gridSize: '3x3',
    symbol: 'X',
    createdAt: new Date()
  }
]);

const statusIcon = computed(() => {
  if (statusType.value === 'success') return '✅';
  if (statusType.value === 'error') return '❌';
  if (statusType.value === 'searching') return '🔍';
  return 'ℹ️';
});

const isFormValid = computed(() => {
  return maxBet.value >= 10 && maxBet.value <= props.userCoins;
});

const isCodeValid = computed(() => {
  return roomCode.value.length === 6;
});

async function searchByCode() {
  isSearching.value = true;
  searchStatus.value = 'Recherche de la room...';
  statusType.value = 'searching';

  try {
    const response = await fetch('/rooms', {
      credentials: 'same-origin'
    });

    if (response.ok) {
      const rooms = await response.json();
      const room = rooms.find(r => r.code === roomCode.value);

      if (room) {
        // Vérifier si l'utilisateur a assez de coins
        if (props.userCoins < room.bet_amount) {
          noRoomFound.value = true;
          searchStatus.value = `Solde insuffisant ! Cette room nécessite ${room.bet_amount} 💰, mais vous n'avez que ${props.userCoins} 💰`;
          statusType.value = 'error';
        } else {
          foundRoom.value = {
            id: room.id,
            code: room.code,
            playerName: room.creator_username,
            bet: room.bet_amount,
            gameType: 'normal',
            gridSize: '3x3'
          };
          roomFound.value = true;
          searchStatus.value = `Room trouvée ! Mise: ${room.bet_amount} 💰`;
          statusType.value = 'success';
        }
      } else {
        noRoomFound.value = true;
        searchStatus.value = 'Aucune room trouvée avec ce code';
        statusType.value = 'error';
      }
    }
  } catch (error) {
    console.error('❌ Erreur recherche room:', error);
    noRoomFound.value = true;
    searchStatus.value = 'Erreur lors de la recherche';
    statusType.value = 'error';
  } finally {
    isSearching.value = false;
  }
}

function searchRoom() {
  isSearching.value = true;
  searchStatus.value = 'Recherche de rooms disponibles...';
  statusType.value = 'searching';

  setTimeout(async () => {
    try {
      const response = await fetch('/rooms', {
        credentials: 'same-origin'
      });

      if (response.ok) {
        const rooms = await response.json();
        const eligibleRooms = rooms.filter(room => room.bet_amount <= maxBet.value);

        if (eligibleRooms.length > 0) {
          // Prendre la première room disponible
          const selectedRoom = eligibleRooms[0];

          foundRoom.value = {
            id: selectedRoom.id,
            code: selectedRoom.code,
            playerName: selectedRoom.creator_username,
            bet: selectedRoom.bet_amount,
            gameType: 'normal',
            gridSize: '3x3'
          };
          roomFound.value = true;
          searchStatus.value = `Room trouvée ! Mise: ${selectedRoom.bet_amount} 💰`;
          statusType.value = 'success';
        } else {
          noRoomFound.value = true;
          searchStatus.value = `Aucune room disponible dans votre budget (max ${maxBet.value} 💰)`;
          statusType.value = 'error';
        }
      }
    } catch (error) {
      console.error('❌ Erreur recherche room:', error);
      noRoomFound.value = true;
      searchStatus.value = 'Erreur lors de la recherche';
      statusType.value = 'error';
    } finally {
      isSearching.value = false;
    }
  }, 1500);
}

function joinFoundRoom() {
  if (!foundRoom.value) return;

  // Créer les données pour rejoindre la room
  const joinData = {
    roomCode: foundRoom.value.code
  };

  emit('join', joinData);
}

function resetSearch() {
  isSearching.value = false;
  roomFound.value = false;
  noRoomFound.value = false;
  foundRoom.value = null;
  searchStatus.value = '';
  statusType.value = '';
}

function goToCreate() {
  emit('createInstead');
}

function closeModal() {
  modeSelected.value = null;
  roomCode.value = '';
  resetSearch();
  emit('close');
}
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.85);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

.modal-container {
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
  border-radius: 25px;
  max-width: 600px;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
  border: 2px solid rgba(255, 255, 255, 0.1);
  position: relative;
}

/* Header */
.modal-header {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  padding: 20px 25px;
  border-radius: 23px 23px 0 0;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
  overflow: hidden;
}

.modal-title {
  color: white;
  font-size: 1.3rem;
  font-weight: 900;
  margin: 0;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
  letter-spacing: 1px;
}

.close-btn {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  width: 35px;
  height: 35px;
  border-radius: 50%;
  font-size: 1.3rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(10px);
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: rotate(90deg);
}

/* Body */
.modal-body {
  padding: 25px;
}

/* Mode Selection Styles */
.mode-selection {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.section-title {
  color: white;
  font-size: 1rem;
  font-weight: bold;
  text-align: center;
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.mode-card {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 15px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 15px;
  cursor: pointer;
  transition: all 0.3s;
  width: 100%;
}

.mode-card:hover {
  background: rgba(102, 126, 234, 0.1);
  border-color: rgba(102, 126, 234, 0.5);
  transform: translateX(5px);
}

.mode-icon {
  font-size: 2.5rem;
  flex-shrink: 0;
}

.mode-content {
  flex: 1;
  text-align: left;
}

.mode-name {
  color: white;
  font-size: 1.1rem;
  font-weight: bold;
  margin-bottom: 5px;
}

.mode-desc {
  color: rgba(255, 255, 255, 0.6);
  font-size: 0.85rem;
}

.mode-arrow {
  font-size: 1.5rem;
  color: rgba(255, 255, 255, 0.3);
  flex-shrink: 0;
}

.btn-back {
  background: rgba(255, 255, 255, 0.1);
  border: none;
  color: white;
  padding: 10px 15px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 0.9rem;
  margin-bottom: 20px;
  transition: all 0.3s;
}

.btn-back:hover {
  background: rgba(255, 255, 255, 0.15);
}

.code-input {
  text-align: center;
  font-size: 1.5rem;
  letter-spacing: 5px;
  font-family: monospace;
  font-weight: bold;
}

.status-message {
  background: rgba(255, 255, 255, 0.1);
  padding: 15px;
  border-radius: 12px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 12px;
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.status-message.searching {
  border-color: #4facfe;
  background: rgba(79, 172, 254, 0.1);
}

.status-message.success {
  border-color: #00f260;
  background: rgba(0, 242, 96, 0.1);
}

.status-message.error {
  border-color: #ff4757;
  background: rgba(255, 71, 87, 0.1);
}

.status-icon {
  font-size: 1.5rem;
}

.status-text {
  color: white;
  font-weight: 600;
  font-size: 0.95rem;
}

.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: flex;
  align-items: center;
  gap: 6px;
  color: white;
  font-weight: 700;
  font-size: 0.8rem;
  letter-spacing: 0.5px;
  margin-bottom: 10px;
}

.label-icon {
  font-size: 1rem;
}

.form-input {
  width: 100%;
  padding: 12px 16px;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  color: white;
  font-size: 0.95rem;
  transition: all 0.3s;
  font-weight: 600;
}

.form-input:focus {
  outline: none;
  border-color: #4facfe;
  background: rgba(255, 255, 255, 0.08);
  box-shadow: 0 0 20px rgba(79, 172, 254, 0.3);
}

.balance-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 8px;
  font-size: 0.85rem;
}

.available {
  color: #43e97b;
  font-weight: 600;
}

.error-text {
  color: #ff4757;
  font-weight: 600;
  animation: shake 0.5s;
}

.info-box {
  background: rgba(79, 172, 254, 0.1);
  border: 2px solid rgba(79, 172, 254, 0.3);
  padding: 12px;
  border-radius: 10px;
  margin-top: 15px;
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.info-icon {
  font-size: 1.2rem;
  flex-shrink: 0;
}

.info-text {
  color: rgba(255, 255, 255, 0.8);
  font-size: 0.85rem;
  line-height: 1.4;
}

/* Room Details */
.room-details {
  margin-top: 20px;
}

.room-card {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(0, 242, 96, 0.3);
  border-radius: 15px;
  padding: 20px;
}

.room-header-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.room-badge {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  color: white;
  padding: 6px 15px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 900;
  letter-spacing: 0.5px;
}

.room-status {
  color: #00f260;
  font-weight: 700;
  font-size: 0.85rem;
}

.room-info-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 15px;
  margin-bottom: 15px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.info-label {
  color: rgba(255, 255, 255, 0.6);
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-value {
  color: white;
  font-size: 1rem;
  font-weight: 700;
}

.prize-display {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  padding: 12px;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
}

.prize-label {
  color: white;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 1px;
}

.prize-value {
  color: white;
  font-size: 1.5rem;
  font-weight: 900;
}

/* Footer */
.modal-footer {
  padding: 20px 25px;
  background: rgba(0, 0, 0, 0.3);
  border-radius: 0 0 23px 23px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  display: flex;
  gap: 12px;
}

.btn-cancel {
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: 2px solid rgba(255, 255, 255, 0.2);
  padding: 12px 20px;
  border-radius: 10px;
  font-weight: 900;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  letter-spacing: 0.5px;
}

.btn-cancel:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-2px);
}

.btn-search,
.btn-join {
  flex: 1;
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
  border: none;
  padding: 12px 20px;
  border-radius: 10px;
  font-weight: 900;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  letter-spacing: 0.5px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
}

.btn-search:hover:not(:disabled),
.btn-join:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(79, 172, 254, 0.6);
}

.btn-search:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-searching {
  flex: 1;
  background: rgba(79, 172, 254, 0.3);
  color: white;
  border: 2px solid #4facfe;
  padding: 12px 20px;
  border-radius: 10px;
  font-weight: 900;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  cursor: not-allowed;
}

.spinner {
  width: 20px;
  height: 20px;
  border: 3px solid rgba(255, 255, 255, 0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.found-actions,
.no-room-actions {
  display: flex;
  gap: 12px;
  width: 100%;
}

.btn-retry,
.btn-create-instead {
  flex: 1;
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: 2px solid rgba(255, 255, 255, 0.2);
  padding: 12px 15px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.btn-retry:hover {
  background: rgba(79, 172, 254, 0.2);
  border-color: #4facfe;
  transform: translateY(-2px);
}

.btn-create-instead {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  border: none;
}

.btn-create-instead:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0, 242, 96, 0.5);
}

.btn-icon {
  font-size: 1.1rem;
}

/* Animations */
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: all 0.3s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.modal-fade-enter-active .modal-container {
  animation: modal-bounce 0.5s ease;
}

@keyframes modal-bounce {
  0% {
    transform: scale(0.8);
    opacity: 0;
  }
  50% {
    transform: scale(1.05);
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

/* Responsive */
@media (max-width: 768px) {
  .modal-container {
    max-width: 100%;
    max-height: 100vh;
    border-radius: 0;
  }

  .modal-header {
    border-radius: 0;
    padding: 20px;
  }

  .modal-title {
    font-size: 1.1rem;
  }

  .room-info-grid {
    grid-template-columns: 1fr;
  }

  .found-actions,
  .no-room-actions {
    flex-direction: column;
  }
}
</style>
