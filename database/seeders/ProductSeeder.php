<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = User::query()->whereIn('email', ['vendor1@example.com', 'vendor2@example.com'])->get();

        foreach ($vendors as $vendor) {
            Product::factory()->count(5)->create([
                'vendor_id' => $vendor->id,
                'status' => 'active',
            ]);
        }
    }
}
