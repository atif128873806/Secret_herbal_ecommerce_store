@extends('admin.layout')

@section('title', 'Security')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Security</h1>
            <p class="admin-muted">Change your password and protect sign-in with an authenticator app.</p>
        </div>
    </div>

    @php($allErrors = collect($errors->getBags())->flatMap->all())
    @if ($allErrors->isNotEmpty())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($allErrors as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($recoveryCodes)
        <section class="admin-card">
            <div class="admin-card-head"><h2>Your recovery codes</h2></div>
            <p class="admin-hint">Save these now: they are shown only once. Each code signs you in once if you lose your authenticator.</p>
            <ul>
                @foreach ($recoveryCodes as $recoveryCode)
                    <li><code>{{ $recoveryCode }}</code></li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="admin-grid-two">
        <section class="admin-card">
            <div class="admin-card-head"><h2>Change password</h2></div>
            <form class="admin-form" action="{{ route('admin.security.password') }}" method="post">
                @csrf
                @method('PUT')
                <div class="admin-field">
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                </div>
                <div class="admin-field">
                    <label for="password">New password</label>
                    <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password">
                    <p class="admin-hint">At least 12 characters. Other signed-in sessions will be signed out.</p>
                </div>
                <div class="admin-field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                </div>
                <button class="admin-btn admin-btn-primary" type="submit">Change password</button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Two-factor authentication</h2></div>

            @if ($enabled)
                <p>Two-factor authentication is <strong>on</strong>.</p>
                <form class="admin-form" action="{{ route('admin.security.two-factor.recovery-codes') }}" method="post">
                    @csrf
                    <div class="admin-field">
                        <label for="recovery_current_password">Current password</label>
                        <input id="recovery_current_password" name="current_password" type="password" required autocomplete="current-password">
                    </div>
                    <button class="admin-btn admin-btn-secondary" type="submit">Create new recovery codes</button>
                </form>
                <form class="admin-form" action="{{ route('admin.security.two-factor.disable') }}" method="post">
                    @csrf
                    @method('DELETE')
                    <div class="admin-field">
                        <label for="disable_current_password">Current password</label>
                        <input id="disable_current_password" name="current_password" type="password" required autocomplete="current-password">
                    </div>
                    <button class="admin-btn admin-btn-danger" type="submit">Turn off two-factor</button>
                </form>
            @elseif ($qrCode)
                <p>Scan this code with your authenticator app, then enter the 6-digit code it shows.</p>
                <div role="img" aria-label="QR code for your authenticator app">{!! $qrCode !!}</div>
                <p class="admin-hint">Cannot scan? Enter this key manually: <code>{{ $secret }}</code></p>
                <form class="admin-form" action="{{ route('admin.security.two-factor.confirm') }}" method="post">
                    @csrf
                    <div class="admin-field">
                        <label for="code">Authentication code</label>
                        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required>
                    </div>
                    <button class="admin-btn admin-btn-primary" type="submit">Confirm and turn on</button>
                </form>
            @else
                <p>Two-factor authentication is <strong>off</strong>. When it is on, signing in also needs a code from your phone.</p>
                <form class="admin-form" action="{{ route('admin.security.two-factor.enable') }}" method="post">
                    @csrf
                    <div class="admin-field">
                        <label for="enable_current_password">Current password</label>
                        <input id="enable_current_password" name="current_password" type="password" required autocomplete="current-password">
                    </div>
                    <button class="admin-btn admin-btn-primary" type="submit">Turn on two-factor</button>
                </form>
            @endif
        </section>
    </div>
@endsection
