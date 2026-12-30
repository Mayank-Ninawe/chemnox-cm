<?php

namespace Webkul\Expense\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Webkul\Expense\Database\Factories\ExpenseFactory;
use Webkul\User\Models\Admin;

class Expense extends Model
{
    use HasFactory;

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }

    protected $table = 'expenses';

    protected $fillable = [
        'user_id',
        'approved_by',
        'category',
        'amount',
        'description',
        'bill_image',
        'expense_date',
        'status',
        'rejection_reason',
        'approved_at',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'float',
        'approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(Admin::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }
}
