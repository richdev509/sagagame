<template>
  <div class="login-page">
    <!-- Background Effects -->
    <div class="bg-effects">
      <div class="effect-circle circle-1"></div>
      <div class="effect-circle circle-2"></div>
      <div class="effect-circle circle-3"></div>
    </div>

    <!-- Header -->
    <header class="login-header">
      <button @click="goBack" class="btn-back">
        <span class="back-icon">←</span>
        <span class="back-text">RETOUR</span>
      </button>
      <div class="logo">
        <span class="logo-icon">⚡</span>
        <span class="logo-text">JEXU</span>
      </div>
    </header>

    <!-- Login Container -->
    <div class="login-container">
      <div class="login-card">
        <!-- Card Header -->
        <div class="card-header">
          <h1 class="card-title">
            <span class="title-icon">🔓</span>
            CONNEXION
          </h1>
          <p class="card-subtitle">Bon retour parmi nous ! Prêt à gagner ?</p>
        </div>

        <!-- Status Message -->
        <div v-if="statusMessage" class="status-message" :class="statusType">
          <span class="status-icon">{{ statusType === 'success' ? '✅' : '❌' }}</span>
          <span class="status-text">{{ statusMessage }}</span>
        </div>

        <!-- Form -->
        <form @submit.prevent="handleLogin" class="login-form">
          <!-- Email -->
          <div class="form-group">
            <label class="form-label">
              <span class="label-icon">📧</span>
              EMAIL
            </label>
            <input
              v-model="formData.email"
              type="email"
              class="form-input"
              :class="{ 'has-error': errors.email }"
              placeholder="votre@email.com"
              required
              autocomplete="email"
            />
            <div v-if="errors.email" class="error-message">{{ errors.email }}</div>
          </div>

          <!-- Password -->
          <div class="form-group">
            <label class="form-label">
              <span class="label-icon">🔒</span>
              MOT DE PASSE
            </label>
            <div class="password-input-wrapper">
              <input
                v-model="formData.password"
                :type="showPassword ? 'text' : 'password'"
                class="form-input"
                :class="{ 'has-error': errors.password }"
                placeholder="Entrez votre mot de passe..."
                required
                autocomplete="current-password"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="password-toggle"
              >
                {{ showPassword ? '👁️' : '👁️‍🗨️' }}
              </button>
            </div>
            <div v-if="errors.password" class="error-message">{{ errors.password }}</div>
          </div>

          <!-- Remember Me & Forgot Password -->
          <div class="form-options">
            <label class="checkbox-label">
              <input
                v-model="formData.rememberMe"
                type="checkbox"
                class="checkbox-input"
              />
              <span class="checkbox-custom"></span>
              <span class="checkbox-text">Se souvenir de moi</span>
            </label>
            <button type="button" @click="handleForgotPassword" class="forgot-link">
              Mot de passe oublié ?
            </button>
          </div>

          <!-- Submit Button -->
          <button type="submit" class="btn-submit" :disabled="isSubmitting">
            <span v-if="!isSubmitting" class="btn-content">
              <span class="btn-icon">🎮</span>
              <span class="btn-text">SE CONNECTER</span>
            </span>
            <span v-else class="btn-content">
              <span class="spinner"></span>
              <span class="btn-text">CONNEXION EN COURS...</span>
            </span>
          </button>
        </form>

        <!-- Divider -->
        <div class="divider">
          <span class="divider-line"></span>
          <span class="divider-text">OU</span>
          <span class="divider-line"></span>
        </div>

        <!-- Social Login -->
        <div class="social-login">
          <button @click="handleSocialLogin('google')" class="btn-social btn-google">
            <span class="social-icon">🔍</span>
            <span class="social-text">Google</span>
          </button>
          <button @click="handleSocialLogin('facebook')" class="btn-social btn-facebook">
            <span class="social-icon">👥</span>
            <span class="social-text">Facebook</span>
          </button>
        </div>

        <!-- Card Footer -->
        <div class="card-footer">
          <p class="footer-text">
            Pas encore de compte ?
            <button @click="goToRegister" class="footer-link">INSCRIPTION</button>
          </p>
        </div>

        <!-- Quick Stats -->
        <div class="quick-stats">
          <div class="stat-item">
            <span class="stat-icon">👥</span>
            <span class="stat-text">{{ onlinePlayers }} joueurs en ligne</span>
          </div>
          <div class="stat-item">
            <span class="stat-icon">🎮</span>
            <span class="stat-text">{{ activeGames }} parties actives</span>
          </div>
        </div>
      </div>

      <!-- Side Info Panel (desktop only) -->
      <div class="side-panel">
        <div class="panel-content">
          <h2 class="panel-title">
            <span class="panel-icon">🏆</span>
            POURQUOI JOUER SUR JEXU ?
          </h2>

          <div class="benefits-list">
            <div class="benefit-item">
              <div class="benefit-icon">⚡</div>
              <div class="benefit-text">
                <h3 class="benefit-title">PARTIES RAPIDES</h3>
                <p class="benefit-desc">De 60 secondes à 3 minutes</p>
              </div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">💰</div>
              <div class="benefit-text">
                <h3 class="benefit-title">GAINS RÉELS</h3>
                <p class="benefit-desc">Gagnez des coins à chaque victoire</p>
              </div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">🎁</div>
              <div class="benefit-text">
                <h3 class="benefit-title">BONUS QUOTIDIEN</h3>
                <p class="benefit-desc">Réclamez vos coins chaque jour</p>
              </div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">📈</div>
              <div class="benefit-text">
                <h3 class="benefit-title">GRILLES ÉVOLUTIVES</h3>
                <p class="benefit-desc">De 3×3 à 6×6 en cas de match nul</p>
              </div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">🏅</div>
              <div class="benefit-text">
                <h3 class="benefit-title">CLASSEMENT</h3>
                <p class="benefit-desc">Devenez le meilleur joueur</p>
              </div>
            </div>
          </div>

          <div class="panel-cta">
            <p class="cta-text">Connectez-vous et commencez à dominer !</p>
            <div class="cta-animation">
              <span class="animation-symbol">X</span>
              <span class="animation-vs">vs</span>
              <span class="animation-symbol">O</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'LoginPage',
  data() {
    return {
      formData: {
        email: '',
        password: '',
        rememberMe: false
      },
      errors: {},
      showPassword: false,
      isSubmitting: false,
      statusMessage: '',
      statusType: '',
      onlinePlayers: 1247,
      activeGames: 89
    };
  },
  mounted() {
    // Animation des stats
    this.animateStats();
  },
  methods: {
    validateForm() {
      this.errors = {};

      // Email validation
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.formData.email)) {
        this.errors.email = 'Adresse email invalide';
      }

      // Password validation
      if (this.formData.password.length < 8) {
        this.errors.password = 'Le mot de passe doit contenir au moins 8 caractères';
      }

      return Object.keys(this.errors).length === 0;
    },
    async handleLogin() {
      if (!this.validateForm()) {
        return;
      }

      this.isSubmitting = true;
      this.statusMessage = '';
      this.errors = {};

      try {
        const response = await fetch('/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
          },
          body: JSON.stringify({
            email: this.formData.email,
            password: this.formData.password
          }),
          credentials: 'same-origin'
        });

        const data = await response.json();

        if (!response.ok) {
          if (data.errors) {
            Object.keys(data.errors).forEach(key => {
              this.errors[key] = data.errors[key][0];
            });
          }
          this.statusType = 'error';
          this.statusMessage = data.message || 'Email ou mot de passe incorrect';
          return;
        }

        // Succès
        this.statusType = 'success';
        this.statusMessage = 'Connexion réussie ! Redirection...';

        // Pas besoin de stocker de token, Laravel gère la session
        localStorage.setItem('user', JSON.stringify(data.user));

        setTimeout(() => {
          this.$emit('loginSuccess', data.user);
        }, 1000);
      } catch (error) {
        console.error('Erreur connexion complète:', error);
        this.statusType = 'error';
        this.statusMessage = '❌ Erreur: ' + (error.message || 'Problème de connexion au serveur');
      } finally {
        this.isSubmitting = false;
      }
    },
    handleForgotPassword() {
      this.statusType = 'info';
      this.statusMessage = 'Un email de réinitialisation sera envoyé prochainement';
      // À implémenter: modal ou redirection vers page reset password
    },
    handleSocialLogin(provider) {
      console.log('Social login:', provider);
      this.statusType = 'info';
      this.statusMessage = `Connexion avec ${provider} bientôt disponible`;
      // À implémenter: OAuth flow
    },
    goBack() {
      this.$emit('navigate', 'landing');
    },
    goToRegister() {
      this.$emit('navigate', 'register');
    },
    animateStats() {
      setInterval(() => {
        this.onlinePlayers = Math.floor(Math.random() * 200) + 1100;
        this.activeGames = Math.floor(Math.random() * 30) + 70;
      }, 5000);
    }
  }
};
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  background: linear-gradient(180deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
  color: white;
  display: flex;
  flex-direction: column;
  position: relative;
  overflow-x: hidden;
}

