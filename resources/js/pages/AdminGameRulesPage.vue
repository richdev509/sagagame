<template>
  <div class="game-rules-page">
    <!-- Navbar -->
    <div class="admin-navbar">
      <div class="nav-brand">
        <h2>🎮 JEXU Admin</h2>
      </div>
      <div class="nav-menu">
        <button @click="emit('navigate', 'dashboard')" class="nav-btn">
          📊 Dashboard
        </button>
        <button @click="emit('navigate', 'settings')" class="nav-btn">
          ⚙️ Paramètres
        </button>
        <button @click="emit('navigate', 'game-rules')" :class="['nav-btn', { active: true }]">
          🎯 Règles & Primes
        </button>
      </div>
      <div class="nav-user">
        <span class="admin-name">👤 {{ admin.username }}</span>
        <button @click="emit('logout')" class="btn-logout">Déconnexion</button>
      </div>
    </div>

    <!-- Content -->
    <div class="rules-content">
      <div class="rules-header">
        <h1 class="page-title">🎯 Gestion des Règles de Jeu & Primes</h1>
        <button @click="saveRules" :disabled="saving" class="btn-save">
          {{ saving ? 'Enregistrement...' : '💾 Enregistrer les modifications' }}
        </button>
      </div>

      <!-- Success Message -->
      <div v-if="saveSuccess" class="success-message">
        ✓ Règles enregistrées avec succès !
      </div>

      <!-- Loading -->
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <p>Chargement des règles...</p>
      </div>

      <!-- Rules Sections -->
      <div v-else class="rules-sections">

        <!-- Multiplicateurs d'alignement -->
        <div class="rules-group">
          <h2 class="group-title">🎯 Multiplicateurs d'Alignement</h2>
          <p class="group-description">
            Le gain = mise × multiplicateur. Exemple: mise 50 coins, 5 alignés = 50 × {{ rulesData.alignment_multiplier_5 }} = {{ 50 * rulesData.alignment_multiplier_5 }} coins
          </p>

          <div class="rules-grid">
            <div class="rule-item">
              <label>3 alignés</label>
              <input v-model.number="rulesData.alignment_multiplier_3" type="number" min="1" @input="handleChange" />
              <small>Multiplicateur pour 3 symboles alignés</small>
            </div>

            <div class="rule-item">
              <label>4 alignés</label>
              <input v-model.number="rulesData.alignment_multiplier_4" type="number" min="1" @input="handleChange" />
              <small>Multiplicateur pour 4 symboles alignés</small>
            </div>

            <div class="rule-item">
              <label>5 alignés</label>
              <input v-model.number="rulesData.alignment_multiplier_5" type="number" min="1" @input="handleChange" />
              <small>Multiplicateur pour 5 symboles alignés</small>
            </div>

            <div class="rule-item">
              <label>6 alignés</label>
              <input v-model.number="rulesData.alignment_multiplier_6" type="number" min="1" @input="handleChange" />
              <small>Multiplicateur pour 6 symboles alignés</small>
            </div>

            <div class="rule-item">
              <label>7 alignés</label>
              <input v-model.number="rulesData.alignment_multiplier_7" type="number" min="1" @input="handleChange" />
              <small>Multiplicateur pour 7 symboles alignés</small>
            </div>
          </div>
        </div>

        <!-- Frais de table (Victoire) -->
        <div class="rules-group">
          <h2 class="group-title">💰 Frais de Table (Victoire)</h2>
          <p class="group-description">
            Frais prélevés sur les gains selon la mise. Mode Custom = pas de frais.
          </p>

          <div class="rules-grid">
            <div class="rule-item">
              <label>Mise 0-49 coins</label>
              <input v-model.number="rulesData.table_fee_0_49" type="number" min="0" @input="handleChange" />
              <small>Frais pour petites mises</small>
            </div>

            <div class="rule-item">
              <label>Mise 50-99 coins</label>
              <input v-model.number="rulesData.table_fee_50_99" type="number" min="0" @input="handleChange" />
              <small>Frais pour mises moyennes basses</small>
            </div>

            <div class="rule-item">
              <label>Mise 100-199 coins</label>
              <input v-model.number="rulesData.table_fee_100_199" type="number" min="0" @input="handleChange" />
              <small>Frais pour mises moyennes</small>
            </div>

            <div class="rule-item">
              <label>Mise 200-399 coins</label>
              <input v-model.number="rulesData.table_fee_200_399" type="number" min="0" @input="handleChange" />
              <small>Frais pour mises moyennes hautes</small>
            </div>

            <div class="rule-item">
              <label>Mise 400-699 coins</label>
              <input v-model.number="rulesData.table_fee_400_699" type="number" min="0" @input="handleChange" />
              <small>Frais pour grosses mises</small>
            </div>

            <div class="rule-item">
              <label>Mise 700+ coins</label>
              <input v-model.number="rulesData.table_fee_700_plus" type="number" min="0" @input="handleChange" />
              <small>Frais pour très grosses mises</small>
            </div>
          </div>
        </div>

        <!-- Frais de table (Match nul) -->
        <div class="rules-group">
          <h2 class="group-title">⚖️ Frais de Table (Match Nul)</h2>
          <p class="group-description">
            Frais prélevés sur le remboursement en cas de match nul (généralement 50% des frais normaux).
          </p>

          <div class="rules-grid">
            <div class="rule-item">
              <label>Mise 0-49 coins</label>
              <input v-model.number="rulesData.draw_table_fee_0_49" type="number" min="0" @input="handleChange" />
              <small>Frais match nul petites mises</small>
            </div>

            <div class="rule-item">
              <label>Mise 50-99 coins</label>
              <input v-model.number="rulesData.draw_table_fee_50_99" type="number" min="0" @input="handleChange" />
              <small>Frais match nul mises moyennes basses</small>
            </div>

            <div class="rule-item">
              <label>Mise 100-199 coins</label>
              <input v-model.number="rulesData.draw_table_fee_100_199" type="number" min="0" @input="handleChange" />
              <small>Frais match nul mises moyennes</small>
            </div>

            <div class="rule-item">
              <label>Mise 200-399 coins</label>
              <input v-model.number="rulesData.draw_table_fee_200_399" type="number" min="0" @input="handleChange" />
              <small>Frais match nul mises moyennes hautes</small>
            </div>

            <div class="rule-item">
              <label>Mise 400-699 coins</label>
              <input v-model.number="rulesData.draw_table_fee_400_699" type="number" min="0" @input="handleChange" />
              <small>Frais match nul grosses mises</small>
            </div>

            <div class="rule-item">
              <label>Mise 700+ coins</label>
              <input v-model.number="rulesData.draw_table_fee_700_plus" type="number" min="0" @input="handleChange" />
              <small>Frais match nul très grosses mises</small>
            </div>
          </div>
        </div>

        <!-- Bonus de niveau -->
        <div class="rules-group">
          <h2 class="group-title">⭐ Bonus de Victoire par Niveau</h2>
          <p class="group-description">
            Coins bonus ajoutés au gain après chaque victoire selon le niveau du joueur.
          </p>

          <div class="rules-grid">
            <div class="rule-item">
              <label>Niveau 1 (🥉 Débutant)</label>
              <input v-model.number="rulesData.level_1_win_bonus" type="number" min="0" @input="handleChange" />
              <small>Bonus pour victoire niveau 1</small>
            </div>

            <div class="rule-item">
              <label>Niveau 2 (🥈 Intermédiaire)</label>
              <input v-model.number="rulesData.level_2_win_bonus" type="number" min="0" @input="handleChange" />
              <small>Bonus pour victoire niveau 2</small>
            </div>

            <div class="rule-item">
              <label>Niveau 3 (🥇 Avancé)</label>
              <input v-model.number="rulesData.level_3_win_bonus" type="number" min="0" @input="handleChange" />
              <small>Bonus pour victoire niveau 3</small>
            </div>

            <div class="rule-item">
              <label>Niveau 4 (💎 Expert)</label>
              <input v-model.number="rulesData.level_4_win_bonus" type="number" min="0" @input="handleChange" />
              <small>Bonus pour victoire niveau 4</small>
            </div>

            <div class="rule-item">
              <label>Niveau 5 (👑 Maître)</label>
              <input v-model.number="rulesData.level_5_win_bonus" type="number" min="0" @input="handleChange" />
              <small>Bonus pour victoire niveau 5</small>
            </div>
          </div>
        </div>

        <!-- Progression de niveau -->
        <div class="rules-group">
          <h2 class="group-title">📈 Progression de Niveau</h2>
          <p class="group-description">
            Nombre de victoires requises pour atteindre chaque niveau.
          </p>

          <div class="rules-grid">
            <div class="rule-item">
              <label>Niveau 2 (🥈)</label>
              <input v-model.number="rulesData.level_2_wins_required" type="number" min="1" @input="handleChange" />
              <small>Victoires pour niveau 2</small>
            </div>

            <div class="rule-item">
              <label>Niveau 3 (🥇)</label>
              <input v-model.number="rulesData.level_3_wins_required" type="number" min="1" @input="handleChange" />
              <small>Victoires pour niveau 3</small>
            </div>

            <div class="rule-item">
              <label>Niveau 4 (💎)</label>
              <input v-model.number="rulesData.level_4_wins_required" type="number" min="1" @input="handleChange" />
              <small>Victoires pour niveau 4</small>
            </div>

            <div class="rule-item">
              <label>Niveau 5 (👑)</label>
              <input v-model.number="rulesData.level_5_wins_required" type="number" min="1" @input="handleChange" />
              <small>Victoires pour niveau 5</small>
            </div>
          </div>
        </div>

        <!-- Simulateur de gains -->
        <div class="rules-group simulator">
          <h2 class="group-title">🧮 Simulateur de Gains</h2>
          <p class="group-description">
            Testez vos paramètres : Gain net = (Pot × Multiplicateur) - Frais + Bonus niveau
          </p>

          <div class="simulator-inputs">
            <div class="sim-input">
              <label>Mise par joueur (coins)</label>
              <input v-model.number="simBet" type="number" min="0" />
            </div>
            <div class="sim-input">
              <label>Alignement</label>
              <select v-model.number="simAlignment">
                <option :value="3">3 alignés</option>
                <option :value="4">4 alignés</option>
                <option :value="5">5 alignés</option>
                <option :value="6">6 alignés</option>
                <option :value="7">7 alignés</option>
              </select>
            </div>
            <div class="sim-input">
              <label>Niveau joueur</label>
              <select v-model.number="simLevel">
                <option :value="1">Niveau 1</option>
                <option :value="2">Niveau 2</option>
                <option :value="3">Niveau 3</option>
                <option :value="4">Niveau 4</option>
                <option :value="5">Niveau 5</option>
              </select>
            </div>
          </div>

          <div class="simulator-results">
            <h3>Résultat</h3>
            <div class="result-breakdown">
              <div class="result-line info">
                <span>Pot ({{ simBet }} × 2 joueurs):</span>
                <strong>{{ simBet * 2 }} coins</strong>
              </div>
              <div class="result-line">
                <span>Gain brut (Pot {{ simBet * 2 }} × {{ getMultiplier(simAlignment) }}):</span>
                <strong>{{ simGrossWin }} coins</strong>
              </div>
              <div class="result-line negative">
                <span>Frais de table:</span>
                <strong>-{{ simTableFee }} coins</strong>
              </div>
              <div class="result-line positive">
                <span>Bonus de niveau {{ simLevel }}:</span>
                <strong>+{{ simLevelBonus }} coins</strong>
              </div>
              <div class="result-line total">
                <span>GAIN NET:</span>
                <strong>{{ simNetWin }} coins</strong>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, reactive, computed } from 'vue';

