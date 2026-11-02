<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173c33">
    <title>Forgot password | {{ config('app.name', 'Dormitory') }}</title>
    <link rel="stylesheet" href="{{ asset('css/dormitory-simple.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <a class="brand login-brand" href="{{ route('login') }}">
            <span class="brand-mark">D</span>
            <span>Dormitory<span class="brand-subtitle">BED SPACE MANAGEMENT</span></span>
        </a>

        <section class="login-panel" aria-labelledby="forgot-title">
            <p class="eyebrow">ACCOUNT RECOVERY</p>
            <h1 id="forgot-title">Forgot password?</h1>
            <p class="login-intro">Enter your account email and we’ll send a password reset link if it exists. In local mode, find the link in the Laravel log file.</p>

            @if (session('status'))
                <p class="status-banner" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="login-form">
                @csrf
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror

                <button class="primary-button" type="submit">Send reset link</button>
            </form>

            <p class="login-footnote"><a href="{{ route('login') }}">Back to log in</a></p>
        </section>
    </main>
</body>
</html>
