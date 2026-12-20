<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Forgiving product search without extra infrastructure:
 *  - every word must match somewhere (name, description, code, brand, category), in any order;
 *  - each word also matches its synonyms (config/search.php: English / Bangla / Banglish);
 *  - a misspelled word is corrected to the closest word in the catalog ("mobil" -> "mobile");
 *  - results whose name matches best come first.
 */
class ProductSearch
{
    /** Adds the search conditions and relevance order to a product query. */
    /**
     * Adds the search conditions and relevance order to a product query.
     *
     * $matchAll = true: every word must match (normal search).
     * $matchAll = false: any word may match; products matching more words come first
     * (used as a fallback when the strict search finds nothing).
     */
    public static function apply(Builder $query, string $search, bool $orderByRelevance = true, bool $matchAll = true, bool $loose = false): Builder
    {
        $search = self::normalize($search);
        $groups = self::expand($search, $loose);

        if ($search === '') {
            return $query;
        }

        if (! $groups) {
            // Nothing usable to expand (e.g. one letter): plain match, never "everything".
            $like = '%'.self::escapeLike($search).'%';

            return $query->where(fn (Builder $q) => $q->where('products.name', 'like', $like)->orWhere('products.code', 'like', $like));
        }

        $conditions = array_map(fn ($variants) => self::groupCondition($variants), $groups);

        if ($matchAll) {
            foreach ($conditions as $condition) {
                $query->where($condition);
            }
        } else {
            $query->where(function (Builder $q) use ($conditions) {
                foreach ($conditions as $condition) {
                    $q->orWhere($condition);
                }
            });
        }

        if ($orderByRelevance) {
            $phrase = self::escapeLike($search);
            $bindings = [];

            // Per search word: does the name contain it? The closest spelling scores highest
            // (variants are ordered best first), so "illm" ranks "Illum" above "Illo".
            // A word found only in the brand or description still counts, just less than in the name.
            $wordHits = [];
            foreach ($groups as $variants) {
                $whens = [];
                foreach (array_values($variants) as $i => $term) {
                    $whens[] = 'when products.name like ? or products.name_ar like ? then '.(100 - $i);
                    $bindings[] = '%'.self::escapeLike($term).'%';
                    $bindings[] = '%'.self::escapeLike($term).'%';
                }
                $brandIds = self::brandIds($variants);
                if ($brandIds) {
                    $whens[] = 'when products.brand_id in ('.implode(',', $brandIds).') then 60';
                }
                foreach (array_values($variants) as $term) {
                    $whens[] = 'when products.short_description like ? then 30';
                    $bindings[] = '%'.self::escapeLike($term).'%';
                }
                $wordHits[] = '(case '.implode(' ', $whens).' else 0 end)';
            }

            // Name starts with the phrase, then contains it, then by how many words the name has.
            $query->orderByRaw('case when products.name like ? then 0 when products.name like ? then 1 else 2 end', [$phrase.'%', '%'.$phrase.'%'])
                ->orderByRaw('('.implode(' + ', $wordHits).') desc', $bindings);
        }

        return $query;
    }

