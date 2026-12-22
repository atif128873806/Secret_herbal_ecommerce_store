@extends('layouts.storefront')

@section('title', 'Choose a new password')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="auth-page page-shell">
        <img class="auth-art" src="{{ \App\Support\PublicImage::url('images/account/niche.svg') }}" alt="" width="620" height="900">
        <div class="form-card auth-card">
            <h1>Choose a new password</h1>
            <p class="form-hint">Use at least 8 characters. You can sign in with your new password right after saving.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.store') }}" method="post">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="password">New password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8" autofocus @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password') <p class="field-error" id="password-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                </div>
                <button class="button button-primary" type="submit">Save new password</button>
            </form>
            <p class="form-switch"><a href="{{ route('login') }}">Back to sign in</a></p>
        </div>
    </section>
@endsection
