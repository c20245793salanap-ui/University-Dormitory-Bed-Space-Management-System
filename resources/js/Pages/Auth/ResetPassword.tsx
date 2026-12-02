import { FormEvent, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AuthLayout from './AuthLayout';

type Props = { token: string; email: string };

export default function ResetPassword(props: Props) {
    const { errors } = usePage().props as unknown as { errors: Record<string, string> };
    const [values, setValues] = useState({ email: props.email, password: '', password_confirmation: '' });
    const update = (name: keyof typeof values, value: string) => setValues((current) => ({ ...current, [name]: value }));
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.post('/reset-password', { token: props.token, ...values });
    };

    return (
        <>
            <Head title="Choose a new password" />
            <AuthLayout title="Choose a new password" heading="Choose a new password" description="Set a new password for your Dormwise account.">
                {Object.values(errors).map((error) => <div className="alert alert-error" role="alert" key={error}>{error}</div>)}
                <form className="auth-form" method="POST" onSubmit={submit}>
                    <input type="hidden" name="token" value={props.token} />
                    <label className="auth-field"><span>Email address</span><input type="email" name="email" value={values.email} onChange={(event) => update('email', event.target.value)} autoComplete="email" required autoFocus /></label>
                    <label className="auth-field"><span>New password</span><input type="password" name="password" value={values.password} onChange={(event) => update('password', event.target.value)} autoComplete="new-password" minLength={8} required /></label>
                    <label className="auth-field"><span>Confirm new password</span><input type="password" name="password_confirmation" value={values.password_confirmation} onChange={(event) => update('password_confirmation', event.target.value)} autoComplete="new-password" minLength={8} required /></label>
                    <button className="button button-primary button-full" type="submit">Save new password</button>
                </form>
            </AuthLayout>
        </>
    );
}
