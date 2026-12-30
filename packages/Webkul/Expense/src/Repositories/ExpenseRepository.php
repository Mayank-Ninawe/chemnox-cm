<?php

namespace Webkul\Expense\Repositories;

use Webkul\Core\Eloquent\Repository;

class ExpenseRepository extends Repository
{
    public function model(): string
    {
        return 'Webkul\\Expense\\Models\\Expense';
    }
}
