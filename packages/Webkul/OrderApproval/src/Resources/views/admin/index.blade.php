<x-admin::layouts>
    <x-slot:title>
        {{ trans('orderapproval::app.pending-approval') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('orderapproval::app.pending-approval') }}
        </p>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            @if($orders->isEmpty())
                <p class="text-center text-gray-500 dark:text-gray-400">
                    {{ trans('orderapproval::app.no-pending-orders') }}
                </p>
            @else
                <table class="w-full">
                    <thead>
                        <tr class="border-b dark:border-gray-700">
                            <th class="p-3 text-left dark:text-white">{{ trans('orderapproval::app.order-id') }}</th>
                            <th class="p-3 text-left dark:text-white">{{ trans('orderapproval::app.customer') }}</th>
                            <th class="p-3 text-left dark:text-white">{{ trans('orderapproval::app.grand-total') }}</th>
                            <th class="p-3 text-left dark:text-white">{{ trans('orderapproval::app.status') }}</th>
                            <th class="p-3 text-left dark:text-white">{{ trans('orderapproval::app.date') }}</th>
                            <th class="p-3 text-left dark:text-white">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr class="border-b dark:border-gray-700">
                                <td class="p-3 dark:text-gray-300">#{{ $order->increment_id }}</td>
                                <td class="p-3 dark:text-gray-300">{{ $order->customer_first_name }} {{ $order->customer_last_name }}</td>
                                <td class="p-3 dark:text-gray-300">{{ core()->formatBasePrice($order->base_grand_total) }}</td>
                                <td class="p-3">
                                    <span class="rounded px-2 py-1 text-xs text-white
                                        @if($order->status == 'pending_approval') bg-orange-500
                                        @elseif($order->status == 'processing') bg-blue-500
                                        @else bg-yellow-500 @endif">
                                        {{ $order->status_label }}
                                    </span>
                                </td>
                                <td class="p-3 dark:text-gray-300">{{ $order->created_at->format('d M Y H:i') }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('admin.order-approval.view', $order->id) }}" class="inline-flex items-center rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                            View
                                        </a>
                                        <form method="POST" action="{{ route('admin.order-approval.approve', $order->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700"
                                                    onclick="return confirm('{{ trans('orderapproval::app.approve-order') }}?')">
                                                {{ trans('orderapproval::app.approve') }}
                                            </button>
                                        </form>
                                        <button type="button" class="inline-flex items-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700"
                                                onclick="showRejectModal({{ $order->id }})">
                                            {{ trans('orderapproval::app.reject') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div id="reject-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50">
        <div class="w-full max-w-md rounded-lg bg-white p-6 dark:bg-gray-800">
            <h3 class="mb-4 text-lg font-bold">{{ trans('orderapproval::app.reject-order') }}</h3>
            <form method="POST" id="reject-form">
                @csrf
                <div class="mb-4">
                    <label class="mb-1 block font-medium">{{ trans('orderapproval::app.rejection-reason') }}</label>
                    <textarea name="rejection_reason" class="w-full rounded border px-3 py-2" rows="3"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="hideRejectModal()" class="rounded bg-gray-300 px-4 py-2">
                        Cancel
                    </button>
                    <button type="submit" class="rounded bg-red-500 px-4 py-2 text-white">
                        {{ trans('orderapproval::app.reject') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin::layouts>

@pushOnce('scripts')
<script>
    function showRejectModal(id) {
        document.getElementById('reject-form').action = '{{ url("/admin/order-approval/reject") }}/' + id;
        document.getElementById('reject-modal').classList.remove('hidden');
        document.getElementById('reject-modal').classList.add('flex');
    }
    function hideRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
        document.getElementById('reject-modal').classList.remove('flex');
    }
</script>
@endPushOnce
