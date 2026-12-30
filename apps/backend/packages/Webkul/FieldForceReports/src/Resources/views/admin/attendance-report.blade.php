<x-admin::layouts>
    <x-slot:title>Attendance Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Attendance Report - {{ $date }}
        </p>
        <div class="flex gap-2">
            <a href="{{ route('admin.reports.employee.attendance', ['date' => \Carbon\Carbon::parse($date)->subDay()->toDateString()]) }}" class="rounded bg-gray-300 px-3 py-1 dark:bg-gray-700 dark:text-white">Prev Day</a>
            <a href="{{ route('admin.reports.employee.attendance', ['date' => \Carbon\Carbon::parse($date)->addDay()->toDateString()]) }}" class="rounded bg-gray-300 px-3 py-1 dark:bg-gray-700 dark:text-white">Next Day</a>
            <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-500 px-3 py-1 text-white">Back</a>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-5 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Present Today</p>
            <p class="text-2xl font-bold text-blue-600">{{ $totalToday }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Active Now</p>
            <p class="text-2xl font-bold text-green-600">{{ $activeToday }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Completed</p>
            <p class="text-2xl font-bold">{{ $completedToday }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Fake GPS Alerts</p>
            <p class="text-2xl font-bold text-red-600">{{ $fakeGpsToday }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <p class="text-sm text-gray-500">Avg Hours</p>
            <p class="text-2xl font-bold">{{ $avgHours ? round($avgHours, 1) : 0 }} hrs</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">Employee Attendance ({{ $date }})</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Employee</th>
                        <th class="p-2 text-left text-sm">Status</th>
                        <th class="p-2 text-left text-sm">Hours</th>
                        <th class="p-2 text-left text-sm">Break</th>
                        <th class="p-2 text-left text-sm">Fake GPS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byEmployee as $record)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $record->user?->name ?? 'N/A' }}</td>
                            <td class="p-2 text-sm">
                                <span class="rounded px-2 py-0.5 text-xs text-white
                                    @if($record->status == 'active') bg-green-500
                                    @elseif($record->status == 'completed') bg-blue-500
                                    @else bg-yellow-500 @endif">
                                    {{ ucfirst($record->status) }}
                                </span>
                            </td>
                            <td class="p-2 text-sm">{{ $record->total_working_hours ?? 0 }}</td>
                            <td class="p-2 text-sm">{{ $record->total_break_minutes ?? 0 }} min</td>
                            <td class="p-2 text-sm">{{ $record->fake_gps_detected ? '⚠️ Yes' : 'No' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-4 text-center text-sm text-gray-500">No records for this date</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">Monthly Trend</h3>
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-2 text-left text-sm">Month</th>
                        <th class="p-2 text-left text-sm">Total</th>
                        <th class="p-2 text-left text-sm">Fake GPS</th>
                        <th class="p-2 text-left text-sm">Avg Hours</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyTrend as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2 text-sm">{{ $row->month }}</td>
                            <td class="p-2 text-sm">{{ $row->total }}</td>
                            <td class="p-2 text-sm text-red-600">{{ $row->fake_gps }}</td>
                            <td class="p-2 text-sm">{{ round($row->avg_hours, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
