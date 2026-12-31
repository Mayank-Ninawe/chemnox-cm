<?php

namespace Webkul\Expense\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Core\Helpers\ActivityLogger;
use Webkul\Core\Helpers\AdminHierarchyScope;
use Webkul\Expense\Repositories\ExpenseRepository;
use Webkul\Notification\Services\NotificationHelper;

class ExpenseController extends Controller
{
    protected $expenseRepository;

    public function __construct(ExpenseRepository $expenseRepository)
    {
        $this->expenseRepository = $expenseRepository;
    }

    public function index()
    {
        $visibleIds = app(AdminHierarchyScope::class)->visibleUserIds();

        if (! empty($visibleIds)) {
            $this->expenseRepository->scopeQuery(function ($query) use ($visibleIds) {
                return $query->whereIn('user_id', $visibleIds);
            });
        }

        $expenses = $this->expenseRepository
            ->with(['user', 'approver'])
            ->orderBy('id', 'desc')
            ->get();

        return view('expense::admin.index', compact('expenses'));
    }

    public function create()
    {
        return view('expense::admin.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:travel,food,misc',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'bill_image' => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        $data['user_id'] = auth()->guard('admin')->user()->id;
        $data['status'] = 'pending';

        $expense = $this->expenseRepository->create($data);

        app(ActivityLogger::class)->log(
            'expense_created',
            auth()->guard('admin')->user(),
            $expense,
            "Expense #{$expense->id} created for {$data['amount']} in category {$data['category']}"
        );

        session()->flash('success', trans('expense::app.expense-created'));

        return redirect()->route('admin.expense.index');
    }

    public function edit($id)
    {
        $expense = $this->expenseRepository->findOrFail($id);

        return view('expense::admin.edit', compact('expense'));
    }

    public function update(Request $request, $id)
    {
        $expense = $this->expenseRepository->findOrFail($id);

        $data = $request->validate([
            'category' => 'required|in:travel,food,misc',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'bill_image' => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        $expense->update($data);

        app(ActivityLogger::class)->log(
            'expense_updated',
            auth()->guard('admin')->user(),
            $expense,
            "Expense #{$expense->id} updated"
        );

        session()->flash('success', trans('expense::app.expense-updated'));

        return redirect()->route('admin.expense.index');
    }

    public function destroy($id)
    {
        $expense = $this->expenseRepository->findOrFail($id);

        app(ActivityLogger::class)->log(
            'expense_deleted',
            auth()->guard('admin')->user(),
            $expense,
            "Expense #{$expense->id} deleted"
        );

        $expense->delete();

        session()->flash('success', trans('expense::app.expense-deleted'));

        return redirect()->route('admin.expense.index');
    }

    public function updateStatus(Request $request, $id)
    {
        $expense = $this->expenseRepository->findOrFail($id);

        $data = $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $updates = [
            'status' => $data['status'],
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ];

        if ($data['status'] === 'approved') {
            $updates['approved_by'] = auth()->guard('admin')->user()->id;
            $updates['approved_at'] = now();
        }

        if ($data['status'] === 'rejected') {
            $updates['approved_by'] = auth()->guard('admin')->user()->id;
        }

        $expense->update($updates);

        app(ActivityLogger::class)->log(
            'expense_status_updated',
            auth()->guard('admin')->user(),
            $expense,
            "Expense #{$expense->id} status changed to {$data['status']}"
        );

        session()->flash('success', 'Expense status updated successfully');

        return redirect()->route('admin.expense.index');
    }

    public function approve($id)
    {
        $expense = $this->expenseRepository->findOrFail($id);

        $expense->update([
            'status' => 'approved',
            'approved_by' => auth()->guard('admin')->user()->id,
            'approved_at' => now(),
        ]);

        app(ActivityLogger::class)->log(
            'expense_approved',
            auth()->guard('admin')->user(),
            $expense,
            "Expense #{$expense->id} approved"
        );

        app(NotificationHelper::class)->sendExpenseApproved(
            $expense->user_id,
            $expense->id,
            'approved'
        );

        session()->flash('success', trans('expense::app.expense-approved'));

        return redirect()->route('admin.expense.index');
    }

    public function reject(Request $request, $id)
    {
        $expense = $this->expenseRepository->findOrFail($id);

        $data = $request->validate([
            'rejection_reason' => 'nullable|string',
        ]);

        $data['status'] = 'rejected';
        $data['approved_by'] = auth()->guard('admin')->user()->id;

        $expense->update($data);

        $reason = $data['rejection_reason'] ?? null;

        app(ActivityLogger::class)->log(
            'expense_rejected',
            auth()->guard('admin')->user(),
            $expense,
            'Expense #'.$expense->id.' rejected'.($reason ? ': '.$reason : '')
        );

        app(NotificationHelper::class)->sendExpenseApproved(
            $expense->user_id,
            $expense->id,
            'rejected'
        );

        session()->flash('success', trans('expense::app.expense-rejected'));

        return redirect()->route('admin.expense.index');
    }
}
