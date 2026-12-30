<x-admin::layouts>
    <x-slot:title>
        {{ trans('paymentcollection::app.record-payment') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('paymentcollection::app.record-payment') }}
        </p>
    </div>

    <form method="POST" action="{{ route('admin.payments.store') }}">
        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">
            @if($orders->isEmpty())
                <p class="text-gray-500">{{ trans('paymentcollection::app.no-eligible-orders') }}</p>
            @else
            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.order') }}</label>
                <select name="order_id" class="w-full rounded border px-3 py-2" required>
                    <option value="">Select Order</option>
                    @foreach($orders as $order)
                        <option value="{{ $order->id }}" data-shop-id="{{ $order->shop_id }}" @selected(old('order_id') == $order->id)>
                            #{{ $order->increment_id }} - {{ $order->customer_first_name }} ({{ core()->formatBasePrice($order->base_grand_total) }})
                        </option>
                    @endforeach
                </select>
                @error('order_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.shop') }}</label>
                <select name="shop_id" class="w-full rounded border px-3 py-2" required>
                    <option value="">Select Shop</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}" @selected(old('shop_id') == $shop->id)>{{ $shop->name }}</option>
                    @endforeach
                </select>
                @error('shop_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.amount') }}</label>
                <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount') }}" class="w-full rounded border px-3 py-2" required>
                @error('amount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.payment-mode') }}</label>
                <select name="payment_mode" class="w-full rounded border px-3 py-2">
                    <option value="cash" @selected(old('payment_mode') === 'cash')>{{ trans('paymentcollection::app.cash') }}</option>
                    <option value="upi" @selected(old('payment_mode') === 'upi')>{{ trans('paymentcollection::app.upi') }}</option>
                    <option value="bank_transfer" @selected(old('payment_mode') === 'bank_transfer')>{{ trans('paymentcollection::app.bank-transfer') }}</option>
                </select>
                @error('payment_mode')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.reference-no') }}</label>
                <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="w-full rounded border px-3 py-2">
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.payment-date') }}</label>
                <input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="w-full rounded border px-3 py-2" required>
                @error('payment_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('paymentcollection::app.notes') }}</label>
                <textarea name="notes" class="w-full rounded border px-3 py-2" rows="3">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="primary-button">
                {{ trans('paymentcollection::app.save-payment') }}
            </button>
            @endif
        </div>
    </form>
</x-admin::layouts>
