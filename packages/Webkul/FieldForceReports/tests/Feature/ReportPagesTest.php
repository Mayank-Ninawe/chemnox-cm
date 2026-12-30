<?php

use Webkul\User\Models\Admin;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('can load the main report page', function () {
    get(route('admin.reports.employee.index'))
        ->assertOk();
});

it('can load demo report', function () {
    get(route('admin.reports.employee.demo'))
        ->assertOk();
});

it('can load standalone product demo page', function () {
    get(route('admin.product-demo.index'))
        ->assertOk()
        ->assertSee('Create Product Demo');
});

it('can create a product demo from the dedicated admin section', function () {
    get(route('admin.product-demo.create'))
        ->assertOk()
        ->assertSee('Create Product Demo')
        ->assertDontSee('Create Task');

    post(route('admin.product-demo.store'), [
        'title' => 'Demo for Nano Zinc',
        'description' => 'Demo at dealer counter',
        'assigned_to' => $this->admin->id,
        'priority' => 'medium',
        'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
    ])->assertRedirect(route('admin.product-demo.index'));

    $this->assertDatabaseHas('tasks', [
        'title' => 'Demo for Nano Zinc',
        'assigned_to' => $this->admin->id,
        'assigned_by' => $this->admin->id,
        'category' => 'demo_activity',
        'status' => 'pending',
    ]);
});

it('can load visit report', function () {
    get(route('admin.reports.employee.visits'))
        ->assertOk();
});

it('can load performance report', function () {
    get(route('admin.reports.employee.performance'))
        ->assertOk();
});

it('can load attendance report', function () {
    get(route('admin.reports.employee.attendance'))
        ->assertOk();
});

it('can load expense report', function () {
    get(route('admin.reports.employee.expense'))
        ->assertOk();
});

it('can load dashboard widgets', function () {
    get(route('admin.reports.employee.widgets'))
        ->assertOk();
});

it('can load order report', function () {
    get(route('admin.reports.employee.orders'))
        ->assertOk();
});

it('can load payment report', function () {
    get(route('admin.reports.employee.payments'))
        ->assertOk();
});

it('can load task report', function () {
    get(route('admin.reports.employee.tasks'))
        ->assertOk();
});

it('can load product planning report', function () {
    get(route('admin.reports.employee.product-planning'))
        ->assertOk();
});

it('can load farmer visit list', function () {
    get(route('admin.reports.employee.farmer-visits'))
        ->assertOk();
});

it('can load target vs achievement report', function () {
    get(route('admin.reports.employee.target-vs-achievement'))
        ->assertOk();
});

it('can load top products report', function () {
    get(route('admin.reports.employee.top-products'))
        ->assertOk();
});

it('can load region wise sales report', function () {
    get(route('admin.reports.employee.region-sales'))
        ->assertOk();
});

it('redirects guests to login', function () {
    auth()->logout();

    get(route('admin.reports.employee.index'))
        ->assertRedirect();
});
