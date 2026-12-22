<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoTitle = trim($__env->yieldContent('title', 'Botanical skincare'));
        $seoDescription = trim($__env->yieldContent('meta_description', 'Shop botanical skincare and hair care from Secret Herbals by Shazia Saeed. Cash on Delivery available.'));
        $seoCanonical = trim($__env->yieldContent('canonical')) ?: url()->current();
        $seoImage = trim($__env->yieldContent('og_image')) ?: \App\Support\PublicImage::url('images/brand/secret-herbals-og.png');
        $seoImage = str_starts_with($seoImage, 'http') ? $seoImage : url($seoImage);
        $seoType = trim($__env->yieldContent('og_type')) ?: 'website';
        $seoRobots = trim($__env->yieldContent('robots')) ?: 'index, follow';
        $fullTitle = $seoTitle.' — Secret Herbals by Shazia Saeed';
    @endphp
    <meta name="theme-color" content="#2D442D">
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ $seoRobots }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <meta property="og:type" content="{{ $seoType }}">
    <meta property="og:site_name" content="Secret Herbals">
    <meta property="og:locale" content="en_PK">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <title>{{ $fullTitle }}</title>
    @include('partials.icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $layoutContact = \App\Models\Setting::contact();
    $layoutWhatsappUrl = \App\Models\Setting::whatsappUrl();
    $layoutCartCount = (int) ($cartCount ?? collect(session('cart', []))->sum());
    $layoutCategory = request()->routeIs('products.index') ? request('category') : null;
    $layoutCategories = \App\Models\Category::forMenu();
    $layoutNav = [
        ['Collections', route('products.index', ['category' => 'Bundles']), $layoutCategory === 'Bundles'],
        ['Skin care', route('products.index', ['category' => 'Cleansers']), $layoutCategory === 'Cleansers'],
        ['Hair care', route('products.index', ['category' => 'Hair Care']), $layoutCategory === 'Hair Care'],
        ['Skin analysis', route('quiz.show'), request()->routeIs('quiz.*')],
    ];
@endphp
<body class="@yield('body-class'){{ $layoutWhatsappUrl ? ' has-whatsapp' : '' }}">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header" data-site-header>
        <div class="header-main page-shell">
            <a class="brand-logo-link" href="{{ route('home') }}" aria-label="Secret Herbals home">
                <img class="brand-logo" src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-lockup.svg') }}" alt="Secret Herbals by Shazia Saeed" width="280" height="112">
            </a>
            <nav class="primary-nav" aria-label="Main navigation">
                <details class="shop-menu">
                    <summary @class(['is-current' => request()->routeIs('products.*') && ! in_array($layoutCategory, ['Bundles', 'Cleansers', 'Hair Care'], true)])>Shop <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"></path></svg></summary>
                    <div class="shop-sheet">
                        <div class="page-shell">
                            <div class="shop-niches">
                                @include('partials.category-niches')
                            </div>
                            <div class="shop-sheet-foot">
                                <a class="button button-primary" href="{{ route('products.index') }}">See all products</a>
                                <a class="menu-quiz" href="{{ route('quiz.show') }}">
                                    <img src="{{ \App\Support\PublicImage::url('images/quiz/leaf.svg') }}" alt="" width="56" height="56" loading="lazy">
                                    <span><b>Not sure where to start?</b><small>Answer a few questions and see a routine for your skin</small></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </details>
                @foreach ($layoutNav as [$navLabel, $navUrl, $navActive])
                    <a href="{{ $navUrl }}" @if ($navActive) aria-current="page" @endif>{{ $navLabel }}</a>
                @endforeach
            </nav>
            <div class="header-actions">
                <details class="header-search-panel">
                    <summary aria-label="Search products">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                    </summary>
                    <div class="search-sheet">
                        <form class="header-search" action="{{ route('products.index') }}" method="get" role="search" data-suggest-url="{{ route('search.suggestions') }}">
                            <label class="sr-only" for="site-search">Search products</label>
                            <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                            <input id="site-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search products" maxlength="100" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search">
                            <button class="header-search-submit" type="submit">Search</button>
                        </form>
                        <div data-suggestions hidden></div>
                        <p class="sr-only" role="status" data-suggestions-status></p>
                        @if ($layoutCategories->isNotEmpty())
                            <nav class="search-types" aria-label="Browse by type">
                                <p class="search-label">Browse by type</p>
                                <div class="category-tabs">
                                    @foreach ($layoutCategories as $category)
                                        <a class="category-tab" href="{{ route('products.index', ['category' => $category->name]) }}">{{ $category->name }}</a>
                                    @endforeach
                                </div>
                            </nav>
                        @endif
                    </div>
                </details>
                <a class="account-link" href="{{ auth()->check() ? route('account.orders') : route('login') }}" aria-label="{{ auth()->check() ? 'My account and orders' : 'Sign in to your account' }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"></circle><path d="M5 20c0-3.4 3.1-5.4 7-5.4s7 2 7 5.4"></path></svg>
                    <span class="sr-only">{{ auth()->check() ? 'My account' : 'Sign in' }}</span>
                </a>
                <a class="cart-link" href="{{ route('cart.index') }}" aria-label="Cart, {{ $layoutCartCount }} {{ Str::plural('item', $layoutCartCount) }}" data-cart-link>
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 8h14l1 12H4L5 8Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg>
                    <span class="sr-only">Cart</span>
                    <span class="cart-count" aria-hidden="true" data-cart-count @if ($layoutCartCount === 0) hidden @endif>{{ $layoutCartCount }}</span>
                </a>
                <details class="mobile-menu">
                    <summary aria-label="Open navigation menu"><span></span><span></span><span></span></summary>
                    <nav aria-label="Mobile navigation">
                        <div class="shop-niches">
                            @include('partials.category-niches')
                            <a class="shop-niche shop-niche-all" style="--i: {{ $layoutCategories->count() }}" href="{{ route('products.index') }}">
                                <span class="shop-niche-art"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
                                <span class="shop-niche-name">Shop all</span>
                            </a>
                        </div>
                        <a class="menu-quiz" href="{{ route('quiz.show') }}">
                            <img src="{{ \App\Support\PublicImage::url('images/quiz/leaf.svg') }}" alt="" width="56" height="56" loading="lazy">
                            <span><b>Skin analysis</b><small>Get a routine for your skin</small></span>
                        </a>
                        <div class="menu-links">
                            <a href="{{ route('home') }}#best-sellers">Best sellers</a>
                            <a href="{{ route('home') }}#deals">Bundles and sets</a>
                            <a href="{{ route('home') }}#brand-story">Our story</a>
                            <a href="{{ route('pages.faq') }}">FAQ</a>
                            <a href="{{ route('pages.contact') }}">Contact us</a>
                            <a href="{{ route('cart.index') }}">Cart</a>
                            <a href="{{ auth()->check() ? route('account.orders') : route('login') }}">{{ auth()->check() ? 'My account & orders' : 'Sign in / Register' }}</a>
                        </div>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="flash-message" role="status">{{ session('status') }}</div>
    @endif

    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>

    <footer class="site-footer">
        @include('partials.trust-strip')
        <div class="footer-main page-shell">
            <div class="footer-brand">
                <a class="brand-logo-link footer-brand-logo" href="{{ route('home') }}" aria-label="Secret Herbals home">
                    <img class="brand-logo" src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-logo.svg') }}" alt="Secret Herbals by Shazia Saeed" width="400" height="344" loading="lazy">
                </a>
                <p class="footer-tagline">Thoughtful botanical care for everyday rituals.</p>
                <p class="footer-copyright">© {{ now()->year }} Secret Herbals. All rights reserved.</p>
            </div>
            <div class="footer-column">
                <h2>Shop</h2>
                <a href="{{ route('products.index') }}">All products</a>
                <a href="{{ route('home') }}#best-sellers">Best sellers</a>
                <a href="{{ route('products.index', ['category' => 'Bundles']) }}">Bundles &amp; sets</a>
                <a href="{{ route('home') }}#deals">Offers preview</a>
            </div>
            <div class="footer-column">
                <h2>Explore</h2>
                <a href="{{ route('home') }}#brand-story">Our story</a>
                <a href="{{ route('home') }}#results">Sample stories</a>
                <a href="{{ route('home') }}#reviews">Review samples</a>
                <a href="{{ route('products.index', ['category' => 'Hair Care']) }}">Hair care</a>
                <a href="{{ route('quiz.show') }}">Skin analysis</a>
            </div>
            <div class="footer-column">
                <h2>Help</h2>
                <a href="{{ route('pages.faq') }}">FAQ</a>
                <a href="{{ route('pages.contact') }}">Contact us</a>
                <a href="{{ route('pages.shipping') }}">Shipping &amp; delivery</a>
                <a href="{{ route('cart.index') }}">Shopping cart</a>
                <a href="{{ auth()->check() ? route('account.orders') : route('login') }}">{{ auth()->check() ? 'My orders' : 'Sign in' }}</a>
                <span>Cash on Delivery available</span>
            </div>
            <div class="footer-newsletter">
                <h2>Need a hand?</h2>
                <p>Questions about a product or your order? We're happy to help before you buy.</p>
                @if ($layoutWhatsappUrl)
                    <a class="button button-secondary footer-whatsapp" href="{{ $layoutWhatsappUrl }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
                @endif
                @if ($layoutContact['email'])
                    <p class="footer-contact-line"><a href="mailto:{{ $layoutContact['email'] }}">{{ $layoutContact['email'] }}</a></p>
                @endif
                @if ($layoutContact['phone'])
                    <p class="footer-contact-line"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $layoutContact['phone']) }}">{{ $layoutContact['phone'] }}</a></p>
                @endif
                <a class="footer-contact-link" href="{{ route('pages.contact') }}">All contact options</a>
            </div>
        </div>
        <div class="footer-legal page-shell">
            <span>Demo preview · Product information, prices, reviews and imagery are for preview only</span>
            <nav class="footer-legal-links" aria-label="Returns, privacy, and terms">
                <a href="{{ route('pages.returns') }}">Returns &amp; refunds</a>
                <a href="{{ route('pages.privacy') }}">Privacy</a>
                <a href="{{ route('pages.terms') }}">Terms</a>
                <a href="{{ route('pages.contact') }}">Contact</a>
            </nav>
        </div>
    </footer>
    <div class="toast-region" role="status" aria-live="polite" data-toast-region data-cart-url="{{ route('cart.index') }}"></div>
    @if ($layoutWhatsappUrl)
        <a class="whatsapp-fab" href="{{ $layoutWhatsappUrl }}" target="_blank" rel="noopener" aria-label="Chat with Secret Herbals on WhatsApp">
            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M21 11.5a8.4 8.4 0 0 1-12.3 7.4L3 20.5l1.7-5.4A8.4 8.4 0 1 1 21 11.5Z"/><path d="M8.8 8.4c.3-.6 1.1-.5 1.4.1l.5 1.2c.1.3 0 .6-.2.8l-.5.5c.6 1.2 1.5 2.1 2.7 2.7l.5-.5c.2-.2.5-.3.8-.2l1.2.5c.6.3.7 1.1.1 1.4-1 .6-2.3.5-3.4-.1-1.6-.9-3-2.3-3.9-3.9-.6-1.1-.7-2.4-.2-3.5Z"/></svg>
            <span>WhatsApp us</span>
        </a>
    @endif
</body>
</html>
