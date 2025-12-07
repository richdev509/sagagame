<template>
  <div class="register-page">
    <!-- Background Effects -->
    <div class="bg-effects">
      <div class="effect-circle circle-1"></div>
      <div class="effect-circle circle-2"></div>
      <div class="effect-circle circle-3"></div>
    </div>

    <!-- Header -->
    <header class="register-header">
      <button @click="goBack" class="btn-back">
        <span class="back-icon">←</span>
        <span class="back-text">RETOUR</span>
      </button>
      <div class="logo">
        <span class="logo-icon">⚡</span>
        <span class="logo-text">JEXU</span>
      </div>
    </header>

    <!-- Register Container -->
    <div class="register-container">
      <div class="register-card">
        <!-- Card Header -->
        <div class="card-header">
          <h1 class="card-title">
            <span class="title-icon">✨</span>
            CRÉER UN COMPTE
          </h1>
          <p class="card-subtitle">Rejoignez la communauté et commencez à gagner !</p>
        </div>

        <!-- Bonus Badge -->
        <div class="bonus-badge">
          <span class="bonus-icon">🎁</span>
          <span class="bonus-text">500 COINS OFFERTS À L'INSCRIPTION !</span>
        </div>

        <!-- Form -->
        <form @submit.prevent="handleRegister" class="register-form">
          <!-- Username -->
          <div class="form-group">
            <label class="form-label">
              <span class="label-icon">👤</span>
              PSEUDO
            </label>
            <input
              v-model="formData.username"
              type="text"
              class="form-input"
              :class="{ 'has-error': errors.username }"
              placeholder="Choisissez votre pseudo..."
              maxlength="20"
              required
            />
            <div v-if="errors.username" class="error-message">{{ errors.username }}</div>
            <div class="input-hint">3-20 caractères, lettres et chiffres uniquement</div>
          </div>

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
                placeholder="Créez un mot de passe sécurisé..."
                minlength="8"
                required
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
            <div class="password-strength">
              <div class="strength-bar">
                <div class="strength-fill" :style="{ width: passwordStrength + '%' }" :class="passwordStrengthClass"></div>
              </div>
              <span class="strength-text">{{ passwordStrengthText }}</span>
            </div>
            <div class="input-hint">Minimum 8 caractères, avec majuscules, chiffres et symboles</div>
          </div>

          <!-- Confirm Password -->
          <div class="form-group">
            <label class="form-label">
              <span class="label-icon">🔐</span>
              CONFIRMER LE MOT DE PASSE
            </label>
            <input
              v-model="formData.confirmPassword"
              type="password"
              class="form-input"
              :class="{ 'has-error': errors.confirmPassword }"
              placeholder="Retapez votre mot de passe..."
              required
            />
            <div v-if="errors.confirmPassword" class="error-message">{{ errors.confirmPassword }}</div>
          </div>

          <!-- Terms & Conditions -->
          <div class="form-group checkbox-group">
            <label class="checkbox-label">
              <input
                v-model="formData.acceptTerms"
                type="checkbox"
                class="checkbox-input"
                required
              />
              <span class="checkbox-custom"></span>
              <span class="checkbox-text">
                J'accepte les <a href="#" class="link">conditions d'utilisation</a>
                et la <a href="#" class="link">politique de confidentialité</a>
              </span>
            </label>
            <div v-if="errors.acceptTerms" class="error-message">{{ errors.acceptTerms }}</div>
          </div>

          <!-- Submit Button -->
          <button type="submit" class="btn-submit" :disabled="isSubmitting">
            <span v-if="!isSubmitting" class="btn-content">
              <span class="btn-icon">🚀</span>
              <span class="btn-text">CRÉER MON COMPTE</span>
            </span>
            <span v-else class="btn-content">
              <span class="spinner"></span>
              <span class="btn-text">CRÉATION EN COURS...</span>
            </span>
          </button>
        </form>

        <!-- Card Footer -->
        <div class="card-footer">
          <p class="footer-text">
            Vous avez déjà un compte ?
            <button @click="goToLogin" class="footer-link">CONNEXION</button>
          </p>
        </div>

        <!-- Features -->
        <div class="features-list">
          <div class="feature-item">
            <span class="feature-icon">✅</span>
            <span class="feature-text">Bonus de bienvenue de 500 coins</span>
          </div>
          <div class="feature-item">
            <span class="feature-icon">✅</span>
            <span class="feature-text">Bonus quotidien gratuit</span>
          </div>
          <div class="feature-item">
            <span class="feature-icon">✅</span>
            <span class="feature-text">Accès à tous les modes de jeu</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'RegisterPage',
  data() {
    return {
      formData: {
        username: '',
        email: '',
        password: '',
        confirmPassword: '',
        acceptTerms: false
      },
      errors: {},
      showPassword: false,
      isSubmitting: false
    };
  },
  computed: {
    passwordStrength() {
      const password = this.formData.password;
      if (!password) return 0;

      let strength = 0;
      if (password.length >= 8) strength += 25;
      if (password.length >= 12) strength += 25;
      if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
      if (/\d/.test(password)) strength += 15;
      if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength += 10;

      return Math.min(strength, 100);
    },
    passwordStrengthClass() {
      if (this.passwordStrength < 40) return 'weak';
      if (this.passwordStrength < 70) return 'medium';
      return 'strong';
    },
    passwordStrengthText() {
      if (this.passwordStrength === 0) return '';
      if (this.passwordStrength < 40) return 'Faible';
      if (this.passwordStrength < 70) return 'Moyen';
      return 'Fort';
    }
  },
  methods: {
    validateForm() {
      this.errors = {};

      // Username validation
      if (this.formData.username.length < 3) {
        this.errors.username = 'Le pseudo doit contenir au moins 3 caractères';
      } else if (!/^[a-zA-Z0-9]+$/.test(this.formData.username)) {
        this.errors.username = 'Le pseudo ne peut contenir que des lettres et chiffres';
      }

      // Email validation
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.formData.email)) {
        this.errors.email = 'Adresse email invalide';
      }

      // Password validation
      if (this.formData.password.length < 8) {
        this.errors.password = 'Le mot de passe doit contenir au moins 8 caractères';
      } else if (this.passwordStrength < 40) {
        this.errors.password = 'Le mot de passe est trop faible';
      }

      // Confirm password validation
      if (this.formData.password !== this.formData.confirmPassword) {
        this.errors.confirmPassword = 'Les mots de passe ne correspondent pas';
      }

      // Terms validation
      if (!this.formData.acceptTerms) {
        this.errors.acceptTerms = 'Vous devez accepter les conditions d\'utilisation';
      }

      return Object.keys(this.errors).length === 0;
    },
    async handleRegister() {
      if (!this.validateForm()) {
        return;
      }

      this.isSubmitting = true;
      this.errors = {};

      try {
        console.log('🚀 Envoi de la requête d\'inscription...');
        const response = await fetch('/register', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
          },
          body: JSON.stringify({
            username: this.formData.username,
            email: this.formData.email,
            password: this.formData.password,
            password_confirmation: this.formData.confirmPassword
          }),
          credentials: 'same-origin'
        });

        const data = await response.json();
        console.log('📦 Réponse reçue:', data);

        if (!response.ok) {
          console.log('❌ Erreur dans la réponse:', response.status);
          if (data.errors) {
            // Afficher les erreurs de validation
            Object.keys(data.errors).forEach(key => {
              this.errors[key] = data.errors[key][0];
            });
          } else {
            this.errors.submit = data.message || 'Une erreur est survenue. Veuillez réessayer.';
          }
          return;
        }

        // Succès - Pas besoin de token, Laravel gère la session
        console.log('✅ Inscription réussie!');
        localStorage.setItem('user', JSON.stringify(data.user));

        console.log('📤 Émission de l\'événement registerSuccess...');
        this.$emit('registerSuccess', data.user);
      } catch (error) {
        console.error('❌ Erreur inscription complète:', error);
        this.errors.submit = '❌ Erreur: ' + (error.message || 'Problème de connexion au serveur');
      } finally {
        this.isSubmitting = false;
      }
    },
    goBack() {
      this.$emit('navigate', 'landing');
    },
    goToLogin() {
      this.$emit('navigate', 'login');
    }
  }
};
</script>

