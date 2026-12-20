<template>
    <div ref="rootEl" :style="cardStyle" class="relative h-full flex flex-col bg-white dark:bg-slate-800 rounded-[12px] shadow-[0_8px_24px_rgba(15,23,42,0.06)] border border-slate-200 dark:border-slate-700 overflow-visible"
        :dir="master.langDirection || 'ltr'"
        @mouseleave="activeCategory = null">
        <!-- <div class="flex items-center gap-2 px-4 py-3.5 border-b border-slate-100 bg-gradient-to-r from-primary to-primary-600 text-white rounded-t-[22px]">
            <Bars3Icon class="w-5 h-5" />
            <div class="text-sm font-bold leading-normal">{{ $t('All Categories') }}</div>
        </div> -->

        <!-- Outer: room taken by the header (no scroll). Inner: the part of the card still on
             screen, scrolling on its own. Together they keep the card's height, so the page does not move. -->
        <div class="flex-1 min-h-0 flex flex-col" :style="listOuterStyle">
        <div class="flex-1 overflow-y-auto py-2" :style="listInnerStyle">
            <button
                v-for="category in categories"
                :key="category.id"
                type="button"

                 class="w-full px-4 py-3 flex items-center gap-3.5 text-left dark:border-b dark:border-slate-600 dark:last:border-b-0 transition-all duration-200"
                :class="activeCategory?.id === category.id ? 'bg-primary-50 dark:bg-slate-700 text-primary' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 hover:text-primary'"
                @mouseenter="setActiveCategory(category)"
                @focus="setActiveCategory(category)"
                @click="goToCategory(category)">
                <img
                    :src="category.icon || category.thumbnail"
                    :alt="category.name"
                    loading="lazy"
                    class="w-7 h-7 object-contain shrink-0" />
                <span class="flex-1 min-w-0 text-[15px] font-medium truncate">{{ category.name }}</span>
                <ChevronRightIcon class="w-4 h-4 shrink-0" />
            </button>
        </div>
        </div>

        <router-link
            ref="footerEl"
            to="/categories"
            class="px-4 py-3.5 border-t border-slate-100 dark:border-slate-700 text-[15px] font-semibold text-slate-700 dark:text-slate-300 hover:text-primary transition-colors flex items-center gap-2">
            <Squares2X2Icon class="w-4 h-4" />
            {{ $t('View All Categories') }}
        </router-link>

        <div
            v-if="activeCategory && activeCategory.sub_categories?.length"
            class="hidden xl:block absolute z-30 w-fit"
            :style="{ top: `${panel.top}px` }"
            :class="[
                master.langDirection === 'rtl' ? 'right-full pr-4' : 'left-full pl-4'
            ]">
            <div class="rounded-[26px] bg-white dark:bg-slate-800 shadow-[0_30px_70px_rgba(15,23,42,0.14)] dark:shadow-[0_30px_70px_rgba(0,0,0,0.4)] dark:border dark:border-slate-700 p-6 overflow-y-auto"
                :style="{ maxHeight: `${panel.maxHeight}px`, minHeight: `${Math.min(620, panel.maxHeight)}px` }">
                <div
                    class="flex flex-row items-stretch gap-6 h-full w-fit max-w-full">
                    <div class="min-w-0" :style="{ width: `${contentWidth}px` }">
                        <div class="flex items-start justify-between gap-4 rounded-[24px] bg-white dark:bg-slate-800 px-1 pb-5 border-slate-200 dark:border-slate-700">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-14 h-14 rounded-full bg-primary-50 flex items-center justify-center shrink-0">
                                    <img
                                        :src="activeCategory.icon || activeCategory.thumbnail"
                                        :alt="activeCategory.name"
                                        class="w-8 h-8 object-contain" />
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xl font-bold text-slate-900 dark:text-white truncate">{{ activeCategory.name }}</div>
                                    <div class="text-sm text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">
                                        {{ activeCategory.description || $t('Explore curated products from this category.') }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-5">
                            <div
                                class="grid w-fit max-w-full justify-start gap-y-3 gap-x-4"
                                :style="{ gridTemplateColumns: `repeat(${activeCategoryColumns.length || 1}, ${COLUMN_WIDTH}px)` }">
                                <div
                                    v-for="(column, columnIndex) in activeCategoryColumns"
                                    :key="`subcategory-column-${activeCategory.id}-${columnIndex}`"
                                    class="min-w-0 space-y-2">
                                    <button
                                        v-for="subcategory in column"
                                        :key="`subcategory-${subcategory.id}`"
                                        type="button"
                                        class="group flex w-full items-center gap-2.5 rounded-2xl border-slate-100 dark:border-slate-600 bg-white dark:bg-slate-700 px-2.5 py-2.5 text-left transition-all duration-200 hover:border-primary-200 hover:bg-primary-50/40 dark:hover:bg-slate-600"
                                        @click="goToSubcategory(activeCategory, subcategory)">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-600">
                                            <img
                                                :src="subcategory.thumbnail || activeCategory.icon || activeCategory.thumbnail"
                                                :alt="subcategory.name"
                                                class="h-7 w-7 object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[15px] font-medium text-slate-800 dark:text-slate-200 group-hover:text-primary transition-colors">
                                                {{ subcategory.name }}
                                            </div>
                                            <div class="truncate text-[12px] font-medium text-slate-600 dark:text-slate-400 group-hover:text-primary transition-colors">
                                                {{ subcategory.short_description }}
                                            </div>
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <div class="mt-6 flex justify-center">
                                <button
                                    type="button"
                                    class="inline-flex min-w-[220px] items-center justify-center rounded-lg border border-primary px-6 py-3 text-sm font-semibold text-primary transition hover:bg-primary hover:text-white"
                                    @click="goToCategory(activeCategory)">
                                    {{ `${$t('View All')} ${activeCategory.name}` }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="hasActiveCategoryBanner && panel.showBanner"
                        class="hidden xl:block w-[280px] 2xl:w-[320px] rounded-[24px] overflow-hidden border border-slate-100 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 self-stretch min-h-[420px] relative shrink-0">
                        <img
                            :src="activeCategoryBanner"
                            :alt="`${activeCategory.name} banner`"
                            class="absolute inset-0 w-full h-full object-cover" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { ChevronRightIcon, Squares2X2Icon } from '@heroicons/vue/24/outline';
import { useMaster } from '../stores/MasterStore';

const master = useMaster();
const router = useRouter();

const props = defineProps({
    categories: {
        type: Array,
        default: () => []
    }
});

const activeCategory = ref(null);
const rootEl = ref(null);
const MAX_SUBCATEGORY_COLUMNS = 4;
const SUBCATEGORIES_PER_COLUMN = 6;
const COLUMN_WIDTH = 240;   // one subcategory column
const COLUMN_GAP = 16;      // gap-x-4
const PANEL_PADDING = 48;   // p-6 on both sides
const PANEL_OFFSET = 16;    // pl-4 / pr-4 between the sidebar and the panel
const BANNER_WIDTH = 304;   // banner (280) + gap-6
const EDGE = 16;            // keep this much space to the screen edge

/*
 * Where the panel can go: below the sticky header (it used to open at the sidebar's top,
 * which slides under the header when the page is scrolled) and only as wide as the space
 * left on screen (it used to take a fixed width and run off the right edge).
 */
const panel = reactive({ top: 0, maxHeight: 620, maxColumns: MAX_SUBCATEGORY_COLUMNS, showBanner: true });
const headerBottom = ref(0);
const sidebarTop = ref(0);
const footerEl = ref(null);
// The card's own height while nothing is moved; held while the list is moved so the page never shifts.
const naturalHeight = ref(0);

const measure = () => {
    const root = rootEl.value;
    if (!root) return;

    const rect = root.getBoundingClientRect();
    const header = document.querySelector('[data-sticky-header]');
    const below = header ? Math.max(0, header.getBoundingClientRect().bottom) : 0;
    headerBottom.value = below;
    sidebarTop.value = rect.top;
    if (!listRoom.value || !naturalHeight.value) {
        naturalHeight.value = rect.height;
    }

    // The sidebar has scrolled away under the header: close the panel. Without this, a mouse
    // resting on the panel never fires mouseleave and the panel rides down the page to the footer.
    if (rect.bottom <= below + 60) {
        activeCategory.value = null;
    }

    // Kept under the header, but never lower than the sidebar's own bottom, so it stays beside it.
    panel.top = Math.min(Math.max(0, below + 12 - rect.top), Math.max(0, rect.height - 60));
    panel.maxHeight = Math.max(240, window.innerHeight - Math.max(rect.top + panel.top, below + 12) - EDGE);

    const space = master.langDirection === 'rtl'
        ? rect.left - PANEL_OFFSET - EDGE
        : window.innerWidth - rect.right - PANEL_OFFSET - EDGE;
    const fits = (cols, banner) => PANEL_PADDING + cols * COLUMN_WIDTH + (cols - 1) * COLUMN_GAP + (banner ? BANNER_WIDTH : 0) <= space;

    let cols = MAX_SUBCATEGORY_COLUMNS;
    while (cols > 1 && !fits(cols, false)) cols--;
    panel.maxColumns = cols;
    panel.showBanner = fits(Math.min(cols, neededColumns.value), true);
};

// (3) When the page is scrolled and the sidebar's top is under the header, the list moves into
// the part of the card still on screen and scrolls there, so no category is hidden. The card's
// height stays the same (hidden + visible + footer), so nothing else on the page moves. Once
// most of the card has scrolled away, it simply scrolls away like the rest of the page.
const listRoom = computed(() => {
    const hidden = Math.round(headerBottom.value - sidebarTop.value);
    const footer = footerEl.value?.$el?.offsetHeight ?? 52;
    const visible = Math.round(sidebarTop.value + naturalHeight.value - headerBottom.value - footer);

    return hidden > 0 && visible >= 160 ? { hidden, visible } : null;
});

const cardStyle = computed(() => (listRoom.value ? { height: `${naturalHeight.value}px` } : {}));
const listOuterStyle = computed(() => (listRoom.value ? { paddingTop: `${listRoom.value.hidden}px` } : {}));
const listInnerStyle = computed(() => (listRoom.value ? { maxHeight: `${listRoom.value.visible}px` } : {}));

const onScrollOrResize = (event) => {
    // A new window size changes the card's height: measure it afresh.
    if (event?.type === 'resize') {
        naturalHeight.value = 0;
    }
    measure();
};

// The header grows and shrinks on its own (its bottom row hides on scroll, with an animation),
// so measure again whenever its size changes, not only on scroll.
let headerObserver = null;

onMounted(() => {
    measure();
    window.addEventListener('scroll', onScrollOrResize, { passive: true });
    window.addEventListener('resize', onScrollOrResize);

    const header = document.querySelector('[data-sticky-header]');
    if (header && typeof ResizeObserver !== 'undefined') {
        headerObserver = new ResizeObserver(() => measure());
        headerObserver.observe(header);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScrollOrResize);
    window.removeEventListener('resize', onScrollOrResize);
    headerObserver?.disconnect();
});

const activeCategoryBanner = computed(() => activeCategory.value?.banner);

const hasActiveCategoryBanner = computed(() => Boolean(activeCategoryBanner.value));

const shownSubcategories = computed(() => (activeCategory.value?.sub_categories || []).slice(0, MAX_SUBCATEGORY_COLUMNS * SUBCATEGORIES_PER_COLUMN));

// Columns the category would like (6 per column), before the screen width is considered.
const neededColumns = computed(() => Math.min(MAX_SUBCATEGORY_COLUMNS, Math.ceil(shownSubcategories.value.length / SUBCATEGORIES_PER_COLUMN)) || 1);

const activeCategoryColumns = computed(() => {
    const subcategories = shownSubcategories.value;

    if (!subcategories.length) {
        return [];
    }

    // Fewer columns on a narrower screen; the subcategories move into the columns that fit.
    const columnCount = Math.max(1, Math.min(neededColumns.value, panel.maxColumns));
    const perColumn = Math.ceil(subcategories.length / columnCount);

    return Array.from({ length: columnCount }, (_, index) => (
        subcategories.slice(index * perColumn, (index + 1) * perColumn)
    )).filter((column) => column.length);
});

const contentWidth = computed(() => {
    const cols = activeCategoryColumns.value.length || 1;

    return cols * COLUMN_WIDTH + (cols - 1) * COLUMN_GAP;
});

watch(() => props.categories, (categories) => {
    if (!categories.length) {
        activeCategory.value = null;
        return;
    }

    if (activeCategory.value && !categories.find((category) => category.id === activeCategory.value.id)) {
        activeCategory.value = null;
    }
}, { immediate: true });

const setActiveCategory = (category) => {
    activeCategory.value = category;
    measure();
};

const goToCategory = (category) => {
    if (!category?.slug) {
        return;
    }

    router.push({ name: 'products', query: { category_slug: category.slug } });
};

const goToSubcategory = (category, subcategory) => {
    if (!category?.slug || !subcategory?.slug) {
        return;
    }

    router.push({ name: 'products', query: { category_slug: category.slug, sub_category_slug: subcategory.slug } });
};
</script>
