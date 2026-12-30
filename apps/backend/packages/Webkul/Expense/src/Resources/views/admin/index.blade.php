<x-admin::layouts>
    <x-slot:title>
        {{ trans('expense::app.expense-management') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('expense::app.expense-management') }}
        </p>

        <a href="{{ route('admin.expense.create') }}" class="primary-button">
            {{ trans('expense::app.create-expense') }}
        </a>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-3 text-left dark:text-white">ID</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('expense::app.employee') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('expense::app.category') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('expense::app.amount') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('expense::app.expense-date') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('expense::app.status') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('expense::app.approved-by') }}</th>
                        <th class="p-3 text-left dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenses as $expense)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-3 dark:text-gray-300">{{ $expense->id }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $expense->user->name ?? 'N/A' }}</td>
                            <td class="p-3">
                                <span class="rounded bg-gray-200 px-2 py-1 text-xs dark:bg-gray-700 dark:text-white">
                                    {{ trans("expense::app.{$expense->category}") }}
                                </span>
                            </td>
                            <td class="p-3 dark:text-gray-300">₹{{ number_format($expense->amount, 2) }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $expense->expense_date->format('d M Y') }}</td>
                            <td class="p-3">
                                <span class="rounded px-2 py-1 text-xs text-white
                                    @if($expense->status == 'approved') bg-green-500
                                    @elseif($expense->status == 'rejected') bg-red-500
                                    @else bg-yellow-500 @endif">
                                    {{ trans("expense::app.{$expense->status}") }}
                                </span>
                            </td>
                            <td class="p-3 dark:text-gray-300">{{ $expense->approver->name ?? '-' }}</td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.expense.status', $expense->id) }}" class="inline-flex gap-2">
                                        @csrf
                                        <select name="status" class="rounded border px-2 py-1 text-sm dark:bg-gray-900 dark:text-white">
                                            <option value="pending" @selected($expense->status === 'pending')>{{ trans('expense::app.pending') }}</option>
                                            <option value="approved" @selected($expense->status === 'approved')>{{ trans('expense::app.approved') }}</option>
                                            <option value="rejected" @selected($expense->status === 'rejected')>{{ trans('expense::app.rejected') }}</option>
                                        </select>
                                        <button type="submit" class="rounded bg-gray-700 px-3 py-1 text-white">
                                            Update Status
                                        </button>
                                    </form>

                                    <a href="{{ route('admin.expense.edit', $expense->id) }}" class="rounded bg-blue-500 px-3 py-1 text-white">
                                        {{ trans('admin::app.components.actions.edit') }}
                                    </a>

                                    @if($expense->status == 'pending')
                                        <a href="{{ route('admin.expense.approve', $expense->id) }}" class="rounded bg-green-500 px-3 py-1 text-white"
                                           onclick="return confirm('Approve this expense?')">
                                            {{ trans('expense::app.approve') }}
                                        </a>
                                        <button type="button" class="rounded bg-red-500 px-3 py-1 text-white"
                                                onclick="showRejectModal({{ $expense->id }})">
                                            {{ trans('expense::app.reject') }}
                                        </button>
                                    @endif

                                    <form method="POST" action="{{ route('admin.expense.delete', $expense->id) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded bg-red-700 px-3 py-1 text-white"
                                                onclick="return confirm('Delete this expense?')">
                                            {{ trans('admin::app.components.actions.delete') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="reject-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50">
        <div class="w-full max-w-md rounded-lg bg-white p-6 dark:bg-gray-800">
            <h3 class="mb-4 text-lg font-bold">{{ trans('expense::app.reject') }} {{ trans('expense::app.expense') }}</h3>
            <form method="POST" id="reject-form">
                @csrf
                <div class="mb-4">
                    <label class="mb-1 block font-medium">{{ trans('expense::app.rejection-reason') }}</label>
                    <textarea name="rejection_reason" class="w-full rounded border px-3 py-2" rows="3"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="hideRejectModal()" class="rounded bg-gray-300 px-4 py-2">
                        {{ trans('admin::app.components.actions.cancel') }}
                    </button>
                    <button type="submit" class="rounded bg-red-500 px-4 py-2 text-white">
                        {{ trans('expense::app.reject') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin::layouts>

@pushOnce('scripts')
<script>
    function showRejectModal(id) {
        document.getElementById('reject-form').action = '{{ url("/admin/expense/reject") }}/' + id;
        document.getElementById('reject-modal').classList.remove('hidden');
        document.getElementById('reject-modal').classList.add('flex');
    }

    function hideRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
        document.getElementById('reject-modal').classList.remove('flex');
    }
</script>
@endPushOnce
