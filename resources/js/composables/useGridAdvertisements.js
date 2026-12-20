import { ref } from 'vue';

/**
 * In-grid advertisements, fetched once per page load and shared by every
 * section.
 *
 * Module-level state on purpose: several grids on one page each ask for their
 * own section, and one request covers all of them rather than one per grid.
 */
const sections = ref({});
const status = ref('idle');

/**
 * Grid span classes for an advertisement cell.
 *
 * Written out as whole literal strings because Tailwind scans source text:
 * a class built by interpolation (`col-span-${n}`) is never emitted into the
 * stylesheet, and there is no safelist in this project.
 *
 * Every class is `sm:`-prefixed because `AD_CELL_CLASSES` keeps the cell out
 * of the document below that breakpoint: on a phone the grid is one or two
 * narrow columns, an ad there is a full-width tile between products, and the
 * home page is meant to show one banner only. Spans start at the 3-column
 * `sm` grid and widen from there, clamped so a 3-wide ad never exceeds the
 * columns its breakpoint has.
 */
const COLUMN_SPAN_CLASSES = {
    1: 'sm:col-span-1',
    2: 'sm:col-span-2',
    3: 'sm:col-span-2 md:col-span-3',
};

const ROW_SPAN_CLASSES = {
    1: 'sm:row-span-1',
    2: 'sm:row-span-2',
    3: 'sm:row-span-2 xl:row-span-3',
};

/**
 * The ad cell itself. `hidden sm:block` is the single switch that keeps
 * in-grid advertisements off phones -- the cell leaves the grid entirely, so
 * it consumes no column and the products close up behind it.
 */
export const AD_CELL_CLASSES = 'hidden sm:block w-full';

const clamp = (value, min, max) => Math.min(Math.max(Number(value) || min, min), max);

export const adSpanClass = (ad) => {
    const columns = clamp(ad?.column_span, 1, 3);
    const rows = clamp(ad?.row_span, 1, 3);

    return `${COLUMN_SPAN_CLASSES[columns]} ${ROW_SPAN_CLASSES[rows]}`;
};

/**
 * Weaves advertisements into a product list without touching the product
 * order: an ad at `position: 3` renders after the third product, and the
 * products either side keep the sequence the API returned.
 *
 * Returns a flat slot list the grid renders in order; CSS Grid handles the
 * reflow when an ad spans more than one cell.
 */
export const mergeGridSlots = (products = [], ads = []) => {
    const productSlots = products.map((product, index) => ({
        kind: 'product',
        product,
        key: `product-${product?.id ?? index}`,
    }));

    if (!ads.length) {
        return productSlots;
    }

    // Group by insertion point so several ads can share one position, in the
    // order the API sorted them.
    const byPosition = new Map();

    ads.forEach((ad) => {
        const at = Math.max(Number(ad.position) || 0, 0);
        const bucket = byPosition.get(at);

        if (bucket) {
            bucket.push(ad);
        } else {
            byPosition.set(at, [ad]);
        }
    });

    const slots = [];

    const pushAdsAt = (index) => {
        (byPosition.get(index) || []).forEach((ad) => {
            slots.push({ kind: 'ad', ad, key: `ad-${ad.id}` });
        });

        byPosition.delete(index);
    };

    // position 0 means "before the first product".
    pushAdsAt(0);

    productSlots.forEach((slot, index) => {
        slots.push(slot);
        pushAdsAt(index + 1);
    });

    // An ad positioned past the end of a short list still renders, at the end,
    // rather than silently disappearing.
    [...byPosition.keys()].sort((a, b) => a - b).forEach((position) => {
        byPosition.get(position).forEach((ad) => {
            slots.push({ kind: 'ad', ad, key: `ad-${ad.id}` });
        });
    });

    return slots;
};

export function useGridAdvertisements() {
    const ensureLoaded = async () => {
        if (status.value !== 'idle') {
            return;
        }

        status.value = 'pending';

        try {
            const response = await axios.get('/grid-advertisements');
            sections.value = response?.data?.data?.sections || {};
        } catch (error) {
            // A failed fetch leaves the grids as plain product lists rather
            // than breaking the page.
            sections.value = {};
        } finally {
            status.value = 'done';
        }
    };

    /** Ads placed against one grid: 'all_products', or `category:<id>`. */
    const adsFor = (sectionKey) => sections.value[sectionKey] || [];

    return { sections, status, ensureLoaded, adsFor };
}
