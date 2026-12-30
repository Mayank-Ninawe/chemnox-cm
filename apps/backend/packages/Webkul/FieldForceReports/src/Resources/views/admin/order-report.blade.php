<x-admin::layouts>
    <x-slot:title>Order Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Order Report
        </p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>

    <div class="mt-4 grid grid-cols-5 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Total Orders</p>
            <p class="text-2xl font-bold">{{ $totalOrders }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Pending</p>
            <p class="text-2xl font-bold text-yellow-600">{{ $pendingOrders }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Processing</p>
            <p class="text-2xl font-bold text-blue-600">{{ $processingOrders }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Completed</p>
            <p class="text-2xl font-bold text-green-600">{{ $completedOrders }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Total Revenue</p>
            <p class="text-2xl font-bold">₹{{ number_format($totalRevenue, 2) }}</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">Top Customers</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Customer</th>
                        <th class="p-2 text-left text-sm">Orders</th>
                        <th class="p-2 text-left text-sm">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byEmployee as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->customer_email }}</td>
                            <td class="p-2 text-sm font-semibold">{{ $row->total }}</td>
                            <td class="p-2 text-sm">₹{{ number_format($row->revenue, 2) }}</td>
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
                        <th class="p-2 text-left text-sm">Orders</th>
                        <th class="p-2 text-left text-sm">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyTrend as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->month }}</td>
                            <td class="p-2 text-sm font-semibold">{{ $row->total }}</td>
                            <td class="p-2 text-sm">₹{{ number_format($row->revenue, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