    /** One search word (with its spellings and synonyms) matching name, description, code, brand or category. */
    private static function groupCondition(array $variants): \Closure
    {
        // Brands and categories are small tables: resolve them to ids once, not per product row.
        $brandIds = self::brandIds($variants);
        $categoryIds = self::categoryIds($variants);

        return function (Builder $q) use ($variants, $brandIds, $categoryIds) {
            foreach ($variants as $term) {
                $like = '%'.self::escapeLike($term).'%';
                $q->orWhere('products.name', 'like', $like)
                    ->orWhere('products.short_description', 'like', $like)
                    ->orWhere('products.code', 'like', $like)
                    // The "2nd language" fields (Bangla, Arabic, ... whatever the shop writes there).
                    ->orWhere('products.name_ar', 'like', $like)
                    ->orWhere('products.short_description_ar', 'like', $like);
            }
            // Names saved per language (product_translations).
            $q->orWhereHas('translations', function ($t) use ($variants) {
                $t->where(function ($t) use ($variants) {
                    foreach ($variants as $term) {
                        $t->orWhere('name', 'like', '%'.self::escapeLike($term).'%');
                    }
                });
            });
            if ($brandIds) {
                $q->orWhereIn('products.brand_id', $brandIds);
            }
            if ($categoryIds) {
                $q->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds));
            }
        };
    }

    /**
     * One list of alternatives per search word.
     *
     * @return array<int, array<int, string>>
     */
    public static function expand(string $search, bool $loose = false): array
    {
        $words = array_values(array_filter(
            preg_split('/\s+/u', self::normalize($search)) ?: [],
            fn ($w) => mb_strlen($w) >= 2 || preg_match('/\d/', $w)
        ));

        // Keep the query cheap: long pasted text is cut to the first words.
        $words = array_slice(array_unique($words), 0, 5);

        return array_map(function ($word) use ($loose) {
            $variants = [$word];

            // Plain plural: "shoes" also finds "shoe".
            if (mb_strlen($word) > 3 && str_ends_with($word, 's')) {
                $variants[] = mb_substr($word, 0, -1);
            }

            // A misspelled word puts its corrections first, so ranking uses the word the shopper meant.
            if ($corrections = self::correct($word)) {
                $variants = array_merge($corrections, $variants);
            }

            // Last-resort pass: short or badly mistyped words ("ilu", "ilm" -> "illum").
            if ($loose) {
                $variants = array_merge(self::looseMatches($word), $variants);
            }

            foreach ($variants as $v) {
                array_push($variants, ...self::synonymsOf($v));
            }

            // Cap the alternatives so one word cannot blow up the query.
            return array_slice(array_values(array_unique($variants)), 0, 8);
        }, $words);
    }

    public static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));

        // Bangla digits -> ASCII so "আইফোন ১৫" matches "iphone 15" style codes.
        $text = strtr($text, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);

        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{M}\p{N}\s\-]+/u', ' ', $text)));
    }

    /** @return array<int, string> */
    private static function synonymsOf(string $word): array
    {
        foreach ((array) config('search.synonyms', []) as $group) {
            $group = array_map('mb_strtolower', $group);
            if (in_array($word, $group, true)) {
                return $group;
            }
        }

        return [];
    }

    /**
     * Closest catalog words for a probable typo (cached per word); empty when the word is fine or nothing is close.
     * Several words can be equally close ("illm" -> illum, illo), so all of them are kept, best first.
     *
     * @return array<int, string>
     */
    private static function correct(string $word): array
    {
        if (! preg_match('/^[a-z0-9\-]+$/', $word)) {
            // Bangla and other scripts: letter-by-letter comparison against words in the catalog.
            return mb_strlen($word) >= 3
                ? Cache::remember('product-search:fixmb:'.md5($word), now()->addMinutes((int) config('search.vocabulary_ttl', 60)),
                    fn () => self::closestMultibyte($word))
                : [];
        }

        if (mb_strlen($word) < (int) config('search.fuzzy_min_length', 4)) {
            return [];
        }

        return Cache::remember('product-search:fix3:'.$word, now()->addMinutes((int) config('search.vocabulary_ttl', 60)),
            fn () => self::closest($word));
    }

    /** @return array<int, string> */
    private static function closest(string $word): array
    {
        // levenshtein() works on bytes, so only correct Latin words (English / Banglish).
        $vocabulary = self::vocabulary();
        if (isset($vocabulary[$word])) {
            return [];
        }

        $maxDistance = strlen($word) >= 7 ? 2 : 1;
        $scored = [];

        foreach ($vocabulary as $candidate => $_) {
            $candidate = (string) $candidate;
            if (abs(strlen($candidate) - strlen($word)) > $maxDistance) {
                continue;
            }

            $distance = levenshtein($word, $candidate);
            if ($distance <= $maxDistance) {
                // Tie-break: a missing letter ("illm" -> "illum") beats a swapped one ("illo").
                $scored[$candidate] = $distance * 10 + (strlen($candidate) > strlen($word) ? 0 : 1)
                    + (str_starts_with($candidate, substr($word, 0, 2)) ? 0 : 2);
            }
        }

        if ($scored) {
            asort($scored);

            return array_slice(array_keys($scored), 0, 3);
        }

        // A word that is just the start of a catalog word ("mobil" -> "mobile") counts too; shortest wins.
        $prefixed = array_filter(array_map('strval', array_keys($vocabulary)), fn ($c) => str_starts_with($c, $word));
        usort($prefixed, fn ($a, $b) => strlen($a) <=> strlen($b) ?: strcmp($a, $b));

        return array_slice($prefixed, 0, 2);
    }

    /**
     * Catalog words that loosely match a short or badly mistyped word: same first letter and either
     * the typed letters appear in order ("ilu" in "illum") or at most 2 letters differ. Best first.
     *
     * @return array<int, string>
     */
    private static function looseMatches(string $word): array
    {
        if (strlen($word) < 3 || ! preg_match('/^[a-z0-9\-]+$/', $word)) {
            return [];
        }

        return Cache::remember('product-search:loose2:'.$word, now()->addMinutes((int) config('search.vocabulary_ttl', 60)), function () use ($word) {
            $scored = [];

            foreach (self::vocabulary() as $candidate => $_) {
                $candidate = (string) $candidate;
                if ($candidate === $word || $candidate[0] !== $word[0] || strlen($candidate) > strlen($word) + 4) {
                    continue;
                }

                $distance = levenshtein($word, $candidate);
                if ($distance <= 2 || self::isSubsequence($word, $candidate)) {
                    $scored[$candidate] = $distance;
                }
            }

            asort($scored);

            return array_slice(array_keys($scored), 0, 5);
        });
    }

    /** Whether every letter of $needle appears in $haystack in the same order. */
    private static function isSubsequence(string $needle, string $haystack): bool
    {
        $pos = 0;
        foreach (str_split($needle) as $char) {
            $pos = strpos($haystack, $char, $pos);
            if ($pos === false) {
                return false;
            }
            $pos++;
        }

        return true;
    }

    /**
     * Closest catalog words for a non-Latin word ("মবাইল" -> "মোবাইল"): at most 1 letter different
     * (2 for 7+ letters), counting Bangla vowel signs as letters.
     *
     * @return array<int, string>
     */
    private static function closestMultibyte(string $word): array
    {
        $vocabulary = self::multibyteVocabulary();
        if (isset($vocabulary[$word])) {
            return [];
        }

        $length = mb_strlen($word);
        $max = $length >= 7 ? 2 : 1;
        $scored = [];

        foreach ($vocabulary as $candidate => $_) {
            $candidate = (string) $candidate;
            if (abs(mb_strlen($candidate) - $length) > $max) {
                continue;
            }
            $distance = self::mbLevenshtein($word, $candidate);
            if ($distance <= $max) {
                $scored[$candidate] = $distance;
            }
        }

        asort($scored);

        return array_slice(array_keys($scored), 0, 3);
    }

    /** levenshtein() counts bytes; map each letter to one byte first so it counts letters. */
    public static function mbLevenshtein(string $a, string $b): int
    {
        $map = [];
        $encode = function (string $s) use (&$map): string {
            $out = '';
            foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) as $char) {
                $map[$char] ??= chr(count($map) % 255 + 1);
                $out .= $map[$char];
            }

            return $out;
        };

        return levenshtein($encode($a), $encode($b));
    }

    /** Non-Latin words (Bangla, Arabic, ...) from product names in any language: word => true. */
    public static function multibyteVocabulary(): array
    {
        return Cache::remember('product-search:vocabulary-mb', now()->addMinutes((int) config('search.vocabulary_ttl', 60)), function () {
            $words = [];
            $collect = function (iterable $names) use (&$words) {
                foreach ($names as $name) {
                    foreach (preg_split('/\s+/u', self::normalize((string) $name)) ?: [] as $w) {
                        if (mb_strlen($w) >= 2 && ! preg_match('/^[a-z0-9\-]+$/', $w)) {
                            $words[$w] = true;
                        }
                    }
                }
            };

            Product::query()->withoutGlobalScope(\App\Models\Scopes\PreOderProduct::class)->where('is_active', true)
                ->select('name', 'name_ar')->orderBy('id')
                ->chunk(1000, fn ($rows) => $collect($rows->pluck('name')->merge($rows->pluck('name_ar'))->filter()));
            $collect(\App\Models\ProductTranslation::query()->pluck('name')->filter());
            foreach ((array) config('search.synonyms', []) as $group) {
                $collect($group);
            }

            return $words;
        });
    }

    /** Latin words used in product, brand and category names: word => true. */
    public static function vocabulary(): array
    {
        return Cache::remember('product-search:vocabulary2', now()->addMinutes((int) config('search.vocabulary_ttl', 60)), function () {
            $words = [];
            $collect = function (iterable $names) use (&$words) {
                foreach ($names as $name) {
                    foreach (preg_split('/\s+/u', self::normalize((string) $name)) ?: [] as $w) {
                        if (strlen($w) >= 3 && preg_match('/^[a-z0-9\-]+$/', $w)) {
                            $words[$w] = true;
                        }
                    }
                }
            };

            // Only the pre-order scope is lifted; the soft-delete scope stays so deleted products add no words.
            Product::query()->withoutGlobalScope(\App\Models\Scopes\PreOderProduct::class)->where('is_active', true)->select('name')->orderBy('id')
                ->chunk(1000, fn ($rows) => $collect($rows->pluck('name')));
            $collect(Brand::query()->pluck('name'));
            $collect(Category::query()->pluck('name'));

            foreach ((array) config('search.synonyms', []) as $group) {
                $collect($group);
            }

            return $words;
        });
    }

    /** @return array<int, int> brand ids whose name contains any of the terms (memoized per request) */
    private static function brandIds(array $terms): array
    {
        static $memo = [];
        $key = implode("\0", $terms);

        return $memo[$key] ??= array_map('intval', Brand::query()->where(fn ($q) => self::likeAny($q, 'name', $terms))->pluck('id')->all());
    }

    /** @return array<int, int> category ids whose name contains any of the terms (memoized per request) */
    private static function categoryIds(array $terms): array
    {
        static $memo = [];
        $key = implode("\0", $terms);

        return $memo[$key] ??= array_map('intval', Category::query()->where(fn ($q) => self::likeAny($q, 'name', $terms))->pluck('id')->all());
    }

    private static function likeAny($query, string $column, array $terms): void
    {
        foreach ($terms as $term) {
            $query->orWhere($column, 'like', '%'.self::escapeLike($term).'%');
        }
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
