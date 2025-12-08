<template>
    <div v-if="show" class="fixed inset-0 bg-black/80 flex items-center justify-center z-50">
        <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 border-2 border-yellow-500/50">
            <!-- Header -->
            <div class="text-center mb-6">
                <div class="text-6xl mb-4">🏆</div>
                <h2 class="text-3xl font-bold text-yellow-400 mb-2">CAGNOTTE HEBDOMADAIRE</h2>
                <p class="text-gray-300 text-sm">Rejoignez le tournoi et gagnez votre part !</p>
            </div>

            <!-- Cagnotte actuelle -->
            <div class="bg-gradient-to-r from-yellow-600 to-yellow-500 rounded-xl p-4 mb-6 text-center">
                <div class="text-sm text-yellow-100 mb-1">Prize Pool Total</div>
                <div class="text-4xl font-bold text-white">{{ formatCoins(totalPool) }}</div>
                <div class="text-xs text-yellow-100 mt-1">{{ totalMatches }} matchs joués cette semaine</div>
            </div>

            <!-- État de la queue - Animation Match Found -->
            <div v-if="matchFound" class="match-animation-container">
                <!-- Terrain de jeu avec grille lumineuse -->
                <div class="gaming-arena">
                    <!-- Grille lumineuse du terrain -->
                    <div class="grid-lines"></div>
                    <div class="glow-effect"></div>

                    <!-- Joueur 1 (gauche) -->
                    <div class="player player-left">
                        <div class="player-avatar">
                            <div class="avatar-circle">
                                <span class="text-4xl">👤</span>
                            </div>
                            <div class="player-trail"></div>
                        </div>
                        <div class="player-name">VOUS</div>
                    </div>

                    <!-- Joueur 2 (droite) -->
                    <div class="player player-right">
                        <div class="player-avatar">
                            <div class="avatar-circle">
                                <span class="text-4xl">👤</span>
                            </div>
                            <div class="player-trail"></div>
                        </div>
                        <div class="player-name">ADVERSAIRE</div>
                    </div>

                    <!-- Centre avec VS animé -->
                    <div class="vs-container">
                        <div class="vs-text">VS</div>
                        <div class="vs-circle"></div>
                    </div>

                    <!-- Éclairs et effets -->
                    <div class="lightning lightning-1"></div>
                    <div class="lightning lightning-2"></div>
                    <div class="lightning lightning-3"></div>

                    <!-- Particules -->
                    <div class="particles">
                        <div class="particle" v-for="i in 20" :key="i"></div>
                    </div>
                </div>

                <!-- Texte animé -->
                <div class="match-text">
                    <div class="match-title">MATCH TROUVÉ!</div>
                    <div class="match-subtitle">Préparation du combat...</div>
                </div>
            </div>

            <!-- Queue Timeout -->
            <div v-else-if="queueTimeout" class="text-center py-8">
                <div class="text-6xl mb-4">⏰</div>
                <p class="text-xl text-red-400 font-semibold mb-2">Aucun joueur trouvé</p>
                <p class="text-gray-400 text-sm mb-4">Réessayez dans 1 minute</p>
                <button 
                    @click="closeModal" 
                    class="px-6 py-2 bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold rounded-lg transition-all"
                >
                    Fermer
                </button>
            </div>

            <div v-else-if="inQueue" class="text-center py-8">
                <div class="animate-spin rounded-full h-16 w-16 border-4 border-yellow-500 border-t-transparent mx-auto mb-4"></div>
                <p class="text-xl text-yellow-400 font-semibold mb-2">Recherche d'adversaire...</p>
                <p class="text-gray-400 text-sm">{{ waitingPlayers }} joueur(s) en attente</p>
            </div>

            <!-- Info frais d'entrée -->
            <div v-else-if="!matchFound" class="bg-gray-800/50 rounded-lg p-4 mb-6">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-gray-300">Frais d'entrée:</span>
                    <span class="text-yellow-400 font-bold text-lg">{{ entryFee }} coins</span>
                </div>
                <div class="text-xs text-gray-400 space-y-1">
                    <div>✅ 90% va au prize pool</div>
                    <div>✅ Top 10 partagent les gains</div>
                    <div>✅ +3 points par victoire, +1 par nul</div>
                </div>
            </div>

            <!-- Distribution des prix -->
            <div class="bg-gray-800/30 rounded-lg p-3 mb-6">
                <div class="text-xs text-gray-400 mb-2 font-semibold">Distribution des prix:</div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-400">🥇 1er:</span>
                        <span class="text-yellow-400 font-bold">40%</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">🥈 2e:</span>
                        <span class="text-yellow-400 font-bold">25%</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">🥉 3e:</span>
                        <span class="text-yellow-400 font-bold">15%</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">4-10:</span>
                        <span class="text-yellow-400 font-bold">2.5% chacun</span>
                    </div>
                </div>
            </div>

            <!-- Boutons -->
            <div v-if="!matchFound" class="flex gap-3">
                <button
                    v-if="!inQueue"
                    @click="closeModal"
                    class="flex-1 px-6 py-3 bg-gray-700 hover:bg-gray-600 text-white rounded-lg font-semibold transition-colors">
                    Annuler
                </button>
                <button
                    v-if="inQueue"
                    @click="cancelQueue"
                    class="flex-1 px-6 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold transition-colors">
                    Quitter la file
                </button>
                <button
                    v-if="!inQueue"
                    @click="joinQueue"
                    :disabled="loading"
                    class="flex-1 px-6 py-3 bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-white rounded-lg font-bold transition-all transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed">
                    REJOINDRE
                </button>
            </div>

            <!-- Votre solde -->
            <div class="mt-4 text-center text-sm text-gray-400">
                Votre solde: <span class="text-yellow-400 font-semibold">{{ userCoins }} coins</span>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'JackpotQueueModal',
    props: {
        show: {
            type: Boolean,
            default: false
        },
        userCoins: {
            type: Number,
            default: 0
        }
    },
    data() {
        return {
            loading: false,
            inQueue: false,
            matchFound: false,
            totalPool: 0,
            totalMatches: 0,
            entryFee: 50,
            checkInterval: null,
            heartbeatInterval: null,
            pollingAttempts: 0,
            maxPollingAttempts: 30, // 30 tentatives = ~1 minute (2s + 3s + 5s + ... + 15s)
            currentPollingDelay: 2000, // Commence à 2 secondes
            waitingPlayers: 0,
            queueTimeout: false
        };
    },
    watch: {
        show(val) {
            if (val) {
                this.fetchJackpotInfo();
                this.resetQueueState();
            } else {
                this.stopPolling();
                this.stopHeartbeat();
            }
        }
    },
    methods: {
        async fetchJackpotInfo() {
            try {
                const response = await window.axios.get('/jackpot/current');
                const data = response.data;
                this.totalPool = data.total_pool;
                this.totalMatches = data.total_matches;
                this.entryFee = data.entry_fee;
            } catch (error) {
                console.error('Erreur lors du chargement des infos jackpot:', error);
            }
        },
        async joinQueue() {
            if (this.userCoins < this.entryFee) {
                alert('Pas assez de coins !');
                return;
            }

            this.loading = true;
            try {
                const response = await window.axios.post('/jackpot/join-queue');
                const data = response.data;

                if (data.success) {
                    if (data.matched) {
                        // Match trouvé immédiatement
                        console.log('Match immédiat! Room ID:', data.room_id);
                        this.matchFound = true;
                        this.inQueue = false;
                        this.loading = false;

                        // Après 3 secondes d'animation, vérifier et rediriger
                        setTimeout(async () => {
                            await this.verifyAndRedirectToRoom(data.room_id);
                        }, 3000);
                        return; // Important: sortir pour ne pas exécuter le finally
                    } else {
                        // En attente
                        this.inQueue = true;
                        this.startPolling();
                        this.startHeartbeat();
                    }
                    // Mettre à jour le solde
                    this.$emit('update-coins');
                } else {
                    alert(data.message || 'Erreur lors de la connexion');
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert(error.response?.data?.message || 'Erreur de connexion');
            } finally {
                this.loading = false;
            }
        },
        startPolling() {
            this.pollingAttempts = 0;
            this.currentPollingDelay = 2000;
            this.queueTimeout = false;
            this.checkForMatch();
        },
        async checkForMatch() {
            if (this.queueTimeout || this.matchFound) return;

            this.pollingAttempts++;

            try {
                const response = await window.axios.get('/jackpot/check-match');
                const data = response.data;

                if (data.matched) {
                    console.log('Match trouvé via polling! Room ID:', data.room_id);
                    this.stopPolling();
                    this.stopHeartbeat();
                    this.matchFound = true;
                    this.inQueue = false;

                    // Après 3 secondes d'animation, vérifier et rediriger
                    setTimeout(async () => {
                        await this.verifyAndRedirectToRoom(data.room_id);
                    }, 3000);
                    return;
                }

                // Vérifier si timeout (1 minute)
                if (this.pollingAttempts >= this.maxPollingAttempts) {
                    this.handleQueueTimeout();
                    return;
                }

                // Backoff exponentiel
                if (this.pollingAttempts <= 1) {
                    this.currentPollingDelay = 2000; // 2s
                } else if (this.pollingAttempts <= 2) {
                    this.currentPollingDelay = 3000; // 3s
                } else if (this.pollingAttempts <= 3) {
                    this.currentPollingDelay = 5000; // 5s
                } else if (this.pollingAttempts <= 5) {
                    this.currentPollingDelay = 8000; // 8s
                } else {
                    this.currentPollingDelay = 15000; // 15s max
                }

                // Planifier la prochaine vérification
                this.checkInterval = setTimeout(() => this.checkForMatch(), this.currentPollingDelay);

            } catch (error) {
                console.error('Erreur lors de la vérification:', error);
                // Réessayer avec le même délai
                this.checkInterval = setTimeout(() => this.checkForMatch(), this.currentPollingDelay);
            }
        },
        handleQueueTimeout() {
            this.queueTimeout = true;
            this.inQueue = false;
            this.stopPolling();
            this.stopHeartbeat();
            
            // Quitter la queue automatiquement
            window.axios.post('/jackpot/leave-queue').catch(err => console.error(err));
        },
        startHeartbeat() {
            // Envoyer heartbeat toutes les 5 secondes
            this.heartbeatInterval = setInterval(async () => {
                try {
                    const response = await window.axios.post('/jackpot/queue/heartbeat');
                    const data = response.data;
                    
                    if (data.success) {
                        this.waitingPlayers = data.waiting_players || 0;
                    } else {
                        // Si pas dans la queue, arrêter
                        this.stopHeartbeat();
                        this.stopPolling();
                    }
                } catch (error) {
                    console.error('Erreur heartbeat:', error);
                }
            }, 5000);
        },
        stopHeartbeat() {
            if (this.heartbeatInterval) {
                clearInterval(this.heartbeatInterval);
                this.heartbeatInterval = null;
            }
        },
        resetQueueState() {
            this.pollingAttempts = 0;
            this.currentPollingDelay = 2000;
            this.queueTimeout = false;
            this.waitingPlayers = 0;
        },
        stopPolling() {
            if (this.checkInterval) {
                clearTimeout(this.checkInterval);
                this.checkInterval = null;
            }
        },
        async cancelQueue() {
            try {
                await window.axios.post('/jackpot/leave-queue');
                this.stopPolling();
                this.stopHeartbeat();
                this.closeModal();
            } catch (error) {
                console.error('Erreur:', error);
            }
        },
        closeModal() {
            this.inQueue = false;
            this.matchFound = false;
            this.queueTimeout = false;
            this.stopPolling();
            this.stopHeartbeat();
            this.$emit('close');
        },
        formatCoins(amount) {
            return amount.toLocaleString() + ' 🪙';
        },
        async verifyAndRedirectToRoom(roomId) {
            try {
                console.log('🔍 Vérification de la room:', roomId);

                // Vérifier que la room existe et est prête
                const response = await window.axios.get(`/jackpot/room-data/${roomId}`);
                const roomData = response.data;

                console.log('📦 Room data reçue:', JSON.stringify(roomData, null, 2));

                // Vérifications détaillées
                if (!roomData) {
                    throw new Error('Room non trouvée');
                }

                console.log('🔎 Vérification status:', roomData.status);
                if (roomData.status !== 'playing') {
                    throw new Error(`Room pas encore prête (status: ${roomData.status})`);
                }

                console.log('🔎 Vérification joueurs - player1_id:', roomData.player1_id, 'player2_id:', roomData.player2_id);
                if (!roomData.player1_id || !roomData.player2_id) {
                    throw new Error(`Joueurs manquants (p1: ${roomData.player1_id}, p2: ${roomData.player2_id})`);
                }

                console.log('✅ Room vérifiée et prête!');
                console.log('✅ Joueurs présents:', roomData.player1_id, roomData.player2_id);
                console.log('✅ Statut:', roomData.status);
                console.log('✅ Bet amount:', roomData.bet_amount);

                // Redirection directe vers la page de la room
                console.log('🚀 Redirection directe vers la room...');
                window.location.href = `/jackpot/room/${roomId}`;

            } catch (error) {
                console.error('❌ Erreur lors de la vérification de la room:', error);
                alert('Erreur: Impossible de rejoindre la room. ' + (error.response?.data?.message || error.message));
                this.closeModal();
            }
        }
    },
    beforeUnmount() {
        this.stopPolling();
    }
};
</script>