<style scoped>
.register-page {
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
  left: -100px;
  animation-delay: 0s;
}

.circle-2 {
  width: 600px;
  height: 600px;
  top: 50%;
  right: -200px;
  animation-delay: 5s;
}

.circle-3 {
  width: 500px;
  height: 500px;
  bottom: -150px;
  left: 30%;
  animation-delay: 10s;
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
.register-header {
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

/* Register Container */
.register-container {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
  position: relative;
  z-index: 10;
}

.register-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(20px);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 30px;
  padding: 40px;
  max-width: 500px;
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

/* Bonus Badge */
.bonus-badge {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  padding: 12px 20px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 30px;
  font-weight: 900;
  font-size: 0.95rem;
  animation: pulse 2s infinite;
}

.bonus-icon {
  font-size: 1.5rem;
}

/* Form */
.register-form {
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

.input-hint {
  color: rgba(255, 255, 255, 0.5);
  font-size: 0.75rem;
  font-weight: 500;
}

/* Password Strength */
.password-strength {
  display: flex;
  align-items: center;
  gap: 10px;
}

.strength-bar {
  flex: 1;
  height: 6px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  overflow: hidden;
}

.strength-fill {
  height: 100%;
  transition: all 0.3s;
  border-radius: 10px;
}

.strength-fill.weak {
  background: #ff4757;
}

.strength-fill.medium {
  background: #ffa502;
}

.strength-fill.strong {
  background: #00f260;
}

.strength-text {
  font-size: 0.8rem;
  font-weight: 700;
  min-width: 60px;
}

/* Checkbox */
.checkbox-group {
  margin-top: 10px;
}

.checkbox-label {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  cursor: pointer;
  font-size: 0.9rem;
  line-height: 1.4;
}

.checkbox-input {
  display: none;
}

.checkbox-custom {
  width: 22px;
  height: 22px;
  min-width: 22px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 6px;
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
  font-size: 0.9rem;
}

.checkbox-text {
  color: rgba(255, 255, 255, 0.8);
}

.link {
  color: #4facfe;
  text-decoration: none;
  font-weight: 700;
  transition: color 0.3s;
}

.link:hover {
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

/* Features List */
.features-list {
  margin-top: 25px;
  padding-top: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.feature-item {
  display: flex;
  align-items: center;
  gap: 10px;
  color: rgba(255, 255, 255, 0.8);
  font-size: 0.9rem;
}

.feature-icon {
  font-size: 1.2rem;
}

/* Responsive */
@media (max-width: 768px) {
  .register-card {
    padding: 30px 20px;
  }

  .card-title {
    font-size: 1.5rem;
  }

  .bonus-badge {
    font-size: 0.85rem;
    padding: 10px 15px;
  }
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.02);
  }
}
</style>