/* Background Effects */
.bg-effects {
  position: fixed;
  width: 100%;
  height: 100%;
  overflow: hidden;
  z-index: 0;
}

.effect-circle {
  position: absolute;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(79, 172, 254, 0.15) 0%, transparent 70%);
  animation: float 20s infinite;
}

.circle-1 {
  width: 400px;
  height: 400px;
  top: -100px;
  right: -100px;
  animation-delay: 0s;
}

.circle-2 {
  width: 600px;
  height: 600px;
  bottom: -200px;
  left: -200px;
  animation-delay: 7s;
}

.circle-3 {
  width: 500px;
  height: 500px;
  top: 40%;
  right: 20%;
  animation-delay: 14s;
}

@keyframes float {
  0%, 100% {
    transform: translateY(0) scale(1);
  }
  50% {
    transform: translateY(-50px) scale(1.1);
  }
}

/* Header */
.login-header {
  padding: 20px 5%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
  z-index: 10;
}

.btn-back {
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 10px 20px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-back:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateX(-5px);
}

.logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 900;
  font-size: 1.5rem;
}

.logo-icon {
  font-size: 2rem;
}

.logo-text {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

/* Login Container */
.login-container {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 40px;
  padding: 40px 5%;
  position: relative;
  z-index: 10;
  max-width: 1400px;
  margin: 0 auto;
}

.login-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(20px);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 30px;
  padding: 40px;
  max-width: 450px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
}

