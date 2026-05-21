<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Subscription;
use App\Services\OlxScraperService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SubscribeTest extends TestCase
{
    use RefreshDatabase;

    private function mockScraper(): void
    {
        $mock = $this->createMock(OlxScraperService::class);
        $mock->method('extractListingId')->willReturn(910566565);
        $mock->method('fetchListing')->willReturn([
            'title' => 'Oculus Quest 3',
            'description' => 'Нові повністю.',
            'price' => 16650,
            'currency' => 'UAH',
            'condition' => 'Нове',
            'location' => 'Дніпро',
            'category' => null,
        ]);
        $this->app->instance(OlxScraperService::class, $mock);
    }

    public function test_successful_subscription(): void
    {
        Mail::fake();
        $this->mockScraper();

        $response = $this->postJson('/api/subscribe', [
            'url' => 'https://www.olx.ua/d/uk/obyavlenie/test-item.html',
            'email' => 'user@test.com',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('listings', ['olx_id' => 910566565]);
        $this->assertDatabaseHas('subscriptions', ['email' => 'user@test.com']);
    }

    public function test_validates_required_fields(): void
    {
        $this->postJson('/api/subscribe', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['url', 'email']);

        $this->postJson('/api/subscribe', ['url' => 'https://www.olx.ua/d/test.html'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/subscribe', ['email' => 'user@test.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['url']);
    }

    public function test_rejects_non_olx_url(): void
    {
        $this->postJson('/api/subscribe', [
            'url' => 'https://www.google.com/search',
            'email' => 'user@test.com',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['url']);
    }

    public function test_rejects_duplicate_confirmed_subscription(): void
    {
        Mail::fake();
        $this->mockScraper();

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

        $this->postJson('/api/subscribe', [
            'url' => 'https://www.olx.ua/d/uk/obyavlenie/test-item.html',
            'email' => 'user@test.com',
        ])->assertStatus(422)
            ->assertJsonStructure(['error']);
    }
}
