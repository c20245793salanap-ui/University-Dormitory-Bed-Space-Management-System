import { FormEvent, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import DormitoryLayout from '../Dormitory/Layout';

export default function Profile() {
    const { auth, errors } = usePage().props as unknown as {
        auth: { user: { name: string } };
        errors: Record<string, string>;
    };
    const [name, setName] = useState(auth.user.name);
    const [passwords, setPasswords] = useState({ current_password: '', password: '', password_confirmation: '' });

    const updateName = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.put('/settings/profile', { name });
    };
    const updatePassword = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.put('/settings/password', passwords);
    };

    return (
        <>
            <Head title="Profile Settings" />
            <DormitoryLayout>
                <div className="manage-intro"><div><p className="page-kicker">ACCOUNT</p><h2>Profile settings</h2><p className="muted">Update your account name or password.</p></div></div>
                <section className="panel settings-panel" aria-labelledby="profile-details-heading">
                    <div className="panel-heading"><div><p className="page-kicker">PROFILE</p><h2 id="profile-details-heading">Profile details</h2></div></div>
                    <form method="POST" onSubmit={updateName} className="record-form settings-form">
                        <label className="form-field" htmlFor="name"><span>Name <i>*</i></span><input id="name" name="name" type="text" value={name} onChange={(event) => setName(event.target.value)} autoComplete="name" maxLength={255} required autoFocus />{errors.name && <small className="field-error">{errors.name}</small>}</label>
                        <button className="button button-primary" type="submit">Save changes</button>
                    </form>
                </section>
                <section className="panel settings-panel" aria-labelledby="change-password-heading" style={{ marginTop: 16 }}>
                    <div className="panel-heading"><div><p className="page-kicker">SECURITY</p><h2 id="change-password-heading">Change password</h2></div></div>
                    <form method="POST" onSubmit={updatePassword} className="record-form settings-form">
                        {(['current_password', 'password', 'password_confirmation'] as const).map((field) => (
                            <label className="form-field" htmlFor={field} key={field}>
                                <span>{field === 'current_password' ? 'Current password' : field === 'password' ? 'New password' : 'Confirm new password'} <i>*</i></span>
                                <input id={field} name={field} type="password" value={passwords[field]} onChange={(event) => setPasswords((current) => ({ ...current, [field]: event.target.value }))} autoComplete={field === 'current_password' ? 'current-password' : 'new-password'} minLength={field === 'current_password' ? undefined : 8} required />
                                {errors[field] && <small className="field-error">{errors[field]}</small>}
                            </label>
                        ))}
                        <button className="button button-primary" type="submit">Update password</button>
                    </form>
                </section>
            </DormitoryLayout>
        </>
    );
}