/* Card Header */
.card-header {
  text-align: center;
  margin-bottom: 25px;
}

.card-title {
  font-size: 2rem;
  font-weight: 900;
  margin: 0 0 10px 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
}

.title-icon {
  font-size: 2.5rem;
}

.card-subtitle {
  color: rgba(255, 255, 255, 0.7);
  font-size: 1rem;
  margin: 0;
}

/* Status Message */
.status-message {
  padding: 12px 16px;
  border-radius: 12px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.9rem;
  font-weight: 600;
  border: 2px solid;
}

.status-message.success {
  background: rgba(0, 242, 96, 0.1);
  border-color: rgba(0, 242, 96, 0.3);
  color: #00f260;
}

.status-message.error {
  background: rgba(255, 71, 87, 0.1);
  border-color: rgba(255, 71, 87, 0.3);
  color: #ff4757;
}

.status-message.info {
  background: rgba(79, 172, 254, 0.1);
  border-color: rgba(79, 172, 254, 0.3);
  color: #4facfe;
}

.status-icon {
  font-size: 1.2rem;
}

/* Form */
.login-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 700;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
  color: rgba(255, 255, 255, 0.9);
}

.label-icon {
  font-size: 1.1rem;
}

.form-input {
  width: 100%;
  padding: 12px 16px;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  color: white;
  font-size: 0.95rem;
  font-weight: 600;
  transition: all 0.3s;
}

.form-input:focus {
  outline: none;
  border-color: #4facfe;
  background: rgba(255, 255, 255, 0.08);
  box-shadow: 0 0 20px rgba(79, 172, 254, 0.3);
}

.form-input.has-error {
  border-color: #ff4757;
}

.password-input-wrapper {
  position: relative;
}

.password-toggle {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  font-size: 1.3rem;
  cursor: pointer;
  padding: 5px;
  transition: transform 0.3s;
}

.password-toggle:hover {
  transform: translateY(-50%) scale(1.2);
}

.error-message {
  color: #ff4757;
  font-size: 0.8rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 5px;
}

.error-message::before {
  content: '⚠️';
}

/* Form Options */
.form-options {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: -5px;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  font-size: 0.85rem;
}

.checkbox-input {
  display: none;
}

.checkbox-custom {
  width: 20px;
  height: 20px;
  min-width: 20px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 5px;
  background: rgba(255, 255, 255, 0.05);
  position: relative;
  transition: all 0.3s;
}

.checkbox-input:checked + .checkbox-custom {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  border-color: #4facfe;
}

.checkbox-input:checked + .checkbox-custom::after {
  content: '✓';
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: white;
  font-weight: 900;
  font-size: 0.8rem;
}

.checkbox-text {
  color: rgba(255, 255, 255, 0.8);
}

.forgot-link {
  background: none;
  border: none;
  color: #4facfe;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: color 0.3s;
  padding: 0;
}

