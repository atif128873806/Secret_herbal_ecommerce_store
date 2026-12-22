@extends('layouts.storefront')

@section('title', 'Forgot password')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="auth-page page-shell">
        <img class="auth-art" src="{{ \App\Support\PublicImage::url('images/account/niche.svg') }}" alt="" width="620" height="900">
        <div class="form-card auth-card">
            <h1>Forgot your password?</h1>
            <p class="form-hint">Enter the email address on your account (customer or admin) and we will send you a secure link to choose a new password.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="post">
                @csrf
                <div class="form-field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
                </div>
                <button class="button button-primary" type="submit">Email me a reset link</button>
            </form>
            <p class="form-switch">Remembered it? <a href="{{ route('login') }}">Back to sign in</a></p>
        </div>
    </section>
@endsection
