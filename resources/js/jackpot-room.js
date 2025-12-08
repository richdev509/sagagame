import './bootstrap';
import { createApp } from 'vue';
import JackpotGameRoom from './components/JackpotGameRoom.vue';

const app = createApp({
    components: {
        JackpotGameRoom
    },
    data() {
        return {
            roomId: null
        };
    },
    mounted() {
        // Récupérer l'ID de la room depuis l'attribut data
        const appElement = document.getElementById('jackpot-room-app');
        this.roomId = parseInt(appElement.getAttribute('data-room-id'));
        console.log('🎮 Jackpot Room App chargée - Room ID:', this.roomId);
    },
    template: `
        <div class="min-h-screen bg-gray-900">
            <JackpotGameRoom v-if="roomId" :roomId="roomId" />
        </div>
    `
});

app.mount('#jackpot-room-app');
