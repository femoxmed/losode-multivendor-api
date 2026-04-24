<?php

namespace App\Mail;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LowStockAlertMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Product $product, public bool $isOutOfStock = false)
    {
    }

    public function build(): self
    {
        $subject = $this->isOutOfStock 
            ? '⚠️ PRODUCT SOLD OUT: ' . $this->product->name 
            : 'Low stock alert: ' . $this->product->name;

        return $this->subject($subject)
            ->view('emails.low-stock-alert');
    }
}
