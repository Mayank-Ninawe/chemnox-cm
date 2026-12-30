<x-admin::layouts>
    <x-slot:title>
        {{ trans('orderapproval::app.order-details') }} #{{ $order->increment_id }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('orderapproval::app.order-details') }} #{{ $order->increment_id }}
        </p>
        <a href="{{ route('admin.order-approval.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">
            {{ trans('admin::app.components.actions.back') }}
        </a>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold">{{ trans('orderapproval::app.customer-details') }}</h3>
            <p><strong>{{ trans('orderapproval::app.ordered-by') }}:</strong> {{ $order->customer_first_name }} {{ $order->customer_last_name }}</p>
            <p><strong>Email:</strong> {{ $order->customer_email }}</p>
            <p><strong>{{ trans('orderapproval::app.status') }}:</strong> {{ $order->status_label }}</p>
            <p><strong>{{ trans('orderapproval::app.date') }}:</strong> {{ $order->created_at->format('d M Y H:i') }}</p>
        </div>
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold">Order Summary</h3>
            <p><strong>{{ trans('orderapproval::app.grand-total') }}:</strong> {{ core()->formatBasePrice($order->base_grand_total) }}</p>
            <p><strong>{{ trans('orderapproval::app.items') }}:</strong> {{ $order->total_qty_ordered }}</p>
        </div>
    </div>

    @if(in_array($order->status, ['pending', 'pending_payment', 'pending_approval']))
        <div class="mt-4 flex gap-2">
            <form method="POST" action="{{ route('admin.order-approval.approve', $order->id) }}" class="inline">
                @csrf
                <button type="submit" class="rounded bg-green-500 px-4 py-2 text-white"
                        onclick="return confirm('{{ trans('orderapproval::app.approve-order') }}?')">
                    {{ trans('orderapproval::app.approve') }}
                </button>
            </form>
            <button type="button" class="rounded bg-red-500 px-4 py-2 text-white"
                    onclick="showRejectModal({{ $order->id }})">
                {{ trans('orderapproval::app.reject') }}
            </button>
        </div>
    @endif
</x-admin::layouts>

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
                    {{ trans('admin::app.components.actions.cancel') }}
                </button>
                <button type="submit" class="rounded bg-red-500 px-4 py-2 text-white">
                    {{ trans('orderapproval::app.reject') }}
                </button>
            </div>
        </form>
    </div>
</div>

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
