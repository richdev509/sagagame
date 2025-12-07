<template>
  <transition name="modal-fade">
    <div v-if="isVisible" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <!-- Header -->
        <div class="modal-header">
          <h2 class="modal-title">💰 ACHETER DES COINS</h2>
          <button @click="closeModal" class="close-btn">✕</button>
        </div>

        <!-- Payment Method Selection -->
        <div class="payment-method-selector">
          <h3>Méthode de paiement</h3>
          <div class="method-buttons">
            <button
              @click="paymentMethod = 'card'"
              :class="['method-btn', { active: paymentMethod === 'card' }]"
            >
              💳 Carte bancaire
            </button>
            <button
              @click="paymentMethod = 'mobile'"
              :class="['method-btn', { active: paymentMethod === 'mobile' }]"
            >
              📱 Paiement mobile
            </button>
          </div>
        </div>

        <!-- Coins Amount Input -->
        <div class="modal-body">
          <div class="form-section">
            <label for="coins-amount">Montant de coins à acheter</label>
            <input
              id="coins-amount"
              v-model.number="coinsAmount"
              type="number"
              min="500"
              step="100"
              placeholder="Minimum 500 coins"
              @input="calculatePrice"
            />
            <div class="amount-info">
              <span v-if="coinsAmount >= 500" class="price-display">
                Prix: {{ formatPrice() }}
              </span>
              <span v-else class="error-text">Minimum 500 coins requis</span>
            </div>
          </div>

          <!-- Info message for card payment -->
          <div v-if="paymentMethod === 'card'" class="card-payment-section">
            <h3 class="section-title">💳 Informations de carte</h3>

            <!-- Stripe Card Element -->
            <div id="card-element" class="stripe-card-element"></div>
            <div v-if="cardError" class="card-error">{{ cardError }}</div>
          </div>

          <!-- Info message for mobile payment -->
          <div v-if="paymentMethod === 'mobile'" class="info-box">
            <p>📱 Vous serez redirigé vers MonCash pour finaliser votre paiement mobile.</p>
          </div>
        </div>

        <!-- Action Button -->
        <div class="modal-footer">
          <button
            @click="processPurchase"
            :disabled="!canPurchase || purchasing"
            class="btn-purchase"
          >
            {{ purchasing ? 'Traitement...' : 'ACHETER' }}
          </button>
        </div>

        <!-- Payment Info -->
        <div class="payment-info">
          <p>🔒 Paiement sécurisé - {{ paymentMethod === 'card' ? 'Stripe' : 'MonCash' }}</p>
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
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  isVisible: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['close', 'purchase-success']);

const paymentMethod = ref('card');
const coinsAmount = ref(500);
const purchasing = ref(false);
const cardError = ref('');
const toast = ref({
  show: false,
  message: '',
  type: 'success'
});

let stripe = null;
let cardElement = null;
let stripeInitialized = false;
let stripeLoading = false;

const USD_TO_HTG = 132;
const COINS_TO_USD = 132;

const canPurchase = computed(() => {
  return coinsAmount.value >= 500;
});

/**
 * Charger Stripe.js dynamiquement depuis le CDN
 */
async function loadStripeScript() {
  if (window.Stripe) {
    console.log('✅ Stripe.js already loaded');
    return true;
  }

  console.log('📥 Loading Stripe.js from CDN...');

  return new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://js.stripe.com/v3/';
    script.onload = () => {
      console.log('✅ Stripe.js loaded from CDN');
      resolve(true);
    };
    script.onerror = () => {
      console.error('❌ Failed to load Stripe.js from CDN');
      reject(new Error('Failed to load Stripe.js'));
    };
    document.head.appendChild(script);
  });
}

onMounted(async () => {
  await initializeStripe();
});

watch(() => props.isVisible, (visible) => {
  if (visible && paymentMethod.value === 'card') {
    initializeStripeElements();
  } else if (!visible && cardElement) {
    if (cardElement) {
      cardElement.unmount();
      cardElement = null;
    }
  }
});

watch(paymentMethod, (method) => {
  if (method === 'card' && props.isVisible) {
    initializeStripeElements();
  }
});

