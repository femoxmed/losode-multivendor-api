<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Mail\LowStockAlertMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendLowStockAlert implements ShouldQueue
{
    public function handle(LowStockDetected $event): void
    {
        $vendor = $event->product->vendor;

        if (! $vendor?->email) {
            return;
        }

        Mail::to($vendor->email)->queue(new LowStockAlertMail($event->product));
    }
}
