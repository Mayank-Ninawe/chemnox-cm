<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('admin::app.sales.booking.index.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <div class="flex flex-col">
            <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
                @lang('admin::app.sales.booking.index.title')
            </p>

            <p class="-mt-1 text-sm text-gray-500 dark:text-gray-400">
                Field force orders placed from shops.
            </p>
        </div>

        <div class="flex items-center gap-x-2.5">
            <x-admin::datagrid.export :src="route('admin.sales.bookings.index')" />
        </div>
    </div>

    <x-admin::datagrid :src="route('admin.sales.bookings.index')" />
</x-admin::layouts>
