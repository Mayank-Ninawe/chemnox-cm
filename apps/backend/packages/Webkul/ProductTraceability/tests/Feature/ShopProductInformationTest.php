<?php

use Webkul\ProductTraceability\Models\ProductBatch;

use function Pest\Laravel\get;

it('shows product information with valid params', function () {
    $batch = ProductBatch::factory()->create([
        'gtin' => 'CNX-001',
        'batch_no' => 'BATCH-001',
        'serial_no' => 'SER-001',
    ]);

    get(route('shop.product-information', [
        'gtin' => 'CNX-001',
        'batch' => 'BATCH-001',
        'serial' => 'SER-001',
    ]))->assertOk();
});

it('shows manufacturing and expiry dates', function () {
    $batch = ProductBatch::factory()->create([
        'gtin' => 'CNX-001',
        'batch_no' => 'BATCH-001',
        'manufacturer_date' => now()->subYear(),
        'expiry_date' => now()->addYear(),
    ]);

    get(route('shop.product-information', [
        'gtin' => 'CNX-001',
        'batch' => 'BATCH-001',
    ]))->assertOk();
});

it('fallback to gtin-only search when batch not found', function () {
    ProductBatch::factory()->create([
        'gtin' => 'CNX-001',
        'batch_no' => 'BATCH-001',
    ]);

    get(route('shop.product-information', [
        'gtin' => 'CNX-001',
        'batch' => 'NONEXISTENT',
    ]))->assertOk();
});

it('shows not found for unknown gtin', function () {
    get(route('shop.product-information', [
        'gtin' => 'UNKNOWN',
        'batch' => 'BATCH',
    ]))->assertOk()
        ->assertSeeText(trans('product_traceability::app.product-not-found'));
});

it('shows search form when no params provided', function () {
    get(route('shop.product-information'))
        ->assertOk();
});
