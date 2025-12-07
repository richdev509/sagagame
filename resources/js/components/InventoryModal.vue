<template>
  <transition name="modal-fade">
    <div v-if="isVisible" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <!-- Header -->
        <div class="modal-header">
          <h2 class="modal-title">🎒 MON INVENTAIRE</h2>
          <button @click="closeModal" class="close-btn">✕</button>
        </div>

        <!-- Info bar -->
        <div class="info-bar">
          <div class="total-items">
            <span class="icon">📦</span>
            <span class="label">Total d'objets:</span>
            <span class="value">{{ totalItems }}</span>
          </div>
          <button @click="openShop" class="shop-btn">
            <span class="shop-icon">🏪</span>
            <span>Boutique</span>
          </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="loading-state">
          <div class="spinner"></div>
          <p>Chargement de l'inventaire...</p>
        </div>

        <!-- Empty state -->
        <div v-else-if="inventory.length === 0" class="empty-state">
          <div class="empty-icon">🎒</div>
          <h3>Inventaire vide</h3>
          <p>Tu n'as pas encore d'objets.</p>
          <p>Visite la boutique pour acheter des power-ups !</p>
          <button @click="openShop" class="btn-shop">
            🏪 Visiter la boutique
          </button>
        </div>

        <!-- Inventory grid -->
        <div v-else class="modal-body">
          <div v-if="inventoryByType.attack.length > 0" class="category-section">
            <h3 class="category-title">⚔️ ATTAQUE</h3>
            <div class="inventory-grid">
              <div
                v-for="item in inventoryByType.attack"
                :key="item.id"
                class="inventory-item attack"
              >
                <div class="item-badge">{{ item.quantity }}</div>
                <div class="item-icon">{{ item.icon }}</div>
                <h4 class="item-name">{{ item.name }}</h4>
                <p class="item-desc">{{ item.description }}</p>
              </div>
            </div>
          </div>

          <div v-if="inventoryByType.defense.length > 0" class="category-section">
            <h3 class="category-title">🛡️ DÉFENSE</h3>
            <div class="inventory-grid">
              <div
                v-for="item in inventoryByType.defense"
                :key="item.id"
                class="inventory-item defense"
              >
                <div class="item-badge">{{ item.quantity }}</div>
                <div class="item-icon">{{ item.icon }}</div>
                <h4 class="item-name">{{ item.name }}</h4>
                <p class="item-desc">{{ item.description }}</p>
              </div>
            </div>
          </div>

          <div v-if="inventoryByType.special.length > 0" class="category-section">
            <h3 class="category-title">✨ SPÉCIAUX</h3>
            <div class="inventory-grid">
              <div
                v-for="item in inventoryByType.special"
                :key="item.id"
                class="inventory-item special"
              >
                <div class="item-badge">{{ item.quantity }}</div>
                <div class="item-icon">{{ item.icon }}</div>
                <h4 class="item-name">{{ item.name }}</h4>
                <p class="item-desc">{{ item.description }}</p>
              </div>
            </div>
          </div>

          <div class="inventory-note">
            <span class="note-icon">💡</span>
            <p>Utilise tes power-ups dans les parties en mode <strong>PERSONNALISÉ</strong> (grilles 7×7 à 10×10)</p>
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
  }
});

const emit = defineEmits(['close', 'open-shop']);

const inventory = ref([]);
const loading = ref(false);

const totalItems = computed(() => {
  return inventory.value.reduce((sum, item) => sum + item.quantity, 0);
});

const inventoryByType = computed(() => {
  return {
    attack: inventory.value.filter(item => item.type === 'attack'),
    defense: inventory.value.filter(item => item.type === 'defense'),
    special: inventory.value.filter(item => item.type === 'special')
  };
});

// Charger l'inventaire quand le modal s'ouvre
watch(() => props.isVisible, (visible) => {
  if (visible) {
    loadInventory();
  }
});

async function loadInventory() {
  loading.value = true;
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
      inventory.value = data.inventory;
    }
  } catch (error) {
    console.error('Erreur chargement inventaire:', error);
  } finally {
    loading.value = false;
  }
}

function openShop() {
  emit('open-shop');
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
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

.info-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 25px;
  background: rgba(0, 0, 0, 0.3);
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.total-items {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 1rem;
}

.total-items .icon {
  font-size: 1.3rem;
}

.total-items .label {
  color: rgba(255, 255, 255, 0.7);
}

.total-items .value {
  color: #43e97b;
  font-weight: 700;
  font-size: 1.2rem;
}

.shop-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 15px;
  background: rgba(255, 255, 255, 0.1);
  border: none;
  border-radius: 20px;
  color: white;
  cursor: pointer;
  transition: all 0.3s;
}

.shop-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: translateY(-2px);
}

.shop-icon {
  font-size: 1.2rem;
}

.loading-state,
.empty-state {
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
  border-top-color: #667eea;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 20px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-icon {
  font-size: 5rem;
  margin-bottom: 20px;
  opacity: 0.5;
}

.empty-state h3 {
  font-size: 1.5rem;
  color: white;
  margin-bottom: 10px;
}

.empty-state p {
  margin: 5px 0;
  color: rgba(255, 255, 255, 0.6);
}

.btn-shop {
  margin-top: 25px;
  padding: 12px 30px;
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  border: none;
  border-radius: 25px;
  color: white;
  font-weight: 700;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s;
}

.btn-shop:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 30px rgba(240, 147, 251, 0.4);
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

.inventory-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  gap: 15px;
}

.inventory-item {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 15px;
  padding: 20px;
  border: 2px solid transparent;
  position: relative;
  transition: all 0.3s;
}

.inventory-item:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.inventory-item.attack {
  border-color: rgba(255, 71, 87, 0.3);
}

.inventory-item.attack:hover {
  border-color: rgba(255, 71, 87, 0.6);
  background: rgba(255, 71, 87, 0.1);
}

.inventory-item.defense {
  border-color: rgba(67, 233, 123, 0.3);
}

.inventory-item.defense:hover {
  border-color: rgba(67, 233, 123, 0.6);
  background: rgba(67, 233, 123, 0.1);
}

.inventory-item.special {
  border-color: rgba(240, 147, 251, 0.3);
}

.inventory-item.special:hover {
  border-color: rgba(240, 147, 251, 0.6);
  background: rgba(240, 147, 251, 0.1);
}

.item-badge {
  position: absolute;
  top: 10px;
  right: 10px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  width: 35px;
  height: 35px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.9rem;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
}

.item-icon {
  font-size: 3rem;
  text-align: center;
  margin-bottom: 10px;
}

.item-name {
  font-size: 1.1rem;
  font-weight: 700;
  color: white;
  text-align: center;
  margin-bottom: 10px;
}

.item-desc {
  font-size: 0.85rem;
  color: rgba(255, 255, 255, 0.7);
  text-align: center;
  min-height: 40px;
}

.inventory-note {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  background: rgba(102, 126, 234, 0.1);
  border: 2px solid rgba(102, 126, 234, 0.3);
  border-radius: 12px;
  padding: 15px;
  margin-top: 20px;
}

.note-icon {
  font-size: 1.5rem;
  flex-shrink: 0;
}

.inventory-note p {
  color: rgba(255, 255, 255, 0.8);
  margin: 0;
  line-height: 1.5;
}

.inventory-note strong {
  color: #667eea;
  font-weight: 700;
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
