import { FormEvent, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AuthLayout from './AuthLayout';

export default function ForgotPassword() {
    const { errors } = usePage().props as unknown as { errors: Record<string, string> };
    const [email, setEmail] = useState('');
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.post('/forgot-password', { email });
    };

    return (
        <>
            <Head title="Forgot password" />
            <AuthLayout title="Forgot password" heading="Reset your password" description="Enter your email and, if an account exists, we will send a reset link.">
                {errors.email && <div className="alert alert-error" role="alert">{errors.email}</div>}
                <form className="auth-form" method="POST" onSubmit={submit}>
                    <label className="auth-field"><span>Email address</span><input type="email" name="email" value={email} onChange={(event) => setEmail(event.target.value)} autoComplete="email" required autoFocus /></label>
                    <button className="button button-primary button-full" type="submit">Send reset link</button>
                </form>
                <div className="auth-links"><Link href="/login">Back to sign in</Link></div>
            </AuthLayout>
        </>
    );
}
