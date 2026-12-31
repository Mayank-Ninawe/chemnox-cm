<x-admin::layouts>
    <x-slot:title>
        {{ trans('paymentcollection::app.dealer-ledger') }} - {{ $shop->name }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('paymentcollection::app.dealer-ledger') }}: {{ $shop->name }}
        </p>
        <a href="{{ route('admin.payments.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">
            {{ trans('admin::app.components.actions.back') }}
        </a>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="text-base font-semibold">{{ trans('paymentcollection::app.total-paid') }}</h3>
            <p class="text-2xl font-bold text-green-600">₹{{ number_format($payments->sum('amount'), 2) }}</p>
        </div>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-3 text-left dark:text-white">#</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.order') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.amount') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.payment-mode') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.payment-date') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.reference-no') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-3 dark:text-gray-300">{{ $payment->id }}</td>
                            <td class="p-3 dark:text-gray-300">#{{ $payment->order->increment_id ?? 'N/A' }}</td>
                            <td class="p-3 dark:text-gray-300 font-semibold">₹{{ number_format($payment->amount, 2) }}</td>
                            <td class="p-3">{{ trans("paymentcollection::app.{$payment->payment_mode}") }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $payment->reference_no ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-3 text-center text-gray-500">{{ trans('admin::app.components.datagrid.no-records-found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
