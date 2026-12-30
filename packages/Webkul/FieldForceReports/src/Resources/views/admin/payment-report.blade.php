<x-admin::layouts>
    <x-slot:title>Payment Collection Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Payment Collection Report
        </p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>

    <div class="mt-4 grid grid-cols-4 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Total Collected</p>
            <p class="text-2xl font-bold">₹{{ number_format($totalCollected, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Today</p>
            <p class="text-2xl font-bold text-blue-600">₹{{ number_format($todayCollection, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">This Month</p>
            <p class="text-2xl font-bold">₹{{ number_format($monthCollection, 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Transactions</p>
            <p class="text-2xl font-bold">{{ $totalTransactions }}</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">By Payment Mode</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Mode</th>
                        <th class="p-2 text-left text-sm">Count</th>
                        <th class="p-2 text-left text-sm">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byMode as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->payment_mode }}</td>
                            <td class="p-2 text-sm font-semibold">{{ $row->count }}</td>
                            <td class="p-2 text-sm">₹{{ number_format($row->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">By Collector</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Collector</th>
                        <th class="p-2 text-left text-sm">Count</th>
                        <th class="p-2 text-left text-sm">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byCollector as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->collector?->name ?? 'N/A' }}</td>
                            <td class="p-2 text-sm font-semibold">{{ $row->count }}</td>
                            <td class="p-2 text-sm">₹{{ number_format($row->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-900">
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
                        <td class="p-2 text-sm font-semibold">{{ $row->count }}</td>
                        <td class="p-2 text-sm">₹{{ number_format($row->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin::layouts>
