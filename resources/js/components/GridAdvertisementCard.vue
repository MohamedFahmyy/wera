<template>
    <component :is="link ? 'router-link' : 'div'" :to="link"
        class="group relative block h-full w-full overflow-hidden rounded-lg border border-slate-100 bg-slate-100 dark:border-slate-700 dark:bg-slate-800">

        <!--
            Slides are stacked in the same absolute box and cross-faded rather
            than laid out in a track. The box is absolute so the creative adds
            no layout height of its own -- the grid cell decides the size, and
            a tall banner cannot stretch the row its product neighbours share.
            A single-image ad renders one layer at opacity 1 and starts no timer.
        -->
        <picture v-for="(slide, index) in slides" :key="`${slide.banner}-${index}`"
            class="absolute inset-0 block h-full w-full transition-opacity duration-700"
            :class="index === activeSlide ? 'opacity-100' : 'opacity-0'">
            <!-- Below 576px the grid is one or two narrow columns, so a wide
                 desktop creative would be cropped to nothing. -->
            <source v-if="slide.mobile_banner" :srcset="slide.mobile_banner" media="(max-width: 575px)">
            <img :src="slide.banner" :alt="captionTitle || $t('Advertisement')"
                :loading="index === 0 ? 'lazy' : 'eager'" decoding="async"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
        </picture>

        <!--
            The discount badge is rendered from the linked product's live
            discount, never from text baked into the creative: if the product
            stops being discounted the API drops `offer` and the badge goes
            with it, so the card cannot keep claiming a lapsed deal.
        -->
        <span v-if="offer"
            class="absolute left-2 top-2 z-10 rounded-2xl bg-red-500 px-2 py-0.5 text-[10px] font-bold text-white shadow sm:text-[11px]">
            {{ offerLabel }}
        </span>

        <!--
            Caption sizes down on a phone: at desktop sizes the title ran to
            three lines in a narrow card and the button wrapped mid-label.
        -->
        <div v-if="hasCaption"
            class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent px-2.5 pb-2.5 pt-5 sm:px-3.5 sm:pb-3 sm:pt-6">
            <p v-if="captionTitle" class="line-clamp-2 text-xs font-bold leading-tight text-white sm:text-sm">
                {{ captionTitle }}
            </p>
            <!-- Hidden on a phone: with the title clamped to two lines there
                 is no room left for a second block of copy. -->
            <p v-if="ad.description" class="mt-1 hidden line-clamp-2 text-[11px] leading-tight text-white/85 sm:block">
                {{ ad.description }}
            </p>
            <!-- The price the customer will actually be charged, beside the
                 struck-through list price. Shown only when a product is
                 linked, so a plain banner is unchanged. -->
            <p v-if="offer" class="mt-1 flex items-baseline gap-1.5">
                <span class="text-xs font-bold text-white sm:text-sm">{{ currency(offer.price) }}</span>
                <span class="text-[10px] text-white/70 line-through sm:text-[11px]">
                    {{ currency(offer.old_price) }}
                </span>
            </p>

            <!-- `whitespace-nowrap`: a two-word label broke across lines in a
                 narrow card and turned the pill into a two-line block. -->
            <span v-if="ad.cta_text"
                class="mt-1.5 inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-primary px-2.5 py-1 text-[10px] font-semibold text-white sm:mt-2 sm:px-3 sm:text-[11px]">
                {{ ad.cta_text }}
                <span aria-hidden="true">&rarr;</span>
            </span>
        </div>
    </component>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useMaster } from '../stores/MasterStore';

const props = defineProps({
    ad: { type: Object, required: true },
});

/**
 * The images to cycle through. Falls back to the single thumbnail so an ad
 * from an API build without `slides` still renders.
 */
const slides = computed(() => {
    const fromApi = (props.ad.slides || []).filter((slide) => slide && slide.banner);

    if (fromApi.length) {
        return fromApi;
    }

    return props.ad.thumbnail
        ? [{ banner: props.ad.thumbnail, mobile_banner: props.ad.mobile_thumbnail, cta_url: props.ad.cta_url }]
        : [];
});

const masterStore = useMaster();

/**
 * The live discount behind this ad, as the API resolved it from the linked
 * product. Null for a plain banner, and null again the moment the product
 * stops being discounted -- the card then renders without badge or price
 * rather than advertising an offer that no longer exists.
 */
const offer = computed(() => props.ad.offer || null);

/** "50% OFF" or "৫০০ OFF", matching how the product's discount was set. */
const offerLabel = computed(() => {
    if (!offer.value) {
        return '';
    }

    return offer.value.type === 'amount'
        ? `${masterStore.showCurrency(offer.value.value)} OFF`
        : `${offer.value.percentage}% OFF`;
});

const currency = (amount) => masterStore.showCurrency(amount);

/**
 * The caption's heading. The admin's own title wins; otherwise the generated
 * discount line is used only when there is no badge, since the badge already
 * states the discount and showing both repeated "50% OFF" on one card.
 */
const captionTitle = computed(() => props.ad.title || (offer.value ? '' : props.ad.headline || ''));

// A linked offer gives the caption something to show even with no copy typed.
const hasCaption = computed(() => Boolean(
    captionTitle.value || props.ad.description || props.ad.cta_text || offer.value,
));

// Internal links go through the router; anything else is left alone so an
// absolute URL is not turned into a broken SPA route.
const link = computed(() => {
    const url = (props.ad.cta_url || '').trim();

    if (!url || /^https?:\/\//i.test(url)) {
        return null;
    }

    return url.startsWith('/') ? url : `/${url}`;
});

const activeSlide = ref(0);
let slideTimer = null;

const stopSlideshow = () => {
    if (slideTimer) {
        clearInterval(slideTimer);
        slideTimer = null;
    }
};

const startSlideshow = () => {
    stopSlideshow();

    if (slides.value.length < 2) {
        return;
    }

    slideTimer = setInterval(() => {
        activeSlide.value = (activeSlide.value + 1) % slides.value.length;
    }, 3500);
};

onMounted(startSlideshow);
onBeforeUnmount(stopSlideshow);

// Ads arrive after the grid first renders, so a card that started as a single
// image can become a slider once the payload lands.
watch(() => slides.value.length, () => {
    activeSlide.value = 0;
    startSlideshow();
});
</script>
