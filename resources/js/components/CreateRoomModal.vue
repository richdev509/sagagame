<template>
  <transition name="modal-fade">
    <div v-if="isVisible" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <!-- Header -->
        <div class="modal-header">
          <h2 class="modal-title">🎮 CRÉER UNE ROOM</h2>
          <button @click="closeModal" class="close-btn">✕</button>
        </div>

        <!-- Body -->
        <div class="modal-body">
          <!-- Mise en jeu -->
          <div class="form-group">
            <label class="form-label">
              <span class="label-icon">💰</span>
              MISE EN JEU
            </label>
            <input
              v-model.number="formData.bet"
              type="number"
              class="form-input bet-input"
              :placeholder="formData.gameType === 'custom' ? 'Min 150 coins (pas de max)' : 'Entre 20 et 1000 coins'"
              :min="formData.gameType === 'custom' ? 150 : 20"
              :max="formData.gameType === 'custom' ? undefined : 1000"
            />
            <div class="balance-info">
              <span class="available">Disponible: {{ userCoins }} 💰</span>
              <span v-if="formData.bet > userCoins" class="error-text">Solde insuffisant !</span>
              <span v-else-if="formData.gameType === 'custom' && formData.bet < 150" class="error-text">
                Mise minimale de 150 coins pour le mode personnalisé
              </span>
              <span v-else-if="formData.gameType !== 'custom' && (formData.bet < 20 || formData.bet > 1000)" class="error-text">
                Mise entre 20 et 1000 coins
              </span>
            </div>
            <p class="hint-text" v-if="formData.gameType !== 'custom'">
              <strong>Frais de table:</strong><br>
              • Mise &lt; 100: 4 coins (1 si nul)<br>
              • Mise ≥ 100: 8 coins (2 si nul)<br>
              • Mise ≥ 400: 15 coins (5 si nul)
            </p>
            <p class="hint-text" v-else>
              <strong>🎁 Mode personnalisé:</strong><br>
              • Pas de frais sur victoire !<br>
              • Frais uniquement sur match nul (1-5 coins)
            </p>
          </div>

          <!-- Type de partie -->
          <div class="form-group">
            <label class="form-label">
              <span class="label-icon">🎯</span>
              NIVEAU DE JEU
            </label>
            <div class="game-types">
              <button
                @click="formData.gameType = 'easy'"
                :class="['type-btn', { active: formData.gameType === 'easy' }]"
              >
                <span class="type-icon">⚡</span>
                <div class="type-info">
                  <span class="type-name">FACILE</span>
                  <span class="type-desc">3×3 classique - 3 alignés</span>
                </div>
              </button>
              <button
                @click="formData.gameType = 'advanced'"
                :class="['type-btn', { active: formData.gameType === 'advanced' }]"
              >
                <span class="type-icon">🔥</span>
                <div class="type-info">
                  <span class="type-name">AVANCÉ</span>
                  <span class="type-desc">3×3→7×7 - Gains x3 à x7</span>
                </div>
              </button>
              <button
                @click="formData.gameType = 'custom'"
                :class="['type-btn', { active: formData.gameType === 'custom' }]"
              >
                <span class="type-icon">🎨</span>
                <div class="type-info">
                  <span class="type-name">PERSONNALISÉ</span>
                  <span class="type-desc">7×7→10×10 - Power-ups disponibles</span>
                </div>
              </button>
              <button
                @click="formData.gameType = 'classic'"
                :class="['type-btn', { active: formData.gameType === 'classic' }]"
              >
                <span class="type-icon">🏛️</span>
                <div class="type-info">
                  <span class="type-name">CLASSIC</span>
                  <span class="type-desc">25×25 - Grille scrollable géante</span>
                </div>
              </button>
            </div>
          </div>

          <!-- Taille de grille (mode personnalisé uniquement) -->
          <div v-if="formData.gameType === 'custom'" class="form-group">
            <div class="custom-mode-warning">
              <span class="warning-icon">⚠️</span>
              <div class="warning-text">
                <strong>Mode Premium</strong>
                <p>Nécessite au moins 1 objet dans ton inventaire</p>
                <p>Mise minimale : 150 coins (pas de limite max)</p>
                <p class="bonus-info">🎁 Aucun frais de table sur victoire !</p>
              </div>
            </div>
            <label class="form-label">
              <span class="label-icon">📐</span>
              TAILLE DE GRILLE
            </label>
            <select v-model.number="formData.customGridSize" class="form-select">
              <option :value="7">7×7 (49 cases)</option>
              <option :value="8">8×8 (64 cases)</option>
              <option :value="9">9×9 (81 cases)</option>
              <option :value="10">10×10 (100 cases)</option>
            </select>
            <p class="hint-text">Plus la grille est grande, plus la partie est stratégique</p>
          </div>

          <!-- Temps limite (mode avancé ou personnalisé) -->
          <div v-if="false" class="form-group">
            <label class="form-label">
              <span class="label-icon">⏱️</span>
              TEMPS LIMITE
            </label>
            <select v-model.number="formData.timeLimit" class="form-select">
              <option :value="180">3 minutes</option>
              <option :value="300">5 minutes</option>
              <option :value="420">7 minutes</option>
              <option :value="600">10 minutes</option>
            </select>
            <p class="hint-text">Si le temps expire, le joueur avec le plus de symboles gagne</p>
          </div>

          <!-- Taille de grille -->
          <div class="form-group" v-if="false">
            <label class="form-label">TAILLE DE GRILLE</label>
            <div class="grid-sizes">
              <button
                @click="formData.gridSize = '3x3'"
                :class="['grid-btn', { active: formData.gridSize === '3x3' }]"
              >
                <span class="grid-icon">⬜</span>
                <div class="grid-info">
                  <span class="grid-name">3×3</span>
                  <span class="grid-desc">CLASSIQUE</span>
                </div>
              </button>
              <button
                @click="formData.gridSize = '4x4'"
                :class="['grid-btn', { active: formData.gridSize === '4x4' }]"
              >
                <span class="grid-icon">⬛</span>
                <div class="grid-info">
                  <span class="grid-name">4×4</span>
                  <span class="grid-desc">AVANCÉE</span>
                </div>
              </button>
            </div>
          </div>

          <!-- Choix du symbole -->
          <div class="form-group">
            <label class="form-label">CHOISISSEZ VOTRE SYMBOLE</label>
            <div class="symbol-choice">
              <button
                @click="formData.symbol = 'X'"
                :class="['symbol-card', { selected: formData.symbol === 'X' }]"
              >
                <div class="symbol-display">✕</div>
                <div class="symbol-name">CROIX</div>
              </button>
              <button
                @click="formData.symbol = 'O'"
                :class="['symbol-card', { selected: formData.symbol === 'O' }]"
              >
                <div class="symbol-display">○</div>
                <div class="symbol-name">ROND</div>
              </button>
            </div>
          </div>

          <!-- Mode Room -->
          <div class="form-group">
            <label class="form-label">MODE DE LA ROOM</label>
            <div class="room-mode">
              <button
                @click="formData.isPrivate = false"
                :class="['mode-btn', { active: !formData.isPrivate }]"
              >
                <span class="mode-icon">🔓</span>
                <div class="mode-info">
                  <div class="mode-title">PUBLIQUE</div>
                  <div class="mode-desc">Visible par tous</div>
                </div>
              </button>
              <button
                @click="formData.isPrivate = true"
                :class="['mode-btn', { active: formData.isPrivate }]"
              >
                <span class="mode-icon">🔐</span>
                <div class="mode-info">
                  <div class="mode-title">PRIVÉE</div>
                  <div class="mode-desc">Code requis</div>
                </div>
              </button>
            </div>
            <div v-if="formData.isPrivate" class="room-code">
              <span class="code-label">CODE DE LA ROOM:</span>
              <span class="code-value">{{ roomCode }}</span>
              <button @click="copyCode" class="copy-btn" title="Copier le code">📋</button>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="modal-footer">
          <div class="bet-summary">
            Mise: <span class="bet-amount">{{ formData.bet || 0 }} 💰</span>
          </div>
          <div class="footer-actions">
            <button @click="closeModal" class="btn-cancel">ANNULER</button>
            <button @click="createRoom" :disabled="!isFormValid" class="btn-create">
              <span class="btn-text">CRÉER LA ROOM</span>
              <div class="btn-particles"></div>
            </button>
          </div>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  isVisible: {
    type: Boolean,
    default: false
  },
  userCoins: {
    type: Number,
    default: 500
  }
});

