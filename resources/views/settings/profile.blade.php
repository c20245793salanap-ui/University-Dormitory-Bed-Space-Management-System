@extends('layouts.app')

@section('title', 'Profile Settings')
@section('heading', 'Profile settings')

@section('content')
    <div class="manage-intro">
        <div>
            <p class="page-kicker">ACCOUNT</p>
            <h2>Profile settings</h2>
            <p class="muted">Update your account name or password.</p>
        </div>
    </div>

    <section class="panel settings-panel" aria-labelledby="profile-details-heading">
        <div class="panel-heading">
            <div>
                <p class="page-kicker">PROFILE</p>
                <h2 id="profile-details-heading">Profile details</h2>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="record-form settings-form">
            @csrf
            @method('PUT')

            <label class="form-field" for="name">
                <span>Name <i>*</i></span>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', auth()->user()->name) }}"
                    autocomplete="name"
                    maxlength="255"
                    required
                    autofocus
                >
                @error('name')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>

            <button class="button button-primary" type="submit">Save changes</button>
        </form>
    </section>

    <section class="panel settings-panel" aria-labelledby="change-password-heading">
        <div class="panel-heading">
            <div>
                <p class="page-kicker">SECURITY</p>
                <h2 id="change-password-heading">Change password</h2>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.password.update') }}" class="record-form settings-form">
            @csrf
            @method('PUT')

            <label class="form-field" for="current_password">
                <span>Current password <i>*</i></span>
                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
                @error('current_password')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>

            <label class="form-field" for="password">
                <span>New password <i>*</i></span>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
                @error('password')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>

            <label class="form-field" for="password_confirmation">
                <span>Confirm new password <i>*</i></span>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </label>

            <button class="button button-primary" type="submit">Update password</button>
        </form>
    </section>
@endsection
