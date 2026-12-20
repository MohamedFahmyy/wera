<template>
    <component :is="$route.meta.layout">
        <RouterView />
    </component>
</template>


<script setup>
import axios from 'axios';
import { onMounted, onBeforeUnmount, watch } from 'vue';
import { useAuth } from './stores/AuthStore';
import { useMaster } from './stores/MasterStore';
import { useChat } from './stores/ChatStore';
import Pusher from 'pusher-js';
import { useRoute, useRouter } from 'vue-router';


const authStore = useAuth();
const masterStore = useMaster();
const chatStore = useChat();
const route = useRoute();
const router = useRouter();

// After signing in from a reminder link, go where the link pointed (see Checkout.vue).
watch(() => authStore.token, (token) => {
    if (!token) return;
    let target = null;
    try {
        target = sessionStorage.getItem('afterLogin');
        sessionStorage.removeItem('afterLogin');
    } catch (e) { }
    if (target) {
        authStore.loginModal = false;
        router.push(target);
    }
});

// "?cart=1" (the link in older cart reminders) opens the cart panel. The short delay lets the page
// finish mounting first: Home closes the panel when it mounts. Not signed in -> ask to sign in,
// because the cart belongs to the customer's account.
watch(() => route.query.cart, (value) => {
    if (value !== '1') return;

    setTimeout(() => {
        if (authStore.token) {
            masterStore.basketCanvas = true;
        } else {
            authStore.loginModal = true;
        }
        const query = { ...route.query };
        delete query.cart;
        router.replace({ path: route.path, query });
    }, 400);
}, { immediate: true });


onMounted(() => {
    if (authStore.token) {
        startLastSeenUpdater(); // Start interval
        callLastSeenUpdater();  // Immediate call on mount
    }
    handlePusherChanel();
    masterStore.fetchCategories();
});

onBeforeUnmount(() => clearInterval(startLastSeenUpdater.intervalId));

const callLastSeenUpdater = async () => {
    await axios.post('/update-last-seen', {}, {
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            Authorization: authStore.token,
        },
    });
};

const startLastSeenUpdater = () => {
    startLastSeenUpdater.intervalId = setInterval(callLastSeenUpdater, 10 * 60 * 1000);
};

watch(() => authStore.token, () => {
    if (authStore.token) {
        startLastSeenUpdater();
        callLastSeenUpdater();
    } else {
        clearInterval(startLastSeenUpdater.intervalId);
    }
});


const fetchUnreadMessages = async () => {
    const response = await axios.get('/unread-messages', {
        params: {
            user_id: authStore.user?.id,
        }
    });

    chatStore.unreadMessages = response.data.data?.unread_messages;
};


const handlePusherChanel = () => {

    Pusher.logToConsole = false;

    if (!masterStore.pusher_app_key) {
        return;
    }

    const pusher = new Pusher(masterStore.pusher_app_key, {
        cluster: masterStore.pusher_app_cluster,
        encrypted: true,
    });

    let userId = authStore.user?.id;

    const channel = pusher.subscribe('chat_user_' + userId);

    channel.bind('send-message-to-user', function (data) {
        if (route.path != '/massages') {
            chatStore.activeShop = null;
            fetchUnreadMessages();
        }
    });
}
</script>
