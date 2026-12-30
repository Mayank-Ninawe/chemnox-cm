<?php

use Webkul\Sales\Models\Order;
use Webkul\User\Models\Admin;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('can list pending orders', function () {
    if (! extension_loaded('intl')) {
        $this->markTestSkipped('intl extension required for currency formatting in order views');
    }

    Order::factory()->create(['status' => 'pending', 'increment_id' => 1001]);
    Order::factory()->create(['status' => 'pending', 'increment_id' => 1002]);
    Order::factory()->create(['status' => 'processing', 'increment_id' => 1003]);

    get(route('admin.order-approval.index'))
        ->assertOk()
        ->assertSee('View')
        ->assertSee(trans('orderapproval::app.approve'))
        ->assertSee(trans('orderapproval::app.reject'))
        ->assertDontSee('admin::app.components.actions.view');
});

it('can view an order detail', function () {
    if (! extension_loaded('intl')) {
        $this->markTestSkipped('intl extension required for currency formatting in order views');
    }

    $order = Order::factory()->create(['status' => 'pending', 'increment_id' => 2001]);

    get(route('admin.order-approval.view', $order->id))
        ->assertOk();
});

it('can approve a pending order', function () {
    $order = Order::factory()->create(['status' => 'pending_approval', 'increment_id' => 3001]);

    post(route('admin.order-approval.approve', $order->id))
        ->assertRedirect(route('admin.order-approval.index'));

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'processing',
        'approved_by' => $this->admin->id,
    ]);
});

it('approve returns 200 for modal button visibility', function () {
    $order = Order::factory()->create(['status' => 'pending_approval', 'increment_id' => 3002]);

    get(route('admin.order-approval.view', $order->id))
        ->assertOk()
        ->assertSee(trans('orderapproval::app.approve'))
        ->assertSee(trans('orderapproval::app.reject'));
});

it('can reject an order with reason', function () {
    $order = Order::factory()->create(['status' => 'pending', 'increment_id' => 4001]);

    post(route('admin.order-approval.reject', $order->id), [
        'rejection_reason' => 'Insufficient stock',
    ]);

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'rejected',
        'rejection_reason' => 'Insufficient stock',
    ]);
});

it('redirects guests to login', function () {
    auth()->logout();

    get(route('admin.order-approval.index'))
        ->assertRedirect();
});
