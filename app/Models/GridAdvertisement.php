<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A promotional card rendered inside a product grid, in place of one or more
 * product cards.
 */
class GridAdvertisement extends Model
{
    use HasFactory;

    /**
     * The home page product grids an advertisement can be placed in.
     *
     * `all_products` is the "Just For You" grid at the foot of the home page;
     * the other two are the sections above it. Nothing outside the home page
     * renders these, so there is no section key for a category listing.
     */
    public const SECTION_ALL_PRODUCTS = 'all_products';

    public const SECTION_POPULAR = 'popular_products';

    public const SECTION_BEST_DEAL = 'best_deal_products';

    /**
     * Home page grids, keyed for the admin's section picker.
     *
     * @return array<string, string>
     */
    public static function homeSections(): array
    {
        return [
            self::SECTION_POPULAR => 'Popular Products',
            self::SECTION_BEST_DEAL => 'Best Deal',
            self::SECTION_ALL_PRODUCTS => 'Just For You',
        ];
    }

    /**
     * Spans the storefront grids can honour. The narrowest grid is 2 columns
     * on mobile, so anything wider is clamped at render time.
     */
    public const MAX_COLUMN_SPAN = 3;

    public const MAX_ROW_SPAN = 3;

    protected $guarded = ['id'];

    protected $casts = [
        'position' => 'integer',
        'column_span' => 'integer',
        'row_span' => 'integer',
        'sort_order' => 'integer',
        'status' => 'boolean',
        'require_discount' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * The discounted product this ad promotes, if any.
     *
     * An ad may be a plain banner with no product behind it; when one is set,
     * the offer copy and the link are derived from it instead of being typed
     * in by hand.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Does the linked product currently sell below its list price?
     *
     * `discount_price` is what the cart, orders and POS all charge from, so
     * it -- not `discount` -- is the honest test of whether an offer is real.
     */
    public function hasLiveOffer(): bool
    {
        $product = $this->product;

        if (! $product) {
            return false;
        }

        return $product->discount_price > 0 && $product->discount_price < $product->price;
    }

    /**
     * The discount as the storefront should state it, or null when there is
     * no offer to state.
     *
     * Mirrors how the product itself was priced: a percentage discount is
     * announced as a percentage, a fixed one as an amount off.
     *
     * @return array{type: string, value: float, percentage: int, price: float, old_price: float}|null
     */
    public function offer(): ?array
    {
        if (! $this->hasLiveOffer()) {
            return null;
        }

        $product = $this->product;

        // Older products carry a `discount_price` but no `discount` figure,
        // so the saving is derived from the two prices rather than trusted
        // from the column -- otherwise those ads announce "0 OFF".
        $saving = (float) $product->discount > 0
            ? (float) $product->discount
            : (float) $product->price - (float) $product->discount_price;

        return [
            // 0 = percentage, 1 = fixed amount, as on the product.
            'type' => $product->discount_type ? 'amount' : 'percentage',
            'value' => round($saving, 2),
            'percentage' => (int) round(Product::getDiscountPercentage($product->price, $product->discount_price)),
            'price' => (float) $product->discount_price,
            'old_price' => (float) $product->price,
        ];
    }

    /**
     * The headline to render: the admin's own title when they typed one,
     * otherwise one generated from the live discount.
     *
     * Falling back rather than overwriting keeps hand-written copy possible
     * while making "50% OFF" impossible to state unless it is true.
     */
    public function headline(): ?string
    {
        if (filled($this->title)) {
            return $this->title;
        }

        $offer = $this->offer();

        if (! $offer) {
            return null;
        }

        return $offer['type'] === 'percentage'
            ? $offer['percentage'].'% OFF'
            : showCurrency($offer['value']).' OFF';
    }

    /**
     * Where the ad should link: the product it promotes, unless the admin
     * pointed it somewhere else deliberately.
     *
     * A product-linked ad with no explicit URL can never land on a page that
     * does not show the advertised price.
     */
    public function destination(): ?string
    {
        if (filled($this->cta_url)) {
            return $this->cta_url;
        }

        return $this->product ? '/products/'.$this->product->slug.'/details' : null;
    }

    /** Extra slides, after the ad's own banner. */
    public function images(): HasMany
    {
        return $this->hasMany(GridAdvertisementImage::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Active *and* inside its schedule. A null date means "no bound on that
     * side", so an ad with neither runs until it is switched off.
     */
    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('status', true)
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $now))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $now))
            // An ad that promises a discount is withdrawn the moment its
            // product stops carrying one, so a lapsed offer cannot keep
            // advertising itself. Ads with no product attached are unaffected.
            ->where(function (Builder $q): void {
                $q->where('require_discount', false)
                    ->orWhereNull('product_id')
                    ->orWhereHas('product', function (Builder $product): void {
                        $product->isActive()
                            ->where('discount_price', '>', 0)
                            ->whereColumn('discount_price', '<', 'price');
                    });
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('sort_order')->orderBy('id');
    }

    public function thumbnail(): Attribute
    {
        $thumbnail = asset('default/default.jpg');
        if ($this->banner && Storage::exists($this->banner)) {
            $thumbnail = Storage::url($this->banner);
        }

        return Attribute::make(get: fn () => $thumbnail);
    }

    public function mobileThumbnail(): Attribute
    {
        $thumbnail = null;
        if ($this->mobile_banner && Storage::exists($this->mobile_banner)) {
            $thumbnail = Storage::url($this->mobile_banner);
        }

        return Attribute::make(get: fn () => $thumbnail);
    }

    /**
     * Every slide the storefront should render, the ad's own banner first.
     *
     * Keeping slide one on the parent means an ad with no extra images still
     * returns exactly one slide, so the storefront needs no special case for
     * single-image ads.
     *
     * @return list<array{banner: string, mobile_banner: ?string, cta_url: ?string}>
     */
    public function slides(): array
    {
        $slides = [];

        if ($this->thumbnail) {
            $slides[] = [
                'banner' => $this->thumbnail,
                'mobile_banner' => $this->mobile_thumbnail,
                'cta_url' => $this->cta_url,
            ];
        }

        foreach ($this->images as $image) {
            $slides[] = [
                'banner' => $image->thumbnail,
                'mobile_banner' => $image->mobile_thumbnail,
                // A slide with no link of its own inherits the ad's.
                'cta_url' => $image->cta_url ?: $this->cta_url,
            ];
        }

        return $slides;
    }
}