const emit = defineEmits(['close', 'create']);

const formData = ref({
  playerName: '',
  bet: 50,
  gameType: 'easy',
  customGridSize: 7,
  timeLimit: 300,
  gridSize: '3x3',
  symbol: 'X',
  isPrivate: false
});

const gameTypes = [
  { value: 'easy', icon: '⚡', name: 'FACILE', desc: '3×3 classique' },
  { value: 'advanced', icon: '🔥', name: 'AVANCÉ', desc: 'Upgrade grille' }
];

const roomCode = ref(generateRoomCode());

function generateRoomCode() {
  return Math.floor(100000 + Math.random() * 900000).toString();
}

watch(() => formData.value.isPrivate, (isPrivate) => {
  if (isPrivate) {
    roomCode.value = generateRoomCode();
  }
});

const isFormValid = computed(() => {
  if (formData.value.gameType === 'custom') {
    return formData.value.bet >= 150 && formData.value.bet <= props.userCoins;
  }
  return formData.value.bet >= 20 &&
         formData.value.bet <= 1000 &&
         formData.value.bet <= props.userCoins;
});

function closeModal() {
  emit('close');
}

function createRoom() {
  if (!isFormValid.value) return;

  const roomData = {
    ...formData.value,
    roomCode: formData.value.isPrivate ? roomCode.value : null
  };

  // Inclure customGridSize si mode custom
  if (formData.value.gameType === 'custom') {
    roomData.customGridSize = formData.value.customGridSize;
  }

  emit('create', roomData);
}

