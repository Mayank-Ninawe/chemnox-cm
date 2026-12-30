<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Expense\Models\Expense;
use Webkul\Product\Models\Product;
use Webkul\ProductTraceability\Models\ProductBatch;
use Webkul\Sales\Models\Order;
use Webkul\ShopManagement\Models\Shop;
use Webkul\ShopManagement\Models\Visit;
use Webkul\TaskManagement\Models\Task;
use Webkul\User\Models\Admin;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Storage::fake('public');

    $this->admin = Admin::factory()->create(['status' => 1]);
    $this->token = $this->admin->createToken('test')->plainTextToken;
    $this->headers = ['Authorization' => "Bearer $this->token"];

    $this->otherUser = Admin::factory()->create(['status' => 1]);
});

// ─── Task ownership ────────────────────────────────────────────────────────

it('can update own task status', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);

    postJson("/api/v1/tasks/{$task->id}/status", [
        'status' => 'in_progress',
    ], $this->headers)->assertOk();
});

it('returns 404 when updating another user task', function () {
    $task = Task::factory()->create(['assigned_to' => $this->otherUser->id]);

    postJson("/api/v1/tasks/{$task->id}/status", [
        'status' => 'in_progress',
    ], $this->headers)->assertStatus(404);
});

it('returns 404 when updating non-existent task', function () {
    postJson('/api/v1/tasks/99999/status', [
        'status' => 'in_progress',
    ], $this->headers)->assertStatus(404);
});

// ─── Sync task ownership ───────────────────────────────────────────────────

it('sync task update only allows own tasks', function () {
    $task = Task::factory()->create(['assigned_to' => $this->otherUser->id]);

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'task',
            'action' => 'update',
            'client_id' => 'sync-task-1',
            'payload' => [
                'task_id' => $task->id,
                'status' => 'completed',
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Task not found');
});

it('sync task update succeeds for own task', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'task',
            'action' => 'update',
            'client_id' => 'sync-task-2',
            'payload' => [
                'task_id' => $task->id,
                'status' => 'completed',
                'proof_notes' => 'Done via sync',
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('synced');
});

it('can update own task information', function () {
    $task = Task::factory()->create([
        'assigned_to' => $this->admin->id,
        'title' => 'Old title',
        'category' => 'general',
        'priority' => 'medium',
    ]);

    putJson("/api/v1/tasks/{$task->id}", [
        'title' => 'Updated field visit',
        'description' => 'Visit dealer and confirm display stock.',
        'category' => 'shop_visit',
        'priority' => 'high',
        'deadline' => now()->addDay()->toDateString(),
    ], $this->headers)->assertOk();

    $task->refresh();

    expect($task->title)->toBe('Updated field visit');
    expect($task->category)->toBe('shop_visit');
    expect($task->priority)->toBe('high');
});

// ─── Order creation + items persistence ────────────────────────────────────

it('creates order with pending_approval status and persists items', function () {
    $product = Product::first();
    if (! $product) {
        $this->markTestSkipped('Requires at least one product in the database');
    }

    $response = postJson('/api/v1/orders', [
        'customer_email' => 'test@example.com',
        'customer_name' => 'Test Customer',
        'items' => [[
            'product_id' => $product->id,
            'qty' => 2,
            'price' => 100,
        ]],
    ], $this->headers);

    $response->assertStatus(201);
    $orderId = $response->json('order_id');

    $this->assertDatabaseHas('orders', [
        'id' => $orderId,
        'status' => 'pending_approval',
        'base_sub_total' => 200,
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $orderId,
        'product_id' => $product->id,
        'qty_ordered' => 2,
        'price' => 100,
        'base_total' => 200,
    ]);
});

it('creates, shows, and edits a mobile order without server errors', function () {
    $product = Product::factory()->simple()->create(['sku' => 'MOBILE-ORDER-SKU']);

    $create = postJson('/api/v1/orders', [
        'customer_email' => 'mobile-order@example.com',
        'customer_name' => 'Mobile Customer',
        'customer_mobile' => '9999999999',
        'items' => [[
            'product_id' => $product->id,
            'qty' => 2,
            'price' => 100,
        ]],
    ], $this->headers);

    $create->assertStatus(201);

    $orderId = $create->json('order_id');
    $order = Order::findOrFail($orderId);

    expect($order->increment_id)->toStartWith('MOB-');
    expect((int) $order->total_qty_ordered)->toBe(2);
    expect((float) $order->base_grand_total)->toBe(200.0);

    getJson("/api/v1/orders/{$orderId}", $this->headers)
        ->assertOk()
        ->assertJsonPath('order.id', $orderId)
        ->assertJsonPath('order.customer_first_name', 'Mobile Customer');

    putJson("/api/v1/orders/{$orderId}", [
        'customer_name' => 'Edited Mobile Customer',
        'customer_email' => 'edited-mobile-order@example.com',
        'items' => [[
            'product_id' => $product->id,
            'qty' => 3,
            'price' => 125,
        ]],
    ], $this->headers)->assertOk();

    $order->refresh();

    expect($order->customer_first_name)->toBe('Edited Mobile Customer');
    expect((int) $order->total_qty_ordered)->toBe(3);
    expect((float) $order->base_grand_total)->toBe(375.0);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $orderId,
        'product_id' => $product->id,
        'qty_ordered' => 3,
        'base_total' => 375,
    ]);
});

