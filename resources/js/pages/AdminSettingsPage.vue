<template>
  <div class="settings-page">
    <!-- Navbar -->
    <div class="admin-navbar">
      <div class="nav-brand">
        <h2>🎮 JEXU Admin</h2>
      </div>
      <div class="nav-menu">
        <button
          @click="emit('navigate', 'dashboard')"
          class="nav-btn"
        >
          📊 Dashboard
        </button>
        <button
          @click="emit('navigate', 'settings')"
          :class="['nav-btn', { active: true }]"
        >
          ⚙️ Paramètres
        </button>
      </div>
      <div class="nav-user">
        <span class="admin-name">👤 {{ admin.username }}</span>
        <button @click="emit('logout')" class="btn-logout">Déconnexion</button>
      </div>
    </div>

    <!-- Content -->
    <div class="settings-content">
      <div class="settings-header">
        <h1 class="page-title">Paramètres</h1>
        <button @click="saveSettings" :disabled="saving" class="btn-save">
          {{ saving ? 'Enregistrement...' : '💾 Enregistrer les modifications' }}
        </button>
      </div>

      <!-- Success Message -->
      <div v-if="saveSuccess" class="success-message">
        ✓ Paramètres enregistrés avec succès !
      </div>

      <!-- Loading -->
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <p>Chargement des paramètres...</p>
      </div>

      <!-- Settings Groups -->
      <div v-else class="settings-groups">
        <!-- Payment Settings -->
        <div class="settings-group">
          <h2 class="group-title">💳 Paramètres de paiement</h2>

          <!-- Stripe -->
          <div class="settings-section">
            <h3 class="section-header">
              <span>Stripe</span>
              <label class="toggle-switch">
                <input
                  type="checkbox"
                  v-model="settingsData.stripe_enabled"
                  @change="handleChange"
                >
                <span class="slider"></span>
              </label>
            </h3>

            <div class="form-group">
              <label>Mode Stripe</label>
              <select
                v-model="settingsData.stripe_mode"
                :disabled="!settingsData.stripe_enabled"
                @change="handleChange"
                class="select-input"
              >
                <option value="test">Test (pk_test_... / sk_test_...)</option>
                <option value="live">Live Production (pk_live_... / sk_live_...)</option>
              </select>
              <small>⚠️ Utilisez le mode Test pour les tests, Live pour la production</small>
            </div>

            <div class="form-group">
              <label>Clé secrète Stripe</label>
              <input
                v-model="settingsData.stripe_secret_key"
                type="password"
                placeholder="sk_test_... ou sk_live_..."
                :disabled="!settingsData.stripe_enabled"
                @input="handleChange"
              />
              <small>La clé API secrète de votre compte Stripe</small>
            </div>

            <div class="form-group">
              <label>Clé publique Stripe</label>
              <input
                v-model="settingsData.stripe_publishable_key"
                type="text"
                placeholder="pk_test_... ou pk_live_..."
                :disabled="!settingsData.stripe_enabled"
                @input="handleChange"
              />
              <small>La clé publique pour le frontend (paiement direct)</small>
            </div>

            <div class="form-group">
              <label>Secret Webhook Stripe</label>
              <input
                v-model="settingsData.stripe_webhook_secret"
                type="password"
                placeholder="whsec_..."
                :disabled="!settingsData.stripe_enabled"
                @input="handleChange"
              />
              <small>Le secret pour vérifier les webhooks Stripe</small>
            </div>
          </div>

          <!-- MonCash -->
          <div class="settings-section">
            <h3 class="section-header">
              <span>MonCash (Haïti)</span>
              <label class="toggle-switch">
                <input
                  type="checkbox"
                  v-model="settingsData.moncash_enabled"
                  @change="handleChange"
                >
                <span class="slider"></span>
              </label>
            </h3>

            <div class="form-group">
              <label>URL de paiement MonCash</label>
              <input
                v-model="settingsData.moncash_payment_url"
                type="url"
                placeholder="https://example.com/moncash/payment"
                :disabled="!settingsData.moncash_enabled"
                @input="handleChange"
              />
              <small>L'URL complète fournie par votre intégrateur MonCash</small>
            </div>

            <div class="form-group">
              <label>ID Marchand MonCash</label>
              <input
                v-model="settingsData.moncash_merchant_id"
                type="text"
                placeholder="Votre merchant ID"
                :disabled="!settingsData.moncash_enabled"
                @input="handleChange"
              />
              <small>Votre identifiant marchand MonCash</small>
            </div>
          </div>
        </div>

        <!-- General Settings -->
        <div class="settings-group">
          <h2 class="group-title">⚙️ Paramètres généraux</h2>

          <div class="settings-section">
            <div class="form-group">
              <label>Nom de l'application</label>
              <input
                v-model="settingsData.app_name"
                type="text"
                @input="handleChange"
              />
            </div>

            <div class="form-group">
              <label class="checkbox-label">
                <input
                  type="checkbox"
                  v-model="settingsData.maintenance_mode"
                  @change="handleChange"
                >
                <span>Mode maintenance activé</span>
              </label>
              <small>Bloquer l'accès au site pour maintenance</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Test Section -->
      <div v-if="!loading" class="test-section">
        <h2 class="section-title">🧪 Tester les paiements</h2>
        <div class="test-buttons">
          <button @click="testStripe" class="btn-test" :disabled="!settingsData.stripe_enabled">
            Test Stripe
          </button>
          <button @click="testMonCash" class="btn-test" :disabled="!settingsData.moncash_enabled">
            Test MonCash
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue';

