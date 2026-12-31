<x-admin::layouts>
    <x-slot:title>Target vs Achievement</x-slot>
    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">Target vs Achievement</p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>
    <div class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-900">
        <table class="w-full"><thead><tr class="border-b dark:border-gray-700"><th class="p-2 text-left text-sm">Employee</th><th class="p-2 text-left text-sm">Tasks Assigned</th><th class="p-2 text-left text-sm">Tasks Completed</th><th class="p-2 text-left text-sm">Completion Rate</th><th class="p-2 text-left text-sm">Visits Done</th></tr></thead><tbody>
        @foreach($data as $row)<tr class="border-b dark:border-gray-700"><td class="p-2 text-sm">{{ $row['name'] }}</td><td class="p-2 text-sm">{{ $row['tasks_assigned'] }}</td><td class="p-2 text-sm text-green-600">{{ $row['tasks_completed'] }}</td><td class="p-2 text-sm">{{ $row['completion_rate'] }}%</td><td class="p-2 text-sm">{{ $row['visits_done'] }}</td></tr>@endforeach
        </tbody></table>
    </div>
</x-admin::layouts>
