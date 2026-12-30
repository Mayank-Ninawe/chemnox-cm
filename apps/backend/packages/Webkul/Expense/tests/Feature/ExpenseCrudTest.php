<?php

use Webkul\Expense\Models\Expense;
use Webkul\User\Models\Admin;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('can list expenses', function () {
    Expense::factory()->count(3)->create(['user_id' => $this->admin->id]);

    get(route('admin.expense.index'))
        ->assertOk()
        ->assertSeeText(trans('expense::app.expense-management'));
});

it('can show create form', function () {
    get(route('admin.expense.create'))
        ->assertOk()
        ->assertSeeText(trans('expense::app.create-expense'));
});

it('can create an expense', function () {
    post(route('admin.expense.store'), [
        'category' => 'travel',
        'amount' => 1500.00,
        'expense_date' => now()->format('Y-m-d'),
        'description' => 'Test travel expense',
    ])->assertRedirect(route('admin.expense.index'));

    $this->assertDatabaseHas('expenses', [
        'category' => 'travel',
        'amount' => 1500.00,
        'status' => 'pending',
        'user_id' => $this->admin->id,
    ]);
});

it('validates required fields when creating', function () {
    post(route('admin.expense.store'), [])
        ->assertSessionHasErrors(['category', 'amount', 'expense_date']);
});

it('validates category enum', function () {
    post(route('admin.expense.store'), [
        'category' => 'invalid',
        'amount' => 100,
        'expense_date' => now()->format('Y-m-d'),
    ])->assertSessionHasErrors(['category']);
});

it('validates amount is numeric and non-negative', function () {
    post(route('admin.expense.store'), [
        'category' => 'travel',
        'amount' => -10,
        'expense_date' => now()->format('Y-m-d'),
    ])->assertSessionHasErrors(['amount']);
});

it('can show edit form', function () {
    $expense = Expense::factory()->create(['user_id' => $this->admin->id]);

    get(route('admin.expense.edit', $expense->id))
        ->assertOk()
        ->assertSeeText(trans('expense::app.edit-expense'));
});

it('can update an expense', function () {
    $expense = Expense::factory()->create([
        'user_id' => $this->admin->id,
        'category' => 'travel',
        'amount' => 1000,
    ]);

    post(route('admin.expense.update', $expense->id), [
        'category' => 'food',
        'amount' => 2000,
        'expense_date' => now()->format('Y-m-d'),
        'description' => 'Updated',
    ])->assertRedirect(route('admin.expense.index'));

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id,
        'category' => 'food',
        'amount' => 2000,
    ]);
});

it('can delete an expense', function () {
    $expense = Expense::factory()->create(['user_id' => $this->admin->id]);

    delete(route('admin.expense.delete', $expense->id))
        ->assertRedirect(route('admin.expense.index'));

    $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
});

it('redirects guests to login', function () {
    auth()->logout();

    get(route('admin.expense.index'))
        ->assertRedirect();
});
