<x-admin::layouts>
    <x-slot:title>
        @lang('fieldforcereports::app.product-demo.index.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            @lang('fieldforcereports::app.product-demo.index.title')
        </p>

        <a href="{{ route('admin.product-demo.create') }}" class="primary-button">
            Create Product Demo
        </a>
    </div>

    <x-admin::datagrid :src="route('admin.product-demo.index')" />
</x-admin::layouts>
