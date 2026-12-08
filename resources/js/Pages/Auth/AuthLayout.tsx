import { Link, usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useState } from 'react';

type Props = {
    title: string;
    heading: string;
    description: string;
    children: ReactNode;
    className?: string;
};

export default function AuthLayout({ title, heading, description, children, className }: Props) {
    const { flash } = usePage().props as unknown as {
        flash: { status?: string };
    };
    const [dark, setDark] = useState(false);

    useEffect(() => {
        const isDark = window.localStorage.getItem('dormwise-theme') === 'dark';
        setDark(isDark);
        document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
    }, []);

    const toggleTheme = () => {
        const next = !dark;
        setDark(next);
        document.documentElement.dataset.theme = next ? 'dark' : 'light';
        window.localStorage.setItem('dormwise-theme', next ? 'dark' : 'light');
    };

    return (
        <main className={`auth-page ${className ?? ''}`}>
            <section className="auth-card">
                <div className="auth-theme-control">
                    <button className="theme-toggle" type="button" onClick={toggleTheme}>
                        {dark ? 'Light mode' : 'Dark mode'}
                    </button>
                </div>
                <Link className="auth-brand" href="/login">
                    <strong>Dormwise</strong>
                    <small>UNIVERSITY HOUSING</small>
                </Link>
                <div className="auth-heading">
                    <h1>{heading}</h1>
                    <p>{description}</p>
                </div>
                {flash.status && <div className="alert alert-success" role="status">{flash.status}</div>}
                {children}
            </section>
        </main>
    );
}
