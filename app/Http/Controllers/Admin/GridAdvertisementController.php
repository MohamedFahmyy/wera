<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GridAdvertisementRequest;
use App\Models\GridAdvertisement;
use App\Models\Product;
use App\Repositories\GridAdvertisementRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GridAdvertisementController extends Controller
{
    /**
     * The drag-and-drop board: one section's products with its ads woven in
     * at the positions they were placed.
     */
    public function index(Request $request)
    {
        $sections = $this->sections();
        $activeKey = $request->get('section', GridAdvertisement::SECTION_ALL_PRODUCTS);
        $activeSection = $sections[$activeKey] ?? reset($sections);

        $products = $this->previewProducts($activeSection);

        $ads = GridAdvertisement::query()
            ->where('section_key', $activeSection['section_key'])
            ->ordered()
            ->get();

        return view('admin.grid-advertisements.index', compact('sections', 'activeKey', 'activeSection', 'products', 'ads'));
    }

    public function create()
    {
        return view('admin.grid-advertisements.create', [
            'products' => GridAdvertisementRepository::discountedProducts(),
        ]);
    }

    public function store(GridAdvertisementRequest $request)
    {
        GridAdvertisementRepository::storeByRequest($request);

        return to_route('admin.grid-advertisement.index')
            ->withSuccess(__('Advertisement created successfully'));
    }

    public function edit(GridAdvertisement $gridAdvertisement)
    {
        $ad = $gridAdvertisement->load('images', 'product');

        return view('admin.grid-advertisements.edit', [
            'ad' => $ad,
            // The ad's own product is included even if its discount lapsed,
            // so editing a stale ad does not silently unlink it.
            'products' => GridAdvertisementRepository::discountedProducts($ad->product_id),
        ]);
    }

    public function update(GridAdvertisementRequest $request, GridAdvertisement $gridAdvertisement)
    {
        GridAdvertisementRepository::updateByRequest($request, $gridAdvertisement);

        return to_route('admin.grid-advertisement.index')
            ->withSuccess(__('Advertisement updated successfully'));
    }

    public function statusToggle(GridAdvertisement $gridAdvertisement)
    {
        $gridAdvertisement->update([
            'status' => ! $gridAdvertisement->status,
        ]);

        return back()->withSuccess(__('Advertisement status updated'));
    }

    public function destroy(GridAdvertisement $gridAdvertisement)
    {
        GridAdvertisementRepository::destroy($gridAdvertisement);

        return to_route('admin.grid-advertisement.index')
            ->withSuccess(__('Advertisement deleted successfully'));
    }

    /**
     * Persist the board's drag-and-drop order. Called on every move, so the
     * admin never has to press save.
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'placements' => ['required', 'array', 'min:1'],
            'placements.*.id' => ['required', 'integer', 'distinct', 'exists:grid_advertisements,id'],
            'placements.*.position' => ['required', 'integer', 'min:0', 'max:200'],
            'placements.*.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        // The board only ever edits one section, so a payload reaching across
        // sections is malformed -- rejecting it stops a stale tab dragging an
        // ad out of a section it is not showing.
        $sections = GridAdvertisement::query()
            ->whereIn('id', array_column($validated['placements'], 'id'))
            ->pluck('section_key')
            ->unique();

        if ($sections->count() > 1) {
            return response()->json([
                'message' => __('All advertisements in one save must belong to the same section.'),
            ], 422);
        }

        GridAdvertisementRepository::reorder($validated['placements']);

        return response()->json(['message' => __('Placement updated.')]);
    }

    /**
     * Grids the board can show: the home page product sections.
     *
     * @return array<string, array{label: string, section_key: string}>
     */
    protected function sections(): array
    {
        $sections = [];

        foreach (GridAdvertisement::homeSections() as $key => $label) {
            $sections[$key] = [
                'label' => __($label),
                'section_key' => $key,
            ];
        }

        return $sections;
    }

    /**
     * Products for the preview board, in the order the storefront renders
     * them, capped so a category with hundreds stays draggable.
     *
     * @param  array{section_key: string}  $section
     */
    protected function previewProducts(array $section)
    {
        $query = Product::query()->isActive();

        // Mirror each home grid's own ordering and size (see
        // API\HomeController), or the board would preview a different set of
        // products than the storefront renders and positions would not line up.
        return match ($section['section_key']) {
            GridAdvertisement::SECTION_POPULAR => $query
                ->withCount('orders as orders_count')
                ->withAvg('reviews as average_rating', 'rating')
                ->orderByDesc('average_rating')
                ->orderByDesc('orders_count')
                ->take(6)
                ->get(),

            GridAdvertisement::SECTION_BEST_DEAL => $query
                ->withSum('orders as orders_count', 'order_products.quantity')
                ->orderByDesc('orders_count')
                ->take(6)
                ->get(),

            // Just For You: newest first, paginated on the storefront.
            default => $query
                ->latest('id')
                ->take(GridAdvertisementRepository::PREVIEW_PRODUCT_LIMIT)
                ->get(),
        };
    }
}
