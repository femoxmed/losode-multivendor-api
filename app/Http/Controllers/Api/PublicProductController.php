<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Repositories\ProductRepository;
use App\Services\ApiResponse;
use App\Services\ProductCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicProductController extends Controller
{
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductCacheService $cacheService
    ) {
    }

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'per_page']);
        $cacheKey = $this->cacheService->listKey($filters);

        $products = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($filters) {
            return $this->productRepository->paginateActive($filters);
        });

        return ApiResponse::success('Active products fetched successfully.', ProductResource::collection($products), 200, [
            'pagination' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    public function show($idOrSlug)
    {
        $user = auth()->user();

        $product = Product::query()
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();
        
        // Public users: only active products
        if (!$user) {
            abort_if($product->status !== Product::STATUS_ACTIVE, 404, 'Product not found.');
        }
        // Vendor: can see own products (any status) + all active products
        elseif ($user->isVendor()) {
            abort_if(
                $product->vendor_id !== $user->id && $product->status !== Product::STATUS_ACTIVE,
                404,
                'Product not found.'
            );
        }
        // Admin: can see everything
        elseif (!$user->isAdmin()) {
            abort_if($product->status !== Product::STATUS_ACTIVE, 404, 'Product not found.');
        }

        $cacheKey = $this->cacheService->itemKey($product->id);

        $cached = Cache::remember($cacheKey, now()->addMinutes(5), fn () => $product->fresh());

        return ApiResponse::success('Product fetched successfully.', new ProductResource($cached));
    }
}
