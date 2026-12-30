<x-admin::layouts>
    <x-slot:title>Farmer Visit List</x-slot>
    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">Farmer Visit List</p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>
    <div class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-900">
        <table class="w-full"><thead><tr class="border-b dark:border-gray-700"><th class="p-2 text-left text-sm">Employee</th><th class="p-2 text-left text-sm">Shop</th><th class="p-2 text-left text-sm">Date</th><th class="p-2 text-left text-sm">Notes</th></tr></thead><tbody>
        @forelse($visits as $visit)<tr class="border-b dark:border-gray-700"><td class="p-2 text-sm">{{ $visit->user?->name ?? 'N/A' }}</td><td class="p-2 text-sm">{{ $visit->shop?->name ?? 'N/A' }}</td><td class="p-2 text-sm">{{ $visit->visit_date }}</td><td class="p-2 text-sm">{{ $visit->notes ?? '-' }}</td></tr>@empty<tr><td class="p-2 text-sm" colspan="4">No visits recorded</td></tr>@endforelse
        </tbody></table>
    </div>
</x-admin::layouts>
