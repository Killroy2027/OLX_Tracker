<?php

namespace App\Services;

use App\Mail\ListingDeactivatedMail;
use App\Mail\PriceChangedMail;
use App\Models\Listing;
use App\Models\PriceHistory;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class PriceCheckerService
{
    public function __construct(
        private OlxScraperService $scraper,
    ) {
    }

    public function checkBatch(?int $limit = null): int
    {
        $limit = $limit ?? config('olx.price_check.batch_limit');
        $listings = Listing::where('is_active', true)
            ->whereIn('id', function ($query) {
                $query->select('listing_id')
                    ->from('subscriptions')
                    ->where('is_confirmed', true);
            })
            ->orderBy('last_checked_at')
            ->limit($limit)
            ->get();

        $checked = 0;

        /** @var Listing $listing */
        foreach ($listings as $listing) {
            $this->checkListing($listing);
            $checked++;
            usleep(config('olx.price_check.delay_us'));
        }

        return $checked;
    }

    private function checkListing(Listing $listing): void
    {
        try {
            $result = $this->scraper->fetchPrice($listing->olx_id);
        } catch (RuntimeException) {
            $listing->update(['last_checked_at' => now()]);
            return;
        }

        if ($result === null) {
            $listing->update(['is_active' => false, 'last_checked_at' => now()]);
            $this->notifyListingGone($listing);
            return;
        }

        $newPrice = $result['price'];
        $oldPrice = $listing->current_price;
        $priceChanged = $oldPrice !== null && $newPrice !== $oldPrice;

        $listing->update([
            'current_price' => $newPrice,
            'last_checked_at' => now(),
        ]);

        if (!$priceChanged) {
            return;
        }

        PriceHistory::create([
            'listing_id' => $listing->id,
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'currency' => $result['currency'],
        ]);

        $this->notifySubscribers($listing, $oldPrice, $newPrice);
    }

    private function notifySubscribers(Listing $listing, int $oldPrice, int $newPrice): void
    {
        $subscribers = $listing->subscriptions()
            ->where('is_confirmed', true)
            ->get();

        foreach ($subscribers as $subscription) {
            Mail::to($subscription->email)->send(
                new PriceChangedMail($subscription, $listing, $oldPrice, $newPrice)
            );
        }
    }

    private function notifyListingGone(Listing $listing): void
    {
        $subscribers = $listing->subscriptions()
            ->where('is_confirmed', true)
            ->get();

        foreach ($subscribers as $subscription) {
            Mail::to($subscription->email)->send(
                new ListingDeactivatedMail($listing)
            );
        }

        $listing->subscriptions()->delete();
    }
}
