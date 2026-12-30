<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.sales.field-force-bookings.index.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            @lang('admin::app.sales.field-force-bookings.index.title')
        </p>

        <div class="flex items-center gap-x-2.5">
            <x-admin::datagrid.export :src="route('admin.sales.field-force-bookings.index')" />
        </div>
    </div>

    <x-admin::datagrid :src="route('admin.sales.field-force-bookings.index')" />
</x-admin::layouts>
