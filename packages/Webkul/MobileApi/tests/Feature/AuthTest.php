<?php

use Webkul\User\Models\Admin;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

it('can login with valid credentials and receive token', function () {
    $admin = Admin::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123'),
        'status' => 1,
    ]);

    $response = postJson('/api/v1/auth/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user']);
});

it('fails login with invalid password', function () {
    Admin::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123'),
    ]);

    postJson('/api/v1/auth/login', [
        'email' => 'test@example.com',
        'password' => 'wrong',
    ])->assertStatus(401);
});

it('fails login with non-existent email', function () {
    postJson('/api/v1/auth/login', [
        'email' => 'nonexistent@example.com',
        'password' => 'password123',
    ])->assertStatus(401);
});

it('fails login for inactive admin', function () {
    Admin::factory()->create([
        'email' => 'inactive@example.com',
        'password' => bcrypt('password123'),
        'status' => 0,
    ]);

    postJson('/api/v1/auth/login', [
        'email' => 'inactive@example.com',
        'password' => 'password123',
    ])->assertStatus(403);
});

it('can get current user with token', function () {
    $admin = Admin::factory()->create(['status' => 1]);
    $token = $admin->createToken('test')->plainTextToken;

    getJson('/api/v1/auth/me', [
        'Authorization' => "Bearer $token",
    ])->assertOk()->assertJsonPath('id', $admin->id);
});

it('fails to get user without token', function () {
    getJson('/api/v1/auth/me')
        ->assertStatus(401);
});

it('can logout and revoke tokens', function () {
    $admin = Admin::factory()->create(['status' => 1]);
    $token = $admin->createToken('test')->plainTextToken;

    postJson('/api/v1/auth/logout', [], [
        'Authorization' => "Bearer $token",
    ])->assertOk();

    expect($admin->tokens()->count())->toBe(0);
});