it('throws 422 when order items lack valid product', function () {
    postJson('/api/v1/orders', [
        'customer_email' => 'test@example.com',
        'customer_name' => 'Test Customer',
        'items' => [[
            'product_id' => 99999,
            'qty' => 1,
            'price' => 50,
        ]],
    ], $this->headers)->assertStatus(422);
});

// ─── Sync order entity ─────────────────────────────────────────────────────

it('sync creates order with pending_approval status', function () {
    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'order',
            'action' => 'create',
            'client_id' => 'sync-order-1',
            'payload' => [
                'customer_email' => 'sync@example.com',
                'customer_name' => 'Sync Customer',
                'total' => 500,
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('synced');

    $orderId = $response->json('results.0.server_id');
    $this->assertDatabaseHas('orders', [
        'id' => $orderId,
        'status' => 'pending_approval',
    ]);
});

it('sync order is idempotent for duplicate client_id', function () {
    $payload = [
        'entity_type' => 'order',
        'action' => 'create',
        'client_id' => 'dup-order-1',
        'payload' => [
            'customer_email' => 'dup@example.com',
            'customer_name' => 'Dup Customer',
            'total' => 250,
        ],
    ];

    $first = postJson('/api/v1/sync', ['operations' => [$payload]], $this->headers);
    $first->assertOk();
    expect($first->json('results.0.status'))->toBe('synced');
    $firstOrderId = $first->json('results.0.server_id');

    $second = postJson('/api/v1/sync', ['operations' => [$payload]], $this->headers);
    $second->assertOk();
    expect($second->json('results.0.status'))->toBe('already_synced');

    $this->assertDatabaseHas('orders', ['id' => $firstOrderId]);
    $ordersCount = Order::where('customer_email', 'dup@example.com')->count();
    expect($ordersCount)->toBe(1);
});

// ─── Payment security ──────────────────────────────────────────────────────

it('requires shop_id for payment', function () {
    $order = Order::factory()->create();

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'amount' => 100,
        'payment_mode' => 'cash',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(422);
});

it('rejects payment for shop user has not visited', function () {
    $order = Order::factory()->create();
    $shop = Shop::factory()->create();

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'shop_id' => $shop->id,
        'amount' => 100,
        'payment_mode' => 'cash',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(404);
});

it('rejects payment with invalid order_id', function () {
    $shop = Shop::factory()->create();
    Visit::factory()->create(['shop_id' => $shop->id, 'user_id' => $this->admin->id]);

    postJson('/api/v1/payments', [
        'order_id' => 99999,
        'shop_id' => $shop->id,
        'amount' => 100,
        'payment_mode' => 'cash',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(422);
});

it('accepts payment with valid visited shop and order', function () {
    $shop = Shop::factory()->create();
    $order = Order::factory()->create(['shop_id' => $shop->id]);
    Visit::factory()->create(['shop_id' => $shop->id, 'user_id' => $this->admin->id]);

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'shop_id' => $shop->id,
        'amount' => 250,
        'payment_mode' => 'upi',
        'reference_no' => 'UPI-REF-001',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(201);
});

it('can create payment with cash mode', function () {
    $shop = Shop::factory()->create();
    $order = Order::factory()->create(['shop_id' => $shop->id]);
    Visit::factory()->create(['shop_id' => $shop->id, 'user_id' => $this->admin->id]);

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'shop_id' => $shop->id,
        'amount' => 100,
        'payment_mode' => 'cash',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(201);
});

it('can create payment with bank_transfer mode', function () {
    $shop = Shop::factory()->create();
    $order = Order::factory()->create(['shop_id' => $shop->id]);
    Visit::factory()->create(['shop_id' => $shop->id, 'user_id' => $this->admin->id]);

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'shop_id' => $shop->id,
        'amount' => 500,
        'payment_mode' => 'bank_transfer',
        'reference_no' => 'BTX-001',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(201);
});

it('rejects payment when order shop_id does not match submitted shop_id', function () {
    $shop1 = Shop::factory()->create();
    $shop2 = Shop::factory()->create();
    Visit::factory()->create(['shop_id' => $shop1->id, 'user_id' => $this->admin->id]);
    $order = Order::factory()->create(['shop_id' => $shop2->id]);

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'shop_id' => $shop1->id,
        'amount' => 100,
        'payment_mode' => 'cash',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(404);
});

it('rejects invalid payment mode', function () {
    $order = Order::factory()->create();
    $shop = Shop::factory()->create();
    Visit::factory()->create(['shop_id' => $shop->id, 'user_id' => $this->admin->id]);

    postJson('/api/v1/payments', [
        'order_id' => $order->id,
        'shop_id' => $shop->id,
        'amount' => 100,
        'payment_mode' => 'invalid_mode',
        'payment_date' => now()->toDateString(),
    ], $this->headers)->assertStatus(422);
});

it('sync payment rejects missing shop_id', function () {
    $order = Order::factory()->create();

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'payment',
            'action' => 'create',
            'client_id' => 'sync-pay-noshop',
            'payload' => [
                'order_id' => $order->id,
                'amount' => 100,
                'payment_mode' => 'cash',
                'payment_date' => now()->toDateString(),
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Shop not found');
});

it('sync payment rejects shop user has not visited', function () {
    $order = Order::factory()->create();
    $shop = Shop::factory()->create();

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'payment',
            'action' => 'create',
            'client_id' => 'sync-pay-1',
            'payload' => [
                'order_id' => $order->id,
                'shop_id' => $shop->id,
                'amount' => 200,
                'payment_mode' => 'cash',
                'payment_date' => now()->toDateString(),
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Shop not found');
});

it('sync payment rejects invalid order', function () {
    $shop = Shop::factory()->create();
    Visit::factory()->create(['shop_id' => $shop->id, 'user_id' => $this->admin->id]);

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'payment',
            'action' => 'create',
            'client_id' => 'sync-pay-badorder',
            'payload' => [
                'order_id' => 99999,
                'shop_id' => $shop->id,
                'amount' => 100,
                'payment_mode' => 'cash',
                'payment_date' => now()->toDateString(),
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Order not found');
});

it('sync payment rejects when order shop_id does not match', function () {
    $shop1 = Shop::factory()->create();
    $shop2 = Shop::factory()->create();
    Visit::factory()->create(['shop_id' => $shop1->id, 'user_id' => $this->admin->id]);
    $order = Order::factory()->create(['shop_id' => $shop2->id]);

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'payment',
            'action' => 'create',
            'client_id' => 'sync-pay-mismatch',
            'payload' => [
                'order_id' => $order->id,
                'shop_id' => $shop1->id,
                'amount' => 100,
                'payment_mode' => 'cash',
                'payment_date' => now()->toDateString(),
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Order not found');
});

// ─── Expense bill storage ──────────────────────────────────────────────────

it('stores expense with bill image as file', function () {
    $base64 = 'data:image/png;base64,'.base64_encode('fake-image-content');

    $response = postJson('/api/v1/expenses', [
        'category' => 'travel',
        'amount' => 500,
        'bill_image' => $base64,
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(201);
    $expenseId = $response->json('expense_id');

    $this->assertDatabaseHas('expenses', ['id' => $expenseId]);
    $expense = Expense::find($expenseId);

    expect($expense->bill_image)->not->toBeNull();
    expect($expense->bill_image)->toStartWith('expense-bills/');

    Storage::disk('public')->assertExists($expense->bill_image);
});

it('stores expense without bill image', function () {
    $response = postJson('/api/v1/expenses', [
        'category' => 'food',
        'amount' => 200,
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(201);
    $expenseId = $response->json('expense_id');

    $expense = Expense::find($expenseId);
    expect($expense->bill_image)->toBeNull();
});

it('rejects expense with invalid bill image string', function () {
    $response = postJson('/api/v1/expenses', [
        'category' => 'travel',
        'amount' => 300,
        'bill_image' => 'not-a-valid-image-string',
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(422);
});

it('rejects expense with malformed base64 bill image', function () {
    $response = postJson('/api/v1/expenses', [
        'category' => 'travel',
        'amount' => 300,
        'bill_image' => 'data:image/png;base64,!!!invalid@@@',
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(422);
});

it('accepts expense with fuel category', function () {
    $response = postJson('/api/v1/expenses', [
        'category' => 'fuel',
        'amount' => 1000,
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(201);
});

it('accepts expense with stationery category', function () {
    $response = postJson('/api/v1/expenses', [
        'category' => 'stationery',
        'amount' => 250,
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(201);
});

it('rejects expense with unsupported image type', function () {
    $base64 = 'data:image/gif;base64,'.base64_encode('gif-content');

    $response = postJson('/api/v1/expenses', [
        'category' => 'travel',
        'amount' => 300,
        'bill_image' => $base64,
        'expense_date' => now()->toDateString(),
    ], $this->headers);

    $response->assertStatus(422);
});

it('sync stores expense with bill image as file', function () {
    $base64 = 'data:image/jpeg;base64,'.base64_encode('sync-bill-content');

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'expense',
            'action' => 'create',
            'client_id' => 'sync-exp-1',
            'payload' => [
                'category' => 'misc',
                'amount' => 750,
                'bill_image' => $base64,
                'expense_date' => now()->toDateString(),
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('synced');

    $expenseId = $response->json('results.0.server_id');
    $expense = Expense::find($expenseId);

    expect($expense->bill_image)->not->toBeNull();
    expect($expense->bill_image)->toStartWith('expense-bills/');
    Storage::disk('public')->assertExists($expense->bill_image);
});

it('sync rejects expense with invalid bill image', function () {
    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'expense',
            'action' => 'create',
            'client_id' => 'sync-exp-badimg',
            'payload' => [
                'category' => 'misc',
                'amount' => 300,
                'bill_image' => 'plain-string-not-base64',
                'expense_date' => now()->toDateString(),
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Invalid bill image format');
});

// ─── Task proof image via API ──────────────────────────────────────────────

it('stores task proof image via api update status', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);
    $base64 = 'data:image/png;base64,'.base64_encode('proof-content');

    $response = postJson("/api/v1/tasks/{$task->id}/status", [
        'status' => 'completed',
        'proof_image' => $base64,
        'proof_notes' => 'Completed with proof',
    ], $this->headers);

    $response->assertOk();
    $task->refresh();

    expect($task->proof_image)->not->toBeNull();
    expect($task->proof_image)->toStartWith('proofs/');
    expect($task->proof_notes)->toBe('Completed with proof');
    expect($task->proof_submitted_at)->not->toBeNull();
    Storage::disk('public')->assertExists($task->proof_image);
});

it('rejects task proof with invalid image string', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);

    $response = postJson("/api/v1/tasks/{$task->id}/status", [
        'status' => 'completed',
        'proof_image' => 'not-a-valid-image',
    ], $this->headers);

    $response->assertStatus(422);
});

it('rejects task proof with malformed base64', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);

    $response = postJson("/api/v1/tasks/{$task->id}/status", [
        'status' => 'completed',
        'proof_image' => 'data:image/jpeg;base64,!!!invalid@@@',
    ], $this->headers);

    $response->assertStatus(422);
});

it('sync stores task proof image as file', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);
    $base64 = 'data:image/jpeg;base64,'.base64_encode('sync-proof');

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'task',
            'action' => 'update',
            'client_id' => 'sync-proof-1',
            'payload' => [
                'task_id' => $task->id,
                'status' => 'completed',
                'proof_image' => $base64,
                'proof_notes' => 'Sync proof done',
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('synced');

    $task->refresh();
    expect($task->proof_image)->toStartWith('proofs/');
    expect($task->proof_notes)->toBe('Sync proof done');
    Storage::disk('public')->assertExists($task->proof_image);
});

// ─── Product Demos ─────────────────────────────────────────────────────────

it('stores product demo with proof image', function () {
    $base64 = 'data:image/png;base64,'.base64_encode('demo-proof');

    $response = postJson('/api/v1/product-demos', [
        'farmer_name' => 'Demo Farmer',
        'demo_date' => now()->toDateString(),
        'outcome' => 'successful',
        'proof_image' => $base64,
        'notes' => 'Good demo session',
    ], $this->headers);

    $response->assertStatus(201);
    $task = Task::find($response->json('id'));
    expect($task)->not->toBeNull();
    expect($task->category)->toBe('demo_activity');
    expect($task->status)->toBe('pending');
    expect($task->priority)->toBe('medium');
    expect($task->assigned_to)->toBe($this->admin->id);
    expect($task->proof_image)->toStartWith('proofs/');
    Storage::disk('public')->assertExists($task->proof_image);
});

it('rejects product demo with invalid proof image', function () {
    $response = postJson('/api/v1/product-demos', [
        'farmer_name' => 'Bad Demo',
        'demo_date' => now()->toDateString(),
        'proof_image' => 'invalid-image-data',
    ], $this->headers);

    $response->assertStatus(422);
});

it('stores product demo without proof image', function () {
    $response = postJson('/api/v1/product-demos', [
        'farmer_name' => 'Simple Demo',
        'demo_date' => now()->toDateString(),
        'notes' => 'No proof needed',
    ], $this->headers);

    $response->assertStatus(201);
    expect($response->json('success'))->toBeTrue();
    expect($response->json('id'))->toBeInt();
});

it('rejects product demo without farmer_name or demo_date', function () {
    postJson('/api/v1/product-demos', [
        'outcome' => 'partial',
    ], $this->headers)->assertStatus(422);
});

it('rejects product demo with invalid outcome', function () {
    postJson('/api/v1/product-demos', [
        'farmer_name' => 'Test',
        'demo_date' => now()->toDateString(),
        'outcome' => 'invalid_outcome',
    ], $this->headers)->assertStatus(422);
});

// ─── Product Batches ────────────────────────────────────────────────────────

it('returns batch details with mapped fields', function () {
    $product = Product::first();
    if (! $product) {
        $this->markTestSkipped('Requires at least one product in the database');
    }

    ProductBatch::factory()->create([
        'product_id' => $product->id,
        'gtin' => 'TEST-GTIN-001',
        'batch_no' => 'BATCH-001',
        'serial_no' => 'SER-001',
        'manufacturer_date' => '2026-01-01',
        'expiry_date' => '2027-01-01',
        'metadata' => ['mrp' => 500, 'quantity' => 100, 'status' => 'active'],
    ]);

    $response = getJson("/api/v1/products/{$product->id}/batches", $this->headers);
    $response->assertOk();

    $batch = $response->json('batches.0');
    expect($batch)->toHaveKey('id');
    expect($batch['batch_code'])->toBe('BATCH-001');
    expect($batch['manufacturer_date'])->toBe('2026-01-01');
    expect($batch['expiry_date'])->toBe('2027-01-01');
    expect($batch['mrp'])->toBe(500);
    expect($batch['quantity'])->toBe(100);
    expect($batch['status'])->toBe('active');
});

it('returns empty batches array for product with no batches', function () {
    $product = Product::first();
    if (! $product) {
        $this->markTestSkipped('Requires at least one product in the database');
    }

    $response = getJson("/api/v1/products/{$product->id}/batches", $this->headers);
    $response->assertOk();
    expect($response->json('batches'))->toBe([]);
});

// ─── Task proof image via API ──────────────────────────────────────────────

it('sync rejects task proof with invalid image', function () {
    $task = Task::factory()->create(['assigned_to' => $this->admin->id]);

    $response = postJson('/api/v1/sync', [
        'operations' => [[
            'entity_type' => 'task',
            'action' => 'update',
            'client_id' => 'sync-proof-bad',
            'payload' => [
                'task_id' => $task->id,
                'status' => 'completed',
                'proof_image' => 'not-valid',
            ],
        ]],
    ], $this->headers);

    $response->assertOk();
    expect($response->json('results.0.status'))->toBe('failed');
    expect($response->json('results.0.error'))->toBe('Invalid proof image format');
});
