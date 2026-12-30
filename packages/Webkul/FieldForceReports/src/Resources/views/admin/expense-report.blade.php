<x-admin::layouts>
    <x-slot:title>Expense Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Expense Report
        </p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>

    <div class="mt-4 grid grid-cols-5 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Total Expenses</p>
            <p class="text-2xl font-bold">₹{{ number_format($totalExpenses, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Approved</p>
            <p class="text-2xl font-bold text-green-600">₹{{ number_format($approvedAmount, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Pending</p>
            <p class="text-2xl font-bold text-yellow-600">₹{{ number_format($pendingAmount, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Rejected</p>
            <p class="text-2xl font-bold text-red-600">₹{{ number_format($rejectedAmount, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Pending Count</p>
            <p class="text-2xl font-bold">{{ $pendingCount }}</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-3 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">By Category</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Category</th>
                        <th class="p-2 text-left text-sm">Count</th>
                        <th class="p-2 text-left text-sm">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byCategory as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm capitalize">{{ $row->category }}</td>
                            <td class="p-2 text-sm">{{ $row->count }}</td>
                            <td class="p-2 text-sm font-semibold">₹{{ number_format($row->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">By Employee</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Employee</th>
                        <th class="p-2 text-left text-sm">Count</th>
                        <th class="p-2 text-left text-sm">Total</th>
                        <th class="p-2 text-left text-sm">Approved</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byEmployee as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->user?->name ?? 'N/A' }}</td>
                            <td class="p-2 text-sm">{{ $row->count }}</td>
                            <td class="p-2 text-sm">₹{{ number_format($row->total, 2) }}</td>
                            <td class="p-2 text-sm text-green-600">₹{{ number_format($row->approved, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">Monthly Trend</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Month</th>
                        <th class="p-2 text-left text-sm">Count</th>
                        <th class="p-2 text-left text-sm">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyTrend as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->month }}</td>
                            <td class="p-2 text-sm">{{ $row->count }}</td>
                            <td class="p-2 text-sm font-semibold">₹{{ number_format($row->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