<style scoped>
/* Modal Overlay - doit être au-dessus de tout */
.fixed {
    position: fixed !important;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 9999 !important;
}

.inset-0 {
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
}

.bg-black\/80 {
    background-color: rgba(0, 0, 0, 0.8);
}

.flex {
    display: flex;
}

.items-center {
    align-items: center;
}

.justify-center {
    justify-content: center;
}

.z-50 {
    z-index: 9999;
}

/* Modal Content */
.bg-gradient-to-br {
    background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
}

.from-gray-900 {
    --tw-gradient-from: #111827;
}

.to-gray-800 {
    --tw-gradient-to: #1f2937;
}

.rounded-2xl {
    border-radius: 1rem;
}

.shadow-2xl {
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

.p-8 {
    padding: 2rem;
}

.max-w-md {
    max-width: 28rem;
}

.w-full {
    width: 100%;
}

.mx-4 {
    margin-left: 1rem;
    margin-right: 1rem;
}

.border-2 {
    border-width: 2px;
    border-style: solid;
}

.border-yellow-500\/50 {
    border-color: rgba(234, 179, 8, 0.5);
}

/* Text styles */
.text-center {
    text-align: center;
}

.mb-6 {
    margin-bottom: 1.5rem;
}

.mb-4 {
    margin-bottom: 1rem;
}

.mb-3 {
    margin-bottom: 0.75rem;
}

.mb-2 {
    margin-bottom: 0.5rem;
}

.mb-1 {
    margin-bottom: 0.25rem;
}

.mt-1 {
    margin-top: 0.25rem;
}

.mt-4 {
    margin-top: 1rem;
}

.text-6xl {
    font-size: 3.75rem;
    line-height: 1;
}

.text-3xl {
    font-size: 1.875rem;
    line-height: 2.25rem;
}

.text-4xl {
    font-size: 2.25rem;
    line-height: 2.5rem;
}

.text-xl {
    font-size: 1.25rem;
    line-height: 1.75rem;
}

.text-lg {
    font-size: 1.125rem;
    line-height: 1.75rem;
}

.text-sm {
    font-size: 0.875rem;
    line-height: 1.25rem;
}

.text-xs {
    font-size: 0.75rem;
    line-height: 1rem;
}

.font-bold {
    font-weight: 700;
}

.font-semibold {
    font-weight: 600;
}

.text-yellow-400 {
    color: #facc15;
}

.text-yellow-100 {
    color: #fef3c7;
}

.text-white {
    color: white;
}

.text-gray-300 {
    color: #d1d5db;
}

.text-gray-400 {
    color: #9ca3af;
}

.text-red-600 {
    color: #dc2626;
}

/* Backgrounds */
.bg-gradient-to-r {
    background-image: linear-gradient(to right, var(--tw-gradient-stops));
}

.from-yellow-600 {
    --tw-gradient-from: #ca8a04;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);
}

.to-yellow-500 {
    --tw-gradient-to: #eab308;
}

.bg-gray-800\/50 {
    background-color: rgba(31, 41, 55, 0.5);
}

.bg-gray-800\/30 {
    background-color: rgba(31, 41, 55, 0.3);
}

.bg-gray-700 {
    background-color: #374151;
}

.bg-red-600 {
    background-color: #dc2626;
}

.rounded-xl {
    border-radius: 0.75rem;
}

.rounded-lg {
    border-radius: 0.5rem;
}

/* Layout */
.py-8 {
    padding-top: 2rem;
    padding-bottom: 2rem;
}

.p-4 {
    padding: 1rem;
}

.p-3 {
    padding: 0.75rem;
}

.px-6 {
    padding-left: 1.5rem;
    padding-right: 1.5rem;
}

.py-3 {
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
}

.gap-3 {
    gap: 0.75rem;
}

.gap-2 {
    gap: 0.5rem;
}

.gap-1 {
    gap: 0.25rem;
}

.space-y-1 > * + * {
    margin-top: 0.25rem;
}

/* Grid */
.grid {
    display: grid;
}

.grid-cols-2 {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

/* Flex */
.flex-1 {
    flex: 1 1 0%;
}

.justify-between {
    justify-content: space-between;
}

/* Spinner */
.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.rounded-full {
    border-radius: 9999px;
}

.h-16 {
    height: 4rem;
}

.w-16 {
    width: 4rem;
}

.border-4 {
    border-width: 4px;
}

.border-yellow-500 {
    border-color: #eab308;
}

.border-t-transparent {
    border-top-color: transparent;
}

.mx-auto {
    margin-left: auto;
    margin-right: auto;
}

/* Buttons */
button {
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 600;
    border: none;
    outline: none;
}

.hover\:bg-gray-600:hover {
    background-color: #4b5563;
}

.hover\:bg-red-700:hover {
    background-color: #b91c1c;
}

.hover\:from-yellow-600:hover {
    --tw-gradient-from: #ca8a04;
}

.hover\:to-yellow-700:hover {
    --tw-gradient-to: #a16207;
}

.hover\:scale-105:hover {
    transform: scale(1.05);
}

.disabled\:opacity-50:disabled {
    opacity: 0.5;
}

.disabled\:cursor-not-allowed:disabled {
    cursor: not-allowed;
}

.transition-colors {
    transition-property: color, background-color, border-color;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}

.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}

.transform {
    transform: translateZ(0);
}

/* Badge */
.badge {
    display: inline-block;
}

.inventory-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background-color: #ef4444;
    color: white;
    border-radius: 9999px;
    padding: 0.125rem 0.5rem;
    font-size: 0.75rem;
    font-weight: 700;
}

