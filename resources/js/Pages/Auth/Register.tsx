import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AuthLayout from './AuthLayout';

export default function Register() {
    const { errors } = usePage().props as unknown as { errors: Record<string, string> };
    const [values, setValues] = useState({ name: '', email: '', password: '', password_confirmation: '' });
    const update = (name: keyof typeof values, value: string) => setValues((current) => ({ ...current, [name]: value }));
    return (
        <>
            <Head title="Create account" />
            <AuthLayout title="Create account" heading="Create an account" description="Register to access the dormitory management workspace.">
                {Object.entries(errors).length > 0 && (
                    <div className="alert alert-error" role="alert">
                        <ul>{Object.values(errors).map((error) => <li key={error}>{error}</li>)}</ul>
                    </div>
                )}
                <form className="auth-form" method="POST" onSubmit={(event) => {
                    event.preventDefault();
                    router.post('/register', values);
                }}>
                    <label className="auth-field"><span>Name</span><input type="text" name="name" value={values.name} onChange={(event) => update('name', event.target.value)} autoComplete="name" maxLength={255} required autoFocus /></label>
                    <label className="auth-field"><span>Email address</span><input type="email" name="email" value={values.email} onChange={(event) => update('email', event.target.value)} autoComplete="email" maxLength={255} required /></label>
                    <label className="auth-field"><span>Password</span><input type="password" name="password" value={values.password} onChange={(event) => update('password', event.target.value)} autoComplete="new-password" minLength={8} required /></label>
                    <label className="auth-field"><span>Confirm password</span><input type="password" name="password_confirmation" value={values.password_confirmation} onChange={(event) => update('password_confirmation', event.target.value)} autoComplete="new-password" minLength={8} required /></label>
                    <button className="button button-primary button-full" type="submit">Create account</button>
                </form>
                <div className="auth-links"><span>Already registered? <Link href="/login">Sign in</Link></span></div>
            </AuthLayout>
        </>
    );
}
