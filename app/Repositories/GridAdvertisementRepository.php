<?php

namespace App\Repositories;

use App\Http\Requests\GridAdvertisementRequest;
use App\Models\GridAdvertisement;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GridAdvertisementRepository extends Repository
{
    /** How many product cards the admin board previews. */
    public const PREVIEW_PRODUCT_LIMIT = 20;

    public static function model()
    {
        return GridAdvertisement::class;
    }

    /**
     * Store a new grid advertisement, with its extra slides.
     */
    public static function storeByRequest(GridAdvertisementRequest $request): GridAdvertisement
    {
        $ad = self::create(self::attributes($request));

        self::syncSlides($request, $ad);

        return $ad;
    }

    /**
     * Update the advertisement.
     */
    public static function updateByRequest(GridAdvertisementRequest $request, GridAdvertisement $ad): GridAdvertisement
    {
        $attributes = self::attributes($request, $ad);

        // A blank banner on edit means "keep the current one" -- the form only
        // posts a path when a new file was picked.
        if (blank($request->banner)) {
            unset($attributes['banner']);
        }

        // Replacing or clearing an image leaves its file behind otherwise, and
        // nothing else ever references it -- each path belongs to one ad.
        // Collected before the update, while the old paths are still readable.
        $replaced = [];

        foreach (['banner', 'mobile_banner'] as $column) {
            if (array_key_exists($column, $attributes) && $ad->{$column} && $ad->{$column} !== $attributes[$column]) {
                $replaced[] = $ad->{$column};
            }
        }

        $ad->update($attributes);

        foreach ($replaced as $path) {
            self::deleteStoredFile($path);
        }

        self::syncSlides($request, $ad);

        return $ad->refresh();
    }

    /**
     * The column values a request maps to.
     *
     * @return array<string, mixed>
     */
    protected static function attributes(GridAdvertisementRequest $request, ?GridAdvertisement $ad = null): array
    {
        $sectionKey = $request->section_key;

        // A blank position drops the ad after the products rather than
        // shoving an existing row aside.
        $position = $request->filled('position')
            ? (int) $request->position
            : ($ad?->position ?? self::endPositionFor($sectionKey));

        return [
            'section_key' => $sectionKey,
            'product_id' => $request->product_id ?: null,
            'require_discount' => $request->boolean('require_discount'),
            'title' => $request->title,
            'description' => $request->description,
            'banner' => $request->banner,
            'mobile_banner' => $request->mobile_banner,
            'cta_text' => $request->cta_text,
            'cta_url' => $request->cta_url,
            'position' => $position,
            'column_span' => (int) ($request->column_span ?: 1),
            'row_span' => (int) ($request->row_span ?: 1),
            'status' => $request->boolean('status'),
            'sort_order' => (int) ($request->sort_order ?: 0),
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ];
    }

    /**
     * Products the admin can advertise: the ones actually selling below list
     * price right now.
     *
     * Only discounted products are offered, because an ad whose product has
     * no discount has no offer to announce. `$include` keeps an ad's existing
     * product in the list even once its discount has lapsed, so opening the
     * edit form does not quietly drop the link.
     *
     * @return Collection<int, Product>
     */
    public static function discountedProducts(?int $include = null)
    {
        return Product::query()
            ->isActive()
            ->where(function ($query) use ($include): void {
                $query->where(function ($discounted): void {
                    $discounted->where('discount_price', '>', 0)
                        ->whereColumn('discount_price', '<', 'price');
                });

                if ($include) {
                    $query->orWhere('id', $include);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'discount', 'discount_type', 'discount_price']);
    }

    /**
     * Where "the end of the grid" is for this section -- the count of products
     * the storefront renders before it, capped to what the board previews so a
     * new ad always lands somewhere the admin can see and drag.
     */
    public static function endPositionFor(string $sectionKey): int
    {
        $count = Product::query()->isActive()->count();

        // Popular and Best Deal render a fixed six cards, so "the end" there is
        // six, not however many products exist.
        $limit = in_array($sectionKey, [
            GridAdvertisement::SECTION_POPULAR,
            GridAdvertisement::SECTION_BEST_DEAL,
        ], true) ? 6 : self::PREVIEW_PRODUCT_LIMIT;

        return min($count, $limit);
    }

    /**
     * Apply the form's slide changes: drop the ones ticked for removal, then
     * append the new ones after whatever is left.
     *
     * Removal runs first so an admin can clear a slider and upload a
     * replacement set in the same save.
     */
    protected static function syncSlides(GridAdvertisementRequest $request, GridAdvertisement $ad): void
    {
        $removeIds = array_map('intval', $request->input('remove_slides', []));

        if ($removeIds) {
            // Scoped to this ad, so a tampered id cannot delete another's.
            foreach ($ad->images()->whereIn('id', $removeIds)->get() as $slide) {
                self::deleteStoredFile($slide->banner);
                self::deleteStoredFile($slide->mobile_banner);
                $slide->delete();
            }
        }

        $banners = array_filter($request->input('slide_banner', []));

        if (! $banners) {
            return;
        }

        // Continue after the existing run, or new slides would sort in front
        // of the ones already there.
        $highest = $ad->images()->max('sort_order');
        $nextOrder = $highest === null ? 0 : (int) $highest + 1;

        foreach ($banners as $index => $banner) {
            $ad->images()->create([
                'banner' => $banner,
                'mobile_banner' => $request->input("slide_mobile_banner.{$index}"),
                'cta_url' => $request->input("slide_cta_url.{$index}"),
                'sort_order' => $nextOrder++,
            ]);
        }
    }

    /**
     * Persist a drag-and-drop reorder.
     *
     * @param  array<int, array{id: int, position: int, sort_order: int}>  $placements
     */
    public static function reorder(array $placements): void
    {
        DB::transaction(function () use ($placements): void {
            foreach ($placements as $row) {
                self::query()
                    ->whereKey($row['id'])
                    ->update([
                        'position' => $row['position'],
                        'sort_order' => $row['sort_order'],
                    ]);
            }
        });
    }

    /**
     * Delete an advertisement and the files only it referenced.
     */
    public static function destroy(GridAdvertisement $ad): bool
    {
        // The foreign key cascades the slide rows away, but the files on disk
        // are not its problem.
        foreach ($ad->images as $slide) {
            self::deleteStoredFile($slide->banner);
            self::deleteStoredFile($slide->mobile_banner);
        }

        self::deleteStoredFile($ad->banner);
        self::deleteStoredFile($ad->mobile_banner);

        $ad->delete();

        return true;
    }

    protected static function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::exists($path)) {
            Storage::delete($path);
        }
    }
}
