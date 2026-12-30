<x-admin::layouts>
    <x-slot:title>Product Planning Report</x-slot>
    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">Product Planning Report</p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>
    <div class="mt-4 grid grid-cols-1 gap-4">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-3 text-base font-semibold">Total Tasks: {{ $totalTasks }}</h3>
            <table class="w-full"><thead><tr class="border-b dark:border-gray-700"><th class="p-2 text-left text-sm">Category</th><th class="p-2 text-left text-sm">Count</th></tr></thead><tbody>
            @foreach($tasksByCategory as $row)<tr class="border-b dark:border-gray-700"><td class="p-2 text-sm">{{ $row->category }}</td><td class="p-2 text-sm font-semibold">{{ $row->count }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </div>
</x-admin::layouts>
