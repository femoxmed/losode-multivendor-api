<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_reduces_stock(): void
    {
        $product = Product::factory()->create([
            'status' => 'active',
            'stock_quantity' => 5,
            'price' => 20.00,
        ]);

        $response = $this->withHeader('Idempotency-Key', 'abc-123')
            ->postJson('/api/orders', [
                'product_id' => $product->id,
                'quantity' => 2,
                'customer_name' => 'Segun',
                'customer_email' => 'segun@example.com',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.quantity', 2);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 3,
        ]);
    }

    public function test_order_fails_when_stock_is_insufficient(): void
    {
        $product = Product::factory()->create([
            'status' => 'active',
            'stock_quantity' => 1,
            'price' => 20.00,
        ]);

        $response = $this->withHeader('Idempotency-Key', 'abc-456')
            ->postJson('/api/orders', [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(422);
    }

    public function test_order_is_idempotent_for_same_key_and_payload(): void
    {
        $product = Product::factory()->create([
            'status' => 'active',
            'stock_quantity' => 10,
            'price' => 15.00,
        ]);

        $payload = [
            'product_id' => $product->id,
            'quantity' => 2,
            'customer_name' => 'Buyer',
        ];

        $this->withHeader('Idempotency-Key', 'same-key')
            ->postJson('/api/orders', $payload)
            ->assertCreated();

        $this->withHeader('Idempotency-Key', 'same-key')
            ->postJson('/api/orders', $payload)
            ->assertOk();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 8,
        ]);
    }

    public function test_order_idempotency_key_conflicts_when_payload_differs(): void
    {
        $product = Product::factory()->create([
            'status' => 'active',
            'stock_quantity' => 10,
            'price' => 15.00,
        ]);

        $this->withHeader('Idempotency-Key', 'key-1')
            ->postJson('/api/orders', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertCreated();

        $this->withHeader('Idempotency-Key', 'key-1')
            ->postJson('/api/orders', [
                'product_id' => $product->id,
                'quantity' => 3,
            ])
            ->assertStatus(409);
    }
}
