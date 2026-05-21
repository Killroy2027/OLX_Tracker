<?php

namespace App\Mail;

use App\Models\Listing;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmSubscriptionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Subscription $subscription,
        public Listing $listing,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.email.confirm_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.confirm',
            with: [
                'confirmUrl' => url("/confirm/{$this->subscription->confirm_token}"),
                'listing' => $this->listing,
            ],
        );
    }
}
