<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\VendorNewOrderMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendVendorNewOrderNotification implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        $vendor = $event->order->vendor;

        if (! $vendor?->email) {
            return;
        }

        Mail::to($vendor->email)->queue(new VendorNewOrderMail($event->order));
    }
}
