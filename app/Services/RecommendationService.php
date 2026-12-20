<?php

namespace App\Services;

use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Rule-based recommendations, no ML:
 *  - "Just for you": categories and brands the customer viewed (x1), favorited (x3) and bought (x5).
 *  - "Others also bought": products that share orders with this one.
 * Both fall back to popular / same-category products when there is no signal yet.
 */
class RecommendationService
{
    private const VIEW = 1;

    private const FAVORITE = 3;

    private const PURCHASE = 5;

    /** @return Collection<int, Product> */
    public static function forUser(?User $user, int $limit = 12): Collection
    {
        if (! $user) {
            return self::popular($limit);
        }

        $products = self::hydrate(self::personalIds($user, $limit));

        return $products->count() >= $limit
            ? $products
            : $products->concat(self::popular($limit - $products->count(), $products->pluck('id')->all()));
    }

    /**
     * The customer's personal picks, best first. Empty when there is no signal yet.
     *
     * @return array<int, int>
     */
    public static function personalIds(User $user, int $limit = 12): array
    {
        return Cache::remember("recs:user:{$user->id}:{$limit}", now()->addHour(), function () use ($user, $limit) {
            $signals = self::signals($user);
            if ($signals->isEmpty()) {
                return [];
            }

            $products = Product::query()->whereIn('id', $signals->keys())->with('categories:id')->get(['id', 'brand_id']);

            $categoryScore = [];
            $brandScore = [];
            foreach ($products as $product) {
                $weight = $signals[$product->id];
                foreach ($product->categories as $category) {
                    $categoryScore[$category->id] = ($categoryScore[$category->id] ?? 0) + $weight;
                }
                if ($product->brand_id) {
                    $brandScore[$product->brand_id] = ($brandScore[$product->brand_id] ?? 0) + $weight;
                }
            }

            arsort($categoryScore);
            arsort($brandScore);
            $topCategories = array_slice(array_keys($categoryScore), 0, 5);
            $topBrands = array_slice(array_keys($brandScore), 0, 3);

            $purchased = self::purchasedIds($user);

            $candidates = self::sellable()
                ->whereNotIn('products.id', $purchased)
                ->where(function ($q) use ($topCategories, $topBrands) {
                    $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $topCategories))
                        ->orWhereIn('brand_id', $topBrands ?: [0]);
                })
                ->with('categories:id')
                // Brand matches score highest, then newest; the pool is re-ranked below.
                ->orderByRaw('case when products.brand_id in ('.implode(',', array_map('intval', $topBrands ?: [0])).') then 0 else 1 end')
                ->latest('products.id')
                ->limit($limit * 8)
                ->get(['products.id', 'products.brand_id']);

            return $candidates
                ->map(function ($p) use ($categoryScore, $brandScore, $signals) {
                    $score = $p->categories->sum(fn ($c) => $categoryScore[$c->id] ?? 0) + ($brandScore[$p->brand_id] ?? 0);
                    // Something only browsed is still good to show, but slightly lower than fresh items.
                    return ['id' => $p->id, 'score' => $signals->has($p->id) ? $score * 0.7 : $score];
                })
                ->sortByDesc('score')
                ->take($limit)
                ->pluck('id')
                ->all();
        });
    }

    /** @return Collection<int, Product> */
    public static function alsoBought(Product $product, int $limit = 10, bool $fallback = true): Collection
    {
        $ids = Cache::remember("recs:also:{$product->id}:{$limit}", now()->addHours(6), function () use ($product, $limit) {
            return DB::table('order_products as a')
                ->join('order_products as b', 'a.order_id', '=', 'b.order_id')
                ->where('a.product_id', $product->id)
                ->where('b.product_id', '!=', $product->id)
                ->groupBy('b.product_id')
                ->orderByRaw('count(distinct a.order_id) desc')
                ->limit($limit * 2)
                ->pluck('b.product_id')
                ->all();
        });

        $products = self::hydrate($ids)->take($limit);

        if ($fallback && $products->count() < $limit) {
            $exclude = array_merge([$product->id], $products->pluck('id')->all());
            $categoryIds = $product->categories()->pluck('categories.id');

            $products = $products->concat(
                self::sellable()
                    ->whereNotIn('products.id', $exclude)
                    ->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds))
                    ->inRandomOrder()
                    ->limit($limit - $products->count())
                    ->get()
            );
        }

        return $products;
    }

    /** Best sellers, used when there is no personal signal. */
    public static function popular(int $limit, array $exclude = []): Collection
    {
        if ($limit <= 0) {
            return collect();
        }

        $ids = Cache::remember('recs:popular', now()->addHours(6), fn () => OrderProduct::query()
            ->select('product_id')
            ->groupBy('product_id')
            ->orderByRaw('sum(quantity) desc')
            ->limit(60)
            ->pluck('product_id')
            ->all());

        $ids = array_values(array_diff($ids, $exclude));
        $products = self::hydrate(array_slice($ids, 0, $limit));

        if ($products->count() < $limit) {
            $products = $products->concat(self::sellable()
                ->whereNotIn('products.id', array_merge($exclude, $products->pluck('id')->all()))
                ->latest('products.id')
                ->limit($limit - $products->count())
                ->get());
        }

        return $products;
    }

    /** product_id => weight */
    private static function signals(User $user): Collection
    {
        $scores = collect();
        $add = function (iterable $ids, int $weight) use (&$scores) {
            foreach ($ids as $id) {
                $scores[$id] = ($scores[$id] ?? 0) + $weight;
            }
        };

        $add($user->recentlyViewedProducts()->orderByPivot('updated_at', 'desc')->limit(50)->pluck('products.id'), self::VIEW);

        if ($customer = $user->customer) {
            $add($customer->favorites()->pluck('products.id'), self::FAVORITE);
        }

        $add(self::purchasedIds($user), self::PURCHASE);

        return $scores;
    }

    private static function purchasedIds(User $user): array
    {
        $customerId = $user->customer?->id;
        if (! $customerId) {
            return [];
        }

        return DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.customer_id', $customerId)
            ->distinct()
            ->pluck('order_products.product_id')
            ->all();
    }

    private static function sellable()
    {
        return Product::query()->isActive()->where('quantity', '>', 0);
    }

    /** Loads products in the given order, dropping any that are no longer sellable. */
    private static function hydrate(array $ids): Collection
    {
        if (! $ids) {
            return collect();
        }

        $products = self::sellable()->whereIn('products.id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $products->get($id))->filter()->values();
    }
}
