<?php

use Webkul\User\Models\Admin;

use function Pest\Laravel\get;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('attendance view_live permission exists in acl', function () {
    $acl = config('acl');
    $keys = collect($acl)->pluck('key')->toArray();

    expect(in_array('attendance.view_live', $keys))->toBeTrue();
});

it('attendance view_history permission exists in acl', function () {
    $acl = config('acl');
    $keys = collect($acl)->pluck('key')->toArray();

    expect(in_array('attendance.view_history', $keys))->toBeTrue();
});

it('attendance view_alerts permission exists in acl', function () {
    $acl = config('acl');
    $keys = collect($acl)->pluck('key')->toArray();

    expect(in_array('attendance.view_alerts', $keys))->toBeTrue();
});

it('attendance page loads without permission check because admin is super-admin', function () {
    get(route('admin.attendance.index'))
        ->assertOk();
});

it('attendance alerts page loads for super-admin', function () {
    get(route('admin.attendance.alerts'))
        ->assertOk();
});
