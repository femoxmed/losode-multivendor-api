<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Order;
use App\Repositories\ProductRepository;
use App\Services\ApiResponse;
use App\Services\ProductCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use App\Models\IdempotencyKey;

class VendorProductController extends Controller
{
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductCacheService $cacheService
    ) {
    }

    public function index(Request $request)
    {
        $products = $this->productRepository->paginateForVendor(
            auth()->id(),
            (int) $request->input('per_page', 15)
        );

        return ApiResponse::success('Vendor products fetched successfully.', ProductResource::collection($products), Response::HTTP_OK, [
            'pagination' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request)
    {
        $idempotencyKey = $request->header('Idempotency-Key');
        
        if ($idempotencyKey) {
            return DB::transaction(function () use ($request, $idempotencyKey) {
                $requestFingerprint = hash('sha256', json_encode($request->validated()));
                
                $existingKey = IdempotencyKey::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey) {
                    if ($existingKey->request_fingerprint !== $requestFingerprint) {
                        throw new ConflictHttpException('This idempotency key has already been used with a different request payload.');
                    }

                    return ApiResponse::success(
                        'Product idempotent replay (already created).', 
                        new ProductResource(Product::find($existingKey->product_id)), 
                        Response::HTTP_OK
                    );
                }

                $product = Product::query()->create([
                    'vendor_id' => auth()->id(),
                    ...$request->validated(),
                ]);

                IdempotencyKey::query()->create([
                    'idempotency_key' => $idempotencyKey,
                    'request_fingerprint' => $requestFingerprint,
                    'response_body' => $product->toArray(),
                    'status_code' => 201,
                    'product_id' => $product->id,
                ]);

                $this->cacheService->flushPublicProductCache();

                return ApiResponse::success('Product created successfully.', new ProductResource($product), Response::HTTP_CREATED);
            });
        }

        $product = Product::query()->create([
            'vendor_id' => auth()->id(),
            ...$request->validated(),
        ]);

        $this->cacheService->flushPublicProductCache();

        return ApiResponse::success('Product created successfully.', new ProductResource($product), Response::HTTP_CREATED);
    }

    public function show($idOrSlug)
    {
        $product = Product::query()
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();
            
        $this->authorizeOwnership($product);

        return ApiResponse::success('Product fetched successfully.', new ProductResource($product));
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $this->authorizeOwnership($product);

        $updated = DB::transaction(function () use ($request, $product) {
            $data = $request->validated();

            if (array_key_exists('stock_quantity', $data)) {
                $operation = $data['stock_operation'] ?? 'set';
                $requestedStock = (int) $data['stock_quantity'];

                if ($operation === 'set') {
                    $product->stock_quantity = $requestedStock;
                }

                if ($operation === 'increment') {
                    $product->stock_quantity += $requestedStock;
                }

                if ($operation === 'decrement') {
                    if (($product->stock_quantity - $requestedStock) < 0) {
                        throw new HttpException(Response::HTTP_UNPROCESSABLE_ENTITY, 'Stock cannot go below zero.');
                    }

                    $product->stock_quantity -= $requestedStock;
                }
            }

            unset($data['stock_quantity'], $data['stock_operation']);
            $product->fill($data);
            $product->save();

            return $product->fresh();
        });

        $this->cacheService->flushPublicProductCache();

        return ApiResponse::success('Product updated successfully.', new ProductResource($updated));
    }

    public function destroy(Product $product)
    {
        $this->authorizeOwnership($product);
        $product->delete();
        $this->cacheService->flushPublicProductCache();

        return ApiResponse::success('Product deleted successfully.');
    }
    
    public function productOrders(Request $request, Product $product)
    {
        $this->authorizeOwnership($product);
        
        $status = $request->query('status');
        $perPage = $request->query('per_page', 15);
        
        $orders = Order::forVendor(auth()->id())
            ->forProduct($product->id)
            ->status($status)
            ->with(['customer'])
            ->latest()
            ->paginate($perPage);

        return ApiResponse::success('Product orders fetched successfully.', OrderResource::collection($orders), Response::HTTP_OK, [
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    protected function authorizeOwnership(Product $product): void
    {
        if ((int) $product->vendor_id !== (int) auth()->id()) {
            abort(Response::HTTP_FORBIDDEN, 'You are not allowed to access this product.');
        }
    }
}
