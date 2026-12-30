<x-admin::layouts>
    <x-slot:title>
        {{ trans('product_traceability::app.edit-batch') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('product_traceability::app.edit-batch') }}
        </p>
    </div>

    <form method="POST" action="{{ route('admin.product-batches.update', $batch->id) }}">
        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">
            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.product') }}</label>
                <select name="product_id" class="w-full rounded border px-3 py-2">
                    <option value="">{{ trans('product_traceability::app.select-product') }}</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected($batch->product_id == $product->id)>
                            {{ $product->name }} ({{ $product->sku }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.gtin') }} *</label>
                <input type="text" name="gtin" value="{{ $batch->gtin }}" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.batch-no') }} *</label>
                <input type="text" name="batch_no" value="{{ $batch->batch_no }}" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.serial-no') }}</label>
                <input type="text" name="serial_no" value="{{ $batch->serial_no }}" class="w-full rounded border px-3 py-2">
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.manufacturer-date') }}</label>
                <input type="date" name="manufacturer_date" value="{{ $batch->manufacturer_date?->format('Y-m-d') }}" class="w-full rounded border px-3 py-2">
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.expiry-date') }}</label>
                <input type="date" name="expiry_date" value="{{ $batch->expiry_date?->format('Y-m-d') }}" class="w-full rounded border px-3 py-2">
            </div>

            <button type="submit" class="primary-button">
                {{ trans('product_traceability::app.save-batch') }}
            </button>
        </div>
    </form>
</x-admin::layouts>
