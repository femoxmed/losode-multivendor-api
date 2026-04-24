<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ApiResponse;
use App\Services\ProductCacheService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(protected ProductCacheService $cacheService)
    {
    }

    public function index(Request $request)
    {
        $products = Product::query()
            ->with('vendor:id,name,email')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('vendor_id'), fn ($query) => $query->where('vendor_id', $request->integer('vendor_id')))
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return ApiResponse::success('Admin products fetched successfully.', ProductResource::collection($products), 200, [
            'pagination' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $product->fill($request->validated());
        $product->save();
        $this->cacheService->flushPublicProductCache();

        return ApiResponse::success('Admin product updated successfully.', new ProductResource($product->fresh()));
    }

    public function destroy(Product $product)
    {
        $product->delete();
        $this->cacheService->flushPublicProductCache();

        return ApiResponse::success('Admin product deleted successfully.');
    }
}
