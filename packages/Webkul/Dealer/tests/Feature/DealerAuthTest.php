<?php

use Webkul\Dealer\Models\Dealer;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('can show login form', function () {
    get(route('dealer.login'))
        ->assertOk();
});

it('can login with valid credentials', function () {
    $dealer = Dealer::factory()->create([
        'password' => bcrypt($password = 'secret123'),
        'status' => 'active',
    ]);

    post(route('dealer.login'), [
        'email' => $dealer->email,
        'password' => $password,
    ])->assertRedirect(route('dealer.dashboard'));
});

it('fails login with invalid password', function () {
    $dealer = Dealer::factory()->create([
        'password' => bcrypt('secret123'),
    ]);

    post(route('dealer.login'), [
        'email' => $dealer->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors();
});

it('fails login with non-existent email', function () {
    post(route('dealer.login'), [
        'email' => 'nonexistent@example.com',
        'password' => 'secret123',
    ])->assertSessionHasErrors();
});

it('redirects to dashboard when already logged in', function () {
    $dealer = Dealer::factory()->create(['status' => 'active']);
    $this->actingAs($dealer, 'dealer');

    get(route('dealer.dashboard'))
        ->assertOk();
});

it('redirects guests to login for protected pages', function () {
    get(route('dealer.dashboard'))
        ->assertRedirect(route('dealer.login'));

    get(route('dealer.orders.index'))
        ->assertRedirect(route('dealer.login'));
});

it('can logout', function () {
    $dealer = Dealer::factory()->create(['status' => 'active']);
    $this->actingAs($dealer, 'dealer');

    post(route('dealer.logout'))
        ->assertRedirect(route('dealer.login'));
});