const props = defineProps({
  admin: Object
});

const emit = defineEmits(['logout', 'navigate']);

const loading = ref(true);
const saving = ref(false);
const saveSuccess = ref(false);
const hasChanges = ref(false);

// Données de simulation
const simBet = ref(50);
const simAlignment = ref(5);
const simLevel = ref(1);

const rulesData = reactive({
  // Multiplicateurs
  alignment_multiplier_3: 3,
  alignment_multiplier_4: 4,
  alignment_multiplier_5: 5,
  alignment_multiplier_6: 6,
  alignment_multiplier_7: 7,

  // Frais de table (victoire)
  table_fee_0_49: 5,
  table_fee_50_99: 10,
  table_fee_100_199: 20,
  table_fee_200_399: 40,
  table_fee_400_699: 80,
  table_fee_700_plus: 150,

  // Frais de table (match nul)
  draw_table_fee_0_49: 3,
  draw_table_fee_50_99: 5,
  draw_table_fee_100_199: 10,
  draw_table_fee_200_399: 20,
  draw_table_fee_400_699: 40,
  draw_table_fee_700_plus: 75,

  // Bonus de niveau
  level_1_win_bonus: 15,
  level_2_win_bonus: 25,
  level_3_win_bonus: 40,
  level_4_win_bonus: 60,
  level_5_win_bonus: 100,

  // Progression
  level_2_wins_required: 10,
  level_3_wins_required: 25,
  level_4_wins_required: 50,
  level_5_wins_required: 100,
});

