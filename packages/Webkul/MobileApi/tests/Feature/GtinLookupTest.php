<?php

use Webkul\MobileApi\Models\GtinProduct;
use Webkul\User\Models\Admin;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->admin = Admin::factory()->create(['status' => 1]);
    $this->token = $this->admin->createToken('test')->plainTextToken;
    $this->headers = ['Authorization' => "Bearer $this->token"];
});

it('can look up a GTIN product', function () {
    $gtin = GtinProduct::factory()->create([
        'gtin' => 'CNX-001',
        'product_name' => 'Test Product',
    ]);

    getJson("/api/v1/gtin/{$gtin->gtin}", $this->headers)
        ->assertOk()
        ->assertJsonPath('found', true);
});

it('returns not found for unknown GTIN', function () {
    getJson('/api/v1/gtin/UNKNOWN-999', $this->headers)
        ->assertOk()
        ->assertJsonPath('found', false);
});

it('can create a GTIN record', function () {
    postJson('/api/v1/gtin', [
        'gtin' => 'NEW-001',
        'type' => 'EAN',
        'product_name' => 'New Product',
        'price' => 99.99,
    ], $this->headers)->assertStatus(201);

    $this->assertDatabaseHas('gtin_products', [
        'gtin' => 'NEW-001',
        'product_name' => 'New Product',
    ]);
});

it('validates required fields when creating GTIN', function () {
    postJson('/api/v1/gtin', [], $this->headers)
        ->assertStatus(422);
});
