<?php

namespace App\Services;

use App\Mail\ConfirmSubscriptionMail;
use App\Mail\UnsubscribedMail;
use App\Models\Listing;
use App\Models\Subscription;
use App\Models\PriceHistory;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Exceptions\ServiceException;

class SubscriptionService
{
    public function __construct(
        private OlxScraperService $scraper,
    ) {
    }

    public function subscribe(string $url, string $email): Subscription
    {
        $olxId = $this->scraper->extractListingId($url);
        $listingData = $this->scraper->fetchListing($olxId);

        if ($listingData['price'] === null) {
            throw new ServiceException(__('messages.olx.listing_not_available'));
        }

        $listing = Listing::firstOrCreate(
            ['olx_id' => $olxId],
            [
                'url' => $url,
                'title' => $listingData['title'],
                'description' => strip_tags($listingData['description']),
                'condition' => $listingData['condition'],
                'location' => $listingData['location'],
                'category' => $listingData['category'],
                'current_price' => $listingData['price'],
                'currency' => $listingData['currency'],
            ]
        );

        if (!$listing->wasRecentlyCreated && !$listing->is_active) {
            $listing->update([
                'url' => $url,
                'title' => $listingData['title'],
                'description' => strip_tags($listingData['description']),
                'condition' => $listingData['condition'],
                'location' => $listingData['location'],
                'category' => $listingData['category'],
                'current_price' => $listingData['price'],
                'currency' => $listingData['currency'],
                'is_active' => true,
            ]);
        }

        $existing = Subscription::where('listing_id', $listing->id)
            ->where('email', $email)
            ->first();

        if ($existing && $existing->is_confirmed) {
            throw new ServiceException(__('messages.subscription.already_subscribed'));
        }
        if ($existing) {
            RateLimiter::attempt(
                "resend:{$email}:{$listing->id}",
                2,
                fn() => Mail::to($email)->send(new ConfirmSubscriptionMail($existing, $listing)),
                120
            );
            return $existing;
        }

        $subscription = Subscription::firstOrCreate(
            ['listing_id' => $listing->id, 'email' => $email],
            [
                'confirm_token' => Str::random(config('olx.token_length')),
                'unsubscribe_token' => Str::random(config('olx.token_length')),
            ]
        );

        if (!$subscription->wasRecentlyCreated) {
            return $subscription;
        }

        if ($listing->wasRecentlyCreated) {
            PriceHistory::create([
                'listing_id' => $listing->id,
                'old_price' => $listingData['price'],
                'new_price' => $listingData['price'],
                'currency' => $listingData['currency'],
            ]);
        }

        Mail::to($email)->send(new ConfirmSubscriptionMail($subscription, $listing));

        return $subscription;
    }

    public function confirm(string $token): Subscription
    {
        $subscription = Subscription::where('confirm_token', $token)->first();

        if (!$subscription) {
            throw new ServiceException(__('messages.subscription.invalid_confirm_token'));
        }

        if ($subscription->is_confirmed) {
            throw new ServiceException(__('messages.subscription.already_confirmed'));
        }

        $subscription->update([
            'is_confirmed' => true,
            'confirmed_at' => now(),
            'confirm_token' => null,
        ]);

        return $subscription;
    }

    public function unsubscribe(string $token): void
    {
        $subscription = Subscription::where('unsubscribe_token', $token)->first();

        if (!$subscription) {
            throw new ServiceException(__('messages.subscription.invalid_unsubscribe_token'));
        }

        $listing = $subscription->listing;
        $email = $subscription->email;

        $subscription->delete();

        Mail::to($email)->send(new UnsubscribedMail($listing));
    }
}
