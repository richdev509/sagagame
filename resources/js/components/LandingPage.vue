<template>
  <div class="landing-page">
    <!-- Header -->
    <header class="landing-header">
      <div class="logo">
        <span class="logo-icon">⚡</span>
        <span class="logo-text">JEXU</span>
      </div>
      <nav class="nav-buttons">
        <button @click="goToLogin" class="btn-nav btn-login">
          <span class="btn-icon">🔓</span>
          CONNEXION
        </button>
        <button @click="goToRegister" class="btn-nav btn-register">
          <span class="btn-icon">✨</span>
          INSCRIPTION
        </button>
      </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero-section">
      <div class="hero-content-center">
        <div class="hero-badge">
          <span class="badge-icon">🎮</span>
          <span class="badge-text">JEU EN LIGNE MULTIJOUEUR</span>
        </div>

        <h1 class="hero-title">
          <span class="title-line">AFFRONTEZ LES</span>
          <span class="title-line gradient-text">MEILLEURS JOUEURS</span>
          <span class="title-line">DU TIC-TAC-TOE</span>
        </h1>

        <p class="hero-description">
          Pariez vos coins, défiez vos adversaires et remportez des victoires épiques
          dans des parties intenses allant du 3×3 classique au 6×6 avancé !
        </p>

        <div class="hero-stats">
          <div class="stat-item">
            <span class="stat-value">{{ onlinePlayers }}</span>
            <span class="stat-label">Joueurs en ligne</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat-item">
            <span class="stat-value">{{ activeRooms }}</span>
            <span class="stat-label">Parties actives</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat-item">
            <span class="stat-value">{{ totalCoinsWon.toLocaleString() }}</span>
            <span class="stat-label">Coins gagnés aujourd'hui</span>
          </div>
        </div>

        <!-- Game Preview -->
        <div class="game-preview-center">
          <div class="preview-card">
            <div class="preview-header">
              <span class="preview-badge">APERÇU DU JEU</span>
              <span class="preview-status">🔴 LIVE</span>
            </div>
            <div class="preview-grid">
              <div v-for="(cell, index) in previewBoard" :key="index"
                   class="preview-cell"
                   :class="{ 'has-symbol': cell }">
                {{ cell }}
              </div>
            </div>
            <div class="preview-footer">
              <div class="player-preview">
                <span class="player-avatar">👤</span>
                <span class="player-name">Jean</span>
              </div>
              <div class="vs-text">VS</div>
              <div class="player-preview">
                <span class="player-avatar">👤</span>
                <span class="player-name">Marie</span>
              </div>
            </div>
          </div>
        </div>

        <!-- CTA Button -->
        <div class="cta-button-center">
          <button @click="goToRegister" class="btn-cta btn-primary">
            <span class="btn-icon">🚀</span>
            <span class="btn-text">COMMENCER À JOUER</span>
          </button>
        </div>
      </div>
    </section>

    <!-- Winners Notification -->
    <section class="winners-section">
      <div class="section-header-center">
        <div class="live-indicator">
          <span class="live-dot"></span>
          <span class="live-text">EN DIRECT</span>
        </div>
        <h2 class="section-title-notification">
          <span class="title-icon">🏆</span>
          DERNIERS GAGNANTS
        </h2>
      </div>

      <div class="winners-notifications">
        <div v-for="winner in winners.slice(0, 5)" :key="winner.id" class="notification-item">
          <div class="notification-avatar">
            <span class="avatar-emoji">{{ winner.avatar }}</span>
          </div>
          <div class="notification-content">
            <span class="notification-name">{{ winner.name }}</span>
            <span class="notification-text">a remporté <strong>{{ winner.prize }} 💰</strong></span>
          </div>
          <span class="notification-time">{{ winner.time }}</span>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="landing-footer">
      <div class="footer-content">
        <div class="footer-logo">
          <span class="logo-icon">⚡</span>
          <span class="logo-text">JEXU</span>
        </div>
        <p class="footer-text">© 2025 JEXU - Tous droits réservés</p>
        <div class="footer-links">
          <a href="#" class="footer-link">Conditions</a>
          <span class="link-divider">•</span>
          <a href="#" class="footer-link">Confidentialité</a>
          <span class="link-divider">•</span>
          <a href="#" class="footer-link">Contact</a>
        </div>
      </div>
    </footer>
  </div>
</template>

