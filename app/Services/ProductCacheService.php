<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ProductCacheService
{
    public function listKey(array $filters): string
    {
        ksort($filters);

        return 'public_products:'.md5(json_encode($filters));
    }

    public function itemKey(int $productId): string
    {
        return "public_product:{$productId}";
    }

    public function flushPublicProductCache(): void
    {
        Cache::flush();
    }
}
