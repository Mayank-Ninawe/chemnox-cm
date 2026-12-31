<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $batch?->product?->name ?? trans('product_traceability::app.product-information') }} — Chemnox Crop Science</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">

    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="https://chemnox.in" class="text-xl font-bold text-green-700">Chemnox<span class="text-gray-600"> Crop Science</span></a>
            <nav class="flex gap-4 text-sm text-gray-600">
                <a href="https://chemnox.in" class="hover:text-green-700">Home</a>
                <a href="https://chemnox.in/about-us/" class="hover:text-green-700">About</a>
                <a href="https://chemnox.in/shop/" class="hover:text-green-700">Shop</a>
                <a href="https://chemnox.in/contact-us/" class="hover:text-green-700">Contact</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-4xl mx-auto px-4 py-8 w-full">

        @if($error)
            <div class="rounded-lg bg-white p-8 shadow text-center">
                <div class="text-6xl mb-4">🔍</div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">{{ trans('product_traceability::app.product-not-found') }}</h1>
                <p class="text-gray-500 mb-6">GTIN: {{ $gtin ?? '-' }} | Batch: {{ $batchNo ?? '-' }} | Serial: {{ $serialNo ?? '-' }}</p>
                <a href="https://chemnox.in" class="inline-block rounded bg-green-600 px-6 py-2 text-white hover:bg-green-700">
                    Visit Homepage
                </a>
            </div>
        @elseif($batch)
            <div class="rounded-lg bg-white p-8 shadow">
                <!-- Product Info -->
                <div class="flex flex-col md:flex-row gap-6 mb-8">
                    <div class="flex-shrink-0">
                        @if($batch->product && $batch->product->base_image_url)
                            <img src="{{ $batch->product->base_image_url }}" alt="{{ $batch->product->name }}" class="w-48 h-48 object-cover rounded-lg border">
                        @elseif($batch->product && $batch->product->images->isNotEmpty())
                            <img src="{{ $batch->product->images->first()->url }}" alt="{{ $batch->product->name }}" class="w-48 h-48 object-cover rounded-lg border">
                        @else
                            <div class="w-48 h-48 bg-gray-100 rounded-lg border flex items-center justify-center text-gray-400">
                                No Image
                            </div>
                        @endif
                    </div>

                    <div class="flex-1">
                        <h1 class="text-2xl font-bold text-gray-800 mb-2">
                            {{ $batch->product->name ?? $batch->gtin }}
                        </h1>

                        @if($batch->product && $batch->product->description)
                            <p class="text-gray-600 mb-4 text-sm">{{ Str::limit($batch->product->description, 200) }}</p>
                        @endif

                        @if($batch->product && $batch->product->price)
                            <p class="text-xl font-semibold text-green-700 mb-4">
                                ₹{{ number_format($batch->product->price, 2) }}
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Traceability Info -->
                <div class="border-t pt-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Product Traceability</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-lg bg-gray-50 p-4">
                            <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">GTIN</span>
                            <p class="text-lg font-semibold text-gray-800 mt-1">{{ $batch->gtin }}</p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-4">
                            <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Batch No.</span>
                            <p class="text-lg font-semibold text-gray-800 mt-1">{{ $batch->batch_no }}</p>
                        </div>

                        @if($batch->serial_no)
                        <div class="rounded-lg bg-gray-50 p-4">
                            <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Serial No.</span>
                            <p class="text-lg font-semibold text-gray-800 mt-1">{{ $batch->serial_no }}</p>
                        </div>
                        @endif

                        @if($batch->manufacturer_date)
                        <div class="rounded-lg bg-gray-50 p-4">
                            <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Manufacturing Date</span>
                            <p class="text-lg font-semibold text-gray-800 mt-1">{{ $batch->manufacturer_date->format('d M Y') }}</p>
                        </div>
                        @endif

                        @if($batch->expiry_date)
                        <div class="rounded-lg bg-gray-50 p-4">
                            <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Expiry Date</span>
                            <p class="text-lg font-semibold text-gray-800 mt-1">{{ $batch->expiry_date->format('d M Y') }}</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Customer Care -->
            <div class="mt-6 rounded-lg bg-white p-6 shadow text-center">
                <h3 class="font-semibold text-gray-800 mb-2">{{ trans('product_traceability::app.customer-care') }}</h3>
                <p class="text-xl font-bold text-green-700">{{ trans('product_traceability::app.contact-number') }}</p>
                <p class="text-sm text-gray-500 mt-2">{{ trans('product_traceability::app.marketed-by') }}</p>
            </div>
        @else
            <!-- No query params - show search form -->
            <div class="rounded-lg bg-white p-8 shadow text-center">
                <div class="text-6xl mb-4">📦</div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">{{ trans('product_traceability::app.product-information') }}</h1>
                <p class="text-gray-500 mb-6">Scan the QR code on your product label to view product information and traceability details.</p>

                <form method="GET" action="{{ route('shop.product-information') }}" class="max-w-md mx-auto">
                    <div class="flex gap-2">
                        <input type="text" name="gtin" placeholder="Enter GTIN" class="flex-1 rounded border px-3 py-2 text-sm" required>
                        <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white text-sm hover:bg-green-700">Search</button>
                    </div>
                    <div class="flex gap-2 mt-2">
                        <input type="text" name="batch" placeholder="Batch No. (optional)" class="flex-1 rounded border px-3 py-2 text-sm">
                        <input type="text" name="serial" placeholder="Serial No. (optional)" class="flex-1 rounded border px-3 py-2 text-sm">
                    </div>
                </form>

                <div class="mt-8 text-left max-w-md mx-auto">
                    <p class="text-sm text-gray-500 mb-2">How to use:</p>
                    <ol class="text-sm text-gray-500 list-decimal list-inside space-y-1">
                        <li>Locate the QR code on your product label</li>
                        <li>Scan it with your phone camera</li>
                        <li>View product verification &amp; traceability details</li>
                    </ol>
                </div>
            </div>
        @endif
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t mt-8">
        <div class="max-w-4xl mx-auto px-4 py-6 text-center text-sm text-gray-500">
            &copy; {{ date('Y') }} Chemnox Crop Science Pvt. Ltd. All Rights Reserved.
        </div>
    </footer>

</body>
</html>
