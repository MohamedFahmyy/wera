<template>
    <div class="main-container py-12">

        <!-- Header -->
        <div v-if="!isLoading" class="flex justify-between items-center gap-4">
            <div class="text-slate-800 dark:text-white text-lg md:text-xl font-semibold leading-9">{{ $t('Popular Products') }}</div>

            <router-link to="/most-popular" class="flex items-center gap-1">
                <div class="text-slate-600 dark:text-slate-300 text-base font-normal leading-normal">{{ $t('View All') }}</div>
                <ArrowRightIcon class="w-5 h-5 text-slate-600" />
            </router-link>
        </div>
        <!-- loading -->
        <SkeletonLoader v-else class="w-48 sm:w-60 md:w-72 lg:w-96 h-12 rounded-lg" />

        <!-- Products -->
        <div class="mt-8 grid grid-flow-row-dense auto-rows-fr grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-3 md:gap-6 items-stretch">

            <template v-if="!isLoading" v-for="slot in slots" :key="slot.key">
                <div v-if="slot.kind === 'ad'" :class="[AD_CELL_CLASSES, adSpanClass(slot.ad)]">
                    <GridAdvertisementCard :ad="slot.ad" />
                </div>
                <div v-else class="w-full">
                    <ProductCard :product="slot.product" />
                </div>
            </template>

            <!-- loading -->
            <div v-else v-for="i in 6" :key="i">
                <SkeletonLoader class="w-full h-[220px] sm:h-[330px]" />
            </div>
        </div>

    </div>
</template>

<script setup>
import { ArrowRightIcon } from '@heroicons/vue/24/outline';
import ProductCard from './ProductCard.vue';
import GridAdvertisementCard from './GridAdvertisementCard.vue';
import SkeletonLoader from './SkeletonLoader.vue';
import { computed, onMounted } from 'vue';
import { AD_CELL_CLASSES, adSpanClass, mergeGridSlots, useGridAdvertisements } from '../composables/useGridAdvertisements';

const props = defineProps({
    products: Array,
    isLoading: Boolean,
});

// Shared across every grid on the page: one request, not one per section.
const { ensureLoaded, adsFor } = useGridAdvertisements();

onMounted(ensureLoaded);

// Products and ads merged at render time only -- the API's product order is
// never rewritten, so an ad can be moved or removed in the admin without
// touching product data.
const slots = computed(() => mergeGridSlots(props.products || [], adsFor('popular_products')));

</script>