/* ============================================ */
/* MATCH FOUND GAMING ANIMATION */
/* ============================================ */

.match-animation-container {
    position: relative;
    width: 100%;
    height: 350px;
    overflow: hidden;
    margin-bottom: 20px;
}

/* Terrain de jeu */
.gaming-arena {
    position: relative;
    width: 100%;
    height: 280px;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
    border-radius: 20px;
    overflow: hidden;
    box-shadow:
        0 0 50px rgba(234, 179, 8, 0.3),
        inset 0 0 50px rgba(234, 179, 8, 0.1);
}

/* Grille lumineuse du terrain */
.grid-lines {
    position: absolute;
    width: 100%;
    height: 100%;
    background-image:
        linear-gradient(0deg, rgba(234, 179, 8, 0.1) 1px, transparent 1px),
        linear-gradient(90deg, rgba(234, 179, 8, 0.1) 1px, transparent 1px);
    background-size: 30px 30px;
    animation: gridMove 2s linear infinite;
}

@keyframes gridMove {
    0% { transform: perspective(500px) rotateX(60deg) translateY(0); }
    100% { transform: perspective(500px) rotateX(60deg) translateY(30px); }
}

/* Effet de lueur central */
.glow-effect {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(234, 179, 8, 0.4) 0%, transparent 70%);
    transform: translate(-50%, -50%);
    animation: pulse 1.5s ease-in-out infinite;
}

