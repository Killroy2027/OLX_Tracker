<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfirmTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirms_subscription(): void
    {
        $listing = Listing::create([
            'olx_id' => 910566565,
            'url' => 'https://www.olx.ua/d/test.html',
            'current_price' => 16650,
        ]);

        Subscription::create([
            'listing_id' => $listing->id,
            'email' => 'user@test.com',
            'confirm_token' => 'valid-token',
            'unsubscribe_token' => 'unsub',
            'is_confirmed' => false,
        ]);

        $this->get('/confirm/valid-token')
            ->assertStatus(200)
            ->assertSee(__('messages.subscription.confirmed'));

        $this->assertDatabaseHas('subscriptions', [
            'email' => 'user@test.com',
            'confirm_token' => null,
            'is_confirmed' => true,
        ]);
    }

    public function test_returns_404_for_invalid_token(): void
    {
        $this->get('/confirm/nonexistent-token')
            ->assertStatus(404)
            ->assertSee(__('messages.subscription.invalid_confirm_token'));
    }
}
