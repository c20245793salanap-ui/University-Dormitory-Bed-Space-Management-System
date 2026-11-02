<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173c33">
    <title>Log in | {{ config('app.name', 'Dormitory') }}</title>
    <link rel="stylesheet" href="{{ asset('css/dormitory-simple.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <a class="brand login-brand" href="{{ route('login') }}">
            <span class="brand-mark">D</span>
            <span>Dormitory<span class="brand-subtitle">BED SPACE MANAGEMENT</span></span>
        </a>

        <section class="login-panel" aria-labelledby="login-title">
            <p class="eyebrow">STAFF ACCESS</p>
            <h1 id="login-title">Log in</h1>
            <p class="login-intro">Sign in to manage rooms and bed space contracts.</p>
            @if (session('status'))
                <p class="status-banner" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror

                <label class="remember-option" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1">
                    <span>Keep me signed in</span>
                </label>

                <a class="password-link" href="{{ route('password.request') }}">Forgot password?</a>

                <button class="primary-button" type="submit">Log in</button>
            </form>

            <p class="login-footnote">Need an account? <a href="{{ route('register') }}">Create account</a><br>Only create accounts for trusted staff.</p>
        </section>
    </main>
</body>
</html>
