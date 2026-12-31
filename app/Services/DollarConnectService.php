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
     * Fetch all accounts / parties / customers from Dollar Connect.
     */
    public function fetchAccounts(): array
    {
        return $this->get('/accountnameledger');
    }

    /**
     * Fetch account groups from Dollar Connect.
     */
    public function fetchAccountGroups(): array
    {
        return $this->get('/master', ['range' => 'group']);
    }

    /**
     * Fetch pending orders (type 12 = sale order, 14 = purchase order).
     */
    public function fetchPendingOrders(int $type = 12, ?string $startDate = null, ?string $endDate = null): array
    {
        return $this->get('/pendingorder', [
            'range' => 'all',
            'mcrange' => 'all',
            'itemrange' => 'all',
            'code' => '',
            'itemrangecode' => '',
            'type' => $type,
            'mccode' => '',
            'startDate' => $startDate ?? '2024-04-01',
            'endDate' => $endDate ?? now()->toDateString(),
        ]);
    }

    /**
     * Fetch outstanding receivable bills (returns data.rows).
     */
    public function fetchBillReceivable(?string $startDate = null, ?string $endDate = null): array
    {
        $end = $endDate ?? now()->toDateString();

        $data = $this->get('/billreceivable', [
            'range' => 'all',
            'barcode' => '',
            'mcrange' => '',
            'itemrange' => '',
            'name' => 'name',
            'code' => '',
            'ageBasis' => '',
            'itemrangecode' => '',
            'type' => '',
            'mccode' => '',
            'balance' => '',
            'startDate' => $startDate ?? '2024-04-01',
            'endDate' => $end,
            'reportDate' => $end,
            'partyname' => '',
            'showUnApVouchers' => 'false',
            'showPDC' => 'false',
            'reportName' => '',
            'showParentGrp' => 'false',
            'showSalePrice' => 'false',
            'showItemCode' => 'false',
            'showStockValue' => 'false',
            'showMcName' => 'false',
            'comparewith' => '0',
            'addTaxRate' => '',
            'showTaxRate' => 'false',
        ]);

        return is_array($data['rows'] ?? null) ? $data['rows'] : $data;
    }

    /**
     * Fetch bill-wise outstanding statement rows.
     */
    public function fetchBillWiseStatement(?string $startDate = null, ?string $endDate = null): array
    {
        $end = $endDate ?? now()->toDateString();

        return $this->get('/billwisestatement', [
            'range' => 'all',
            'code' => '',
            'startDate' => $startDate ?? '2024-04-01',
            'endDate' => $end,
            'reportDate' => $end,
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
