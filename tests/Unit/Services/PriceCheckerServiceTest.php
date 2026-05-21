<?php

namespace Tests\Unit\Services;

use App\Mail\ListingDeactivatedMail;
use App\Mail\PriceChangedMail;
use App\Models\Listing;
use App\Models\Subscription;
use App\Services\OlxScraperService;
use App\Services\PriceCheckerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PriceCheckerServiceTest extends TestCase
{
    use RefreshDatabase;

    private PriceCheckerService $service;
    private OlxScraperService $scraperMock;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->scraperMock = $this->createMock(OlxScraperService::class);
        $this->service = new PriceCheckerService($this->scraperMock);
    }

    private function createListing(int $olxId, int $price): Listing
    {
        $listing = Listing::create([
            'olx_id' => $olxId,
            'url' => "https://www.olx.ua/d/test-{$olxId}.html",
            'title' => 'Test Listing',
            'current_price' => $price,
            'currency' => 'UAH',
            'is_active' => true,
            'last_checked_at' => now()->subHour(),
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => "user-{$olxId}@test.com",
            'confirm_token' => "confirm-{$olxId}",
            'unsubscribe_token' => "unsub-{$olxId}",
            'is_confirmed' => true,
            'confirmed_at' => now(),
        ]);

        return $listing;
    }

    public function test_checks_listings_with_confirmed_subscribers(): void
    {
        $this->createListing(111, 10000);

        $this->scraperMock->method('fetchPrice')->willReturn([
            'price' => 10000,
            'currency' => 'UAH',
        ]);

        $count = $this->service->checkBatch();

        $this->assertEquals(1, $count);
    }

    public function test_deactivates_listing_and_notifies_when_gone(): void
    {
        $listing = $this->createListing(111, 10000);

        $this->scraperMock->method('fetchPrice')->willReturn(null);

        $this->service->checkBatch();

        $listing->refresh();
        $this->assertFalse($listing->is_active);
        $this->assertDatabaseCount('subscriptions', 0);
        Mail::assertSent(ListingDeactivatedMail::class);
    }

    public function test_skips_listing_on_server_error(): void
    {
        $listing = $this->createListing(111, 10000);

        $this->scraperMock->method('fetchPrice')
            ->willThrowException(new \RuntimeException('OLX API error'));

        $this->service->checkBatch();

        $listing->refresh();
        $this->assertTrue($listing->is_active);
        $this->assertEquals(10000, $listing->current_price);
    }

    public function test_notifies_on_price_change(): void
    {
        $listing = $this->createListing(111, 16650);

        $this->scraperMock->method('fetchPrice')->willReturn([
            'price' => 14000,
            'currency' => 'UAH',
        ]);

        $this->service->checkBatch();

        $listing->refresh();
        $this->assertEquals(14000, $listing->current_price);

        $this->assertDatabaseHas('price_histories', [
            'old_price' => 16650,
            'new_price' => 14000,
        ]);

        Mail::assertSent(PriceChangedMail::class, function ($mail) {
            return $mail->oldPrice === 16650 && $mail->newPrice === 14000;
        });
    }

    public function test_does_nothing_when_price_unchanged(): void
    {
        $this->createListing(111, 16650);

        $this->scraperMock->method('fetchPrice')->willReturn([
            'price' => 16650,
            'currency' => 'UAH',
        ]);

        $this->service->checkBatch();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('price_histories', 0);
    }

    public function test_respects_batch_limit(): void
    {
        $this->createListing(1, 100);
        $this->createListing(2, 200);
        $this->createListing(3, 300);

        $this->scraperMock->method('fetchPrice')->willReturn([
            'price' => 999,
            'currency' => 'UAH',
        ]);

        $this->assertEquals(2, $this->service->checkBatch(2));
    }

    public function test_notifies_all_subscribers_of_same_listing(): void
    {
        $listing = Listing::create([
            'olx_id' => 55555,
            'url' => 'https://www.olx.ua/d/test.html',
            'title' => 'Shared Listing',
            'current_price' => 10000,
            'currency' => 'UAH',
            'is_active' => true,
            'last_checked_at' => now()->subHour(),
        ]);

        foreach (['first@test.com', 'second@test.com'] as $i => $email) {
            Subscription::create([
                'listing_id' => $listing->id,
                'email' => $email,
                'confirm_token' => "c{$i}",
                'unsubscribe_token' => "u{$i}",
                'is_confirmed' => true,
                'confirmed_at' => now(),
            ]);
        }

        $this->scraperMock->method('fetchPrice')->willReturn([
            'price' => 8000,
            'currency' => 'UAH',
        ]);

        $this->service->checkBatch();

        Mail::assertSent(PriceChangedMail::class, 2);
    }
}
