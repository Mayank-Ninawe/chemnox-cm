<x-admin::layouts>
    <x-slot:title>
        {{ trans('product_traceability::app.batch-management') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('product_traceability::app.batch-management') }}
        </p>

        <div class="flex gap-2">
            <a href="{{ route('admin.product-batches.import') }}" class="secondary-button">
                {{ trans('product_traceability::app.import') }}
            </a>

            <a href="{{ route('admin.product-batches.create') }}" class="primary-button">
                {{ trans('product_traceability::app.create-batch') }}
            </a>
        </div>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            @if($batches->isEmpty())
                <p class="py-8 text-center text-gray-500 dark:text-gray-400">
                    {{ trans('product_traceability::app.create-batch') }}
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b dark:border-gray-700">
                                <th class="p-3 text-left dark:text-white">ID</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.product') }}</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.gtin') }}</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.batch-no') }}</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.serial-no') }}</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.manufacturer-date') }}</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.expiry-date') }}</th>
                                <th class="p-3 text-left dark:text-white">{{ trans('product_traceability::app.qr-code') }}</th>
                                <th class="p-3 text-left dark:text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($batches as $batch)
                                <tr class="border-b dark:border-gray-700">
                                    <td class="p-3 dark:text-gray-300">{{ $batch->id }}</td>
                                    <td class="p-3 dark:text-gray-300">{{ $batch->product->name ?? trans('product_traceability::app.no-product') }}</td>
                                    <td class="p-3 dark:text-gray-300">{{ $batch->gtin }}</td>
                                    <td class="p-3 dark:text-gray-300">{{ $batch->batch_no }}</td>
                                    <td class="p-3 dark:text-gray-300">{{ $batch->serial_no ?? '-' }}</td>
                                    <td class="p-3 dark:text-gray-300">{{ $batch->manufacturer_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="p-3 dark:text-gray-300">{{ $batch->expiry_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="p-3">
                                        <div class="flex gap-2">
                                            <a href="{{ route('admin.product-batches.qr.view', $batch->id) }}" class="rounded bg-blue-500 px-3 py-1 text-white text-xs">
                                                View QR
                                            </a>
                                            <a href="{{ route('admin.product-batches.qr', $batch->id) }}" class="rounded bg-gray-500 px-3 py-1 text-white text-xs">
                                                {{ trans('product_traceability::app.download-qr') }}
                                            </a>
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <div class="flex gap-2">
                                            <a href="{{ route('admin.product-batches.edit', $batch->id) }}" class="rounded bg-blue-500 px-3 py-1 text-white text-xs">
                                                {{ trans('admin::app.components.actions.edit') }}
                                            </a>
                                            <form method="POST" action="{{ route('admin.product-batches.delete', $batch->id) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded bg-red-700 px-3 py-1 text-white text-xs"
                                                        onclick="return confirm('Delete this batch?')">
                                                    {{ trans('admin::app.components.actions.delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $batches->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>