async function initializeStripe() {
  if (stripeInitialized || stripeLoading) {
    console.log('⏭️ Stripe already initialized or loading');
    return;
  }

  stripeLoading = true;
  console.log('🔄 Initializing Stripe...');

  try {
    // Étape 1 : Charger Stripe.js depuis le CDN
    await loadStripeScript();

    // Étape 2 : Récupérer la clé publique depuis la DB
    console.log('🔄 Fetching Stripe config from /stripe/config...');
    const response = await fetch('/stripe/config', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      }
    });

    console.log('📡 Config response status:', response.status);

    if (!response.ok) {
      const errorText = await response.text();
      console.error('❌ Failed to fetch Stripe config:', {
        status: response.status,
        statusText: response.statusText,
        body: errorText
      });
      throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }

    const data = await response.json();
    console.log('📦 Config received:', {
      hasKey: !!data.publishable_key,
      keyLength: data.publishable_key?.length,
      keyPrefix: data.publishable_key?.substring(0, 7)
    });

    const { publishable_key } = data;

    if (!publishable_key || publishable_key.trim() === '') {
      console.error('❌ Stripe publishable key is empty');
      throw new Error('Stripe publishable key is empty');
    }

    // Étape 3 : Initialiser Stripe avec la clé
    stripe = window.Stripe(publishable_key);
    stripeInitialized = true;
    console.log('✅ Stripe initialized successfully');

    // Étape 4 : Initialiser les éléments si le modal est visible et carte sélectionnée
    if (props.isVisible && paymentMethod.value === 'card') {
      await initializeStripeElements();
    }
  } catch (error) {
    console.error('❌ Failed to initialize Stripe:', error);
    showToast('Erreur lors de l\'initialisation du paiement', 'error');
  } finally {
    stripeLoading = false;
  }
}

function initializeStripeElements() {
  if (!stripe) {
    console.error('❌ Cannot initialize elements: stripe is null');
    return;
  }

  if (cardElement) {
    return;
  }

  setTimeout(() => {
    const elements = stripe.elements();
    cardElement = elements.create('card', {
      style: {
        base: {
          fontSize: '16px',
          color: '#FFD700',
          fontWeight: '600',
          fontFamily: '"Instrument Sans", -apple-system, sans-serif',
          '::placeholder': {
            color: 'rgba(167, 139, 250, 0.5)'
          },
          backgroundColor: 'rgba(30, 30, 60, 0.6)',
          iconColor: '#8b5cf6'
        },
        invalid: {
          color: '#f87171',
          iconColor: '#f87171'
        }
      }
    });

    const cardElementDiv = document.getElementById('card-element');
    if (cardElementDiv) {
      cardElement.mount('#card-element');

      cardElement.on('change', (event) => {
        cardError.value = event.error ? event.error.message : '';
      });
    }
  }, 100);
}

onUnmounted(() => {
  if (cardElement) {
    cardElement.unmount();
    cardElement = null;
  }
});

function calculatePrice() {
  if (coinsAmount.value < 500) {
    coinsAmount.value = 500;
  }
}

function formatPrice() {
  const coins = coinsAmount.value;
  const usd = (coins / COINS_TO_USD).toFixed(2);
  const htg = Math.round(coins);

  if (paymentMethod.value === 'card') {
    return `$${usd} USD`;
  } else {
    return `${htg} HTG`;
  }
}

async function processPurchase() {
  if (!canPurchase.value || purchasing.value) return;

  purchasing.value = true;
  cardError.value = '';

  try {
    if (paymentMethod.value === 'card') {
      await processStripePayment();
    } else {
      await processMonCashPayment();
    }
  } catch (error) {
    showToast('Erreur lors du traitement du paiement', 'error');
    purchasing.value = false;
  }
}

