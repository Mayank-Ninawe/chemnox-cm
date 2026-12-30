<x-admin::layouts>
    <x-slot:title>
        Shop / Dealer Management
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Shop / Dealer Management
        </p>

        <a href="{{ route('admin.shop-management.shop.create') }}" class="primary-button">
            Add Shop
        </a>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-3 text-left dark:text-white">ID</th>
                        <th class="p-3 text-left dark:text-white">Name</th>
                        <th class="p-3 text-left dark:text-white">Mobile</th>
                        <th class="p-3 text-left dark:text-white">Address</th>
                        <th class="p-3 text-left dark:text-white">Status</th>
                        <th class="p-3 text-left dark:text-white">Last Visit</th>
                        <th class="p-3 text-left dark:text-white">Added By</th>
                        <th class="p-3 text-left dark:text-white">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($shops as $shop)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-3 dark:text-gray-300">{{ $shop->id }}</td>
                            <td class="p-3 dark:text-gray-300 font-semibold">{{ $shop->name }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $shop->mobile ?? '-' }}</td>
                            <td class="p-3 dark:text-gray-300 max-w-xs truncate">{{ $shop->address ?? '-' }}</td>
                            <td class="p-3">
                                <span class="rounded px-2 py-1 text-xs text-white
                                    @if($shop->status == 'active') bg-green-500
                                    @else bg-red-500 @endif">
                                    {{ ucfirst($shop->status) }}
                                </span>
                            </td>
                            <td class="p-3 dark:text-gray-300">
                                {{ $shop->latestVisit?->check_in_time?->format('d M Y H:i') ?? 'No visits' }}
                            </td>
                            <td class="p-3 dark:text-gray-300">{{ $shop->creator?->name ?? '-' }}</td>
                            <td class="p-3">
                                <div class="flex gap-2">
                                    <a href="{{ route('admin.shop-management.shop.edit', $shop->id) }}" class="rounded bg-blue-500 px-3 py-1 text-white">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.shop-management.shop.delete', $shop->id) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded bg-red-500 px-3 py-1 text-white"
                                                onclick="return confirm('Delete this shop?')">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
