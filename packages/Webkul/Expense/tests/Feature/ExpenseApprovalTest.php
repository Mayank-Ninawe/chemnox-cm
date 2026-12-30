<?php

use Webkul\Expense\Models\Expense;
use Webkul\User\Models\Admin;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->actingAs($this->admin, 'admin');
});

it('can approve a pending expense', function () {
    $expense = Expense::factory()->create([
        'user_id' => $this->admin->id,
        'status' => 'pending',
    ]);

    get(route('admin.expense.approve', $expense->id));

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id,
        'status' => 'approved',
        'approved_by' => $this->admin->id,
    ]);
});

it('can reject an expense with reason', function () {
    $expense = Expense::factory()->create([
        'user_id' => $this->admin->id,
        'status' => 'pending',
    ]);

    post(route('admin.expense.reject', $expense->id), [
        'rejection_reason' => 'Invalid receipt',
    ]);

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id,
        'status' => 'rejected',
        'approved_by' => $this->admin->id,
        'rejection_reason' => 'Invalid receipt',
    ]);
});

it('can update expense status from the admin list action', function () {
    $expense = Expense::factory()->create([
        'user_id' => $this->admin->id,
        'status' => 'pending',
    ]);

    post(route('admin.expense.status', $expense->id), [
        'status' => 'approved',
    ])->assertRedirect(route('admin.expense.index'));

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id,
        'status' => 'approved',
        'approved_by' => $this->admin->id,
    ]);
});

it('rejects with when no reason given', function () {
    $expense = Expense::factory()->create([
        'user_id' => $this->admin->id,
        'status' => 'pending',
    ]);

    post(route('admin.expense.reject', $expense->id), []);

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id,
        'status' => 'rejected',
    ]);
});

it('cannot approve an already approved expense', function () {
    $expense = Expense::factory()->create([
        'user_id' => $this->admin->id,
        'status' => 'approved',
    ]);

    get(route('admin.expense.approve', $expense->id));

    $expense->refresh();
    expect($expense->status)->toBe('approved');
});
