import './bootstrap';
import { createApp } from 'vue';
import LandingPage from './components/LandingPage.vue';
import RegisterPage from './components/RegisterPage.vue';
import LoginPage from './components/LoginPage.vue';
import HomePage from './components/HomePage.vue';

const app = createApp({
  data() {
    return {
      currentPage: 'landing', // landing, register, login, home
      user: null,
      isAuthenticated: false,
      isLoading: true
    };
  },
  components: {
    LandingPage,
    RegisterPage,
    LoginPage,
    HomePage
  },
  async mounted() {
    // Vérifier si l'utilisateur est déjà connecté via session Laravel
    await this.checkAuth();

    // Vérifier si on revient d'un paiement
    this.checkPaymentResult();
  },
  methods: {
    checkPaymentResult() {
      const urlParams = new URLSearchParams(window.location.search);
      const success = urlParams.get('success');
      const message = urlParams.get('message');
      const coins = urlParams.get('coins');

      if (success !== null) {
        // Afficher le résultat du paiement
        this.showPaymentResult(success === 'true', message, coins);

        // Nettoyer l'URL
        window.history.replaceState({}, document.title, window.location.pathname);
      }
    },
    showPaymentResult(success, message, coins) {
      const icon = success ? '✓' : '✕';
      const title = success ? 'Paiement réussi !' : 'Paiement échoué';
      const bgColor = success ? 'linear-gradient(135deg, #11998e 0%, #38ef7d 100%)' : 'linear-gradient(135deg, #eb3349 0%, #f45c43 100%)';

      let content = `
        <div style="text-align: center;">
          <div style="width: 80px; height: 80px; border-radius: 50%; background: ${bgColor};
                      display: flex; align-items: center; justify-content: center;
                      margin: 0 auto 20px; font-size: 40px; color: white;">
            ${icon}
          </div>
          <h2 style="font-size: 24px; font-weight: bold; margin-bottom: 10px;">${title}</h2>
          <p style="font-size: 16px; margin-bottom: 20px;">${message || ''}</p>
      `;

      if (success && coins) {
        content += `
          <div style="background: ${bgColor}; border-radius: 10px; padding: 20px; margin-bottom: 20px;">
            <div style="font-size: 36px; font-weight: bold; color: white;">
              🪙 +${coins}
            </div>
            <p style="color: white; margin: 0;">Les coins ont été ajoutés à votre compte !</p>
          </div>
        `;
        // Rafraîchir les données utilisateur
        this.refreshUserData();
      }

      content += '</div>';

      // Créer une modal simple
      const modal = document.createElement('div');
      modal.innerHTML = `
        <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                    background: rgba(0, 0, 0, 0.7); z-index: 10000; display: flex;
                    align-items: center; justify-content: center; padding: 20px;">
          <div style="background: white; border-radius: 20px; padding: 40px;
                      max-width: 500px; width: 100%; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);">
            ${content}
            <button onclick="this.closest('div[style*=fixed]').parentElement.remove()"
                    style="padding: 12px 30px; font-size: 16px; font-weight: bold;
                           color: white; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                           border: none; border-radius: 10px; cursor: pointer; width: 100%;">
              Retour au jeu
            </button>
          </div>
        </div>
      `;
      document.body.appendChild(modal);
    },
    async checkAuth() {
      try {
        const response = await fetch('/me', {
          method: 'GET',
          headers: {
            'Accept': 'application/json',
          },
          credentials: 'same-origin'
        });

        if (response.ok) {
          const userData = await response.json();
          console.log('✅ Utilisateur déjà connecté:', userData);
          this.user = userData;
          this.isAuthenticated = true;
          this.currentPage = 'home';
        } else {
          console.log('ℹ️ Aucune session active');
        }
      } catch (error) {
        console.log('ℹ️ Vérification session:', error.message);
      } finally {
        this.isLoading = false;
      }
    },
    async refreshUserData() {
      // Rafraîchir les données utilisateur depuis le serveur
      try {
        const response = await fetch('/me', {
          method: 'GET',
          headers: {
            'Accept': 'application/json',
          },
          credentials: 'same-origin'
        });

        if (response.ok) {
          const userData = await response.json();
          this.user = userData;
          console.log('🔄 Données utilisateur rafraîchies:', userData);
        }
      } catch (error) {
        console.error('❌ Erreur rafraîchissement:', error);
      }
    },
    handleNavigation(page) {
      this.currentPage = page;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    handleRegisterSuccess(userData) {
      console.log('✅ handleRegisterSuccess appelé avec:', userData);
      this.user = userData;
      this.isAuthenticated = true;
      this.currentPage = 'home';
      console.log('✅ État mis à jour - currentPage:', this.currentPage, 'isAuthenticated:', this.isAuthenticated);
    },
    handleLoginSuccess(userData) {
      console.log('✅ handleLoginSuccess appelé avec:', userData);
      this.user = userData;
      this.isAuthenticated = true;
      this.currentPage = 'home';
      console.log('✅ État mis à jour - currentPage:', this.currentPage, 'isAuthenticated:', this.isAuthenticated);
    },
    handleLogout() {
      this.user = null;
      this.isAuthenticated = false;
      this.currentPage = 'landing';

      // Appeler la route logout pour détruire la session
      fetch('/logout', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        credentials: 'same-origin'
      }).then(() => {
        console.log('✅ Déconnexion réussie');
      }).catch(error => {
        console.error('❌ Erreur déconnexion:', error);
      });
    }
  },
  template: `
    <div id="app">
      <!-- Loader pendant la vérification de la session -->
      <div v-if="isLoading" class="app-loader">
        <div class="loader-spinner"></div>
        <p>Chargement...</p>
      </div>

      <LandingPage
        v-if="!isLoading && currentPage === 'landing'"
        @navigate="handleNavigation"
      />

      <RegisterPage
        v-if="!isLoading && currentPage === 'register'"
        @navigate="handleNavigation"
        @registerSuccess="handleRegisterSuccess"
      />

      <LoginPage
        v-if="!isLoading && currentPage === 'login'"
        @navigate="handleNavigation"
        @loginSuccess="handleLoginSuccess"
      />

      <HomePage
        v-if="!isLoading && currentPage === 'home' && isAuthenticated"
        :userName="user ? user.username : 'Joueur'"
        :userCoins="user ? user.coins : 0"
        :userLevel="user ? user.level : 1"
        :userWins="user ? user.wins : 0"
        :userLosses="user ? user.losses : 0"
        :userDraws="user ? user.draws : 0"
        @logout="handleLogout"
        @refreshUser="refreshUserData"
      />
    </div>
  `
});

app.mount('#app');
