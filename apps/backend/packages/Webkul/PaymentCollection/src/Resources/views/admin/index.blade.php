<x-admin::layouts>
    <x-slot:title>
        {{ trans('paymentcollection::app.payments') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('paymentcollection::app.payments') }}
        </p>

        <a href="{{ route('admin.payments.create') }}" class="primary-button">
            {{ trans('paymentcollection::app.record-payment') }}
        </a>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-3 text-left dark:text-white">ID</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.order') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.shop') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.amount') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.payment-mode') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.payment-date') }}</th>
                        <th class="p-3 text-left dark:text-white">{{ trans('paymentcollection::app.collected-by') }}</th>
                        <th class="p-3 text-left dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-3 dark:text-gray-300">{{ $payment->id }}</td>
                            <td class="p-3 dark:text-gray-300">#{{ $payment->order->increment_id ?? 'N/A' }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $payment->shop->name ?? 'N/A' }}</td>
                            <td class="p-3 dark:text-gray-300 font-semibold">₹{{ number_format($payment->amount, 2) }}</td>
                            <td class="p-3">
                                <span class="rounded bg-gray-200 px-2 py-1 text-xs dark:bg-gray-700 dark:text-white">
                                    {{ trans("paymentcollection::app.{$payment->payment_mode}") }}
                                </span>
                            </td>
                            <td class="p-3 dark:text-gray-300">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $payment->collector->name ?? 'N/A' }}</td>
                            <td class="p-3">
                                @if($payment->shop_id)
                                    <a href="{{ route('admin.payments.ledger', $payment->shop_id) }}" class="rounded bg-blue-500 px-3 py-1 text-white">
                                        {{ trans('paymentcollection::app.dealer-ledger') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
