<x-admin::layouts>
    <x-slot:title>Region-wise Sales</x-slot>
    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">Region-wise Sales</p>
        <a href="{{ route('admin.reports.employee.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">Back</a>
    </div>
    <div class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-900">
        <table class="w-full"><thead><tr class="border-b dark:border-gray-700"><th class="p-2 text-left text-sm">Customer</th><th class="p-2 text-left text-sm">Orders</th><th class="p-2 text-left text-sm">Total Sales</th></tr></thead><tbody>
        @foreach($regionSales as $row)<tr class="border-b dark:border-gray-700"><td class="p-2 text-sm">{{ $row->customer_email }}</td><td class="p-2 text-sm font-semibold">{{ $row->order_count }}</td><td class="p-2 text-sm">₹{{ number_format($row->total_sales, 2) }}</td></tr>@endforeach
        </tbody></table>
    </div>
</x-admin::layouts>
