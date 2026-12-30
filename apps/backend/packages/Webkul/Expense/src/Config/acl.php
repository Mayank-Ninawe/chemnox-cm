<?php

return [
    [
        'key' => 'expense',
        'name' => 'Expense Management',
        'route' => 'admin.expense.index',
        'sort' => 6,
    ],
    [
        'key' => 'expense.expenses',
        'name' => 'Expenses',
        'route' => 'admin.expense.index',
        'sort' => 1,
    ],
    [
        'key' => 'expense.expenses.create',
        'name' => 'Create',
        'route' => 'admin.expense.create',
        'sort' => 2,
    ],
    [
        'key' => 'expense.expenses.store',
        'name' => 'Store',
        'route' => 'admin.expense.store',
        'sort' => 3,
    ],
    [
        'key' => 'expense.expenses.edit',
        'name' => 'Edit',
        'route' => 'admin.expense.edit',
        'sort' => 4,
    ],
    [
        'key' => 'expense.expenses.update',
        'name' => 'Update',
        'route' => 'admin.expense.update',
        'sort' => 5,
    ],
    [
        'key' => 'expense.expenses.status',
        'name' => 'Update Status',
        'route' => 'admin.expense.status',
        'sort' => 6,
    ],
    [
        'key' => 'expense.expenses.delete',
        'name' => 'Delete',
        'route' => 'admin.expense.delete',
        'sort' => 7,
    ],
    [
        'key' => 'expense.expenses.approve',
        'name' => 'Approve',
        'route' => 'admin.expense.approve',
        'sort' => 8,
    ],
    [
        'key' => 'expense.expenses.reject',
        'name' => 'Reject',
        'route' => 'admin.expense.reject',
        'sort' => 9,
    ],
];
