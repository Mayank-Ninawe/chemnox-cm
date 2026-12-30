<?php

use Webkul\User\Models\Admin;

use function Pest\Laravel\get;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('can load the attendance dashboard', function () {
    get(route('admin.attendance.dashboard'))
        ->assertOk();
});

it('can load the attendance status endpoint', function () {
    get(route('admin.attendance.status'))
        ->assertOk();
});

it('can load live locations page', function () {
    get(route('admin.attendance.index'))
        ->assertOk();
});

it('can load employees list', function () {
    get(route('admin.attendance.employees'))
        ->assertOk();
});

it('can load fake GPS alerts', function () {
    get(route('admin.attendance.alerts'))
        ->assertOk();
});

it('redirects guests to login', function () {
    auth()->logout();

    get(route('admin.attendance.dashboard'))
        ->assertRedirect();
});
