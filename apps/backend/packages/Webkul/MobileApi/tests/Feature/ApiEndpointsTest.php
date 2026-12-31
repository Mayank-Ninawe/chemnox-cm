<?php

use Webkul\Product\Models\Product;
use Webkul\User\Models\Admin;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->admin = Admin::factory()->create(['status' => 1]);
    $this->token = $this->admin->createToken('test')->plainTextToken;
    $this->headers = ['Authorization' => "Bearer $this->token"];
});

it('returns 401 for protected endpoints without token', function ($url, $method) {
    $response = $method === 'GET'
        ? getJson($url)
        : postJson($url, []);

    $response->assertStatus(401);
})->with([
    ['/api/v1/attendance/status', 'GET'],
    ['/api/v1/attendance/start', 'POST'],
    ['/api/v1/attendance/end', 'POST'],
    ['/api/v1/tasks', 'GET'],
    ['/api/v1/expenses', 'GET'],
    ['/api/v1/shops', 'GET'],
    ['/api/v1/orders', 'GET'],
    ['/api/v1/products', 'GET'],
    ['/api/v1/product-demos', 'POST'],
]);

it('returns attendance status with token', function () {
    getJson('/api/v1/attendance/status', $this->headers)
        ->assertOk();
});

it('can start and end attendance via api', function () {
    postJson('/api/v1/attendance/start', [
        'latitude' => 19.0760,
        'longitude' => 72.8777,
    ], $this->headers)->assertOk();

    postJson('/api/v1/attendance/end', [
        'latitude' => 19.0760,
        'longitude' => 72.8777,
    ], $this->headers)->assertOk();
});

it('can list and search products', function () {
    getJson('/api/v1/products', $this->headers)
        ->assertOk();
});

it('can list shops', function () {
    getJson('/api/v1/shops', $this->headers)
        ->assertOk();
});

it('can list orders', function () {
    getJson('/api/v1/orders', $this->headers)
        ->assertOk();
});

it('can list expenses', function () {
    getJson('/api/v1/expenses', $this->headers)
        ->assertOk();
});

it('can list tasks', function () {
    getJson('/api/v1/tasks', $this->headers)
        ->assertOk();
});

it('can create a product demo and list it as a task', function () {
    $response = postJson('/api/v1/product-demos', [
        'farmer_name' => 'Ramesh',
        'demo_date' => now()->toDateString(),
        'product_id' => null,
        'outcome' => 'successful',
    ], $this->headers);

    $response->assertStatus(201);
    expect($response->json('success'))->toBeTrue();
    expect($response->json('id'))->toBeInt();

    $tasks = getJson('/api/v1/tasks', $this->headers)->json('tasks');
    $demo = collect($tasks)->firstWhere('id', $response->json('id'));
    expect($demo)->not->toBeNull();
    expect($demo['category'])->toBe('demo_activity');
});

it('rejects product demo without farmer_name', function () {
    postJson('/api/v1/product-demos', [
        'demo_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(422);
});

it('handles sync endpoint', function () {
    postJson('/api/v1/sync', [
        'operations' => [],
        'device_id' => 'test-device',
    ], $this->headers)->assertOk();
});

it('returns batches for a product', function () {
    $product = Product::first();
    if (! $product) {
        $this->markTestSkipped('Requires at least one product in the database');
    }

    $response = getJson("/api/v1/products/{$product->id}/batches", $this->headers);
    $response->assertOk();
    expect($response->json('batches'))->toBeArray();
});

it('returns order list with shop_id and customer fields', function () {
    $response = getJson('/api/v1/orders', $this->headers);
    $response->assertOk();
    $orders = $response->json('orders');
    expect($orders)->toBeArray();
    if (count($orders) > 0) {
        expect($orders[0])->toHaveKeys(['id', 'shop_id', 'customer_first_name', 'customer_email']);
    }
});