<script>
export default {
  name: 'LandingPage',
  data() {
    return {
      onlinePlayers: 1247,
      activeRooms: 89,
      totalCoinsWon: 45678,
      previewBoard: ['X', '', 'O', '', 'X', '', 'O', '', 'X'],
      winners: [
        { id: 1, name: 'DragonSlayer', avatar: '🐉', prize: 1250, time: 'il y a 2 min' },
        { id: 2, name: 'NinjaKing', avatar: '🥷', prize: 890, time: 'il y a 5 min' },
        { id: 3, name: 'LuckyGirl', avatar: '🍀', prize: 2100, time: 'il y a 8 min' },
        { id: 4, name: 'ProGamer', avatar: '🎮', prize: 670, time: 'il y a 12 min' },
        { id: 5, name: 'QueenBee', avatar: '👑', prize: 1540, time: 'il y a 15 min' },
        { id: 6, name: 'FireStorm', avatar: '🔥', prize: 3200, time: 'il y a 18 min' },
        { id: 7, name: 'IceWizard', avatar: '❄️', prize: 980, time: 'il y a 22 min' },
        { id: 8, name: 'ThunderBolt', avatar: '⚡', prize: 1780, time: 'il y a 25 min' },
      ],
      currentWinnerIndex: 0,
    };
  },
  computed: {
    displayedWinners() {
      // Créer une liste infinie pour l'animation
      return [...this.winners, ...this.winners];
    }
  },
  mounted() {
    // Animation des stats
    this.animateStats();

    // Rotation du board preview
    this.animatePreview();
  },
  methods: {
    goToLogin() {
      this.$emit('navigate', 'login');
    },
    goToRegister() {
      this.$emit('navigate', 'register');
    },
    animateStats() {
      setInterval(() => {
        // Simuler des changements de stats
        this.onlinePlayers = Math.floor(Math.random() * 200) + 1100;
        this.activeRooms = Math.floor(Math.random() * 30) + 70;
        this.totalCoinsWon += Math.floor(Math.random() * 500) + 100;
      }, 5000);
    },
    animatePreview() {
      setInterval(() => {
        const emptyIndices = this.previewBoard
          .map((cell, index) => cell === '' ? index : null)
          .filter(index => index !== null);

        if (emptyIndices.length > 0) {
          const randomIndex = emptyIndices[Math.floor(Math.random() * emptyIndices.length)];
          const symbol = Math.random() > 0.5 ? 'X' : 'O';
          this.previewBoard[randomIndex] = symbol;
        } else {
          // Reset board
          this.previewBoard = ['', '', '', '', '', '', '', '', ''];
        }
      }, 1500);
    }
  }
};
</script>

<style scoped>
.landing-page {
  min-height: 100vh;
  background: linear-gradient(180deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
  color: white;
  overflow-x: hidden;
}

/* Header */
.landing-header {
  padding: 20px 5%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: rgba(0, 0, 0, 0.3);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  position: sticky;
  top: 0;
  z-index: 100;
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

.nav-buttons {
  display: flex;
  gap: 12px;
}

.btn-nav {
  padding: 10px 20px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 8px;
  border: none;
}

.btn-login {
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.btn-login:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-2px);
}

.btn-register {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
  box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
}

.btn-register:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(79, 172, 254, 0.6);
}

/* Hero Section */
.hero-section {
  padding: 60px 5% 80px;
  max-width: 900px;
  margin: 0 auto;
}

.hero-content-center {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 30px;
  text-align: center;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(79, 172, 254, 0.2);
  border: 2px solid rgba(79, 172, 254, 0.4);
  padding: 10px 20px;
  border-radius: 50px;
  width: fit-content;
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 1px;
}

.hero-title {
  font-size: 3.5rem;
  font-weight: 900;
  line-height: 1.1;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.gradient-text {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.hero-description {
  font-size: 1.1rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.8);
  max-width: 700px;
  margin: 0 auto;
}

.hero-stats {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 30px;
  padding: 20px;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 15px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  width: 100%;
  max-width: 700px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.stat-value {
  font-size: 2rem;
  font-weight: 900;
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.stat-label {
  font-size: 0.85rem;
  color: rgba(255, 255, 255, 0.6);
  font-weight: 600;
}

.stat-divider {
  width: 1px;
  height: 40px;
  background: rgba(255, 255, 255, 0.2);
}

.cta-button-center {
  display: flex;
  justify-content: center;
  width: 100%;
}

.btn-cta {
  padding: 15px 30px;
  border-radius: 12px;
  font-weight: 900;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 10px;
  border: none;
  letter-spacing: 0.5px;
}

.btn-primary {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
  box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
}

.btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 35px rgba(79, 172, 254, 0.6);
}

.btn-secondary {
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.btn-secondary:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-3px);
}

.btn-cta.large {
  padding: 20px 40px;
  font-size: 1.2rem;
}

/* Game Preview */
.game-preview-center {
  width: 100%;
  max-width: 500px;
  margin: 0 auto;
}

.preview-card {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  padding: 25px;
  backdrop-filter: blur(10px);
  transition: transform 0.3s;
}

.preview-card:hover {
  transform: translateY(-5px);
}

.preview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.preview-badge {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  padding: 6px 15px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.5px;
}

.preview-status {
  font-size: 0.9rem;
  font-weight: 700;
  animation: pulse 2s infinite;
}

.preview-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 20px;
}

