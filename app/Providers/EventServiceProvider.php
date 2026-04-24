<?php

namespace App\Providers;

use App\Events\LowStockDetected;
use App\Events\OrderPlaced;
use App\Listeners\SendCustomerOrderConfirmation;
use App\Listeners\SendLowStockAlert;
use App\Listeners\SendVendorNewOrderNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderPlaced::class => [
            SendVendorNewOrderNotification::class,
            SendCustomerOrderConfirmation::class,
        ],
        LowStockDetected::class => [
            SendLowStockAlert::class,
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
