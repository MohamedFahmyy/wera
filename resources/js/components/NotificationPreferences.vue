<template>
    <div class="max-w-[920px] mx-auto mt-4 bg-white dark:bg-slate-800 rounded-xl md:rounded-2xl p-3 md:p-4 xl:p-6">
        <div class="p-4 bg-slate-50 dark:bg-slate-900 rounded-xl border border-slate-100 dark:border-slate-700">
            <div class="text-primary text-sm font-medium mb-3">{{ $t('Messages') }}</div>

            <label v-for="option in options" :key="option.key"
                class="flex items-start justify-between gap-4 py-3 border-b last:border-b-0 border-slate-200 dark:border-slate-700 cursor-pointer">
                <span>
                    <span class="block text-slate-800 dark:text-slate-100 text-sm font-medium">{{ option.label }}</span>
                    <span class="block text-slate-500 dark:text-slate-400 text-xs mt-0.5">{{ option.note }}</span>
                </span>
                <input type="checkbox" class="sr-only peer" :checked="prefs[option.key]" :disabled="saving || !loaded"
                    @change="save(option.key, $event.target.checked)" />
                <span
                    class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-300 dark:bg-slate-600 transition peer-checked:bg-primary peer-disabled:opacity-60 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"></span>
            </label>
        </div>
    </div>
</template>

<script setup>
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';
import { useAuth } from '../stores/AuthStore';
import localization from '../localization';

const t = localization.i18n.global.t;
const authStore = useAuth();

const prefs = ref({ automation_notifications: true, whatsapp_marketing: false });
const loaded = ref(false);
const saving = ref(false);

const options = computed(() => [
    {
        key: 'automation_notifications',
        label: t('Notifications in the app'),
        note: t('Back in stock, price drops and reminders in the app and as push notifications.'),
    },
    {
        key: 'whatsapp_marketing',
        label: t('Offers and reminders on WhatsApp'),
        note: t('Cart reminders, price drops and review requests. Order updates are always sent.'),
    },
]);

const headers = () => ({ Authorization: authStore.token });

onMounted(() => {
    axios.get('/notification-preferences', { headers: headers() })
        .then((response) => {
            prefs.value = response.data.data;
            loaded.value = true;
        })
        .catch(() => {});
});

const save = (key, value) => {
    const previous = prefs.value[key];
    prefs.value[key] = value;
    saving.value = true;

    axios.post('/notification-preferences', { [key]: value }, { headers: headers() })
        .then((response) => {
            prefs.value = response.data.data;
        })
        .catch(() => {
            // Put the switch back so it never shows a choice that was not saved.
            prefs.value[key] = previous;
        })
        .finally(() => {
            saving.value = false;
        });
};
</script>
