<x-admin::layouts>
    <x-slot:title>
        {{ trans('product_traceability::app.create-batch') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('product_traceability::app.create-batch') }}
        </p>
    </div>

    <form method="POST" action="{{ route('admin.product-batches.store') }}">
        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">
            @if($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.product') }}</label>
                <select name="product_id" class="w-full rounded border px-3 py-2">
                    <option value="">{{ trans('product_traceability::app.select-product') }}</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.gtin') }} *</label>
                <input type="text" name="gtin" value="{{ old('gtin') }}" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.batch-no') }} *</label>
                <input type="text" name="batch_no" value="{{ old('batch_no') }}" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.serial-no') }}</label>
                <input type="text" name="serial_no" value="{{ old('serial_no') }}" class="w-full rounded border px-3 py-2">
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.manufacturer-date') }}</label>
                <input type="date" name="manufacturer_date" value="{{ old('manufacturer_date') }}" class="w-full rounded border px-3 py-2">
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.expiry-date') }}</label>
                <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="w-full rounded border px-3 py-2">
            </div>

            <button type="submit" class="primary-button">
                {{ trans('product_traceability::app.save-batch') }}
            </button>
        </div>
    </form>
</x-admin::layouts>
