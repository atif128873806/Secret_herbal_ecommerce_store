<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2D442D">
    <title>Two-factor sign in — Secret Herbals</title>
    @include('partials.icons')
    @vite(['resources/css/admin.css'])
</head>
<body class="admin-login-body">
    <main class="admin-login-wrap">
        <img class="admin-login-logo" src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-logo.svg') }}" alt="Secret Herbals by Shazia Saeed" width="400" height="344">
        <div class="admin-login-card">
            <p class="admin-eyebrow">Store administration</p>
            <h1>Enter your code</h1>
            <p class="admin-muted">Open your authenticator app and enter the 6-digit code, or use one of your recovery codes.</p>

            @if ($errors->any())
                <div class="admin-flash admin-flash-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.two-factor.verify') }}" method="post" class="admin-form">
                @csrf
                <div class="admin-field">
                    <label for="code">Authentication or recovery code</label>
                    <input id="code" name="code" type="text" autocomplete="one-time-code" maxlength="40" required autofocus>
                </div>
                <button class="admin-btn admin-btn-primary" type="submit">Verify and sign in</button>
            </form>
            <p class="admin-login-back"><a href="{{ route('admin.login') }}">Back to admin sign in</a></p>
        </div>
    </main>
</body>
</html>
