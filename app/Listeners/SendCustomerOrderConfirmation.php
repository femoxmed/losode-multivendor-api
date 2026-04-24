<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\CustomerOrderConfirmationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendCustomerOrderConfirmation implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        if (! $event->order->customer_email) {
            return;
        }

        Mail::to($event->order->customer_email)->queue(new CustomerOrderConfirmationMail($event->order));
    }
}
