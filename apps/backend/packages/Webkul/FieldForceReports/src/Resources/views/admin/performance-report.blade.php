<x-admin::layouts>
    <x-slot:title>Employee Performance Report</x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Employee Performance Report
        </p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>

    <div class="relative mt-4">
        <div class="overflow-x-auto rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-3 text-left text-sm">Employee</th>
                        <th class="p-3 text-left text-sm">Tasks Done</th>
                        <th class="p-3 text-left text-sm">Task Rate</th>
                        <th class="p-3 text-left text-sm">Visits</th>
                        <th class="p-3 text-left text-sm">Work Hours</th>
                        <th class="p-3 text-left text-sm">Break (min)</th>
                        <th class="p-3 text-left text-sm">Expense Total</th>
                        <th class="p-3 text-left text-sm">Expense Approved</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data as $row)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-3 font-semibold text-gray-800 dark:text-white">{{ $row['employee']->name }}</td>
                            <td class="p-3">{{ $row['tasks_completed'] }}/{{ $row['tasks_total'] }}</td>
                            <td class="p-3">
                                <span class="rounded px-2 py-1 text-xs text-white
                                    @if($row['task_completion_rate'] >= 80) bg-green-500
                                    @elseif($row['task_completion_rate'] >= 50) bg-yellow-500
                                    @else bg-red-500 @endif">
                                    {{ $row['task_completion_rate'] }}%
                                </span>
                            </td>
                            <td class="p-3">{{ $row['visits_done'] }}</td>
                            <td class="p-3">{{ $row['total_hours'] }}</td>
                            <td class="p-3">{{ $row['total_break_mins'] }}</td>
                            <td class="p-3">₹{{ number_format($row['expense_total'], 2) }}</td>
                            <td class="p-3 text-green-600">₹{{ number_format($row['expense_approved'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
