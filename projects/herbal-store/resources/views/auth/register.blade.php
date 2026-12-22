@extends('layouts.storefront')

@section('title', 'Create account')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="auth-page page-shell">
        <img class="auth-art" src="{{ \App\Support\PublicImage::url('images/account/niche.svg') }}" alt="" width="620" height="900">
        <div class="form-card auth-card">
            <h1>Create an account</h1>
            <p class="form-hint">Keep track of your orders in one place. Guest checkout is also available.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.submit') }}" method="post">
                @csrf
                <div class="form-field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" autofocus @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name') <p class="field-error" id="name-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password') <p class="field-error" id="password-error">{{ $message }}</p> @enderror
                    <p class="form-hint">Use at least 8 characters.</p>
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                </div>
                <button class="button button-primary" type="submit">Create account</button>
            </form>
            <p class="form-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
        </div>
    </section>
@endsection
