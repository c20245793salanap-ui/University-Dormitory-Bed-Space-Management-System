<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('app', [
            'page' => 'login',
            'pageProps' => [
                'page' => 'login',
                'status' => session('status'),
                'old' => old(),
                'errors' => session('errors')?->getBag('default')?->toArray() ?? [],
            ],
        ]);
    }

    public function register(): View
    {
        return view('app', [
            'page' => 'register',
            'pageProps' => [
                'page' => 'register',
                'old' => old(),
                'errors' => session('errors')?->getBag('default')?->toArray() ?? [],
            ],
        ]);
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Enter your name.',
            'email.unique' => 'An account already uses this email address.',
            'password.min' => 'Your password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        User::query()->create($attributes);

        return redirect()->route('login')->with('status', 'Account created. You can now log in.');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'password.required' => 'Enter your password.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function requestPasswordReset(): View
    {
        return view('app', [
            'page' => 'forgot-password',
            'pageProps' => [
                'page' => 'forgot-password',
                'status' => session('status'),
                'old' => old(),
                'errors' => session('errors')?->getBag('default')?->toArray() ?? [],
            ],
        ]);
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
        ]);

        $status = Password::sendResetLink($attributes);

        if ($status === 'passwords.throttled') {
            throw ValidationException::withMessages([
                'email' => 'Please wait before requesting another reset link.',
            ]);
        }

        return back()->with('status', 'If an account exists for that email, a reset link has been sent.');
    }

    public function resetPassword(Request $request, string $token): View
    {
        return view('app', [
            'page' => 'reset-password',
            'pageProps' => [
                'page' => 'reset-password',
                'token' => $token,
                'email' => $request->query('email'),
                'old' => old(),
                'errors' => session('errors')?->getBag('default')?->toArray() ?? [],
            ],
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Your password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $status = Password::reset($attributes, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        return redirect()->route('login')->with('status', 'Password reset. You can now log in.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
