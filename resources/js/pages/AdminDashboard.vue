<template>
  <div class="dashboard-page">
    <!-- Navbar -->
    <div class="admin-navbar">
      <div class="nav-brand">
        <h2>🎮 JEXU Admin</h2>
      </div>
      <div class="nav-menu">
        <button
          @click="emit('navigate', 'dashboard')"
          :class="['nav-btn', { active: true }]"
        >
          📊 Dashboard
        </button>
        <button
          @click="emit('navigate', 'settings')"
          class="nav-btn"
        >
          ⚙️ Paramètres
        </button>
        <button
          @click="emit('navigate', 'game-rules')"
          class="nav-btn"
        >
          🎯 Règles & Primes
        </button>
      </div>
      <div class="nav-user">
        <span class="admin-name">👤 {{ admin.username }}</span>
        <button @click="emit('logout')" class="btn-logout">Déconnexion</button>
      </div>
    </div>

    <!-- Content -->
    <div class="dashboard-content">
      <h1 class="page-title">Tableau de bord</h1>

      <!-- Loading -->
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <p>Chargement des statistiques...</p>
      </div>

      <!-- Stats Grid -->
      <div v-else class="stats-grid">
        <!-- Utilisateurs -->
        <div class="stat-card">
          <div class="stat-icon">👥</div>
          <div class="stat-content">
            <h3>Utilisateurs</h3>
            <div class="stat-number">{{ stats?.users?.total || 0 }}</div>
            <div class="stat-detail">
              {{ stats?.users?.active || 0 }} actifs (7 jours)
            </div>
          </div>
        </div>

        <!-- Parties -->
        <div class="stat-card">
          <div class="stat-icon">🎮</div>
          <div class="stat-content">
            <h3>Parties</h3>
            <div class="stat-number">{{ stats?.games?.total || 0 }}</div>
            <div class="stat-detail">
              {{ stats?.games?.active || 0 }} en cours
            </div>
          </div>
        </div>

        <!-- Revenus -->
        <div class="stat-card highlight">
          <div class="stat-icon">💰</div>
          <div class="stat-content">
            <h3>Revenus</h3>
            <div class="stat-number">${{ formatMoney(stats?.payments?.total_revenue) }}</div>
            <div class="stat-detail">
              {{ stats?.payments?.total_purchases || 0 }} achats complétés
            </div>
          </div>
        </div>

        <!-- Coins -->
        <div class="stat-card">
          <div class="stat-icon">🪙</div>
          <div class="stat-content">
            <h3>Coins en circulation</h3>
            <div class="stat-number">{{ formatNumber(stats?.coins?.total_in_circulation) }}</div>
            <div class="stat-detail">
              {{ formatNumber(stats?.coins?.total_distributed) }} distribués
            </div>
          </div>
        </div>
      </div>

      <!-- Payment Methods -->
      <div v-if="!loading" class="payment-section">
        <h2 class="section-title">Méthodes de paiement</h2>
        <div class="payment-grid">
          <div
            v-for="method in stats?.payments?.by_method"
            :key="method.payment_method"
            class="payment-card"
          >
            <h3>{{ method.payment_method === 'stripe' ? '💳 Stripe' : '📱 MonCash' }}</h3>
            <div class="payment-stats">
              <div class="payment-stat">
                <span class="label">Transactions:</span>
                <span class="value">{{ method.count }}</span>
              </div>
              <div class="payment-stat">
                <span class="label">Total:</span>
                <span class="value">${{ formatMoney(method.total) }}</span>
              </div>
              <div class="payment-stat">
                <span class="label">Moyenne:</span>
                <span class="value">${{ formatMoney(method.average) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Purchases -->
      <div v-if="!loading" class="recent-section">
        <h2 class="section-title">Achats récents</h2>
        <div class="table-container">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Utilisateur</th>
                <th>Coins</th>
                <th>Montant</th>
                <th>Méthode</th>
                <th>Statut</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="purchase in recent?.purchases" :key="purchase.id">
                <td>#{{ purchase.id }}</td>
                <td>{{ purchase.user?.username || 'N/A' }}</td>
                <td>🪙 {{ purchase.coins_amount }}</td>
                <td>{{ purchase.price }} {{ purchase.currency }}</td>
                <td>
                  <span :class="['badge', purchase.payment_method]">
                    {{ purchase.payment_method }}
                  </span>
                </td>
                <td>
                  <span :class="['status', purchase.status]">
                    {{ purchase.status }}
                  </span>
                </td>
                <td>{{ formatDate(purchase.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const props = defineProps({
  admin: Object
});

const emit = defineEmits(['logout', 'navigate']);

const loading = ref(true);
const stats = ref(null);
const recent = ref(null);

onMounted(async () => {
  await loadDashboard();
});

async function loadDashboard() {
  loading.value = true;

  try {
    const response = await fetch('/admin/dashboard', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (data.success) {
      stats.value = data.stats;
      recent.value = data.recent;
    }
  } catch (error) {
    console.error('Erreur chargement dashboard:', error);
  } finally {
    loading.value = false;
  }
}

function formatMoney(value) {
  if (!value) return '0.00';
  return parseFloat(value).toFixed(2);
}

function formatNumber(value) {
  if (!value) return '0';
  return value.toLocaleString();
}

function formatDate(dateString) {
  const date = new Date(dateString);
  return date.toLocaleDateString('fr-FR') + ' ' + date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}
</script>

<style scoped>
.dashboard-page {
  min-height: 100vh;
  background: #f7fafc;
}

.admin-navbar {
  background: white;
  padding: 15px 30px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.nav-brand h2 {
  font-size: 24px;
  font-weight: bold;
  color: #2d3748;
  margin: 0;
}

.nav-menu {
  display: flex;
  gap: 10px;
}

.nav-btn {
  padding: 10px 20px;
  background: transparent;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  color: #4a5568;
  transition: all 0.3s ease;
}

.nav-btn:hover {
  background: #f7fafc;
  color: #667eea;
}

.nav-btn.active {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.nav-user {
  display: flex;
  align-items: center;
  gap: 15px;
}

.admin-name {
  font-weight: 600;
  color: #2d3748;
}

.btn-logout {
  padding: 8px 16px;
  background: #fc8181;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-logout:hover {
  background: #f56565;
}

.dashboard-content {
  padding: 30px;
  max-width: 1400px;
  margin: 0 auto;
}

.page-title {
  font-size: 32px;
  font-weight: bold;
  color: #2d3748;
  margin-bottom: 30px;
}

.loading-state {
  text-align: center;
  padding: 60px;
}

.spinner {
  width: 50px;
  height: 50px;
  border: 4px solid #e2e8f0;
  border-top-color: #667eea;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 20px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}

.stat-card {
  background: white;
  padding: 25px;
  border-radius: 15px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
  display: flex;
  gap: 20px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.stat-card.highlight {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.stat-icon {
  font-size: 40px;
}

.stat-content h3 {
  font-size: 14px;
  font-weight: 600;
  margin: 0 0 10px 0;
  opacity: 0.8;
}

.stat-card.highlight .stat-content h3 {
  opacity: 1;
}

.stat-number {
  font-size: 32px;
  font-weight: bold;
  margin-bottom: 5px;
}

.stat-detail {
  font-size: 13px;
  opacity: 0.7;
}

.section-title {
  font-size: 24px;
  font-weight: bold;
  color: #2d3748;
  margin-bottom: 20px;
}

.payment-section {
  margin-bottom: 40px;
}

.payment-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
}

.payment-card {
  background: white;
  padding: 25px;
  border-radius: 15px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.payment-card h3 {
  font-size: 18px;
  margin-bottom: 15px;
}

.payment-stats {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.payment-stat {
  display: flex;
  justify-content: space-between;
  padding: 10px;
  background: #f7fafc;
  border-radius: 8px;
}

.payment-stat .label {
  font-weight: 600;
  color: #4a5568;
}

.payment-stat .value {
  font-weight: bold;
  color: #2d3748;
}

.recent-section {
  margin-bottom: 40px;
}

.table-container {
  background: white;
  border-radius: 15px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table thead {
  background: #f7fafc;
}

.data-table th {
  padding: 15px;
  text-align: left;
  font-weight: 600;
  color: #4a5568;
  font-size: 14px;
}

.data-table td {
  padding: 15px;
  border-top: 1px solid #e2e8f0;
  color: #2d3748;
}

.badge {
  padding: 4px 12px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
}

.badge.stripe {
  background: #e6f7ff;
  color: #0066cc;
}

.badge.moncash {
  background: #fff4e6;
  color: #cc8400;
}

.status {
  padding: 4px 12px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
}

.status.completed {
  background: #d4edda;
  color: #155724;
}

.status.pending {
  background: #fff3cd;
  color: #856404;
}

.status.failed {
  background: #f8d7da;
  color: #721c24;
}
</style>
