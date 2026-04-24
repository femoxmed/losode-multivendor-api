<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\ApiResponse;
use App\Services\OrderService;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    public function store(StoreOrderRequest $request)
    {
        $idempotencyKey = $request->header('Idempotency-Key');
        
        $result = $this->orderService->placeOrder($request->validated(), $idempotencyKey);

        return ApiResponse::success(
            $result['is_replay'] ? 'Order idempotent replay (already processed).' : 'Order placed successfully.', 
            new OrderResource($result['order']), 
            $result['response_status']
        );
    }
    
    public function userOrders()
    {
        $status = request()->query('status');
        $perPage = request()->query('per_page', 15);
        
        $orders = Order::forUser(auth()->id())
            ->status($status)
            ->with(['product', 'vendor'])
            ->latest()
            ->paginate($perPage);

        return ApiResponse::success('User orders fetched successfully.', OrderResource::collection($orders), Response::HTTP_OK, [
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }
    
    public function confirmReceipt(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            return ApiResponse::error('You are not authorized to confirm this order.', null, Response::HTTP_FORBIDDEN);
        }
        
        if ($order->status === Order::STATUS_SUCCESSFUL) {
            return ApiResponse::success('Order already confirmed.', new OrderResource($order));
        }
        
        $order->update(['status' => Order::STATUS_SUCCESSFUL]);

        return ApiResponse::success('Order receipt confirmed successfully.', new OrderResource($order));
    }
}
