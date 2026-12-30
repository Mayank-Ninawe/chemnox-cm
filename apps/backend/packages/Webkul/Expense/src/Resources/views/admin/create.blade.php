<x-admin::layouts>
    <x-slot:title>
        {{ trans('expense::app.create-expense') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('expense::app.create-expense') }}
        </p>
    </div>

    <form method="POST" action="{{ route('admin.expense.store') }}">
        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">
            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('expense::app.category') }}</label>
                <select name="category" class="w-full rounded border px-3 py-2">
                    <option value="travel">{{ trans('expense::app.travel') }}</option>
                    <option value="food">{{ trans('expense::app.food') }}</option>
                    <option value="misc">{{ trans('expense::app.misc') }}</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('expense::app.amount') }}</label>
                <input type="number" step="0.01" min="0" name="amount" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('expense::app.expense-date') }}</label>
                <input type="date" name="expense_date" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('expense::app.description') }}</label>
                <textarea name="description" class="w-full rounded border px-3 py-2" rows="3"></textarea>
            </div>

            <button type="submit" class="primary-button">
                {{ trans('expense::app.save-expense') }}
            </button>
        </div>
    </form>
</x-admin::layouts>
