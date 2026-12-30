<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
            <h1 class="text-xl font-bold">My Bookings</h1>
            <div class="flex items-center gap-4">
                <a href="{{ route('dealer.dashboard') }}" class="text-blue-600 hover:underline">Dashboard</a>
                <form method="POST" action="{{ route('dealer.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-red-600 hover:underline">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="mx-auto mt-8 max-w-7xl px-4">
        <div class="overflow-hidden rounded-lg bg-white shadow">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">Order #</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Total</th>
                        <th class="px-4 py-3 text-left">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-t">
                            <td class="px-4 py-3">#{{ $order->increment_id }}</td>
                            <td class="px-4 py-3">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $order->status_label }}</td>
                            <td class="px-4 py-3">₹{{ number_format($order->base_grand_total, 2) }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('dealer.orders.show', $order->id) }}" class="text-blue-600 hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">No bookings found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
