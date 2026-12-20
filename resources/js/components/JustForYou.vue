<template>
    <div class="main-container py-12">

        <div v-if="!isLoading" class=" text-lg md:text-xl font-semibold leading-9">
            {{ $t('Just For You') }}
        </div>
        <!-- loading -->
        <SkeletonLoader v-else class="w-48 sm:w-60 md:w-72 lg:w-96 h-12 rounded-lg" />

        <!-- Products, with admin-placed advertisements woven in.

             `grid-flow-row-dense` matters here: an ad wider than the columns
             left in its row is pushed to the next one, and without dense
             packing the cells it skipped stay empty. Dense lets the following
             products backfill those holes.

             `auto-rows-fr` gives every row the same height, so a 1x2 ad is
             exactly two product cards tall rather than whatever its artwork
             happens to measure. -->
        <div v-if="!isLoading && products"
            class="mt-4 md:mt-8 grid grid-flow-row-dense auto-rows-fr grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-3 md:gap-6 items-stretch">
            <template v-for="slot in slots" :key="slot.key">
                <div v-if="slot.kind === 'ad'" :class="[AD_CELL_CLASSES, adSpanClass(slot.ad)]">
                    <GridAdvertisementCard :ad="slot.ad" />
                </div>
                <div v-else class="w-full">
                    <ProductCard :product="slot.product" />
                </div>
            </template>
        </div>

        <!-- loading -->
         <div v-if="isLoading" class="mt-4 md:mt-8 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-3 md:gap-6 items-start">
             <div v-for="i in 6" :key="i">
                 <SkeletonLoader class="w-full h-[220px] sm:h-[330px]" />
            </div>
        </div>

        <!-- Load More Products -->
        <div v-if="!isLoading" class="mt-4 md:mt-8 w-full flex justify-center">
            <button v-if="hasMoreProducts && !loadMore"
                class="md:w-72 px-6 py-2 md:py-3.5 rounded-[10px] border border-primary text-primary text-base font-medium leading-normal"
                @click="loadMoreProducts()">
                <span>{{ $t('Load More Products') }}</span>
            </button>

            <button v-if="loadMore"
                class="md:w-72 px-6 py-2 md:py-3.5 rounded-[10px] border border-primary-200 text-primary flex items-center justify-center cursor-not-allowed"
                disabled>
                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                {{ $t('Loading products') }}...
            </button>
        </div>

    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import ProductCard from './ProductCard.vue';
import GridAdvertisementCard from './GridAdvertisementCard.vue';
import { useAuth } from '../stores/AuthStore';
import SkeletonLoader from './SkeletonLoader.vue';
import { AD_CELL_CLASSES, adSpanClass, mergeGridSlots, useGridAdvertisements } from '../composables/useGridAdvertisements';

const authStore = useAuth();

// Shared across every grid on the page: one request, not one per section.
const { ensureLoaded, adsFor } = useGridAdvertisements();

onMounted(ensureLoaded);

const SECTION_KEY = 'all_products';

const props = defineProps({
    justForYou: Object,
    isLoading: Boolean
});

const currentPage = ref(2);
const hasMoreProducts = ref(false);
const totalPages = ref(1);
const loadMore = ref(false);

const products = ref([]);

// Products and scrolling ads merged at render time only: the API's product
// order is never rewritten, so an ad can be moved or removed in the admin
// without touching product data.
const slots = computed(() => mergeGridSlots(products.value || [], adsFor(SECTION_KEY)));
watch(() => props.justForYou, () => {
    products.value = props.justForYou?.products;
    totalPages.value = Math.ceil(props.justForYou?.total / 12);
    if (totalPages.value > 1) {
        hasMoreProducts.value = true;
    }
});

const loadMoreProducts = () => {
    loadMore.value = true
    axios.get('/home?page=' + currentPage.value + '&per_page=12',{
        headers: {
            Authorization: authStore.token
        }
    }).then((response) => {
        products.value = products.value.concat(response.data.data.just_for_you.products);
        currentPage.value++;
        if (currentPage.value >= totalPages.value) {
            hasMoreProducts.value = false;
        }
        loadMore.value = false
    }).catch((error) => {
        loadMore.value = false
        console.log(error);
    })
}

</script>
