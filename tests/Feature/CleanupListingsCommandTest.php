<?php

namespace Tests\Feature;

use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleanupListingsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_old_inactive_listings(): void
    {
        $old = Listing::create([
            'olx_id' => 1,
            'url' => 'https://www.olx.ua/d/old.html',
            'current_price' => 100,
            'is_active' => false,
        ]);
        Listing::where('id', $old->id)->toBase()->update(['updated_at' => now()->subDays(15)]);

        Listing::create([
            'olx_id' => 2,
            'url' => 'https://www.olx.ua/d/recent.html',
            'current_price' => 200,
            'is_active' => false,
            'updated_at' => now()->subDays(5),
        ]);

        Listing::create([
            'olx_id' => 3,
            'url' => 'https://www.olx.ua/d/active.html',
            'current_price' => 300,
            'is_active' => true,
        ]);

        $this->artisan('listings:cleanup')
            ->expectsOutputToContain('Deleted 1 inactive listings')
            ->assertExitCode(0);

        $this->assertDatabaseCount('listings', 2);
        $this->assertDatabaseMissing('listings', ['olx_id' => 1]);
    }
}