async function processStripePayment() {
  if (!stripe) {
    await initializeStripe();
  }

  if (!stripe || !cardElement) {
    showToast('Stripe n\'est pas initialisé. Vérifiez la configuration.', 'error');
    purchasing.value = false;
    return;
  }

  try {
    const intentResponse = await fetch('/coin-shop/create-payment-intent', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({
        coins: coinsAmount.value,
        currency: 'USD',
        payment_method: 'stripe'
      })
    });

    const intentData = await intentResponse.json();

    if (!intentResponse.ok || !intentData.success) {
      showToast(intentData.message || 'Erreur lors de la création du paiement', 'error');
      purchasing.value = false;
      return;
    }

    const { error, paymentIntent } = await stripe.confirmCardPayment(
      intentData.client_secret,
      {
        payment_method: {
          card: cardElement
        }
      }
    );

    if (error) {
      cardError.value = error.message;
      showToast(error.message, 'error');
      purchasing.value = false;
      return;
    }

    if (paymentIntent.status === 'succeeded') {
      const confirmResponse = await fetch('/coin-shop/confirm-payment', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          payment_intent_id: paymentIntent.id,
          reference_id: intentData.reference_id
        })
      });

      const confirmData = await confirmResponse.json();

      if (confirmResponse.ok && confirmData.success) {
        showToast('🎉 Paiement réussi ! Coins ajoutés à votre compte', 'success');
        emit('purchase-success', confirmData);

        setTimeout(() => {
          closeModal();
          window.location.reload();
        }, 2000);
      } else {
        showToast('Erreur lors de la confirmation', 'error');
      }
    }

    purchasing.value = false;

  } catch (error) {
    console.error('Stripe payment error:', error);
    showToast('Erreur réseau', 'error');
    purchasing.value = false;
  }
}

async function processMonCashPayment() {
  const requestBody = {
    coins: coinsAmount.value,
    currency: 'HTG',
    payment_method: 'moncash'
  };

  const response = await fetch('/coin-shop/purchase', {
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

  if (response.ok && data.success) {
    window.location.href = data.payment_url;
  } else {
    showToast(data.message || 'Erreur lors de l\'initiation du paiement', 'error');
    purchasing.value = false;
  }
}

function showToast(message, type = 'success') {
  toast.value = { show: true, message, type };
  setTimeout(() => {
    toast.value.show = false;
  }, 3000);
}

function closeModal() {
  emit('close');
}
</script>

<style scoped>
@keyframes glow-pulse {
  0%, 100% {
    box-shadow: 0 0 20px rgba(255, 215, 0, 0.3), 0 0 40px rgba(255, 215, 0, 0.2);
  }
  50% {
    box-shadow: 0 0 30px rgba(255, 215, 0, 0.5), 0 0 60px rgba(255, 215, 0, 0.3);
  }
}

@keyframes float {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-10px); }
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: radial-gradient(ellipse at top, rgba(20, 20, 50, 0.9) 0%, rgba(0, 0, 0, 0.95) 100%),
    linear-gradient(135deg, rgba(139, 92, 246, 0.1) 0%, rgba(236, 72, 153, 0.1) 100%);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.modal-container {
  background: linear-gradient(145deg, rgba(30, 30, 60, 0.95) 0%, rgba(20, 20, 40, 0.98) 100%);
  border: 2px solid rgba(139, 92, 246, 0.3);
  border-radius: 24px;
  padding: 35px;
  max-width: 520px;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 25px 80px rgba(139, 92, 246, 0.4), 0 10px 40px rgba(0, 0, 0, 0.5),
    inset 0 1px 0 rgba(255, 255, 255, 0.1);
  position: relative;
  animation: slideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(50px) scale(0.9);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.modal-container::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, transparent, rgba(139, 92, 246, 0.8),
    rgba(236, 72, 153, 0.8), transparent);
  border-radius: 24px 24px 0 0;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
  position: relative;
  padding-bottom: 20px;
  border-bottom: 2px solid rgba(139, 92, 246, 0.2);
}

.modal-header::after {
  content: '';
  position: absolute;
  bottom: -2px;
  left: 0;
  width: 100px;
  height: 2px;
  background: linear-gradient(90deg, rgba(139, 92, 246, 1), rgba(236, 72, 153, 1));
  box-shadow: 0 0 20px rgba(139, 92, 246, 0.8);
}