onMounted(async () => {
  await loadRules();
});

async function loadRules() {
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

    if (data.success && data.settings.game_rewards) {
      data.settings.game_rewards.forEach(setting => {
        if (rulesData.hasOwnProperty(setting.key)) {
          const parsedValue = parseInt(setting.value);
          rulesData[setting.key] = parsedValue >= 0 ? parsedValue : 1;
        }
      });
    }
  } catch (error) {
    console.error('Erreur chargement règles:', error);
  } finally {
    loading.value = false;
  }
}

function handleChange() {
  hasChanges.value = true;
  saveSuccess.value = false;
}

// Simulateur avec computed pour réactivité automatique
const simGrossWin = computed(() => {
  // Gain brut = mise totale table (mise × 2 joueurs) × multiplicateur
  return (simBet.value * 2) * getMultiplier(simAlignment.value);
});

const simTableFee = computed(() => {
  return getTableFee(simBet.value);
});

const simLevelBonus = computed(() => {
  return getLevelBonus(simLevel.value);
});

const simNetWin = computed(() => {
  return simGrossWin.value - simTableFee.value + simLevelBonus.value;
});

async function saveRules() {
  if (saving.value || !hasChanges.value) return;

  saving.value = true;
  saveSuccess.value = false;

  try {
    // Validation: remplacer 0 par 1 pour les multiplicateurs et bonus
    const settingsToSave = Object.keys(rulesData).map(key => {
      let value = rulesData[key];

      // Pour les multiplicateurs et bonus, minimum 1
      if (key.startsWith('alignment_multiplier_') || key.includes('_win_bonus')) {
        value = value < 1 ? 1 : value;
      }

      return {
        key: key,
        value: String(value)
      };
    });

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

    if (response.ok && data.success) {
      saveSuccess.value = true;
      hasChanges.value = false;

      setTimeout(() => {
        saveSuccess.value = false;
      }, 3000);
    } else {
      alert('Erreur: ' + (data.message || 'Échec de la sauvegarde'));
    }
  } catch (error) {
    console.error('Erreur sauvegarde règles:', error);
    alert('Erreur lors de l\'enregistrement: ' + error.message);
  } finally {
    saving.value = false;
  }
}

