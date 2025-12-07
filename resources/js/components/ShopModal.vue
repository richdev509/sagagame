<template>
  <transition name="modal-fade">
    <div v-if="isVisible" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <!-- Header -->
        <div class="modal-header">
          <h2 class="modal-title">🏪 BOUTIQUE DE POWER-UPS</h2>
          <button @click="closeModal" class="close-btn">✕</button>
        </div>

        <!-- User info -->
        <div class="user-info-bar">
          <div class="coins-display">
            <span class="coins-icon">💰</span>
            <span class="coins-amount">{{ userCoins }}</span>
            <span class="coins-label">coins</span>
          </div>
          <div class="inventory-link" @click="openInventory">
            <span class="inventory-icon">🎒</span>
            <span>Mon inventaire</span>
            <span v-if="totalInventoryItems > 0" class="badge">{{ totalInventoryItems }}</span>
          </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="loading-state">
          <div class="spinner"></div>
          <p>Chargement de la boutique...</p>
        </div>

        <!-- Power-ups grid -->
        <div v-else class="modal-body">
          <div v-if="powerUpsByType.attack.length > 0" class="category-section">
            <h3 class="category-title">⚔️ ATTAQUE</h3>
            <div class="power-ups-grid">
              <div
                v-for="powerUp in powerUpsByType.attack"
                :key="powerUp.id"
                class="power-up-card attack"
              >
                <div class="power-up-icon">{{ powerUp.icon }}</div>
                <h4 class="power-up-name">{{ powerUp.name }}</h4>
                <p class="power-up-desc">{{ powerUp.description }}</p>
                <div v-if="powerUp.usage_limit" class="usage-limit-badge">
                  {{ powerUp.usage_limit }}× par match
                </div>
                <div class="power-up-footer">
                  <div class="price">
                    <span class="price-amount">{{ powerUp.price }}</span>
                    <span class="price-icon">💰</span>
                  </div>
                  <button
                    @click="purchasePowerUp(powerUp)"
                    :disabled="!powerUp.is_active || userCoins < powerUp.price || purchasing"
                    class="buy-btn"
                    :class="{ 'coming-soon': !powerUp.is_active }"
                  >
                    {{ !powerUp.is_active ? 'À VENIR' : (purchasing === powerUp.id ? 'Achat...' : 'ACHETER') }}
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="powerUpsByType.defense.length > 0" class="category-section">
            <h3 class="category-title">🛡️ DÉFENSE</h3>
            <div class="power-ups-grid">
              <div
                v-for="powerUp in powerUpsByType.defense"
                :key="powerUp.id"
                class="power-up-card defense"
              >
                <div class="power-up-icon">{{ powerUp.icon }}</div>
                <h4 class="power-up-name">{{ powerUp.name }}</h4>
                <p class="power-up-desc">{{ powerUp.description }}</p>
                <div v-if="powerUp.usage_limit" class="usage-limit-badge">
                  {{ powerUp.usage_limit }}× par match
                </div>
                <div class="power-up-footer">
                  <div class="price">
                    <span class="price-amount">{{ powerUp.price }}</span>
                    <span class="price-icon">💰</span>
                  </div>
                  <button
                    @click="purchasePowerUp(powerUp)"
                    :disabled="!powerUp.is_active || userCoins < powerUp.price || purchasing"
                    class="buy-btn"
                    :class="{ 'coming-soon': !powerUp.is_active }"
                  >
                    {{ !powerUp.is_active ? 'À VENIR' : (purchasing === powerUp.id ? 'Achat...' : 'ACHETER') }}
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="powerUpsByType.special.length > 0" class="category-section">
            <h3 class="category-title">✨ SPÉCIAUX</h3>
            <div class="power-ups-grid">
              <div
                v-for="powerUp in powerUpsByType.special"
                :key="powerUp.id"
                class="power-up-card special"
              >
                <div class="power-up-icon">{{ powerUp.icon }}</div>
                <h4 class="power-up-name">{{ powerUp.name }}</h4>
                <p class="power-up-desc">{{ powerUp.description }}</p>
                <div v-if="powerUp.usage_limit" class="usage-limit-badge">
                  {{ powerUp.usage_limit }}× par match
                </div>
                <div class="power-up-footer">
                  <div class="price">
                    <span class="price-amount">{{ powerUp.price }}</span>
                    <span class="price-icon">💰</span>
                  </div>
                  <button
                    @click="purchasePowerUp(powerUp)"
                    :disabled="!powerUp.is_active || userCoins < powerUp.price || purchasing"
                    class="buy-btn"
                    :class="{ 'coming-soon': !powerUp.is_active }"
                  >
                    {{ !powerUp.is_active ? 'À VENIR' : (purchasing === powerUp.id ? 'Achat...' : 'ACHETER') }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Toast notification -->
        <transition name="toast-fade">
          <div v-if="toast.show" :class="['toast', toast.type]">
            {{ toast.message }}
          </div>
        </transition>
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
    default: 0
  }
});

