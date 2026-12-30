<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class DollarConnectService
{
    private string $baseUrl;

    private string $apiKey;

    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.dollar_connect.base_url'), '/');
        $this->apiKey = (string) config('services.dollar_connect.api_key');
        $this->timeout = (int) config('services.dollar_connect.timeout', 30);

        if ($this->apiKey === '') {
            throw new RuntimeException('DOLLAR_CONNECT_API_KEY is not configured in .env.');
        }
    }

    /**
     * Fetch all items (product master list) from Dollar Connect.
     */
    public function fetchItems(): array
    {
        return $this->get('/itemrange', ['range' => 'one']);
    }

    /**
     * Fetch item groups from Dollar Connect.
     */
    public function fetchItemGroups(): array
    {
        return $this->get('/itemrange', ['range' => 'group']);
    }

    /**
     * Fetch locations / warehouses from Dollar Connect.
     */
    public function fetchLocations(): array
    {
        return $this->get('/mcrange', ['range' => 'one']);
    }

    /**
     * Fetch stock status (closing qty, unit, valuation) from Dollar Connect.
     * Note: balance=Opening+Balance is required by Dollar Connect or `data` is omitted.
     */
    public function fetchStockStatus(?string $endDate = null): array
    {
        return $this->get('/stockstatus', [
            'range' => 'all',
            'mcrange' => '',
            'code' => '',
            'mccode' => '',
            'balance' => 'Opening Balance',
            'endDate' => $endDate ?? now()->toDateString(),
        ]);
    }

    /**
     * Fetch detailed stock report (includes Tax_rate and closing qty/valuation).
     */
    public function fetchStockDetails(?string $startDate = null, ?string $endDate = null): array
    {
        return $this->get('/stockdetail', [
            'range' => 'all',
            'mcrange' => 'all',
            'code' => '',
            'mccode' => '',
            'startDate' => $startDate ?? now()->startOfYear()->subYear()->toDateString(),
            'endDate' => $endDate ?? now()->toDateString(),
        ]);
    }

    /**
     * Perform a GET request against Dollar Connect and return the `data` array.
     */
    private function get(string $path, array $query = []): array
    {
        $response = Http::withHeaders([
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
        ])
            ->timeout($this->timeout)
            ->get($this->baseUrl.$path, $query);

        if (! $response->successful()) {
            throw new RuntimeException(sprintf(
                'Dollar Connect request failed (%s): HTTP %d',
                $path,
                $response->status()
            ));
        }

        $payload = $response->json();

        if (! is_array($payload) || ! ($payload['success'] ?? false)) {
            throw new RuntimeException(sprintf(
                'Dollar Connect returned an error on %s: %s',
                $path,
                $payload['message'] ?? 'Unknown error'
            ));
        }

        return is_array($payload['data'] ?? null) ? $payload['data'] : [];
    }
}