// Simulateur
function getMultiplier(alignment) {
  const value = rulesData[`alignment_multiplier_${alignment}`];
  return value >= 1 ? value : 1;
}

function getTableFee(bet) {
  if (bet >= 700) return rulesData.table_fee_700_plus || 0;
  if (bet >= 400) return rulesData.table_fee_400_699 || 0;
  if (bet >= 200) return rulesData.table_fee_200_399 || 0;
  if (bet >= 100) return rulesData.table_fee_100_199 || 0;
  if (bet >= 50) return rulesData.table_fee_50_99 || 0;
  return rulesData.table_fee_0_49 || 0;
}

function getLevelBonus(level) {
  return rulesData[`level_${level}_win_bonus`] || 0;
}
</script>

<style scoped>
/* Navbar (reuse from other pages) */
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

/* Content */
.rules-content {
  padding: 30px;
  max-width: 1400px;
  margin: 0 auto;
}

.rules-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.page-title {
  font-size: 28px;
  font-weight: bold;
  color: #2d3748;
  margin: 0;
}

.btn-save {
  padding: 12px 24px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-save:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.success-message {
  padding: 15px;
  background: #c6f6d5;
  color: #22543d;
  border-radius: 8px;
  margin-bottom: 20px;
  font-weight: 600;
  text-align: center;
}

.loading-state {
  text-align: center;
  padding: 60px 20px;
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

/* Rules Sections */
.rules-sections {
  display: flex;
  flex-direction: column;
  gap: 30px;
}

.rules-group {
  background: white;
  border-radius: 12px;
  padding: 25px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.group-title {
  font-size: 22px;
  font-weight: bold;
  color: #2d3748;
  margin: 0 0 10px 0;
}

.group-description {
  color: #718096;
  margin-bottom: 20px;
  font-size: 14px;
}

.rules-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
}

.rule-item {
  display: flex;
  flex-direction: column;
}

.rule-item label {
  font-weight: 600;
  color: #4a5568;
  margin-bottom: 8px;
  font-size: 14px;
}

.rule-item input {
  padding: 10px 12px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 16px;
  transition: all 0.3s ease;
}

.rule-item input:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.rule-item small {
  color: #a0aec0;
  margin-top: 5px;
  font-size: 12px;
}

/* Simulateur */
.simulator {
  background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
  border: 2px solid #e2e8f0;
}

.simulator-inputs {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 25px;
}

.sim-input {
  display: flex;
  flex-direction: column;
}

.sim-input label {
  font-weight: 600;
  color: #4a5568;
  margin-bottom: 8px;
  font-size: 14px;
}

.sim-input input,
.sim-input select {
  padding: 10px 12px;
  border: 2px solid #cbd5e0;
  border-radius: 8px;
  font-size: 16px;
  background: white;
}

.simulator-results {
  background: white;
  border-radius: 10px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.simulator-results h3 {
  font-size: 18px;
  font-weight: bold;
  color: #2d3748;
  margin: 0 0 15px 0;
}

.result-breakdown {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.result-line {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px;
  border-radius: 6px;
  background: #f7fafc;
}

.result-line.info {
  background: #ebf8ff;
  color: #2c5282;
  font-weight: 500;
}

.result-line.negative {
  background: #fff5f5;
  color: #c53030;
}

.result-line.positive {
  background: #f0fff4;
  color: #22543d;
}

.result-line.total {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  font-size: 18px;
  font-weight: bold;
  margin-top: 10px;
}

.result-line strong {
  font-size: 16px;
}

.result-line.total strong {
  font-size: 24px;
}
</style>
