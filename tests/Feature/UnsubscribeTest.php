<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsubscribes_successfully(): void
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
            'unsubscribe_token' => 'my-unsub-token',
            'is_confirmed' => true,
        ]);

        $this->get('/unsubscribe/my-unsub-token')
            ->assertStatus(200)
            ->assertSee(__('messages.subscription.unsubscribed'));

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_returns_404_for_invalid_token(): void
    {
        $this->get('/unsubscribe/nonexistent-token')
            ->assertStatus(404)
            ->assertSee(__('messages.subscription.invalid_unsubscribe_token'));
    }
}