/* Joueurs */
.player {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 10;
}

.player-left {
    left: -100px;
    animation: slideInLeft 1s ease-out forwards;
}

.player-right {
    right: -100px;
    animation: slideInRight 1s ease-out forwards;
}

@keyframes slideInLeft {
    to {
        left: 50px;
    }
}

@keyframes slideInRight {
    to {
        right: 50px;
    }
}

.player-avatar {
    position: relative;
}

.avatar-circle {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #eab308 0%, #f59e0b 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow:
        0 0 30px rgba(234, 179, 8, 0.8),
        0 0 60px rgba(234, 179, 8, 0.4);
    animation: avatarBounce 0.6s ease-in-out infinite alternate;
    border: 4px solid rgba(255, 255, 255, 0.3);
}

@keyframes avatarBounce {
    from { transform: translateY(0); }
    to { transform: translateY(-10px); }
}

.player-trail {
    position: absolute;
    top: 50%;
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, transparent, #eab308, transparent);
    transform: translateY(-50%);
    animation: trailPulse 1s ease-in-out infinite;
}

.player-left .player-trail {
    left: 85px;
}

.player-right .player-trail {
    right: 85px;
}

@keyframes trailPulse {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 1; }
}

.player-name {
    text-align: center;
    margin-top: 10px;
    font-weight: bold;
    color: #eab308;
    font-size: 14px;
    text-shadow: 0 0 10px rgba(234, 179, 8, 0.8);
    letter-spacing: 2px;
}