.forgot-link:hover {
  color: #00f2fe;
  text-decoration: underline;
}

/* Submit Button */
.btn-submit {
  width: 100%;
  padding: 15px;
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  border: none;
  border-radius: 12px;
  color: white;
  font-weight: 900;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s;
  margin-top: 10px;
  box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
}

.btn-submit:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 35px rgba(79, 172, 254, 0.6);
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

.btn-icon {
  font-size: 1.2rem;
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

/* Divider */
.divider {
  display: flex;
  align-items: center;
  gap: 15px;
  margin: 25px 0;
}

.divider-line {
  flex: 1;
  height: 1px;
  background: rgba(255, 255, 255, 0.2);
}

.divider-text {
  color: rgba(255, 255, 255, 0.5);
  font-weight: 700;
  font-size: 0.85rem;
}

/* Social Login */
.social-login {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.btn-social {
  padding: 12px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.btn-google {
  background: rgba(255, 255, 255, 0.1);
  color: white;
}

.btn-google:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-2px);
}

.btn-facebook {
  background: rgba(66, 103, 178, 0.2);
  color: #4267B2;
  border-color: rgba(66, 103, 178, 0.4);
}

.btn-facebook:hover {
  background: rgba(66, 103, 178, 0.3);
  transform: translateY(-2px);
}

.social-icon {
  font-size: 1.2rem;
}

/* Card Footer */
.card-footer {
  margin-top: 25px;
  text-align: center;
  padding-top: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-text {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.95rem;
  margin: 0;
}

.footer-link {
  color: #4facfe;
  font-weight: 900;
  background: none;
  border: none;
  cursor: pointer;
  transition: color 0.3s;
  padding: 0;
  margin-left: 5px;
}

.footer-link:hover {
  color: #00f2fe;
  text-decoration: underline;
}

/* Quick Stats */
.quick-stats {
  margin-top: 20px;
  display: flex;
  justify-content: space-around;
  padding: 15px;
  background: rgba(79, 172, 254, 0.1);
  border-radius: 12px;
  border: 1px solid rgba(79, 172, 254, 0.2);
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.8);
}

.stat-icon {
  font-size: 1.2rem;
}

/* Side Panel */
.side-panel {
  background: rgba(255, 255, 255, 0.03);
  backdrop-filter: blur(20px);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 30px;
  padding: 40px;
  max-width: 450px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.panel-content {
  display: flex;
  flex-direction: column;
  gap: 30px;
}

.panel-title {
  font-size: 1.5rem;
  font-weight: 900;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 12px;
  color: white;
}

.panel-icon {
  font-size: 2rem;
}

.benefits-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.benefit-item {
  display: flex;
  gap: 15px;
  align-items: flex-start;
}

.benefit-icon {
  font-size: 2.5rem;
  min-width: 50px;
}

.benefit-text {
  flex: 1;
}

.benefit-title {
  font-size: 1rem;
  font-weight: 900;
  margin: 0 0 5px 0;
  color: white;
}

.benefit-desc {
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.7);
  margin: 0;
  line-height: 1.4;
}

.panel-cta {
  background: linear-gradient(135deg, rgba(79, 172, 254, 0.2) 0%, rgba(0, 242, 254, 0.2) 100%);
  border: 2px solid rgba(79, 172, 254, 0.3);
  border-radius: 20px;
  padding: 25px;
  text-align: center;
}

.cta-text {
  font-size: 1.1rem;
  font-weight: 700;
  color: white;
  margin: 0 0 20px 0;
}

.cta-animation {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 20px;
  font-size: 2rem;
  font-weight: 900;
}

.animation-symbol {
  width: 60px;
  height: 60px;
  background: rgba(255, 255, 255, 0.1);
  border: 2px solid rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  animation: bounce 2s infinite;
}

.animation-symbol:first-child {
  animation-delay: 0s;
  color: #4facfe;
}

.animation-symbol:last-child {
  animation-delay: 1s;
  color: #f5576c;
}

.animation-vs {
  color: rgba(255, 255, 255, 0.5);
  font-size: 1.2rem;
}

@keyframes bounce {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

/* Responsive */
@media (max-width: 1024px) {
  .side-panel {
    display: none;
  }

  .login-container {
    justify-content: center;
  }
}

@media (max-width: 768px) {
  .login-card {
    padding: 30px 20px;
  }

  .card-title {
    font-size: 1.5rem;
  }

  .social-login {
    grid-template-columns: 1fr;
  }

  .quick-stats {
    flex-direction: column;
    gap: 10px;
  }
}
</style>
