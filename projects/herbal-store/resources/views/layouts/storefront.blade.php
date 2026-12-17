<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2D442D">
    <meta name="description" content="Discover botanical skincare from Secret Herbals by Shazia Saeed.">
    <title>@yield('title', 'Shop') — Secret Herbals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body-class')">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="header-main page-shell">
            <a class="brand-logo-link" href="{{ route('home') }}" aria-label="Secret Herbals home">
                <img class="brand-logo" src="{{ asset('images/brand/secret-herbals-lockup.svg') }}" alt="Secret Herbals by Shazia Saeed" width="280" height="112">
            </a>
            <nav class="primary-nav" aria-label="Main navigation">
                <a href="{{ route('products.index') }}">Shop</a>
                <a href="{{ route('products.index', ['category' => 'Bundles']) }}">Collections</a>
                <a href="{{ route('products.index', ['category' => 'Cleansers']) }}">Skin care</a>
                <a href="{{ route('products.index', ['category' => 'Hair Care']) }}">Hair care</a>
                <a href="{{ route('home') }}#brand-story">Our story</a>
            </nav>
            <div class="header-actions">
                <details class="header-search-panel">
                    <summary aria-label="Search products">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                    </summary>
                    <form class="header-search" action="{{ route('products.index') }}" method="get" role="search">
                        <label class="sr-only" for="site-search">Search products</label>
                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                        <input id="site-search" name="q" value="{{ request('q') }}" placeholder="Search products" autocomplete="off">
                        <button class="header-search-submit" type="submit">Search</button>
                    </form>
                </details>
                <a class="account-link" href="{{ auth()->check() ? route('account.orders') : route('login') }}" aria-label="{{ auth()->check() ? 'My account and orders' : 'Sign in to your account' }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"></circle><path d="M5 20c0-3.4 3.1-5.4 7-5.4s7 2 7 5.4"></path></svg>
                    <span class="sr-only">{{ auth()->check() ? 'My account' : 'Sign in' }}</span>
                </a>
                <a class="cart-link" href="{{ route('cart.index') }}" aria-label="Cart, {{ $cartCount ?? collect(session('cart', []))->sum() }} items">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 8h14l1 12H4L5 8Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg>
                    <span class="sr-only">Cart</span>
                    <span class="cart-count" aria-hidden="true">{{ $cartCount ?? collect(session('cart', []))->sum() }}</span>
                </a>
                <details class="mobile-menu">
                    <summary aria-label="Open navigation menu"><span></span><span></span><span></span></summary>
                    <nav aria-label="Mobile navigation">
                        <a href="{{ route('products.index') }}">Shop all</a>
                        <a href="{{ route('products.index', ['category' => 'Bundles']) }}">Collections &amp; bundles</a>
                        <a href="{{ route('products.index', ['category' => 'Cleansers']) }}">Skin care</a>
                        <a href="{{ route('products.index', ['category' => 'Hair Care']) }}">Hair care</a>
                        <a href="{{ route('home') }}#brand-story">Our story</a>
                        <a href="{{ route('home') }}#best-sellers">Best sellers</a>
                        <a href="{{ route('home') }}#deals">Offers preview</a>
                        <a href="{{ route('home') }}#reviews">Reviews preview</a>
                        <a href="{{ route('quiz.show') }}">Skin analysis</a>
                        <a href="{{ auth()->check() ? route('account.orders') : route('login') }}">{{ auth()->check() ? 'My account & orders' : 'Sign in / Register' }}</a>
                        <a href="{{ route('cart.index') }}">Cart</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="flash-message" role="status">{{ session('status') }}</div>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    <footer class="site-footer">
        @include('partials.trust-strip')
        <div class="footer-main page-shell">
            <div class="footer-brand">
                <a class="brand-logo-link footer-brand-logo" href="{{ route('home') }}" aria-label="Secret Herbals home">
                    <img class="brand-logo" src="{{ asset('images/brand/secret-herbals-lockup.svg') }}" alt="Secret Herbals by Shazia Saeed" width="280" height="112" loading="lazy">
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
                <a href="{{ route('products.index') }}">Search products</a>
                <a href="{{ route('cart.index') }}">Shopping cart</a>
                <a href="{{ auth()->check() ? route('account.orders') : route('login') }}">{{ auth()->check() ? 'My orders' : 'Sign in' }}</a>
                <span>Cash on Delivery available</span>
                <span>Demo catalog preview</span>
            </div>
            <div class="footer-newsletter">
                <h2>Stay in the loop</h2>
                <p>Botanical care notes, simple rituals and seasonal offers, straight to your inbox.</p>
                <form class="footer-newsletter-form" data-newsletter-form>
                    <label class="sr-only" for="footer-email">Email address</label>
                    <input id="footer-email" type="email" name="email" placeholder="Your email address" autocomplete="email" required>
                    <button type="submit" aria-label="Subscribe to newsletter">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14"></path><path d="m13 6 6 6-6 6"></path></svg>
                    </button>
                </form>
                <p class="footer-newsletter-status" data-newsletter-status role="status" aria-live="polite"></p>
                <ul class="footer-social" aria-label="Social channels (links not configured in this demo)">
                    <li><span class="footer-social-icon" title="Instagram — link not configured"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Zm0 2a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H7Zm5 3.5A4.5 4.5 0 1 1 7.5 13 4.5 4.5 0 0 1 12 8.5Zm0 2A2.5 2.5 0 1 0 14.5 13 2.5 2.5 0 0 0 12 10.5ZM17.2 6.3a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2Z"/></svg><span class="sr-only">Instagram — link not configured</span></span></li>
                    <li><span class="footer-social-icon" title="Facebook — link not configured"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M14 8h3V4h-3c-2.8 0-5 2.2-5 5v3H6v4h3v8h4v-8h3l1-4h-4V9c0-.6.4-1 1-1Z"/></svg><span class="sr-only">Facebook — link not configured</span></span></li>
                    <li><span class="footer-social-icon" title="Pinterest — link not configured"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-3.6 19.3c-.1-.9-.2-2.2 0-3.2l1.3-5.4s-.3-.7-.3-1.7c0-1.6.9-2.8 2.1-2.8 1 0 1.5.7 1.5 1.6 0 1-.6 2.5-1 3.9-.3 1.2.6 2.1 1.8 2.1 2.1 0 3.7-2.2 3.7-5.4 0-2.8-2-4.8-4.9-4.8-3.3 0-5.3 2.5-5.3 5.1 0 1 .4 2.1.9 2.7.1.1.1.2.1.3v1.1c-.1.3-.4.4-.7.2-1.3-.7-2.1-2.7-2.1-4.4 0-3.6 2.6-7 7.5-7 3.9 0 7 2.8 7 6.6 0 3.9-2.4 7-6 7-1.2 0-2.3-.6-2.7-1.4l-.7 2.8c-.3 1-.9 2.1-1.3 2.9A10 10 0 1 0 12 2Z"/></svg><span class="sr-only">Pinterest — link not configured</span></span></li>
                    <li><span class="footer-social-icon" title="TikTok — link not configured"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M16 3c.4 2.3 1.8 3.8 4 4v3c-1.5 0-2.9-.5-4-1.3V15a6 6 0 1 1-6-6c.3 0 .7 0 1 .1v3.2a2.9 2.9 0 1 0 2 2.8V3h3Z"/></svg><span class="sr-only">TikTok — link not configured</span></span></li>
                </ul>
            </div>
        </div>
        <div class="footer-legal page-shell">
            <span>Demo preview · Product information, prices, reviews and imagery are for preview only</span>
            <a href="{{ route('cart.index') }}">View cart</a>
        </div>
    </footer>
</body>
</html>
