<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2D442D">
    <title>Admin sign in — Secret Herbals</title>
    @include('partials.icons')
    @vite(['resources/css/admin.css'])
</head>
<body class="admin-login-body">
    <main class="admin-login-wrap">
        <img class="admin-login-logo" src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-logo.svg') }}" alt="Secret Herbals by Shazia Saeed" width="400" height="344">
        <div class="admin-login-card">
            <p class="admin-eyebrow">Store administration</p>
            <h1>Admin sign in</h1>
            <p class="admin-muted">Sign in with the store admin account to manage orders, deliveries, products, and content.</p>

            @if (session('status'))
                <div class="admin-flash admin-flash-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="admin-flash admin-flash-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="post" class="admin-form">
                @csrf
                <div class="admin-field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus>
                </div>
                <div class="admin-field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                </div>
                <label class="admin-check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
                <button class="admin-btn admin-btn-primary" type="submit">Sign in to admin</button>
            </form>
            <p class="admin-login-back"><a href="{{ route('password.request') }}">Forgot password?</a></p>
            <p class="admin-login-back"><a href="{{ route('home') }}">← Back to storefront</a></p>
        </div>
    </main>
</body>
</html>
