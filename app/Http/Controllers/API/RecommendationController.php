<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    /** "Just for you". Works signed in (personal) or signed out (best sellers). */
    public function forYou(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->input('limit', 12), 1), 40);
        $user = auth('api')->user();

        return $this->json('recommended products', [
            'products' => ProductResource::collection(RecommendationService::forUser($user, $limit)),
        ]);
    }

    /** "Others also bought" for a product. */
    public function alsoBought(Request $request): JsonResponse
    {
        $request->validate(['product_id' => 'required|integer|exists:products,id']);
        $limit = min(max((int) $request->input('limit', 10), 1), 30);

        $product = Product::query()->findOrFail($request->product_id);

        return $this->json('frequently bought together', [
            'products' => ProductResource::collection(RecommendationService::alsoBought($product, $limit, $request->boolean('fallback', true))),
        ]);
    }
}