const props = defineProps({
  admin: Object
});

const emit = defineEmits(['logout', 'navigate']);

const loading = ref(true);
const saving = ref(false);
const saveSuccess = ref(false);
const hasChanges = ref(false);

const settingsData = reactive({
  stripe_enabled: false,
  stripe_mode: 'test',
  stripe_secret_key: '',
  stripe_publishable_key: '',
  stripe_webhook_secret: '',
  moncash_enabled: false,
  moncash_payment_url: '',
  moncash_merchant_id: '',
  app_name: 'JEXU',
  maintenance_mode: false,
});

onMounted(async () => {
  await loadSettings();
});

async function loadSettings() {
  loading.value = true;

  try {
    const response = await fetch('/admin/settings', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (data.success) {
      // Charger tous les settings dans settingsData
      Object.values(data.settings).flat().forEach(setting => {
        if (setting.type === 'boolean') {
          settingsData[setting.key] = setting.value === 'true' || setting.value === '1' || setting.value === true;
        } else {
          settingsData[setting.key] = setting.value;
        }
      });
    }
  } catch (error) {
    console.error('Erreur chargement settings:', error);
  } finally {
    loading.value = false;
  }
}

function handleChange() {
  hasChanges.value = true;
  saveSuccess.value = false;
}

async function saveSettings() {
  if (saving.value || !hasChanges.value) return;

  saving.value = true;
  saveSuccess.value = false;

  try {
    // Préparer les données pour l'envoi
    const settingsToSave = Object.keys(settingsData).map(key => ({
      key: key,
      value: String(settingsData[key])
    }));

    console.log('Envoi des paramètres:', settingsToSave);

    const response = await fetch('/admin/settings/batch', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({
        settings: settingsToSave
      })
    });

    const data = await response.json();
    console.log('Réponse serveur:', data);

    if (response.ok && data.success) {
      saveSuccess.value = true;
      hasChanges.value = false;

      setTimeout(() => {
        saveSuccess.value = false;
      }, 3000);
    } else {
      console.error('Erreur de sauvegarde:', data);
      alert('Erreur: ' + (data.message || 'Échec de la sauvegarde'));
    }
  } catch (error) {
    console.error('Erreur sauvegarde settings:', error);
    alert('Erreur lors de l\'enregistrement des paramètres: ' + error.message);
  } finally {
    saving.value = false;
  }
}

function testStripe() {
  alert('Fonction de test Stripe - À implémenter');
}

function testMonCash() {
  alert('Fonction de test MonCash - À implémenter');
}
</script>

<style scoped>
/* Reuse navbar styles from dashboard */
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

.settings-page {
  min-height: 100vh;
  background: #f7fafc;
}

.settings-content {
  padding: 30px;
  max-width: 1000px;
  margin: 0 auto;
}

.settings-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.page-title {
  font-size: 32px;
  font-weight: bold;
  color: #2d3748;
  margin: 0;
}

.btn-save {
  padding: 12px 24px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  border-radius: 10px;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-save:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.success-message {
  padding: 15px;
  background: #d4edda;
  border: 1px solid #c3e6cb;
  border-radius: 10px;
  color: #155724;
  margin-bottom: 20px;
  font-weight: 600;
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

.settings-groups {
  display: flex;
  flex-direction: column;
  gap: 30px;
}

.settings-group {
  background: white;
  border-radius: 15px;
  padding: 30px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.group-title {
  font-size: 24px;
  font-weight: bold;
  color: #2d3748;
  margin: 0 0 25px 0;
}

.settings-section {
  padding: 20px 0;
  border-bottom: 1px solid #e2e8f0;
}

.settings-section:last-child {
  border-bottom: none;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  font-size: 18px;
  font-weight: 600;
  color: #2d3748;
}

.toggle-switch {
  position: relative;
  display: inline-block;
  width: 50px;
  height: 24px;
}

.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #cbd5e0;
  transition: 0.4s;
  border-radius: 24px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.4s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: #667eea;
}

input:checked + .slider:before {
  transform: translateX(26px);
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  font-weight: 600;
  color: #2d3748;
  margin-bottom: 8px;
  font-size: 14px;
}

.form-group input[type="text"],
.form-group input[type="password"],
.form-group input[type="url"] {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.3s ease;
}

.form-group input:focus {
  outline: none;
  border-color: #667eea;
}

.form-group input:disabled {
  background: #f7fafc;
  cursor: not-allowed;
  opacity: 0.6;
}

.form-group small {
  display: block;
  margin-top: 5px;
  color: #718096;
  font-size: 13px;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  font-weight: 600;
}

.checkbox-label input[type="checkbox"] {
  width: 18px;
  height: 18px;
  cursor: pointer;
}

.test-section {
  background: white;
  border-radius: 15px;
  padding: 30px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
  margin-top: 30px;
}

.section-title {
  font-size: 20px;
  font-weight: bold;
  color: #2d3748;
  margin-bottom: 20px;
}

.test-buttons {
  display: flex;
  gap: 15px;
}

.btn-test {
  padding: 10px 20px;
  background: #48bb78;
  color: white;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-test:hover:not(:disabled) {
  background: #38a169;
  transform: translateY(-2px);
}

.btn-test:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>
