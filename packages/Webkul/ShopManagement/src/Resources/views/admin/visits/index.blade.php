<x-admin::layouts>
    <x-slot:title>
        Visit History
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Visit History
        </p>
    </div>

    <div class="relative mt-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <table class="w-full">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="p-3 text-left dark:text-white">ID</th>
                        <th class="p-3 text-left dark:text-white">Shop</th>
                        <th class="p-3 text-left dark:text-white">Employee</th>
                        <th class="p-3 text-left dark:text-white">Check In</th>
                        <th class="p-3 text-left dark:text-white">Check Out</th>
                        <th class="p-3 text-left dark:text-white">Duration</th>
                        <th class="p-3 text-left dark:text-white">Date</th>
                        <th class="p-3 text-left dark:text-white">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($visits as $visit)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-3 dark:text-gray-300">{{ $visit->id }}</td>
                            <td class="p-3 dark:text-gray-300 font-semibold">{{ $visit->shop->name ?? 'N/A' }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $visit->user->name ?? 'N/A' }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $visit->check_in_time->format('H:i') }}</td>
                            <td class="p-3 dark:text-gray-300">{{ $visit->check_out_time?->format('H:i') ?? '-' }}</td>
                            <td class="p-3 dark:text-gray-300">
                                @if($visit->check_in_time && $visit->check_out_time)
                                    {{ $visit->check_in_time->diffInMinutes($visit->check_out_time) }} mins
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-3 dark:text-gray-300">{{ $visit->visit_date->format('d M Y') }}</td>
                            <td class="p-3">
                                <a href="{{ route('admin.shop-management.visit.show', $visit->id) }}" class="rounded bg-blue-500 px-3 py-1 text-white">
                                    View
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