.modal-title {
  font-size: 28px;
  font-weight: 900;
  background: linear-gradient(135deg, #FFD700 0%, #FFA500 50%, #FFD700 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 2px;
  filter: drop-shadow(0 2px 8px rgba(255, 215, 0, 0.4));
  animation: glow-pulse 3s ease-in-out infinite;
}

.close-btn {
  background: rgba(220, 38, 38, 0.2);
  border: 2px solid rgba(220, 38, 38, 0.4);
  color: #ef4444;
  font-size: 24px;
  width: 40px;
  height: 40px;
  border-radius: 12px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  font-weight: bold;
}

.close-btn:hover {
  background: rgba(220, 38, 38, 0.4);
  border-color: rgba(220, 38, 38, 0.8);
  transform: scale(1.1);
  box-shadow: 0 0 20px rgba(220, 38, 38, 0.5);
}

.payment-method-selector {
  background: linear-gradient(145deg, rgba(40, 40, 80, 0.6) 0%, rgba(30, 30, 60, 0.6) 100%);
  border: 2px solid rgba(139, 92, 246, 0.2);
  padding: 25px;
  border-radius: 20px;
  margin-bottom: 25px;
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3);
}

.payment-method-selector h3 {
  margin: 0 0 18px 0;
  font-size: 14px;
  font-weight: 700;
  color: #a78bfa;
  text-transform: uppercase;
  letter-spacing: 1.5px;
}

.method-buttons {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 15px;
}

.method-btn {
  padding: 18px;
  background: linear-gradient(145deg, rgba(50, 50, 90, 0.5) 0%, rgba(40, 40, 70, 0.5) 100%);
  border: 2px solid rgba(139, 92, 246, 0.3);
  border-radius: 14px;
  font-size: 15px;
  font-weight: 700;
  color: #c4b5fd;
  cursor: pointer;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.method-btn:hover {
  border-color: rgba(139, 92, 246, 0.6);
  background: linear-gradient(145deg, rgba(60, 60, 100, 0.6) 0%, rgba(50, 50, 80, 0.6) 100%);
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(139, 92, 246, 0.3);
}

.method-btn.active {
  background: linear-gradient(135deg, #8b5cf6 0%, #ec4899 100%);
  color: white;
  border-color: rgba(236, 72, 153, 0.8);
  box-shadow: 0 8px 25px rgba(139, 92, 246, 0.5), 0 0 30px rgba(236, 72, 153, 0.3),
    inset 0 1px 0 rgba(255, 255, 255, 0.2);
  animation: float 2s ease-in-out infinite;
}

.modal-body {
  background: linear-gradient(145deg, rgba(40, 40, 80, 0.4) 0%, rgba(30, 30, 60, 0.4) 100%);
  border: 2px solid rgba(139, 92, 246, 0.2);
  padding: 28px;
  border-radius: 20px;
  margin-bottom: 25px;
  box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.3);
}

.form-section {
  margin-bottom: 20px;
}

.form-section label {
  display: block;
  font-weight: 700;
  color: #a78bfa;
  margin-bottom: 12px;
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: 1.2px;
}

.form-section input[type="number"] {
  width: 100%;
  padding: 18px;
  background: rgba(30, 30, 60, 0.6);
  border: 2px solid rgba(139, 92, 246, 0.3);
  border-radius: 14px;
  font-size: 24px;
  font-weight: 900;
  text-align: center;
  color: #FFD700;
  transition: all 0.3s ease;
  box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.4);
}

.form-section input[type="number"]::placeholder {
  color: rgba(167, 139, 250, 0.4);
  font-size: 16px;
  font-weight: 600;
}

.form-section input[type="number"]:focus {
  outline: none;
  border-color: rgba(139, 92, 246, 0.8);
  background: rgba(40, 40, 80, 0.6);
  box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.4), 0 0 20px rgba(139, 92, 246, 0.5);
}

.amount-info {
  margin-top: 15px;
  text-align: center;
  padding: 15px;
  background: rgba(139, 92, 246, 0.1);
  border-radius: 12px;
  border: 1px solid rgba(139, 92, 246, 0.2);
}

.price-display {
  font-size: 24px;
  font-weight: 900;
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  filter: drop-shadow(0 2px 4px rgba(16, 185, 129, 0.3));
}

.error-text {
  color: #f87171;
  font-size: 14px;
  font-weight: 700;
  text-shadow: 0 0 10px rgba(248, 113, 113, 0.5);
}

.info-box {
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(37, 99, 235, 0.15) 100%);
  border: 2px solid rgba(59, 130, 246, 0.3);
  border-left: 4px solid #3b82f6;
  padding: 16px;
  border-radius: 12px;
  margin-top: 18px;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
}

.info-box p {
  margin: 0;
  color: #93c5fd;
  font-size: 13px;
  line-height: 1.6;
  font-weight: 600;
}

