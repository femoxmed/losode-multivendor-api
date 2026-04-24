<?php

namespace App\Services;

use App\Events\LowStockDetected;
use App\Events\OrderPlaced;
use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class OrderService
{
    public function placeOrder(array $payload, string $idempotencyKey): array
    {
        $requestFingerprint = hash('sha256', json_encode($payload));

        return DB::transaction(function () use ($payload, $idempotencyKey, $requestFingerprint) {
            $existingKey = IdempotencyKey::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existingKey) {
                if ($existingKey->request_fingerprint !== $requestFingerprint) {
                    throw new ConflictHttpException('This idempotency key has already been used with a different request payload.');
                }

                return [
                    'order' => Order::find($existingKey->order_id),
                    'response_status' => 200,
                    'is_replay' => true,
                ];
            }

            $product = Product::query()
                ->with('vendor')
                ->lockForUpdate()
                ->findOrFail($payload['product_id']);

            if ($product->status !== Product::STATUS_ACTIVE) {
                throw new UnprocessableEntityHttpException('Orders can only be placed for active products.');
            }

            if ($product->stock_quantity < $payload['quantity']) {
                throw new UnprocessableEntityHttpException('Insufficient stock for this order.');
            }

            $product->stock_quantity -= $payload['quantity'];
            $product->save();

            $order = Order::query()->create([
                'vendor_id' => $product->vendor_id,
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'quantity' => $payload['quantity'],
                'unit_price' => $product->price,
                'total_price' => number_format((float) $product->price * (int) $payload['quantity'], 2, '.', ''),
                'customer_name' => auth()->user()->name,
                'customer_email' => auth()->user()->email,
                'status' => Order::STATUS_PLACED,
                'idempotency_key' => $idempotencyKey,
            ]);

            $responseBody = [
                'id' => $order->id,
                'product_id' => $order->product_id,
                'quantity' => $order->quantity,
                'status' => $order->status,
                'total_price' => $order->total_price,
            ];

            IdempotencyKey::query()->create([
                'idempotency_key' => $idempotencyKey,
                'request_fingerprint' => $requestFingerprint,
                'response_body' => $responseBody,
                'status_code' => 201,
                'order_id' => $order->id,
            ]);

            DB::afterCommit(function () use ($order, $product, $existingKey) {
                OrderPlaced::dispatch($order);
                
                // Only dispatch events and emails on actual first order creation, not idempotent replays
                if (!$existingKey) {
                    $freshProduct = $product->fresh();
                    
                    // Last item sold - send vendor out of stock notification
                    if ($freshProduct->stock_quantity === 0) {
                        Mail::to($product->vendor->email)->queue(new \App\Mail\LowStockAlertMail($freshProduct, true));
                    }

                    // Regular low stock warning
                    if ($freshProduct->stock_quantity <= (int) env('LOW_STOCK_THRESHOLD', 5) && $freshProduct->stock_quantity > 0) {
                        LowStockDetected::dispatch($freshProduct);
                    }
                }
            });

            return [
                'order' => $order->fresh(['product', 'vendor']),
                'response_status' => 201,
                'is_replay' => false,
            ];
        });
    }
}
