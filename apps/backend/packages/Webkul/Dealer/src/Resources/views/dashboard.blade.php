<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dealer Dashboard - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
            <h1 class="text-xl font-bold">Dealer Portal</h1>
            <div class="flex items-center gap-4">
                <span>{{ $dealer->name }}</span>
                <a href="{{ route('dealer.orders.index') }}" class="text-blue-600 hover:underline">My Bookings</a>
                <form method="POST" action="{{ route('dealer.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-red-600 hover:underline">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="mx-auto mt-8 max-w-7xl px-4">
        <h2 class="mb-4 text-2xl font-bold">Welcome, {{ $dealer->name }}</h2>

        <div class="grid grid-cols-3 gap-4">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="text-lg font-semibold">Shop</h3>
                <p class="mt-2 text-gray-600">{{ $dealer->shop_name ?? 'N/A' }}</p>
            </div>
        </div>
    </div>
</body>
</html>
