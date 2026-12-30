<x-admin::layouts>
    <x-slot:title>
        {{ trans('product_traceability::app.import-batches') }}
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            {{ trans('product_traceability::app.import-batches') }}
        </p>
    </div>

    <div class="mt-3 rounded bg-white p-6 dark:bg-gray-900">
        <p class="mb-4 text-gray-600 dark:text-gray-400">
            Upload a CSV file with columns: <code>product_sku, gtin, batch_no, serial_no, manufacturer_date, expiry_date</code>
        </p>

        <form method="POST" action="{{ route('admin.product-batches.import.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="mb-4">
                <label class="mb-1 block font-medium">{{ trans('product_traceability::app.csv-file') }}</label>
                <input type="file" name="csv_file" accept=".csv,.txt" class="w-full rounded border px-3 py-2" required>
            </div>

            <button type="submit" class="primary-button">
                {{ trans('product_traceability::app.import') }}
            </button>
        </form>

        <div class="mt-6 border-t pt-4 dark:border-gray-700">
            <p class="mb-2 text-sm text-gray-600 dark:text-gray-400">
                {{ trans('product_traceability::app.download-sample') }}:
            </p>
            <pre class="rounded bg-gray-100 p-3 text-xs dark:bg-gray-800">product_sku,gtin,batch_no,serial_no,manufacturer_date,expiry_date
CNX-001,CNX-001,BATCH-001,SER-001,2026-01-01,2028-01-01
CNX-002,CNX-002,BATCH-002,SER-002,2026-02-01,2028-02-01</pre>
        </div>
    </div>
</x-admin::layouts>
