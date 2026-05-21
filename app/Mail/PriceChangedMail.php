<?php

namespace App\Mail;

use App\Models\Listing;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PriceChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Subscription $subscription,
        public Listing $listing,
        public int $oldPrice,
        public int $newPrice,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.email.price_changed_subject', ['title' => $this->listing->title]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.price-changed',
            with: [
                'listing' => $this->listing,
                'oldPrice' => $this->oldPrice,
                'newPrice' => $this->newPrice,
                'diff' => $this->newPrice - $this->oldPrice,
                'unsubscribeUrl' => url("/unsubscribe/{$this->subscription->unsubscribe_token}"),
            ],
        );
    }
}
