<?php

namespace App\Services;

use App\Exceptions\ListingGoneException;
use Illuminate\Support\Facades\Http;
use App\Exceptions\ServiceException;

class OlxScraperService
{
    public function extractListingId(string $url): int
    {
        $response = Http::timeout(10)->connectTimeout(5)->withHeaders([
            'User-Agent' => config('olx.user_agent'),
            'Accept-Language' => config('olx.accept_language'),
        ])->get($url);

        if ($response->status() === 404) {
            throw new ListingGoneException(__('messages.olx.listing_not_available'));
        }

        if (!$response->successful()) {
            throw new ServiceException(__('messages.olx.fetch_page_failed'));
        }

        $html = $response->body();

        if (preg_match('/ad-id=(\d+)/', $html, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/ID:\s*(\d{6,})/', $html, $matches)) {
            return (int) $matches[1];
        }

        throw new ServiceException(__('messages.olx.listing_id_not_found'));
    }

    public function fetchListing(int $olxId): array
    {
        $data = $this->getOlxListingData($olxId);
        $params = $this->extractParams($data);

        $city = $data['location']['city']['name'] ?? null;
        $region = $data['location']['region']['name'] ?? null;
        $location = ($city && $region) ? "{$city}, {$region}" : ($city ?? $region);

        return [
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $params['price'],
            'currency' => $params['currency'],
            'condition' => $params['condition'],
            'location' => $location,
            'category' => $data['category']['type'] ?? null,
        ];
    }

    public function fetchPrice(int $olxId): ?array
    {
        try {
            $data = $this->getOlxListingData($olxId);
            $params = $this->extractParams($data);

            return [
                'price' => $params['price'],
                'currency' => $params['currency'],
            ];
        } catch (ListingGoneException) {
            return null;
        }
    }

    private function getOlxListingData(int $olxId): array
    {
        $apiUrl = config('olx.api_url');
        $response = Http::timeout(10)->connectTimeout(5)->withHeaders([
            'User-Agent' => config('olx.user_agent'),
            'Accept' => 'application/json',
            'Accept-Language' => config('olx.accept_language'),
        ])->get("{$apiUrl}/{$olxId}");

        if ($response->status() === 404) {
            throw new ListingGoneException(__('messages.olx.listing_not_available'));
        }

        if (!$response->successful()) {
            throw new ServiceException(__('messages.olx.fetch_api_failed'));
        }

        return $response->json('data');
    }

    private function extractParams(array $data): array
    {
        $price = null;
        $currency = 'UAH';
        $condition = null;

        foreach ($data['params'] ?? [] as $param) {
            if ($param['key'] === 'price') {
                $price = (int) ($param['value']['value'] ?? 0);
                $currency = $param['value']['currency'] ?? 'UAH';
            } elseif ($param['key'] === 'state') {
                $condition = $param['value']['label'] ?? null;
            }
        }

        return [
            'price' => $price,
            'currency' => $currency,
            'condition' => $condition,
        ];
    }
}
