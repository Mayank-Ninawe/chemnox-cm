<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\Expense\Repositories\ExpenseRepository;

class ExpenseController extends Controller
{
    use ImageHelper;

    protected $expenseRepository;

    public function __construct(ExpenseRepository $expenseRepository)
    {
        $this->expenseRepository = $expenseRepository;
    }

    public function index(): JsonResponse
    {
        $user = Auth::user();

        $expenses = $this->expenseRepository
            ->where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'category' => $e->category,
                'amount' => $e->amount,
                'description' => $e->description,
                'expense_date' => $e->expense_date,
                'status' => $e->status,
                'bill_image' => $e->bill_image,
                'rejection_reason' => $e->rejection_reason,
            ]);

        return response()->json(['expenses' => $expenses]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'category' => 'required|in:travel,food,fuel,stationery,misc',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'bill_image' => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        if (! empty($data['bill_image'])) {
            $stored = $this->storeImage($data['bill_image'], 'expense-bills');
            if (empty($stored)) {
                return response()->json(['message' => 'Invalid bill image format. Accepted: base64 data URL for png, jpeg, jpg, webp'], 422);
            }
            $data['bill_image'] = $stored;
        }

        $data['user_id'] = $user->id;
        $data['status'] = 'pending';

        $expense = $this->expenseRepository->create($data);

        return response()->json(['success' => true, 'expense_id' => $expense->id], 201);
    }
}
