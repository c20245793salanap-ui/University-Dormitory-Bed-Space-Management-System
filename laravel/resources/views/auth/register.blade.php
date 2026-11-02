<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173c33">
    <title>Create account | {{ config('app.name', 'Dormitory') }}</title>
    <link rel="stylesheet" href="{{ asset('css/dormitory-simple.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <a class="brand login-brand" href="{{ route('login') }}">
            <span class="brand-mark">D</span>
            <span>Dormitory<span class="brand-subtitle">BED SPACE MANAGEMENT</span></span>
        </a>

        <section class="login-panel" aria-labelledby="register-title">
            <p class="eyebrow">STAFF ACCESS</p>
            <h1 id="register-title">Create account</h1>
            <p class="login-intro">Create a staff account to manage dormitory records.</p>

            <form method="POST" action="{{ route('register.store') }}" class="login-form">
                @csrf
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror

                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
                <small class="password-hint">Use at least 8 characters.</small>

                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                <button class="primary-button" type="submit">Create account</button>
            </form>

            <p class="login-footnote">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
        </section>
    </main>
</body>
</html>