/* VS Central */
.vs-container {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 20;
}

.vs-text {
    font-size: 60px;
    font-weight: 900;
    color: #fff;
    text-shadow:
        0 0 20px #eab308,
        0 0 40px #eab308,
        0 0 60px #eab308;
    animation: vsScale 1s ease-in-out infinite alternate;
    letter-spacing: 10px;
}

@keyframes vsScale {
    from { transform: scale(1); }
    to { transform: scale(1.2); }
}

.vs-circle {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 120px;
    height: 120px;
    border: 3px solid #eab308;
    border-radius: 50%;
    transform: translate(-50%, -50%);
    animation: circleRotate 2s linear infinite;
    box-shadow:
        0 0 20px rgba(234, 179, 8, 0.6),
        inset 0 0 20px rgba(234, 179, 8, 0.3);
}

@keyframes circleRotate {
    from { transform: translate(-50%, -50%) rotate(0deg); }
    to { transform: translate(-50%, -50%) rotate(360deg); }
}

/* Éclairs */
.lightning {
    position: absolute;
    width: 2px;
    height: 100%;
    background: linear-gradient(to bottom, transparent, #eab308, transparent);
    opacity: 0;
    animation: lightningStrike 2s ease-in-out infinite;
}

.lightning-1 {
    left: 30%;
    animation-delay: 0s;
}

.lightning-2 {
    left: 50%;
    animation-delay: 0.6s;
}

.lightning-3 {
    left: 70%;
    animation-delay: 1.2s;
}

@keyframes lightningStrike {
    0%, 100% { opacity: 0; transform: scaleY(0); }
    5% { opacity: 1; transform: scaleY(1); }
    10% { opacity: 0; transform: scaleY(0); }
    15% { opacity: 1; transform: scaleY(1); }
    20%, 100% { opacity: 0; transform: scaleY(0); }
}

/* Particules */
.particles {
    position: absolute;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.particle {
    position: absolute;
    width: 4px;
    height: 4px;
    background: #eab308;
    border-radius: 50%;
    opacity: 0;
    animation: particleFloat 3s ease-in-out infinite;
    box-shadow: 0 0 10px #eab308;
}

.particle:nth-child(1) { left: 10%; animation-delay: 0s; }
.particle:nth-child(2) { left: 20%; animation-delay: 0.2s; }
.particle:nth-child(3) { left: 30%; animation-delay: 0.4s; }
.particle:nth-child(4) { left: 40%; animation-delay: 0.6s; }
.particle:nth-child(5) { left: 50%; animation-delay: 0.8s; }
.particle:nth-child(6) { left: 60%; animation-delay: 1s; }
.particle:nth-child(7) { left: 70%; animation-delay: 1.2s; }
.particle:nth-child(8) { left: 80%; animation-delay: 1.4s; }
.particle:nth-child(9) { left: 90%; animation-delay: 1.6s; }
.particle:nth-child(10) { left: 15%; animation-delay: 1.8s; }
.particle:nth-child(11) { left: 25%; animation-delay: 2s; }
.particle:nth-child(12) { left: 35%; animation-delay: 2.2s; }
.particle:nth-child(13) { left: 45%; animation-delay: 2.4s; }
.particle:nth-child(14) { left: 55%; animation-delay: 2.6s; }
.particle:nth-child(15) { left: 65%; animation-delay: 2.8s; }
.particle:nth-child(16) { left: 75%; animation-delay: 0.3s; }
.particle:nth-child(17) { left: 85%; animation-delay: 0.5s; }
.particle:nth-child(18) { left: 95%; animation-delay: 0.7s; }
.particle:nth-child(19) { left: 5%; animation-delay: 0.9s; }
.particle:nth-child(20) { left: 50%; animation-delay: 1.1s; }

@keyframes particleFloat {
    0% {
        bottom: 0;
        opacity: 0;
        transform: translateX(0) scale(0);
    }
    10% {
        opacity: 1;
        transform: translateX(0) scale(1);
    }
    90% {
        opacity: 1;
    }
    100% {
        bottom: 100%;
        opacity: 0;
        transform: translateX(30px) scale(0);
    }
}

/* Texte Match */
.match-text {
    text-align: center;
    margin-top: 20px;
}

.match-title {
    font-size: 32px;
    font-weight: 900;
    background: linear-gradient(90deg, #eab308, #f59e0b, #eab308);
    background-size: 200% auto;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    animation: shimmer 2s linear infinite;
    text-shadow: 0 0 30px rgba(234, 179, 8, 0.5);
    letter-spacing: 3px;
}

.match-subtitle {
    font-size: 14px;
    color: #94a3b8;
    margin-top: 8px;
    animation: fadeInOut 1.5s ease-in-out infinite;
}

@keyframes shimmer {
    to { background-position: 200% center; }
}

@keyframes fadeInOut {
    0%, 100% { opacity: 0.5; }
    50% { opacity: 1; }
}
</style>
