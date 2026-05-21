<?php

namespace Tests\Unit\Services;

use App\Exceptions\ListingGoneException;
use App\Services\OlxScraperService;
use Illuminate\Support\Facades\Http;
use App\Exceptions\ServiceException;
use Tests\TestCase;

class OlxScraperServiceTest extends TestCase
{
    private OlxScraperService $scraper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scraper = new OlxScraperService();
    }

    public function test_extracts_id_from_ad_id_attribute(): void
    {
        $html = file_get_contents(__DIR__ . '/../../fixtures/olx_page.html');

        Http::fake([
            'www.olx.ua/*' => Http::response($html, 200),
        ]);

        $id = $this->scraper->extractListingId('https://www.olx.ua/d/uk/obyavlenie/test.html');

        $this->assertEquals(910566565, $id);
    }

    public function test_falls_back_to_text_id_when_no_ad_id(): void
    {
        Http::fake([
            'www.olx.ua/*' => Http::response('<html><body><span>ID: 910566565</span></body></html>', 200),
        ]);

        $id = $this->scraper->extractListingId('https://www.olx.ua/d/uk/obyavlenie/test.html');

        $this->assertEquals(910566565, $id);
    }

    public function test_throws_when_page_unavailable(): void
    {
        Http::fake([
            'www.olx.ua/*' => Http::response('', 500),
        ]);

        $this->expectException(ServiceException::class);
        $this->scraper->extractListingId('https://www.olx.ua/d/uk/obyavlenie/test.html');
    }

    public function test_throws_listing_gone_when_page_returns_404(): void
    {
        Http::fake([
            'www.olx.ua/*' => Http::response('', 404),
        ]);

        $this->expectException(ListingGoneException::class);
        $this->scraper->extractListingId('https://www.olx.ua/d/uk/obyavlenie/test.html');
    }

    public function test_throws_when_no_id_found_on_page(): void
    {
        Http::fake([
            'www.olx.ua/*' => Http::response('<html><body>Nothing useful here</body></html>', 200),
        ]);

        $this->expectException(ServiceException::class);
        $this->scraper->extractListingId('https://www.olx.ua/d/uk/obyavlenie/test.html');
    }

    public function test_fetches_full_listing_data(): void
    {
        $json = json_decode(file_get_contents(__DIR__ . '/../../fixtures/olx_api_response.json'), true);

        Http::fake([
            config('olx.api_url') . '/*' => Http::response($json, 200),
        ]);

        $data = $this->scraper->fetchListing(910566565);

        $this->assertEquals('Oculus Quest 3 128Gb абсолютно нові', $data['title']);
        $this->assertEquals(16650, $data['price']);
        $this->assertEquals('UAH', $data['currency']);
        $this->assertEquals('Нове', $data['condition']);
        $this->assertEquals('Дніпро, Дніпропетровська область', $data['location']);
        $this->assertEquals('electronics', $data['category']);
    }

    public function test_fetch_price_returns_null_when_listing_gone(): void
    {
        Http::fake([
            config('olx.api_url') . '/*' => Http::response('', 404),
        ]);

        $this->assertNull($this->scraper->fetchPrice(910566565));
    }

    public function test_fetch_price_throws_on_server_error(): void
    {
        Http::fake([
            config('olx.api_url') . '/*' => Http::response('', 500),
        ]);

        $this->expectException(ServiceException::class);
        $this->scraper->fetchPrice(910566565);
    }
}