function copyCode() {
  navigator.clipboard.writeText(roomCode.value);
  // TODO: Afficher un toast de confirmation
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
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  padding: 20px 25px;
  border-radius: 23px 23px 0 0;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
  overflow: hidden;
}

.modal-header::before {
  content: '';
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
  animation: shine 3s infinite;
}

@keyframes shine {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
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
  border-color: #00f260;
  background: rgba(255, 255, 255, 0.08);
  box-shadow: 0 0 20px rgba(0, 242, 96, 0.3);
}

.form-input::placeholder {
  color: rgba(255, 255, 255, 0.4);
}

.form-select {
  width: 100%;
  padding: 12px 16px;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  color: white;
  font-size: 0.95rem;
  transition: all 0.3s;
  font-weight: 600;
  cursor: pointer;
}

.form-select:focus {
  outline: none;
  border-color: #00f260;
  background: rgba(255, 255, 255, 0.08);
  box-shadow: 0 0 20px rgba(0, 242, 96, 0.3);
}

.form-select option {
  background: #1a1a2e;
  color: white;
}

.hint-text {
  margin-top: 8px;
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.6);
  font-style: italic;
}

.custom-mode-warning {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  background: linear-gradient(135deg, rgba(255, 193, 7, 0.15) 0%, rgba(255, 152, 0, 0.15) 100%);
  border: 2px solid rgba(255, 193, 7, 0.5);
  border-radius: 12px;
  padding: 15px;
  margin-bottom: 15px;
}

.warning-icon {
  font-size: 1.8rem;
  flex-shrink: 0;
}

.warning-text {
  flex: 1;
}

.warning-text strong {
  color: #ffc107;
  font-size: 0.95rem;
  display: block;
  margin-bottom: 5px;
}

.warning-text p {
  margin: 3px 0;
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.8);
}

.warning-text .bonus-info {
  color: #43e97b;
  font-weight: 700;
  margin-top: 8px;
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

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

/* Game Types */
.game-types {
  display: flex;
  gap: 10px;
  overflow-x: auto;
  padding-bottom: 10px;
  scrollbar-width: thin;
  scrollbar-color: rgba(0, 242, 96, 0.5) rgba(255, 255, 255, 0.1);
}

.game-types::-webkit-scrollbar {
  height: 6px;
}

.game-types::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 3px;
}

.game-types::-webkit-scrollbar-thumb {
  background: linear-gradient(90deg, #00f260 0%, #0575e6 100%);
  border-radius: 3px;
}

.type-btn {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  padding: 12px 15px;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
  min-width: 180px;
}

.type-btn:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 255, 255, 0.1);
}

.type-btn.active {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  border-color: rgba(255, 255, 255, 0.3);
  box-shadow: 0 4px 15px rgba(240, 147, 251, 0.5);
  transform: translateY(-2px);
}

.type-icon {
  font-size: 1.8rem;
  flex-shrink: 0;
}

.type-info {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  flex: 1;
}

.type-name {
  color: white;
  font-weight: 700;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
  line-height: 1.2;
}

.type-desc {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.7rem;
  margin-top: 2px;
}

/* Grid Sizes */
.grid-sizes {
  display: flex;
  gap: 10px;
}

.grid-btn {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  padding: 12px 15px;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
}

.grid-btn:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 255, 255, 0.1);
}

.grid-btn.active {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  border-color: rgba(255, 255, 255, 0.3);
  box-shadow: 0 4px 15px rgba(79, 172, 254, 0.5);
  transform: translateY(-2px);
}

.grid-icon {
  font-size: 1.8rem;
  flex-shrink: 0;
}

.grid-info {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  flex: 1;
}

.grid-name {
  color: white;
  font-weight: 700;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
  line-height: 1.2;
}

.grid-desc {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.7rem;
  margin-top: 2px;
}

