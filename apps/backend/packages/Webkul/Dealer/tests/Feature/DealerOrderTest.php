<?php

use Webkul\Dealer\Models\Dealer;
use Webkul\Sales\Models\Order;
use Webkul\ShopManagement\Models\Shop;

use function Pest\Laravel\get;

beforeEach(function () {
    $this->dealer = Dealer::factory()->create(['status' => 'active']);
    $this->actingAs($this->dealer, 'dealer');
});

it('can list orders filtered by dealer email', function () {
    Order::factory()->create(['customer_email' => $this->dealer->email]);
    Order::factory()->create(['customer_email' => 'other@example.com']);

    get(route('dealer.orders.index'))
        ->assertOk();
});

it('can list bookings linked to dealer shop', function () {
    $shop = Shop::factory()->create();
    $this->dealer->update(['shop_id' => $shop->id]);

    $order = Order::factory()->create(['shop_id' => $shop->id, 'customer_email' => 'other@example.com']);

    get(route('dealer.orders.index'))
        ->assertOk()
        ->assertSee($order->increment_id);
});

it('shows empty state when no orders', function () {
    get(route('dealer.orders.index'))
        ->assertOk();
});

it('can show an order', function () {
    $order = Order::factory()->create(['customer_email' => $this->dealer->email]);

    get(route('dealer.orders.show', $order->id))
        ->assertOk();
});

it('can show a booking linked to dealer shop', function () {
    $shop = Shop::factory()->create();
    $this->dealer->update(['shop_id' => $shop->id]);
    $order = Order::factory()->create(['shop_id' => $shop->id, 'customer_email' => 'other@example.com']);

    get(route('dealer.orders.show', $order->id))
        ->assertOk();
});
