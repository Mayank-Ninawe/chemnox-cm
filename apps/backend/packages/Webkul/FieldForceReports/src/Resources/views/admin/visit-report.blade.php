<x-admin::layouts>
    <x-slot:title>Visit Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Visit Report
        </p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>

    <div class="mt-4 grid grid-cols-5 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Total Visits</p>
            <p class="text-2xl font-bold">{{ $totalVisits }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Unique Shops</p>
            <p class="text-2xl font-bold">{{ $uniqueShops }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Today</p>
            <p class="text-2xl font-bold text-blue-600">{{ $visitsToday }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">This Month</p>
            <p class="text-2xl font-bold">{{ $visitsThisMonth }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Avg Duration</p>
            <p class="text-2xl font-bold">{{ $avgDuration ? round($avgDuration) : 0 }} min</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">By Employee</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Employee</th>
                        <th class="p-2 text-left text-sm">Visits</th>
                        <th class="p-2 text-left text-sm">Unique Shops</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byEmployee as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->user?->name ?? 'N/A' }}</td>
                            <td class="p-2 text-sm font-semibold">{{ $row->total_visits }}</td>
                            <td class="p-2 text-sm">{{ $row->unique_shops }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="overflow-auto rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">Top Visited Shops</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Shop</th>
                        <th class="p-2 text-left text-sm">Visits</th>
                        <th class="p-2 text-left text-sm">Visitors</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byShop as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->shop?->name ?? 'N/A' }}</td>
                            <td class="p-2 text-sm font-semibold">{{ $row->visit_count }}</td>
                            <td class="p-2 text-sm">{{ $row->visitors }}</td>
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
                    <th class="p-2 text-left text-sm">Visits</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyTrend as $row)
                    <tr class="border-b dark:border-gray-700">
                        <td class="p-2 text-sm">{{ $row->month }}</td>
                        <td class="p-2 text-sm font-semibold">{{ $row->total }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin::layouts>
