<?php

use Webkul\Sales\Models\Order;
use Webkul\ShopManagement\Models\Shop;
use Webkul\User\Models\Admin;

use function Pest\Laravel\get;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('can load field force bookings page', function () {
    get(route('admin.sales.field-force-bookings.index'))
        ->assertOk();
});

it('can show shop orders on the bookings page', function () {
    $shop = Shop::factory()->create(['created_by' => $this->admin->id]);

    Order::factory()->create([
        'increment_id' => 'FF-1001',
        'customer_first_name' => 'Jayesh',
        'customer_email' => 'jayesh@example.com',
        'status' => 'pending_approval',
        'shop_id' => $shop->id,
    ]);

    get(route('admin.sales.bookings.index'), [
        'HTTP_X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertSee('FF-1001')
        ->assertSee('Jayesh');
});
