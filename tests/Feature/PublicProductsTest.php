<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_only_active_products(): void
    {
        Product::factory()->create(['status' => 'active', 'name' => 'Visible Product']);
        Product::factory()->create(['status' => 'inactive', 'name' => 'Hidden Product']);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonFragment(['name' => 'Visible Product'])
            ->assertJsonMissing(['name' => 'Hidden Product']);
    }
}
