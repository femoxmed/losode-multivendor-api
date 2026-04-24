<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $vendor)
    {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Losode Vendor Platform',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.vendor-welcome',
            with: [
                'vendor' => $this->vendor,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}