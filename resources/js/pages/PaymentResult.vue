<template>
  <div class="payment-result-page">
    <div class="result-container">
      <div :class="['result-icon', resultType]">
        {{ resultIcon }}
      </div>

      <h1 class="result-title">{{ resultTitle }}</h1>
      <p class="result-message">{{ resultMessage }}</p>

      <div v-if="isSuccess && coinsAmount" class="coins-info">
        <div class="coins-badge">
          <span class="coins-icon">🪙</span>
          <span class="coins-amount">+{{ coinsAmount }}</span>
        </div>
        <p class="coins-text">Les coins ont été ajoutés à votre compte !</p>
      </div>

      <div class="actions">
        <button @click="goToHome" class="btn-primary">
          Retour au jeu
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const isSuccess = ref(false);
const resultMessage = ref('');
const coinsAmount = ref(0);

const resultType = ref('success');
const resultIcon = ref('✓');
const resultTitle = ref('');

onMounted(() => {
  // Récupérer les paramètres de l'URL
  const success = route.query.success === 'true';
  const message = route.query.message || '';
  const coins = parseInt(route.query.coins) || 0;

  isSuccess.value = success;
  resultMessage.value = message;
  coinsAmount.value = coins;

  if (success) {
    resultType.value = 'success';
    resultIcon.value = '✓';
    resultTitle.value = 'Paiement réussi !';

    // Rafraîchir les données utilisateur
    refreshUserData();
  } else {
    resultType.value = 'error';
    resultIcon.value = '✕';
    resultTitle.value = 'Paiement échoué';
  }
});

async function refreshUserData() {
  try {
    const response = await fetch('/me', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    if (response.ok) {
      const userData = await response.json();
      // Émettre un événement global pour mettre à jour le header
      window.dispatchEvent(new CustomEvent('user-data-updated', { detail: userData }));
    }
  } catch (error) {
    console.error('Erreur lors du rafraîchissement des données utilisateur:', error);
  }
}

function goToHome() {
  router.push('/');
}
</script>

<style scoped>
.payment-result-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
}

.result-container {
  background: white;
  border-radius: 20px;
  padding: 60px 40px;
  max-width: 500px;
  width: 100%;
  text-align: center;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.result-icon {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 30px;
  font-size: 60px;
  font-weight: bold;
  color: white;
}

.result-icon.success {
  background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
  animation: success-pulse 0.6s ease-out;
}

.result-icon.error {
  background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
  animation: error-shake 0.5s ease-out;
}

@keyframes success-pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

@keyframes error-shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-10px); }
  75% { transform: translateX(10px); }
}

.result-title {
  font-size: 32px;
  font-weight: bold;
  color: #2d3748;
  margin-bottom: 15px;
}

.result-message {
  font-size: 18px;
  color: #4a5568;
  margin-bottom: 30px;
}

.coins-info {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 30px;
}

.coins-badge {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 10px;
}

.coins-icon {
  font-size: 40px;
}

.coins-amount {
  font-size: 48px;
  font-weight: bold;
  color: white;
}

.coins-text {
  color: white;
  font-size: 16px;
  margin: 0;
}

.actions {
  display: flex;
  justify-content: center;
}

.btn-primary {
  padding: 15px 40px;
  font-size: 18px;
  font-weight: bold;
  color: white;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border: none;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
}

.btn-primary:active {
  transform: translateY(0);
}
</style>
