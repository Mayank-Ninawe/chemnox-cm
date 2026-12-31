@php
    $channel = core()->getCurrentChannel();
    $locale = app()->getLocale();

    // Load real Chemnox categories (direct children of Root id=1)
    $chemnoxCategories = \Webkul\Category\Models\Category::where('parent_id', 1)
        ->where('status', 1)
        ->orderBy('position')
        ->with(['translations' => fn ($q) => $q->where('locale', $locale)])
        ->get();

    // Load real Chemnox products (sku LIKE 'CNX-%' and visible_for_sales=true)
    $chemnoxProducts = \Webkul\Product\Models\Product::where('sku', 'like', 'CNX-%')
        ->where('visible_for_sales', true)
        ->with(['images', 'categories.translations', 'product_flats' => fn ($q) => $q->where('locale', $locale)])
        ->orderBy('sku')
        ->get();
@endphp

<!-- SEO Meta Content -->
@push ('meta')
    <meta
        name="title"
        content="Chemnox Crop Science Pvt Ltd"
    />

    <meta
        name="description"
        content="Innovation in Crop Protection for Sustainable Agriculture — Fungicides, Herbicides, Insecticides & Plant Growth Regulators from Chemnox Crop Science."
    />
@endPush

@push ('styles')
    <style>
        .cnx-container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
            box-sizing: border-box;
        }

        .cnx-hero {
            width: 100%;
            padding: 64px 0;
            color: #ffffff;
            background: linear-gradient(135deg, #2E2157 0%, #1E153B 70%, #2E2157 100%);
        }

        .cnx-hero-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 48px;
        }

        .cnx-hero-copy {
            flex: 1 1 auto;
            max-width: 680px;
        }

        .cnx-eyebrow {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            background-color: #F58F20;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .cnx-hero-title {
            margin: 18px 0 0;
            font-size: 42px;
            line-height: 1.15;
            font-weight: 800;
            color: #ffffff;
        }

        .cnx-hero-text {
            margin: 16px 0 0;
            font-size: 16px;
            line-height: 1.65;
            color: #e5e7eb;
        }

        .cnx-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 28px;
        }

        .cnx-btn-orange,
        .cnx-btn-outline,
        .cnx-btn-indigo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 22px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            white-space: nowrap;
        }

        .cnx-btn-orange {
            background-color: #F58F20;
            color: #ffffff;
        }

        .cnx-btn-indigo {
            background-color: #2E2157;
            color: #ffffff;
        }

        .cnx-btn-outline {
            border: 1px solid rgba(255, 255, 255, 0.45);
            color: #ffffff;
            background: rgba(255, 255, 255, 0.05);
        }

        .cnx-btn-orange:hover,
        .cnx-btn-indigo:hover,
        .cnx-btn-outline:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }

        .cnx-hero-logo-card {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 36px;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
        }

        .cnx-hero-logo-card img {
            display: block;
            width: auto;
            height: 96px;
            max-width: 260px;
            object-fit: contain;
        }

        .cnx-section {
            padding: 56px 0;
        }

        .cnx-section-muted {
            background-color: #f6f5fa;
            padding: 56px 0;
        }

        .cnx-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .cnx-section-title {
            margin: 0;
            font-size: 28px;
            line-height: 1.25;
            font-weight: 800;
            color: #2E2157;
        }

        .cnx-section-sub {
            margin: 6px 0 0;
            font-size: 14px;
            color: #64748b;
        }

        .cnx-link-accent {
            font-size: 14px;
            font-weight: 700;
            color: #F58F20;
            text-decoration: none;
            white-space: nowrap;
        }

        .cnx-link-accent:hover {
            text-decoration: underline;
        }

        .cnx-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }

        .cnx-cat-card {
            display: flex;
            flex-direction: column;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            border-top: 4px solid #F58F20;
            background: #ffffff;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .cnx-cat-card:hover,
        .cnx-prod-card:hover {
            box-shadow: 0 10px 25px rgba(46, 33, 87, 0.1);
            transform: translateY(-2px);
        }

        .cnx-cat-count {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #F58F20;
        }

        .cnx-cat-title {
            margin: 8px 0 0;
            font-size: 20px;
            font-weight: 800;
            color: #2E2157;
        }

        .cnx-cat-desc {
            margin: 10px 0 0;
            font-size: 14px;
            line-height: 1.55;
            color: #475569;
            flex: 1 1 auto;
        }

        .cnx-cat-cta {
            margin-top: 16px;
            font-size: 13px;
            font-weight: 700;
            color: #2E2157;
        }

        .cnx-cat-block {
            margin-bottom: 52px;
        }

        .cnx-cat-block:last-child {
            margin-bottom: 0;
        }

        .cnx-prod-card {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .cnx-prod-media {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 210px;
            padding: 18px;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
        }

        .cnx-prod-media img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .cnx-prod-body {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            padding: 16px;
        }

        .cnx-prod-badge {
            display: inline-block;
            width: fit-content;
            padding: 3px 9px;
            border-radius: 6px;
            background: #F3F0FA;
            color: #2E2157;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .cnx-prod-name {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.4;
            color: #2E2157;
        }

        .cnx-prod-sku {
            margin: 6px 0 0;
            font-size: 12px;
            color: #64748b;
        }

        .cnx-prod-cta {
            margin-top: auto;
            padding-top: 12px;
            font-size: 13px;
            font-weight: 700;
            color: #F58F20;
        }

        .cnx-about-box {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 32px;
            align-items: center;
            padding: 36px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .cnx-about-cards {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .cnx-mini-card {
            padding: 20px;
            border-radius: 12px;
        }

        .cnx-mini-card h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #2E2157;
        }

        .cnx-mini-card p {
            margin: 8px 0 0;
            font-size: 13px;
            line-height: 1.55;
            color: #334155;
        }

        .cnx-cta-band {
            width: 100%;
            padding: 44px 0;
            background: #2E2157;
            color: #ffffff;
        }

        .cnx-cta-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }

        @media (max-width: 1024px) {
            .cnx-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .cnx-about-box {
                grid-template-columns: 1fr;
            }

            .cnx-hero-inner {
                flex-direction: column;
                align-items: flex-start;
                gap: 28px;
            }

            .cnx-hero-title {
                font-size: 34px;
            }
        }

        @media (max-width: 640px) {
            .cnx-container {
                padding: 0 16px;
            }

            .cnx-hero {
                padding: 40px 0;
            }

            .cnx-hero-title {
                font-size: 28px;
            }

            .cnx-grid-4,
            .cnx-about-cards {
                grid-template-columns: 1fr;
            }

            .cnx-about-box {
                padding: 24px;
            }

            .cnx-hero-logo-card {
                width: 100%;
            }
        }
    </style>
@endPush

<x-shop::layouts>
    <x-slot:title>
        Chemnox Crop Science Pvt Ltd
    </x-slot>

    <!-- Hero Section -->
    <section class="cnx-hero">
        <div class="cnx-container cnx-hero-inner">
            <div class="cnx-hero-copy">
                <span class="cnx-eyebrow">Chemnox Crop Science Pvt Ltd</span>

                <h1 class="cnx-hero-title">
                    Innovation in Crop Protection for Sustainable Agriculture
                </h1>

                <p class="cnx-hero-text">
                    High-performance Fungicides, Herbicides, Insecticides, and Plant Growth Regulators designed to help farmers protect crops, improve productivity, and achieve sustainable yields.
                </p>

                <div class="cnx-hero-actions">
                    <a href="#chemnox-products" class="cnx-btn-orange">
                        Explore Products ({{ $chemnoxProducts->count() }})
                    </a>
                    <a href="{{ url('/page/about-us') }}" class="cnx-btn-outline">
                        About Chemnox
                    </a>
                    <a href="{{ url('/page/contact-us') }}" class="cnx-btn-outline">
                        Contact Us
                    </a>
                </div>
            </div>

            <div class="cnx-hero-logo-card">
                <img
                    src="{{ asset('images/chemnox-logo.png') }}"
                    alt="Chemnox Crop Science"
                />
            </div>
        </div>
    </section>

    <!-- Shop by Category -->
    <section class="cnx-section">
        <div class="cnx-container">
            <div class="cnx-section-head">
                <div>
                    <h2 class="cnx-section-title">Shop by Category</h2>
                    <p class="cnx-section-sub">Explore our crop protection product categories.</p>
                </div>
            </div>

            <div class="cnx-grid-4">
                @foreach ($chemnoxCategories as $category)
                    @php
                        $catTrans = $category->translations->first();
                        $catName = $catTrans?->name ?? $category->name;
                        $catSlug = $catTrans?->slug ?? $category->slug;
                        $catCount = $chemnoxProducts->filter(fn ($p) => $p->categories->contains('id', $category->id))->count();
                    @endphp
                    <a href="{{ url($catSlug) }}" class="cnx-cat-card">
                        <span class="cnx-cat-count">{{ $catCount }} Products</span>
                        <h3 class="cnx-cat-title">{{ $catName }}</h3>
                        <p class="cnx-cat-desc">
                            {{ Str::limit(strip_tags($catTrans?->description ?? "Chemnox {$catName} solutions."), 95) }}
                        </p>
                        <span class="cnx-cat-cta">Browse {{ $catName }} &rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Category-wise Real Chemnox Products -->
    <div id="chemnox-products" class="cnx-section-muted">
        <div class="cnx-container">
            @foreach ($chemnoxCategories as $category)
                @php
                    $catTrans = $category->translations->first();
                    $catName = $catTrans?->name ?? $category->name;
                    $catSlug = $catTrans?->slug ?? $category->slug;
                    $catItems = $chemnoxProducts
                        ->filter(fn ($p) => $p->categories->contains('id', $category->id))
                        ->take(8);
                @endphp

                @if ($catItems->isNotEmpty())
                    <section class="cnx-cat-block">
                        <div class="cnx-section-head">
                            <div>
                                <h2 class="cnx-section-title">{{ $catName }} from Chemnox</h2>
                                <p class="cnx-section-sub">Showing {{ $catItems->count() }} products</p>
                            </div>

                            <a href="{{ url($catSlug) }}" class="cnx-link-accent">
                                View All {{ $catName }} &rarr;
                            </a>
                        </div>

                        <div class="cnx-grid-4">
                            @foreach ($catItems as $product)
                                @php
                                    $flat = $product->product_flats->first();
                                    $prodName = $flat?->name ?? $product->name;
                                    $prodSlug = $flat?->url_key ?? $product->url_key;
                                    $imgPath = $product->images->first()?->path;
                                    $imgUrl = $imgPath ? asset('storage/'.$imgPath) : asset('images/chemnox-logo.png');
                                @endphp
                                <a href="{{ $prodSlug ? url($prodSlug) : '#' }}" class="cnx-prod-card">
                                    <div class="cnx-prod-media">
                                        <img src="{{ $imgUrl }}" alt="{{ $prodName }}" loading="lazy" />
                                    </div>

                                    <div class="cnx-prod-body">
                                        <span class="cnx-prod-badge">{{ $catName }}</span>
                                        <h3 class="cnx-prod-name">{{ $prodName }}</h3>
                                        <p class="cnx-prod-sku">SKU: {{ $product->sku }}</p>
                                        <span class="cnx-prod-cta">View Details &rarr;</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
    </div>

    <!-- About Snapshot -->
    <section class="cnx-section">
        <div class="cnx-container">
            <div class="cnx-about-box">
                <div>
                    <h2 class="cnx-section-title">Who We Are</h2>
                    <p class="cnx-section-sub" style="font-size: 15px; line-height: 1.7; margin-top: 12px;">
                        Chemnox Crop Science is an innovation-driven agrochemical company dedicated to delivering high-performance crop protection solutions for modern agriculture. Backed by scientific research and field expertise, we address evolving pest challenges across diverse crops.
                    </p>
                    <div style="margin-top: 22px;">
                        <a href="{{ url('/page/about-us') }}" class="cnx-btn-indigo">Read Our Story</a>
                    </div>
                </div>

                <div class="cnx-about-cards">
                    <div class="cnx-mini-card" style="background-color: #F3F0FA;">
                        <h3>Our Mission</h3>
                        <p>Empower farmers with safe, effective, and reliable crop protection solutions that enhance productivity sustainably.</p>
                    </div>
                    <div class="cnx-mini-card" style="background-color: #FFF5EA;">
                        <h3>Our Vision</h3>
                        <p>Become a trusted crop protection brand recognized for innovation, quality, and farmer-centric solutions.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact CTA -->
    <section class="cnx-cta-band">
        <div class="cnx-container cnx-cta-inner">
            <div>
                <h2 style="margin: 0; font-size: 26px; font-weight: 800; color: #ffffff;">Get In Touch With Chemnox</h2>
                <p style="margin: 8px 0 0; font-size: 14px; color: #e5e7eb;">
                    Khasra No : 38/2/A, Plot No : 10, Bodhala Road, Location Bodhala 441501 &nbsp;|&nbsp; +91 93161 60241 &nbsp;|&nbsp; Info@chemnoxindia.com
                </p>
                <p style="margin: 4px 0 0; font-size: 12px; color: #cbd5e1;">Mon – Sat: 10:00 AM – 8:00 PM</p>
            </div>
            <a href="{{ url('/page/contact-us') }}" class="cnx-btn-orange">Contact Us</a>
        </div>
    </section>
</x-shop::layouts>
