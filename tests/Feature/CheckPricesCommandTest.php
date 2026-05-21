<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Subscription;
use App\Services\OlxScraperService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckPricesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_checks_prices_and_outputs_count(): void
    {
        Mail::fake();

        $mock = $this->createMock(OlxScraperService::class);
        $mock->method('fetchPrice')->willReturn(['price' => 16650, 'currency' => 'UAH']);
        $this->app->instance(OlxScraperService::class, $mock);

        $listing = Listing::create([
            'olx_id' => 910566565,
            'url' => 'https://www.olx.ua/d/test.html',
            'title' => 'Test',
            'current_price' => 16650,
            'is_active' => true,
            'last_checked_at' => now()->subHour(),
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => 'user@test.com',
            'confirm_token' => 'tok',
            'unsubscribe_token' => 'unsub',
            'is_confirmed' => true,
            'confirmed_at' => now(),
        ]);

        $this->artisan('prices:check')
            ->expectsOutputToContain('Checked 1 listings')
            ->assertExitCode(0);
    }

    public function test_handles_no_listings(): void
    {
        $this->artisan('prices:check')
            ->expectsOutputToContain('Checked 0 listings')
            ->assertExitCode(0);
    }
}
