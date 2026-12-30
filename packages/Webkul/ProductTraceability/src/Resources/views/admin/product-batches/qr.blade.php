<x-admin::layouts>
    <x-slot:title>
        QR Code - {{ $batch->gtin }}
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            QR Code - {{ $batch->gtin }}
        </p>

        <div class="flex gap-2">
            <a href="{{ route('admin.product-batches.qr', $batch->id) }}" class="primary-button">
                {{ trans('product_traceability::app.download-qr') }}
            </a>
            <a href="{{ route('admin.product-batches.index') }}" class="secondary-button">
                Back
            </a>
        </div>
    </div>

    <div class="mt-4 rounded bg-white p-6 shadow dark:bg-gray-900">
        <div class="grid gap-6 md:grid-cols-[auto,1fr]">
            <div>
                <img src="{{ $qrImage }}" alt="QR Code for {{ $batch->gtin }}" class="h-80 w-80 rounded border bg-white p-4">
            </div>

            <div class="space-y-4">
                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Product</p>
                    <p class="text-base text-gray-800 dark:text-white">{{ $batch->product->name ?? trans('product_traceability::app.no-product') }}</p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">GTIN</p>
                    <p class="text-base text-gray-800 dark:text-white">{{ $batch->gtin }}</p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Batch</p>
                    <p class="text-base text-gray-800 dark:text-white">{{ $batch->batch_no }}</p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Product Information URL</p>
                    <a href="{{ $url }}" target="_blank" class="break-all text-blue-600 hover:underline">{{ $url }}</a>
                </div>
            </div>
        </div>
    </div>
</x-admin::layouts>
