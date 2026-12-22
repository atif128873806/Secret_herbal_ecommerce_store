@extends('layouts.storefront')

@section('title', 'Sign in')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="auth-page page-shell">
        <img class="auth-art" src="{{ \App\Support\PublicImage::url('images/account/niche.svg') }}" alt="" width="620" height="900">
        <div class="form-card auth-card">
            <h1>Sign in</h1>
            <p class="form-hint">Sign in to see your order history. You can still check out as a guest without an account.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="post">
                @csrf
                <div class="form-field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password') <p class="field-error" id="password-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field form-check">
                    <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>
                </div>
                <p class="form-inline-links"><a href="{{ route('password.request') }}">Forgot password?</a></p>
                <button class="button button-primary" type="submit">Sign in</button>
            </form>
            <p class="form-switch">New to Secret Herbals? <a href="{{ route('register') }}">Create an account</a></p>
        </div>
    </section>
@endsection
