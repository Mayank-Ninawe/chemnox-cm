<x-admin::layouts>
    <x-slot:title>Task Completion Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Task Completion Report
        </p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>

    <div class="mt-4 grid grid-cols-5 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Total Tasks</p>
            <p class="text-2xl font-bold">{{ $totalTasks }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Completed</p>
            <p class="text-2xl font-bold text-green-600">{{ $completedTasks }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">In Progress</p>
            <p class="text-2xl font-bold text-blue-600">{{ $inProgressTasks }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Pending</p>
            <p class="text-2xl font-bold text-yellow-600">{{ $pendingTasks }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">With Proof</p>
            <p class="text-2xl font-bold text-purple-600">{{ $withProof }}</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">By Category</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Category</th>
                        <th class="p-2 text-left text-sm">Total</th>
                        <th class="p-2 text-left text-sm">Completed</th>
                        <th class="p-2 text-left text-sm">Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byCategory as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->category }}</td>
                            <td class="p-2 text-sm">{{ $row->count }}</td>
                            <td class="p-2 text-sm text-green-600">{{ $row->completed }}</td>
                            <td class="p-2 text-sm">{{ $row->count > 0 ? round(($row->completed/$row->count)*100,1) : 0 }}%</td>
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
                        <th class="p-2 text-left text-sm">Total</th>
                        <th class="p-2 text-left text-sm">Completed</th>
                        <th class="p-2 text-left text-sm">Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byEmployee as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->assignedTo?->name ?? 'N/A' }}</td>
                            <td class="p-2 text-sm">{{ $row->total }}</td>
                            <td class="p-2 text-sm text-green-600">{{ $row->completed }}</td>
                            <td class="p-2 text-sm">{{ $row->total > 0 ? round(($row->completed/$row->total)*100,1) : 0 }}%</td>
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
                    <th class="p-2 text-left text-sm">Total</th>
                    <th class="p-2 text-left text-sm">Completed</th>
                    <th class="p-2 text-left text-sm">Rate</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyTrend as $row)
                    <tr class="border-b dark:border-gray-700">
                        <td class="p-2 text-sm">{{ $row->month }}</td>
                        <td class="p-2 text-sm font-semibold">{{ $row->total }}</td>
                        <td class="p-2 text-sm text-green-600">{{ $row->completed }}</td>
                        <td class="p-2 text-sm">{{ $row->total > 0 ? round(($row->completed/$row->total)*100,1) : 0 }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin::layouts>
