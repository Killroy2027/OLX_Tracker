<?php

namespace Tests\Unit\Services;

use App\Mail\ConfirmSubscriptionMail;
use App\Mail\UnsubscribedMail;
use App\Models\Listing;
use App\Models\Subscription;
use App\Services\OlxScraperService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use App\Exceptions\ServiceException;
use Tests\TestCase;

class SubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private SubscriptionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $scraper = $this->createMock(OlxScraperService::class);
        $scraper->method('extractListingId')->willReturn(910566565);
        $scraper->method('fetchListing')->willReturn([
            'title' => 'Oculus Quest 3 128Gb',
            'description' => 'Нові повністю.',
            'price' => 16650,
            'currency' => 'UAH',
            'condition' => 'Нове',
            'location' => 'Дніпро, Дніпропетровська область',
            'category' => null,
        ]);

        $this->service = new SubscriptionService($scraper);
    }

    public function test_creates_new_listing_and_subscription(): void
    {
        $sub = $this->service->subscribe('https://www.olx.ua/d/test.html', 'user@test.com');

        $this->assertDatabaseHas('listings', ['olx_id' => 910566565, 'current_price' => 16650]);
        $this->assertDatabaseHas('subscriptions', ['email' => 'user@test.com', 'is_confirmed' => false]);
        $this->assertNotEmpty($sub->confirm_token);
        $this->assertNotEmpty($sub->unsubscribe_token);

        Mail::assertSent(ConfirmSubscriptionMail::class);
    }

    public function test_reuses_existing_listing_for_new_subscriber(): void
    {
        Listing::create([
            'olx_id' => 910566565,
            'url' => 'https://www.olx.ua/d/test.html',
            'current_price' => 16650,
        ]);

        $this->service->subscribe('https://www.olx.ua/d/test.html', 'new-user@test.com');

        $this->assertDatabaseCount('listings', 1);
        $this->assertDatabaseHas('subscriptions', ['email' => 'new-user@test.com']);
    }

    public function test_rejects_confirmed_duplicate(): void
    {
        $listing = Listing::create([
            'olx_id' => 910566565,
            'url' => 'https://www.olx.ua/d/test.html',
            'current_price' => 16650,
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => 'user@test.com',
            'confirm_token' => 'tok',
            'unsubscribe_token' => 'unsub',
            'is_confirmed' => true,
            'confirmed_at' => now(),
        ]);

        $this->expectException(ServiceException::class);
        $this->service->subscribe('https://www.olx.ua/d/test.html', 'user@test.com');
    }

    public function test_resends_for_unconfirmed_duplicate(): void
    {
        $listing = Listing::create([
            'olx_id' => 910566565,
            'url' => 'https://www.olx.ua/d/test.html',
            'current_price' => 16650,
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => 'user@test.com',
            'confirm_token' => 'old-token',
            'unsubscribe_token' => 'unsub',
            'is_confirmed' => false,
        ]);

        $sub = $this->service->subscribe('https://www.olx.ua/d/test.html', 'user@test.com');

        $this->assertEquals('old-token', $sub->confirm_token);
        $this->assertDatabaseCount('subscriptions', 1);
        Mail::assertSent(ConfirmSubscriptionMail::class);
    }

    public function test_confirm_activates_subscription(): void
    {
        $listing = Listing::create([
            'olx_id' => 1,
            'url' => 'https://www.olx.ua/d/test.html',
            'current_price' => 100,
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => 'user@test.com',
            'confirm_token' => 'my-token',
            'unsubscribe_token' => 'unsub',
            'is_confirmed' => false,
        ]);

        $result = $this->service->confirm('my-token');

        $this->assertTrue($result->is_confirmed);
        $this->assertNotNull($result->confirmed_at);
        $this->assertNull($result->confirm_token);
    }

    public function test_confirm_rejects_invalid_token(): void
    {
        $this->expectException(ServiceException::class);
        $this->service->confirm('does-not-exist');
    }

    public function test_unsubscribe_deletes_record_and_sends_email(): void
    {
        $listing = Listing::create([
            'olx_id' => 1,
            'url' => 'https://www.olx.ua/d/test.html',
            'current_price' => 100,
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => 'user@test.com',
            'confirm_token' => 'tok',
            'unsubscribe_token' => 'my-unsub-token',
            'is_confirmed' => true,
        ]);

        $this->service->unsubscribe('my-unsub-token');

        $this->assertDatabaseCount('subscriptions', 0);
        Mail::assertSent(UnsubscribedMail::class);
    }

    public function test_reactivates_deactivated_listing_on_subscribe(): void
    {
        Listing::create([
            'olx_id' => 910566565,
            'url' => 'https://www.olx.ua/d/old.html',
            'title' => 'Old Title',
            'current_price' => 5000,
            'is_active' => false,
        ]);

        $this->service->subscribe('https://www.olx.ua/d/test.html', 'user@test.com');

        $listing = Listing::where('olx_id', 910566565)->first();
        $this->assertTrue($listing->is_active);
        $this->assertEquals(16650, $listing->current_price);
        $this->assertEquals('Oculus Quest 3 128Gb', $listing->title);
    }

    public function test_unsubscribe_rejects_invalid_token(): void
    {
        $this->expectException(ServiceException::class);
        $this->service->unsubscribe('does-not-exist');
    }
}
