<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #{{ $order->increment_id }} - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
            <h1 class="text-xl font-bold">Order #{{ $order->increment_id }}</h1>
            <div class="flex items-center gap-4">
                <a href="{{ route('dealer.orders.index') }}" class="text-blue-600 hover:underline">Back to Orders</a>
                <form method="POST" action="{{ route('dealer.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-red-600 hover:underline">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="mx-auto mt-8 max-w-4xl px-4">
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-4 grid grid-cols-2 gap-4">
                <div>
                    <p><strong>Status:</strong> {{ $order->status_label }}</p>
                    <p><strong>Date:</strong> {{ $order->created_at->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p><strong>Total:</strong> ₹{{ number_format($order->base_grand_total, 2) }}</p>
                    <p><strong>Items:</strong> {{ $order->total_qty_ordered }}</p>
                </div>
            </div>

            <h3 class="mb-2 text-lg font-semibold">Order Items</h3>
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left">Product</th>
                        <th class="px-3 py-2 text-left">Qty</th>
                        <th class="px-3 py-2 text-left">Price</th>
                        <th class="px-3 py-2 text-left">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr class="border-t">
                            <td class="px-3 py-2">{{ $item->name }}</td>
                            <td class="px-3 py-2">{{ $item->qty_ordered }}</td>
                            <td class="px-3 py-2">₹{{ number_format($item->base_price, 2) }}</td>
                            <td class="px-3 py-2">₹{{ number_format($item->base_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
