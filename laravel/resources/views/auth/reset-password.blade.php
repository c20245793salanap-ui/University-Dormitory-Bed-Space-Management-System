<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173c33">
    <title>Reset password | {{ config('app.name', 'Dormitory') }}</title>
    <link rel="stylesheet" href="{{ asset('css/dormitory-simple.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <a class="brand login-brand" href="{{ route('login') }}">
            <span class="brand-mark">D</span>
            <span>Dormitory<span class="brand-subtitle">BED SPACE MANAGEMENT</span></span>
        </a>

        <section class="login-panel" aria-labelledby="reset-title">
            <p class="eyebrow">ACCOUNT RECOVERY</p>
            <h1 id="reset-title">Reset password</h1>
            <p class="login-intro">Choose a new password for your account.</p>

            <form method="POST" action="{{ route('password.update') }}" class="login-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required autofocus>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror

                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror

                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                <button class="primary-button" type="submit">Save new password</button>
            </form>

            <p class="login-footnote"><a href="{{ route('login') }}">Back to log in</a></p>
        </section>
    </main>
</body>
</html>