.card-payment-section {
  padding-top: 20px;
  border-top: 2px solid rgba(139, 92, 246, 0.2);
}

.section-title {
  margin: 0 0 18px 0;
  font-size: 14px;
  font-weight: 700;
  color: #a78bfa;
  text-transform: uppercase;
  letter-spacing: 1.5px;
}

.stripe-card-element {
  padding: 16px;
  background: rgba(30, 30, 60, 0.6);
  border: 2px solid rgba(139, 92, 246, 0.3);
  border-radius: 12px;
  transition: all 0.3s ease;
  box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.4);
  min-height: 45px;
}

.stripe-card-element:focus-within {
  border-color: rgba(139, 92, 246, 0.8);
  box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.4), 0 0 20px rgba(139, 92, 246, 0.5);
}

.card-error {
  margin-top: 12px;
  padding: 12px;
  background: rgba(239, 68, 68, 0.15);
  border: 2px solid rgba(239, 68, 68, 0.3);
  border-radius: 10px;
  color: #f87171;
  font-size: 13px;
  font-weight: 600;
  text-align: center;
  animation: shake 0.5s ease;
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
  20%, 40%, 60%, 80% { transform: translateX(5px); }
}

.modal-footer {
  margin-bottom: 20px;
}

.btn-purchase {
  width: 100%;
  padding: 20px;
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: white;
  border: none;
  border-radius: 16px;
  font-size: 20px;
  font-weight: 900;
  cursor: pointer;
  transition: all 0.3s ease;
  text-transform: uppercase;
  letter-spacing: 2px;
  position: relative;
  overflow: hidden;
  box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4), 0 0 40px rgba(16, 185, 129, 0.2),
    inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.btn-purchase:hover:not(:disabled) {
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 12px 35px rgba(16, 185, 129, 0.6), 0 0 50px rgba(16, 185, 129, 0.4),
    inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.btn-purchase:active:not(:disabled) {
  transform: translateY(-1px) scale(0.98);
}

.btn-purchase:disabled {
  background: linear-gradient(135deg, rgba(100, 116, 139, 0.5) 0%, rgba(71, 85, 105, 0.5) 100%);
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
  opacity: 0.6;
}

.payment-info {
  text-align: center;
  color: #a78bfa;
  font-size: 13px;
  opacity: 0.9;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.payment-info p {
  margin: 5px 0;
}

.toast {
  position: fixed;
  top: 20px;
  right: 20px;
  padding: 18px 28px;
  background: linear-gradient(135deg, rgba(30, 30, 60, 0.98) 0%, rgba(20, 20, 40, 0.98) 100%);
  border-radius: 14px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), 0 0 30px rgba(139, 92, 246, 0.4);
  font-weight: 700;
  z-index: 10000;
  border: 2px solid;
  backdrop-filter: blur(10px);
}

.toast.success {
  border-color: rgba(16, 185, 129, 0.6);
  color: #10b981;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), 0 0 30px rgba(16, 185, 129, 0.5);
}

.toast.error {
  border-color: rgba(239, 68, 68, 0.6);
  color: #ef4444;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), 0 0 30px rgba(239, 68, 68, 0.5);
}

.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: all 0.3s ease;
}

.toast-fade-enter-from {
  opacity: 0;
  transform: translateX(50px);
}

.toast-fade-leave-to {
  opacity: 0;
  transform: translateX(50px);
}

input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

input[type="number"] {
  -moz-appearance: textfield;
}

.modal-container::-webkit-scrollbar {
  width: 8px;
}

.modal-container::-webkit-scrollbar-track {
  background: rgba(30, 30, 60, 0.4);
  border-radius: 10px;
}

.modal-container::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #8b5cf6 0%, #ec4899 100%);
  border-radius: 10px;
  box-shadow: 0 0 10px rgba(139, 92, 246, 0.5);
}

.modal-container::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #a78bfa 0%, #f472b6 100%);
}

@media (max-width: 768px) {
  .modal-container {
    max-width: 100%;
    padding: 25px;
  }

  .method-buttons {
    grid-template-columns: 1fr;
  }

  .modal-title {
    font-size: 22px;
  }

  .btn-purchase {
    font-size: 18px;
    padding: 18px;
  }
}
</style>
