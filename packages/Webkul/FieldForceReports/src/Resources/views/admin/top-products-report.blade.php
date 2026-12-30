<x-admin::layouts>
    <x-slot:title>Top Products Report</x-slot>
    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">Top Products Report</p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>
    <div class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-900">
        <table class="w-full"><thead><tr class="border-b dark:border-gray-700"><th class="p-2 text-left text-sm">#</th><th class="p-2 text-left text-sm">Product</th><th class="p-2 text-left text-sm">Qty Ordered</th><th class="p-2 text-left text-sm">Revenue</th></tr></thead><tbody>
        @foreach($topProducts as $i => $row)<tr class="border-b dark:border-gray-700"><td class="p-2 text-sm">{{ $i + 1 }}</td><td class="p-2 text-sm">{{ $row->name }}</td><td class="p-2 text-sm font-semibold">{{ $row->total_qty }}</td><td class="p-2 text-sm">₹{{ number_format($row->total_revenue, 2) }}</td></tr>@endforeach
        </tbody></table>
    </div>
</x-admin::layouts>
