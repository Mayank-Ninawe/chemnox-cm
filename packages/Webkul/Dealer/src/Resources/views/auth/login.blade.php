<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dealer Login - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen items-center justify-center">
        <div class="w-full max-w-md rounded-lg bg-white p-8 shadow-lg">
            <h1 class="mb-6 text-center text-2xl font-bold">Dealer Login</h1>

            @if($errors->any())
                <div class="mb-4 rounded bg-red-100 p-3 text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('dealer.login') }}">
                @csrf

                <div class="mb-4">
                    <label class="mb-1 block font-medium">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="w-full rounded border px-3 py-2" required>
                </div>

                <div class="mb-4">
                    <label class="mb-1 block font-medium">Password</label>
                    <input type="password" name="password"
                           class="w-full rounded border px-3 py-2" required>
                </div>

                <div class="mb-4 flex items-center">
                    <input type="checkbox" name="remember" id="remember" class="mr-2">
                    <label for="remember">Remember me</label>
                </div>

                <button type="submit" class="w-full rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                    Login
                </button>
            </form>
        </div>
    </div>
</body>
</html>