const emit = defineEmits(['close', 'purchase-success', 'open-inventory']);

const powerUps = ref([]);
const loading = ref(false);
const purchasing = ref(null);
const totalInventoryItems = ref(0);
const toast = ref({
  show: false,
  message: '',
  type: 'success'
});

const powerUpsByType = computed(() => {
  return {
    attack: powerUps.value.filter(p => p.type === 'attack'),
    defense: powerUps.value.filter(p => p.type === 'defense'),
    special: powerUps.value.filter(p => p.type === 'special')
  };
});

// Charger les power-ups quand le modal s'ouvre
watch(() => props.isVisible, (visible) => {
  if (visible) {
    loadPowerUps();
    loadInventoryCount();
  }
});

async function loadPowerUps() {
  loading.value = true;
  try {
    const response = await fetch('/api/power-ups', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    if (response.ok) {
      const data = await response.json();
      powerUps.value = data.power_ups;
    } else {
      showToast('Erreur lors du chargement de la boutique', 'error');
    }
  } catch (error) {
    showToast('Erreur lors du chargement de la boutique', 'error');
  } finally {
    loading.value = false;
  }
}

async function loadInventoryCount() {
  try {
    const response = await fetch('/api/power-ups/inventory', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    if (response.ok) {
      const data = await response.json();
      totalInventoryItems.value = data.total_items;
    }
  } catch (error) {
    console.error('Erreur chargement inventaire:', error);
  }
}

async function purchasePowerUp(powerUp) {
  if (purchasing.value) return;

  purchasing.value = powerUp.id;

  try {
    const response = await fetch(`/api/power-ups/${powerUp.id}/purchase`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({ quantity: 1 })
    });

    const data = await response.json();

    if (response.ok) {
      showToast(`${powerUp.icon} ${data.message}`, 'success');
      emit('purchase-success', data);
      loadInventoryCount();
    } else {
      const message = data.message || 'Erreur lors de l\'achat';
      showToast(message, 'error');
    }
  } catch (error) {
    showToast('Erreur lors de l\'achat', 'error');
  } finally {
    purchasing.value = null;
  }
}

function showToast(message, type = 'success') {
  toast.value = { show: true, message, type };
  setTimeout(() => {
    toast.value.show = false;
  }, 3000);
}

function openInventory() {
  emit('open-inventory');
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
  border-radius: 25px;
  max-width: 900px;
  width: 100%;
  max-height: 90vh;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
  border: 2px solid rgba(255, 255, 255, 0.1);
  display: flex;
  flex-direction: column;
}

.modal-header {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  padding: 20px 25px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-title {
  font-size: 1.5rem;
  font-weight: 800;
  color: white;
  margin: 0;
}

.close-btn {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  font-size: 1.5rem;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  cursor: pointer;
  transition: all 0.3s;
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: rotate(90deg);
}

.user-info-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 25px;
  background: rgba(0, 0, 0, 0.3);
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.coins-display {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 1.1rem;
  font-weight: 700;
}

.coins-icon {
  font-size: 1.4rem;
}

.coins-amount {
  color: #43e97b;
}

.coins-label {
  color: rgba(255, 255, 255, 0.7);
}

.inventory-link {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 15px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  cursor: pointer;
  transition: all 0.3s;
  position: relative;
}

.inventory-link:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: translateY(-2px);
}

.inventory-icon {
  font-size: 1.2rem;
}

.badge {
  background: #ff4757;
  color: white;
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 700;
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px;
  color: rgba(255, 255, 255, 0.7);
}

.spinner {
  width: 50px;
  height: 50px;
  border: 4px solid rgba(255, 255, 255, 0.1);
  border-top-color: #f093fb;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 20px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.modal-body {
  flex: 1;
  overflow-y: auto;
  padding: 25px;
}

.category-section {
  margin-bottom: 30px;
}

.category-title {
  font-size: 1.2rem;
  font-weight: 700;
  color: white;
  margin-bottom: 15px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.power-ups-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  gap: 15px;
}

.power-up-card {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 15px;
  padding: 20px;
  border: 2px solid transparent;
  transition: all 0.3s;
}

.power-up-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.power-up-card.attack {
  border-color: rgba(255, 71, 87, 0.3);
}

.power-up-card.attack:hover {
  border-color: rgba(255, 71, 87, 0.6);
  background: rgba(255, 71, 87, 0.1);
}

.power-up-card.defense {
  border-color: rgba(67, 233, 123, 0.3);
}

.power-up-card.defense:hover {
  border-color: rgba(67, 233, 123, 0.6);
  background: rgba(67, 233, 123, 0.1);
}

.power-up-card.special {
  border-color: rgba(240, 147, 251, 0.3);
}

.power-up-card.special:hover {
  border-color: rgba(240, 147, 251, 0.6);
  background: rgba(240, 147, 251, 0.1);
}

.power-up-icon {
  font-size: 3rem;
  text-align: center;
  margin-bottom: 10px;
}

.power-up-name {
  font-size: 1.1rem;
  font-weight: 700;
  color: white;
  text-align: center;
  margin-bottom: 10px;
}

.power-up-desc {
  font-size: 0.85rem;
  color: rgba(255, 255, 255, 0.7);
  text-align: center;
  margin-bottom: 15px;
  min-height: 40px;
}

.usage-limit-badge {
  text-align: center;
  padding: 4px 12px;
  background: rgba(255, 193, 7, 0.2);
  border: 1px solid rgba(255, 193, 7, 0.5);
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
  color: #ffc107;
  margin-bottom: 10px;
  display: inline-block;
  width: fit-content;
  margin-left: auto;
  margin-right: auto;
}

.power-up-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.price {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 1.1rem;
  font-weight: 700;
  color: #43e97b;
}

.buy-btn {
  padding: 8px 16px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border: none;
  border-radius: 10px;
  color: white;
  font-weight: 700;
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.3s;
}

.buy-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.buy-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.buy-btn.coming-soon {
  background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
  opacity: 0.8;
}

.buy-btn.coming-soon:hover {
  transform: none;
  box-shadow: none;
}

.toast {
  position: fixed;
  bottom: 30px;
  right: 30px;
  padding: 15px 25px;
  border-radius: 10px;
  color: white;
  font-weight: 600;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
  z-index: 2000;
}

.toast.success {
  background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.toast.error {
  background: linear-gradient(135deg, #ff4757 0%, #ff6348 100%);
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: all 0.3s;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(20px);
}

.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

/* Scrollbar styling */
.modal-body::-webkit-scrollbar {
  width: 8px;
}

.modal-body::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 10px;
}

.modal-body::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.2);
  border-radius: 10px;
}

.modal-body::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.3);
}
</style>
