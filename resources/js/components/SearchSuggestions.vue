<template>
    <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-lg">
        <div v-if="loading && !items.length" class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">
            {{ $t('Searching...') }}
        </div>

        <div v-else-if="!items.length" class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">
            {{ $t('No products found') }}
        </div>

        <div v-if="items.length && mode && mode !== 'exact'"
            class="border-b border-slate-100 dark:border-slate-700 px-4 py-2 text-xs text-slate-500 dark:text-slate-400">
            {{ mode === 'suggested' ? $t('No match found, popular products') : $t('No exact match, similar products') }}
        </div>

        <ul v-if="items.length" class="max-h-[60vh] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700">
            <li v-for="product in items" :key="product.id">
                <button type="button"
                    class="flex w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-slate-700"
                    @mousedown.prevent="$emit('select', product)">
                    <img :src="product.thumbnail" :alt="product.name"
                        class="h-10 w-10 shrink-0 rounded-md bg-slate-100 dark:bg-slate-700 object-contain" />
                    <span class="min-w-0 grow truncate text-sm text-slate-700 dark:text-slate-200">{{ product.name }}</span>
                    <span class="shrink-0 text-sm font-semibold text-primary">
                        {{ master.showCurrency(Number(product.discount_price > 0 ? product.discount_price : product.price).toFixed(2)) }}
                    </span>
                </button>
            </li>
        </ul>

        <button v-if="items.length" type="button"
            class="block w-full border-t border-slate-100 dark:border-slate-700 px-4 py-2.5 text-left text-sm font-semibold text-primary hover:bg-slate-50 dark:hover:bg-slate-700"
            @mousedown.prevent="$emit('all')">
            {{ $t('See all results for') }} "{{ term }}"
        </button>
    </div>
</template>

<script setup>
import { useMaster } from '../stores/MasterStore';

defineProps({
    items: { type: Array, default: () => [] },
    term: { type: String, default: '' },
    loading: Boolean,
    // 'exact' | 'similar' | 'suggested' (from the products API)
    mode: { type: String, default: null },
});

defineEmits(['select', 'all']);

const master = useMaster();
</script>