.preview-cell {
  aspect-ratio: 1;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  font-weight: 900;
  transition: all 0.3s;
}

.preview-cell.has-symbol {
  background: rgba(79, 172, 254, 0.1);
  border-color: rgba(79, 172, 254, 0.3);
  animation: fadeIn 0.5s;
}

.preview-footer {
  display: flex;
  justify-content: space-around;
  align-items: center;
  padding-top: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.player-preview {
  display: flex;
  align-items: center;
  gap: 10px;
}

.player-avatar {
  font-size: 2rem;
}

.player-name {
  font-weight: 700;
  font-size: 0.95rem;
}

.vs-text {
  font-weight: 900;
  font-size: 1.2rem;
  color: rgba(255, 255, 255, 0.5);
}

/* Winners Section */
.winners-section {
  padding: 60px 5% 80px;
  max-width: 900px;
  margin: 0 auto;
}

.section-header-center {
  text-align: center;
  margin-bottom: 30px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 15px;
}

.section-title-notification {
  font-size: 1.8rem;
  font-weight: 900;
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 0;
  color: white;
}

.title-icon {
  font-size: 2rem;
}

.live-indicator {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 71, 87, 0.2);
  border: 2px solid rgba(255, 71, 87, 0.4);
  padding: 6px 12px;
  border-radius: 50px;
  font-size: 0.8rem;
}

.live-dot {
  width: 8px;
  height: 8px;
  background: #ff4757;
  border-radius: 50%;
  animation: pulse 2s infinite;
}

.live-text {
  font-weight: 700;
  font-size: 0.8rem;
  color: #ff4757;
}

.winners-notifications {
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-width: 700px;
  margin: 0 auto;
}

.notification-item {
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 15px;
  padding: 15px 20px;
  display: flex;
  align-items: center;
  gap: 15px;
  backdrop-filter: blur(10px);
  transition: all 0.3s;
  animation: slideIn 0.5s ease;
}

.notification-item:hover {
  transform: translateX(5px);
  border-color: rgba(255, 215, 0, 0.4);
  background: rgba(255, 255, 255, 0.08);
}

.notification-avatar {
  font-size: 2.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 50px;
  height: 50px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
}

.avatar-emoji {
  font-size: 1.8rem;
}

.notification-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.notification-name {
  font-weight: 900;
  font-size: 1rem;
  color: white;
}

.notification-text {
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.7);
}

.notification-text strong {
  color: #ffd700;
  font-weight: 900;
}

.notification-time {
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.5);
  font-weight: 600;
  white-space: nowrap;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

/* Footer */
.landing-footer {
  padding: 40px 5%;
  background: rgba(0, 0, 0, 0.5);
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-content {
  max-width: 1400px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 15px;
}

.footer-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 900;
  font-size: 1.5rem;
}

.footer-text {
  color: rgba(255, 255, 255, 0.6);
  font-size: 0.9rem;
  margin: 0;
}

.footer-links {
  display: flex;
  align-items: center;
  gap: 15px;
}

.footer-link {
  color: rgba(255, 255, 255, 0.7);
  text-decoration: none;
  font-size: 0.9rem;
  transition: color 0.3s;
}

.footer-link:hover {
  color: #4facfe;
}

.link-divider {
  color: rgba(255, 255, 255, 0.3);
}

/* Animations */
@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: scale(0.8);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

/* Responsive */
@media (max-width: 768px) {
  .landing-header {
    flex-direction: column;
    gap: 20px;
  }

  .hero-title {
    font-size: 2rem;
  }

  .hero-stats {
    flex-direction: column;
    gap: 15px;
  }

  .stat-divider {
    display: none;
  }

  .section-title-notification {
    font-size: 1.3rem;
  }

  .notification-item {
    padding: 12px 15px;
  }

  .notification-avatar {
    width: 40px;
    height: 40px;
    font-size: 2rem;
  }

  .notification-name {
    font-size: 0.9rem;
  }

  .notification-text {
    font-size: 0.85rem;
  }
}
</style>
