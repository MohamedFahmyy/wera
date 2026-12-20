<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\GridAdvertisementResource;
use App\Models\GridAdvertisement;
use App\Repositories\GridAdvertisementRepository;

class GridAdvertisementController extends Controller
{
    /**
     * Every live in-grid advertisement, keyed by the section it belongs to,
     * so the storefront fetches the whole set once rather than per section.
     *
     * Keys are the home page grid each ad belongs to: `popular_products`,
     * `best_deal_products` or `all_products`.
     */
    public function index()
    {
        $sections = GridAdvertisementRepository::query()
            ->with(['images', 'product:id,slug,name,price,discount,discount_type,discount_price'])
            ->live()
            ->ordered()
            ->get()
            ->groupBy(fn (GridAdvertisement $ad): string => $ad->section_key)
            ->map(fn ($group) => GridAdvertisementResource::collection($group)->resolve());

        return $this->json('all grid advertisements', [
            'sections' => (object) $sections->all(),
        ]);
    }
}
