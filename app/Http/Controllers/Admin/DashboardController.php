<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ApiResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $lowStockThreshold = (int) env('LOW_STOCK_THRESHOLD', 5);

        $metrics = [
            'vendors' => User::query()->where('role', User::ROLE_VENDOR)->count(),
            'admins' => User::query()->where('role', User::ROLE_ADMIN)->count(),
            'products' => Product::query()->count(),
            'active_products' => Product::query()->where('status', Product::STATUS_ACTIVE)->count(),
            'inactive_products' => Product::query()->where('status', Product::STATUS_INACTIVE)->count(),
            'low_stock_products' => Product::query()->where('stock_quantity', '<=', $lowStockThreshold)->count(),
            'orders' => Order::query()->count(),
            'revenue' => (string) Order::query()->selectRaw('COALESCE(SUM(total_price),0) as total')->value('total'),
            'orders_by_status' => Order::query()
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),
        ];

        return ApiResponse::success('Admin dashboard data fetched successfully.', $metrics);
    }
}