/* Symbol Choice */
.symbol-choice {
  display: flex;
  gap: 12px;
}

.symbol-card {
  background: rgba(255, 255, 255, 0.05);
  border: 3px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  padding: 20px;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  flex: 1;
}

.symbol-card:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: scale(1.03);
  box-shadow: 0 4px 12px rgba(255, 255, 255, 0.1);
}

.symbol-card.selected {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  border-color: rgba(255, 255, 255, 0.3);
  box-shadow: 0 6px 20px rgba(0, 242, 96, 0.5);
  animation: glow-pulse 2s infinite;
  transform: scale(1.03);
}

@keyframes glow-pulse {
  0%, 100% {
    box-shadow: 0 6px 20px rgba(0, 242, 96, 0.5);
  }
  50% {
    box-shadow: 0 6px 25px rgba(0, 242, 96, 0.7);
  }
}

.symbol-display {
  font-size: 3rem;
  color: white;
  font-weight: 700;
  text-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
}

.symbol-name {
  color: white;
  font-weight: 700;
  font-size: 0.8rem;
  letter-spacing: 0.5px;
}

/* Room Mode */
.room-mode {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.mode-btn {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  padding: 12px;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 10px;
}

.mode-btn:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateY(-2px);
}

.mode-btn.active {
  background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
  border-color: rgba(255, 255, 255, 0.3);
  box-shadow: 0 4px 15px rgba(250, 112, 154, 0.4);
}

.mode-icon {
  font-size: 1.5rem;
}

.mode-info {
  text-align: left;
}

.mode-title {
  color: white;
  font-weight: 700;
  font-size: 0.8rem;
  letter-spacing: 0.5px;
}

.mode-desc {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.65rem;
}

.room-code {
  margin-top: 12px;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.2);
  border-radius: 10px;
  padding: 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.code-label {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.75rem;
  font-weight: 600;
}

.code-value {
  color: white;
  font-size: 1.2rem;
  font-weight: 900;
  letter-spacing: 2px;
  font-family: 'Courier New', monospace;
  text-shadow: 0 2px 10px rgba(255, 255, 255, 0.3);
}

.copy-btn {
  background: rgba(255, 255, 255, 0.1);
  border: none;
  color: white;
  padding: 6px 10px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 1rem;
  transition: all 0.3s;
}

.copy-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: scale(1.1);
}

/* Footer */
.modal-footer {
  padding: 20px 25px;
  background: rgba(0, 0, 0, 0.3);
  border-radius: 0 0 23px 23px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.bet-summary {
  color: white;
  font-size: 1rem;
  text-align: center;
  margin-bottom: 12px;
  font-weight: 600;
}

.bet-amount {
  color: #ffd700;
  font-weight: 900;
  font-size: 1.2rem;
  text-shadow: 0 2px 10px rgba(255, 215, 0, 0.5);
}

.footer-actions {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 12px;
}

.btn-cancel,
.btn-create {
  padding: 12px 20px;
  border: none;
  border-radius: 10px;
  font-weight: 900;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  letter-spacing: 0.5px;
}

.btn-cancel {
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.btn-cancel:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-2px);
}

.btn-create {
  background: linear-gradient(135deg, #00f260 0%, #0575e6 100%);
  color: white;
  position: relative;
  overflow: hidden;
  box-shadow: 0 4px 15px rgba(0, 242, 96, 0.4);
}

.btn-create:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(0, 242, 96, 0.6);
}

.btn-create:active:not(:disabled) {
  transform: translateY(0);
}

.btn-create:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-create::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 0;
  height: 0;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  transform: translate(-50%, -50%);
  transition: width 0.6s, height 0.6s;
}

.btn-create:active:not(:disabled)::before {
  width: 300px;
  height: 300px;
}

.btn-text {
  position: relative;
  z-index: 1;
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

.modal-fade-leave-active .modal-container {
  animation: modal-bounce 0.3s ease reverse;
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
    font-size: 1.3rem;
  }

  .modal-body {
    padding: 20px;
  }

  .game-types {
    grid-template-columns: 1fr;
  }

  .symbol-choice {
    grid-template-columns: 1fr;
  }

  .room-mode {
    grid-template-columns: 1fr;
  }

  .footer-actions {
    grid-template-columns: 1fr;
  }

  .btn-cancel {
    order: 2;
  }

  .btn-create {
    order: 1;
  }
}

/* Scrollbar */
.modal-container::-webkit-scrollbar {
  width: 8px;
}

.modal-container::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.05);
}

.modal-container::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.2);
  border-radius: 4px;
}

.modal-container::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.3);
}
</style>
