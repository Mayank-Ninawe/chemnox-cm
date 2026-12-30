<x-admin::layouts>
    <x-slot:title>
        Visit Details
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Visit Details #{{ $visit->id }}
        </p>
        <a href="{{ route('admin.shop-management.visit.index') }}" class="rounded bg-gray-300 px-4 py-2 dark:bg-gray-700 dark:text-white">
            Back
        </a>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-4">
        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold">Shop Information</h3>
            <div class="space-y-2">
                <p><strong>Name:</strong> {{ $visit->shop->name ?? 'N/A' }}</p>
                <p><strong>Mobile:</strong> {{ $visit->shop->mobile ?? '-' }}</p>
                <p><strong>Address:</strong> {{ $visit->shop->address ?? '-' }}</p>
            </div>
        </div>

        <div class="rounded bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold">Visit Information</h3>
            <div class="space-y-2">
                <p><strong>Employee:</strong> {{ $visit->user->name ?? 'N/A' }}</p>
                <p><strong>Check In:</strong> {{ $visit->check_in_time->format('d M Y H:i:s') }}</p>
                <p><strong>Check Out:</strong> {{ $visit->check_out_time?->format('d M Y H:i:s') ?? 'Not checked out' }}</p>
                <p><strong>Duration:</strong>
                    @if($visit->check_in_time && $visit->check_out_time)
                        {{ $visit->check_in_time->diffInMinutes($visit->check_out_time) }} minutes
                    @else
                        In progress
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if($visit->notes)
        <div class="mt-4 rounded bg-white p-4 shadow dark:bg-gray-900">
            <h3 class="mb-2 text-base font-semibold">Visit Notes</h3>
            <p class="text-gray-600 dark:text-gray-400">{{ $visit->notes }}</p>
        </div>
    @endif
</x-admin::layouts>
