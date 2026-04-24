<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_create_product(): void
    {
        $vendor = User::factory()->create();
        Sanctum::actingAs($vendor);

        $response = $this->postJson('/api/vendor/products', [
            'name' => 'Keyboard',
            'description' => 'Mechanical keyboard',
            'price' => 50,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Keyboard');
    }

    public function test_vendor_cannot_access_another_vendors_product(): void
    {
        $owner = User::factory()->create();
        $otherVendor = User::factory()->create();
        $product = Product::factory()->create(['vendor_id' => $owner->id]);

        Sanctum::actingAs($otherVendor);

        $this->getJson("/api/vendor/products/{$product->id}")
            ->assertForbidden();
    }
}
