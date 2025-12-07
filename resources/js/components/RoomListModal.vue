<template>
  <transition name="modal-fade">
    <div v-if="isVisible" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <!-- Header -->
        <div class="modal-header">
          <h2 class="modal-title">🎮 ROOMS DISPONIBLES</h2>
          <button @click="closeModal" class="close-btn">✕</button>
        </div>

        <!-- Body -->
        <div class="modal-body">
          <div v-if="loading" class="loading-state">
            <div class="spinner"></div>
            <p>Chargement des rooms...</p>
          </div>

          <div v-else-if="rooms.length === 0" class="empty-state">
            <span class="empty-icon">😔</span>
            <p class="empty-title">Aucune room disponible</p>
            <p class="empty-subtitle">Créez-en une pour commencer !</p>
            <button @click="$emit('createInstead')" class="btn-create-new">
              ➕ CRÉER UNE ROOM
            </button>
          </div>

          <div v-else class="rooms-list">
            <div
              v-for="room in rooms"
              :key="room.id"
              class="room-card"
            >
              <div class="room-header">
                <div class="room-name">{{ room.name }}</div>
                <div class="room-code">Code: {{ room.code }}</div>
              </div>

              <div class="room-info">
                <div class="info-item">
                  <span class="info-icon">👤</span>
                  <span class="info-text">{{ room.creator_username }}</span>
                </div>
                <div class="info-item">
                  <span class="info-icon">💰</span>
                  <span class="info-text">{{ room.bet_amount }} coins</span>
                </div>
                <div class="info-item">
                  <span class="info-icon">👥</span>
                  <span class="info-text">{{ room.players_count }}/2</span>
                </div>
                <div class="info-item">
                  <span class="info-icon">⏱️</span>
                  <span class="info-text">{{ room.created_at }}</span>
                </div>
              </div>

              <button
                @click="joinRoom(room)"
                :disabled="room.bet_amount > userCoins"
                class="btn-join"
              >
                <span v-if="room.bet_amount > userCoins">💰 Solde insuffisant</span>
                <span v-else>🚀 REJOINDRE</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="modal-footer">
          <button @click="refreshRooms" class="btn-refresh">
            🔄 ACTUALISER
          </button>
          <button @click="closeModal" class="btn-cancel">FERMER</button>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
  isVisible: {
    type: Boolean,
    default: false
  },
  userCoins: {
    type: Number,
    default: 0
  }
});

const emit = defineEmits(['close', 'join', 'createInstead']);

const rooms = ref([]);
const loading = ref(false);

watch(() => props.isVisible, (visible) => {
  if (visible) {
    loadRooms();
  }
});

async function loadRooms() {
  loading.value = true;
  try {
    const response = await fetch('/rooms', {
      credentials: 'same-origin'
    });

    if (response.ok) {
      rooms.value = await response.json();
    }
  } catch (error) {
    console.error('❌ Erreur chargement rooms:', error);
  } finally {
    loading.value = false;
  }
}

function joinRoom(room) {
  emit('join', room);
}

function refreshRooms() {
  loadRooms();
}

function closeModal() {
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
  border-radius: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
  width: 100%;
  max-width: 700px;
  max-height: 80vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 2px solid rgba(255, 255, 255, 0.1);
}

.modal-header {
  padding: 25px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 2px solid rgba(255, 255, 255, 0.1);
}

.modal-title {
  font-size: 24px;
  font-weight: bold;
  color: white;
  margin: 0;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.close-btn {
  background: rgba(255, 255, 255, 0.1);
  border: none;
  color: white;
  font-size: 24px;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: rotate(90deg);
}

.modal-body {
  padding: 25px;
  overflow-y: auto;
  flex: 1;
}

.loading-state {
  text-align: center;
  padding: 40px 20px;
}

.spinner {
  width: 50px;
  height: 50px;
  border: 4px solid rgba(255, 255, 255, 0.1);
  border-top-color: #667eea;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 20px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.loading-state p {
  color: rgba(255, 255, 255, 0.6);
  font-size: 16px;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
}

.empty-icon {
  font-size: 64px;
  display: block;
  margin-bottom: 20px;
}

.empty-title {
  color: white;
  font-size: 20px;
  font-weight: bold;
  margin-bottom: 10px;
}

.empty-subtitle {
  color: rgba(255, 255, 255, 0.6);
  font-size: 14px;
  margin-bottom: 30px;
}

.btn-create-new {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  padding: 15px 30px;
  border-radius: 12px;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s;
}

.btn-create-new:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
}

.rooms-list {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.room-card {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 15px;
  padding: 20px;
  transition: all 0.3s;
}

.room-card:hover {
  background: rgba(255, 255, 255, 0.08);
  border-color: rgba(102, 126, 234, 0.5);
  transform: translateX(5px);
}

.room-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.room-name {
  color: white;
  font-size: 18px;
  font-weight: bold;
}

.room-code {
  background: rgba(102, 126, 234, 0.2);
  color: #667eea;
  padding: 5px 12px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: bold;
  font-family: monospace;
}

.room-info {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 10px;
  margin-bottom: 15px;
}

.info-item {
  display: flex;
  align-items: center;
  gap: 8px;
}

.info-icon {
  font-size: 18px;
}

.info-text {
  color: rgba(255, 255, 255, 0.8);
  font-size: 14px;
}

.btn-join {
  width: 100%;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s;
}

.btn-join:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
}

.btn-join:disabled {
  background: rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.4);
  cursor: not-allowed;
}

.modal-footer {
  padding: 20px 25px;
  background: rgba(0, 0, 0, 0.2);
  display: flex;
  gap: 15px;
  border-top: 2px solid rgba(255, 255, 255, 0.1);
}

.btn-refresh {
  flex: 1;
  background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
  color: white;
  border: none;
  padding: 15px;
  border-radius: 12px;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s;
}

.btn-refresh:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 30px rgba(67, 233, 123, 0.4);
}

.btn-cancel {
  flex: 1;
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: none;
  padding: 15px;
  border-radius: 12px;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s;
}

.btn-cancel:hover {
  background: rgba(255, 255, 255, 0.15);
}

.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.modal-fade-enter-active .modal-container,
.modal-fade-leave-active .modal-container {
  transition: transform 0.3s;
}

.modal-fade-enter-from .modal-container,
.modal-fade-leave-to .modal-container {
  transform: scale(0.9);
}
</style>
