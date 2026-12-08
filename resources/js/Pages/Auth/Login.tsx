import { FormEvent, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AuthLayout from './AuthLayout';

export default function Login() {
    const { errors, old } = usePage().props as unknown as {
        errors: Record<string, string>;
        old: { email?: string; remember?: boolean };
    };
    const [email, setEmail] = useState(old?.email ?? '');
    const [password, setPassword] = useState('');
    const [remember, setRemember] = useState(Boolean(old?.remember));
    const [processing, setProcessing] = useState(false);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.post('/login', { email, password, remember: remember ? '1' : '' }, {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <>
            <Head title="Sign in" />
            <AuthLayout className="auth-page-login" title="Sign in" heading="Welcome back" description="Sign in to manage university housing.">
                {errors.email && <div className="alert alert-error" role="alert">{errors.email}</div>}
                <form className="auth-form" method="POST" onSubmit={submit}>
                    <label className="auth-field">
                        <span>Email address</span>
                        <input id="email" type="email" name="email" value={email} onChange={(event) => setEmail(event.target.value)} placeholder="name@example.com" autoComplete="email" required autoFocus />
                    </label>
                    <label className="auth-field">
                        <span>Password</span>
                        <input type="password" name="password" value={password} onChange={(event) => setPassword(event.target.value)} autoComplete="current-password" required />
                    </label>
                    <label className="auth-remember">
                        <input type="checkbox" name="remember" value="1" checked={remember} onChange={(event) => setRemember(event.target.checked)} />
                        <span>Remember me</span>
                    </label>
                    <button className="button button-primary button-full" type="submit" disabled={processing}>
                        {processing ? 'Signing in…' : 'Sign in'}
                    </button>
                </form>
                <div className="auth-links">
                    <Link href="/forgot-password">Forgot your password?</Link>
                    <span>New to Dormwise? <Link href="/register">Create an account</Link></span>
                </div>
            </AuthLayout>
        </>
    );
}
