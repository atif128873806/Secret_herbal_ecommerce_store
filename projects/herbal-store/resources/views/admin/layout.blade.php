<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2D442D">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Secret Herbals Admin</title>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        try {
            if (window.localStorage.getItem('herbal-admin-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('admin-sidebar-collapsed');
            }
        } catch (error) {}
    </script>
    @include('partials.icons')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
    <a class="admin-skip-link" href="#admin-main">Skip to main content</a>
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}" aria-label="Secret Herbals admin dashboard">
                <img class="admin-brand-lockup" src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-lockup.svg') }}" alt="Secret Herbals" width="180" height="72">
                <img class="admin-brand-mark" src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-mark.svg') }}" alt="Secret Herbals" width="181" height="248">
                <span>Admin panel</span>
            </a>
            <nav class="admin-nav" aria-label="Admin sections">
                <p class="admin-nav-label">Overview</p>
                <a href="{{ route('admin.dashboard') }}" title="Dashboard" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg></span>
                    <span class="admin-nav-text">Dashboard</span>
                </a>

                <p class="admin-nav-label">Sales &amp; delivery</p>
                <a href="{{ route('admin.orders.index') }}" title="Orders" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 3h14v18l-2.5-1.5L14 21l-2-1.5L10 21l-2.5-1.5L5 21V3Z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span>
                    <span class="admin-nav-text">Orders</span>
                </a>
                <a href="{{ route('admin.deliveries.index') }}" title="Deliveries" @if (request()->routeIs('admin.deliveries.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M14 18V6a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h1"/><path d="M14 9h4l4 4v5a1 1 0 0 1-1 1h-1"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/><path d="M9 18h6"/></svg></span>
                    <span class="admin-nav-text">Deliveries</span>
                </a>

                <p class="admin-nav-label">Catalog</p>
                <a href="{{ route('admin.products.index') }}" title="Products" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="M4 7.5 12 12l8-4.5"/><path d="M12 12v9"/></svg></span>
                    <span class="admin-nav-text">Products</span>
                </a>
                <a href="{{ route('admin.categories.index') }}" title="Categories" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 3h8l10 10-8 8L3 11V3Z"/><circle cx="8" cy="8" r="1.4"/></svg></span>
                    <span class="admin-nav-text">Categories</span>
                </a>
                <a href="{{ route('admin.ingredients.index') }}" title="Ingredients" @if (request()->routeIs('admin.ingredients.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 19C4 10 9 4 20 4c0 11-6 16-15 15Z"/><path d="M4 21c2-5 5-8 10-11"/></svg></span>
                    <span class="admin-nav-text">Ingredients</span>
                </a>

                <p class="admin-nav-label">Customers</p>
                <a href="{{ route('admin.customers.index') }}" title="Customers" @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                    <span class="admin-nav-text">Customers</span>
                </a>

                <p class="admin-nav-label">Skin analysis</p>
                <a href="{{ route('admin.quiz-questions.index') }}" title="Quiz questions" @if (request()->routeIs('admin.quiz-questions.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.2-3 4"/><path d="M12 17h.01"/></svg></span>
                    <span class="admin-nav-text">Quiz questions</span>
                </a>
                <a href="{{ route('admin.quiz-submissions.index') }}" title="Quiz submissions" @if (request()->routeIs('admin.quiz-submissions.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="m9 13 2 2 4-4"/></svg></span>
                    <span class="admin-nav-text">Quiz submissions</span>
                </a>

                <p class="admin-nav-label">Settings</p>
                <a href="{{ route('admin.settings.edit') }}" title="Delivery settings" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M4 7h10"/><path d="M18 7h2"/><circle cx="16" cy="7" r="2"/><path d="M4 17h2"/><path d="M10 17h10"/><circle cx="8" cy="17" r="2"/></svg></span>
                    <span class="admin-nav-text">Delivery settings</span>
                </a>
                <a href="{{ route('admin.activity.index') }}" title="Activity log" @if (request()->routeIs('admin.activity.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <span class="admin-nav-text">Activity log</span>
                </a>
                <a href="{{ route('admin.security.edit') }}" title="Security" @if (request()->routeIs('admin.security.*')) aria-current="page" @endif>
                    <span class="admin-nav-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                    <span class="admin-nav-text">Security</span>
                </a>
            </nav>
            <div class="admin-sidebar-foot">
                <p>Signed in as<br><strong>{{ auth()->user()->email }}</strong></p>
                <form action="{{ route('admin.logout') }}" method="post">
                    @csrf
                    <button class="admin-btn admin-btn-small admin-btn-sidebar" type="submit" title="Sign out">
                        <span class="admin-nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg></span>
                        <span class="admin-btn-label">Sign out</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-content-wrap">
            <header class="admin-topbar">
                <button type="button" class="admin-sidebar-toggle" data-admin-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
                    <svg data-sidebar-icon="collapse" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M9 4v16"/>
                        <path d="m16 15-3-3 3-3"/>
                    </svg>
                    <svg data-sidebar-icon="expand" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M9 4v16"/>
                        <path d="m14 9 3 3-3 3"/>
                    </svg>
                </button>
                <button type="button" class="admin-menu-toggle" data-admin-menu aria-controls="admin-sidebar" aria-expanded="false">Menu</button>
                <span class="admin-topbar-title">@yield('title', 'Dashboard')</span>
                <a class="admin-alerts" href="{{ route('admin.orders.index') }}" hidden
                    data-order-alerts="{{ route('admin.notifications.orders') }}"
                    data-seen-url="{{ route('admin.notifications.orders.seen') }}"
                    @if (request()->routeIs('admin.orders.index')) data-seen-id="{{ (int) \App\Models\Order::query()->max('id') }}" @endif>
                    New orders <span class="admin-alerts-count" data-alerts-count></span>
                </a>
                <span class="admin-sr-only" aria-live="polite" data-alerts-status></span>
                <a class="admin-topbar-link" href="{{ route('home') }}" target="_blank" rel="noopener">View store ↗</a>
            </header>

            <main class="admin-main" id="admin-main">
                @if (session('status'))
                    <div class="admin-flash admin-flash-success" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="admin-flash admin-flash-error" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
