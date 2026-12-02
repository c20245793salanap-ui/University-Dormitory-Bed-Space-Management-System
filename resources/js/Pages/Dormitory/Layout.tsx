import { Link, router, usePage } from '@inertiajs/react';
import { ReactNode, useState } from 'react';

export default function DormitoryLayout({ children }: { children: ReactNode }) {
    const { auth, flash } = usePage().props as unknown as {
        auth: { user: { name: string; is_admin: boolean } };
        flash: { success?: string; error?: string };
    };
    const [dark, setDark] = useState(document.documentElement.dataset.theme === 'dark');

    const toggleTheme = () => {
        const next = !dark;
        setDark(next);
        document.documentElement.dataset.theme = next ? 'dark' : 'light';
        window.localStorage.setItem('dormwise-theme', next ? 'dark' : 'light');
    };

    const logout = () => router.post('/logout');

    return (
        <div className="app-shell">
            <aside className="sidebar">
                <Link className="brand" href="/"><strong>Dormwise</strong></Link>
                <nav className="side-nav" aria-label="Main navigation">
                    <Link className="nav-link" href="/">Overview</Link>
                    {auth.user.is_admin && (
                        <>
                            <Link className="nav-link" href="/students">Students</Link>
                            <Link className="nav-link" href="/buildings">Buildings</Link>
                            <Link className="nav-link" href="/rooms">Rooms</Link>
                            <Link className="nav-link" href="/bed-slots">Bed slots</Link>
                            <Link className="nav-link" href="/contracts">Contracts</Link>
                        </>
                    )}
                    <Link className="nav-link" href="/settings/profile">Settings</Link>
                </nav>
            </aside>
            <main className="main-panel">
                <header className="topbar">
                    <div><span className="eyebrow">UNIVERSITY HOUSING</span><h1>Dormitory overview</h1></div>
                    <div className="topbar-actions">
                        <button className="theme-toggle" type="button" onClick={toggleTheme}>{dark ? 'Light mode' : 'Dark mode'}</button>
                        <span className="user-name">{auth.user.name}</span>
                        {auth.user.is_admin && <span className="badge badge-active">Admin</span>}
                        <button className="button button-quiet" type="button" onClick={logout}>Log out</button>
                    </div>
                </header>
                <section className="page-content">
                    {flash.success && <div className="alert alert-success" role="status">{flash.success}</div>}
                    {flash.error && <div className="alert alert-error" role="alert">{flash.error}</div>}
                    {children}
                </section>
            </main>
        </div>
    );
}
