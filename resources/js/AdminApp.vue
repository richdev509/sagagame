<template>
  <div class="admin-container">
    <!-- Login Page -->
    <AdminLoginPage
      v-if="currentPage === 'login'"
      @login-success="handleLoginSuccess"
    />

    <!-- Dashboard -->
    <AdminDashboard
      v-if="currentPage === 'dashboard'"
      :admin="admin"
      @logout="handleLogout"
      @navigate="handleNavigation"
    />

    <!-- Settings Page -->
    <AdminSettingsPage
      v-if="currentPage === 'settings'"
      :admin="admin"
      @logout="handleLogout"
      @navigate="handleNavigation"
    />

    <!-- Game Rules Page -->
    <AdminGameRulesPage
      v-if="currentPage === 'game-rules'"
      :admin="admin"
      @logout="handleLogout"
      @navigate="handleNavigation"
    />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import AdminLoginPage from './pages/AdminLoginPage.vue';
import AdminDashboard from './pages/AdminDashboard.vue';
import AdminSettingsPage from './pages/AdminSettingsPage.vue';
import AdminGameRulesPage from './pages/AdminGameRulesPage.vue';

const currentPage = ref('login');
const admin = ref(null);

onMounted(async () => {
  await checkAuth();
});

async function checkAuth() {
  try {
    const response = await fetch('/admin/check', {
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (data.authenticated) {
      admin.value = data.user;
      currentPage.value = 'dashboard';
    } else {
      currentPage.value = 'login';
    }
  } catch (error) {
    console.error('Erreur vérification auth:', error);
    currentPage.value = 'login';
  }
}

function handleLoginSuccess(userData) {
  admin.value = userData;
  currentPage.value = 'dashboard';
}

function handleLogout() {
  fetch('/admin/logout', {
    method: 'POST',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    },
    credentials: 'same-origin'
  }).then(() => {
    admin.value = null;
    currentPage.value = 'login';
  });
}

function handleNavigation(page) {
  currentPage.value = page;
}
</script>

<style scoped>
.admin-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
</style>
