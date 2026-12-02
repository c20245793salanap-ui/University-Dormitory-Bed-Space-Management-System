import React, { useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';

type Props = {
    page: 'home' | 'rooms' | 'contracts' | 'login' | 'register' | 'forgot-password' | 'reset-password';
    status?: string;
    token?: string;
    email?: string;
    role?: string;
    old?: Record<string, string>;
    errors?: Record<string, string[]>;
    initialData?: Overview;
};

type Overview = {
    occupiedBeds: number;
    totalBeds: number;
    availableBeds: number;
    roomCount: number;
    buildingCount: number;
    activeContractCount: number;
    pendingContractCount: number;
    occupancyRate: number;
    rooms: Array<{
        dorm_building: { name: string };
        room_number: string;
        floor_number: number;
        occupied_bed_slots_count: number;
        bed_slots_count: number;
        available_bed_slots_count: number;
        status: string;
    }>;
    recentContracts: Array<{
        id: number;
        bed_slot: { slot_number: number; dorm_room: { room_number: string; dorm_building: { name: string } } };
        start_date: string;
        end_date: string | null;
        status: string;
    }>;
    user: { name: string; role: string };
};

const props = (window as unknown as { __APP_PROPS__: Props }).__APP_PROPS__;

function csrfToken(): string {
    return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
}

async function apiRequest<T>(url: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');
    if (options.method && options.method !== 'GET') {
        headers.set('X-CSRF-TOKEN', csrfToken());
    }

    const response = await fetch(url, { ...options, headers });
    if (!response.ok) {
        const body = await response.json().catch(() => ({ message: 'The request could not be completed.' }));
        throw new Error(body.message || 'The request could not be completed.');
    }

    return response.status === 204 ? (undefined as T) : response.json();
}

function Brand({ href = '/' }: { href?: string }) {
    return (
        <a className="brand" href={href}>
            <span className="brand-mark">D</span>
            <span>Dormitory<span className="brand-subtitle">BED SPACE MANAGEMENT</span></span>
        </a>
    );
}

function Home() {
    const [data, setData] = useState<Overview | null>(props.initialData ?? null);
    const [search, setSearch] = useState('');

    useEffect(() => {
        fetch('/api/home', { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .then(setData);
    }, []);

    const filteredRooms = useMemo(() => {
        const term = search.trim().toLowerCase();
        return data?.rooms.filter((room) =>
            `${room.dorm_building.name} ${room.room_number}`.toLowerCase().includes(term),
        ) ?? [];
    }, [data, search]);

    if (!data) {
        return <main className="page-container"><p>Loading dormitory overview...</p></main>;
    }

    return (
        <>
            <header className="site-header">
                <div className="header-inner">
                    <Brand />
                    <nav className="main-nav" aria-label="Main navigation">
                        <a className="active" href="/">Overview</a>
                        <a href="/rooms">Rooms</a>
                        <a href="/contracts">Contracts</a>
                    </nav>
                    <div className="account-actions">
                        <span className="account-name">{data.user.role === 'admin' ? `Admin - ${data.user.name}` : data.user.name}</span>
                        <form method="POST" action="/logout">
                            <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement).content} />
                            <button className="logout-button" type="submit">Log out</button>
                        </form>
                    </div>
                </div>
            </header>

            <main className="page-container">
                <section className="page-heading" id="summary">
                    <div>
                        <p className="eyebrow">{new Intl.DateTimeFormat('en', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }).format(new Date())}</p>
                        <h1>Dormitory overview</h1>
                        <p className="intro">See bed availability, rooms, and current contracts.</p>
                    </div>
                    <span className="welcome-label">Signed in as {data.user.name}</span>
                </section>

                <section className="summary-grid" aria-label="Dormitory summary">
                    <article className="summary-item summary-occupied"><span>Occupied beds</span><strong>{data.occupiedBeds} <small>/ {data.totalBeds}</small></strong><p>{data.occupancyRate}% of active bed spaces</p></article>
                    <article className="summary-item"><span>Available beds</span><strong>{data.availableBeds}</strong><p>ready for assignment</p></article>
                    <article className="summary-item"><span>Rooms</span><strong>{data.roomCount}</strong><p>in {data.buildingCount} buildings</p></article>
                    <article className="summary-item"><span>Contracts</span><strong>{data.activeContractCount}</strong><p>{data.pendingContractCount} pending sign-off</p></article>
                </section>

                <section className="content-section" id="rooms">
                    <div className="section-heading">
                        <div><p className="eyebrow">ROOM DIRECTORY</p><h2>Rooms and bed spaces</h2></div>
                        <label className="search-field"><span aria-hidden="true">Search</span><input type="search" placeholder="Room or building" aria-label="Search rooms" value={search} onChange={(event) => setSearch(event.target.value)} /></label>
                    </div>
                    <div className="table-scroll">
                        <table><thead><tr><th>Building</th><th>Room</th><th>Floor</th><th>Occupied</th><th>Available</th><th>Room status</th></tr></thead>
                            <tbody>{filteredRooms.length ? filteredRooms.map((room) => (
                                <tr key={`${room.dorm_building.name}-${room.room_number}`}><td>{room.dorm_building.name}</td><td className="room-number">{room.room_number}</td><td>{room.floor_number}</td><td>{room.occupied_bed_slots_count} / {room.bed_slots_count}</td><td>{room.available_bed_slots_count}</td><td><span className={`status status-${room.status}`}>{room.status[0].toUpperCase() + room.status.slice(1)}</span></td></tr>
                            )) : <tr><td className="empty-row" colSpan={6}>{data.rooms.length ? 'No rooms match your search.' : 'No rooms have been added yet.'}</td></tr>}</tbody>
                        </table>
                    </div>
                </section>

                <section className="content-section contracts-section" id="contracts">
                    <div className="section-heading"><div><p className="eyebrow">LATEST ACTIVITY</p><h2>Recent contracts</h2></div><span className="subtle-count">{data.recentContracts.length} records</span></div>
                    <div className="table-scroll">
                        <table><thead><tr><th>Building</th><th>Room</th><th>Bed</th><th>Start date</th><th>End date</th><th>Status</th></tr></thead>
                            <tbody>{data.recentContracts.length ? data.recentContracts.map((contract) => (
                                <tr key={contract.id}><td>{contract.bed_slot.dorm_room.dorm_building.name}</td><td>{contract.bed_slot.dorm_room.room_number}</td><td>{String.fromCharCode(64 + contract.bed_slot.slot_number)}</td><td>{new Date(contract.start_date).toLocaleDateString('en', { month: 'short', day: 'numeric', year: 'numeric' })}</td><td>{contract.end_date ? new Date(contract.end_date).toLocaleDateString('en', { month: 'short', day: 'numeric', year: 'numeric' }) : 'Open ended'}</td><td><span className={`status status-${contract.status}`}>{contract.status[0].toUpperCase() + contract.status.slice(1)}</span></td></tr>
                            )) : <tr><td className="empty-row" colSpan={6}>No active or pending contracts.</td></tr>}</tbody>
                        </table>
                    </div>
                </section>
                <footer className="page-footer">University Dormitory Bed Space Management</footer>
            </main>
        </>
    );
}

type Room = {
    id: number;
    dorm_building_id: number;
    dorm_building?: { id: number; name: string; code: string };
    room_number: string;
    floor_number: number;
    capacity: number;
    room_type: string;
    status: string;
};

type Building = { id: number; code: string; name: string };

function SystemHeader({ active }: { active: 'home' | 'rooms' | 'contracts' }) {
    return (
        <header className="site-header">
            <div className="header-inner">
                <Brand />
                <nav className="main-nav" aria-label="Main navigation">
                    <a className={active === 'home' ? 'active' : ''} href="/">Overview</a>
                    <a className={active === 'rooms' ? 'active' : ''} href="/rooms">Rooms</a>
                    <a className={active === 'contracts' ? 'active' : ''} href="/contracts">Contracts</a>
                </nav>
                <div className="account-actions">
                    <span className="account-name">{props.role === 'admin' ? 'Administrator' : 'Staff'}</span>
                    <form method="POST" action="/logout">
                        <input type="hidden" name="_token" value={csrfToken()} />
                        <button className="logout-button" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </header>
    );
}

function RoomsPage() {
    const isAdmin = props.role === 'admin';
    const [rooms, setRooms] = useState<Room[]>([]);
    const [buildings, setBuildings] = useState<Building[]>([]);
    const [search, setSearch] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [editing, setEditing] = useState<Room | null>(null);

    const load = async () => {
        try {
            const response = await apiRequest<{ data: Room[] }>('/dorm-rooms');
            setRooms((response as unknown as { data: Room[] }).data);
            const dependencies = await apiRequest<{ data: { buildings: Building[] } }>('/dorm-rooms/create');
            setBuildings(dependencies.data.buildings);
        } catch (requestError) {
            setError(requestError instanceof Error ? requestError.message : 'Unable to load rooms.');
        }
    };

    useEffect(() => { void load(); }, []);

    const saveRoom = async (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setError('');
        setMessage('');
        const form = new FormData(event.currentTarget);
        const payload: Record<string, string | number> = {};
        form.forEach((value, key) => { payload[key] = String(value); });
        payload.capacity = Number(payload.capacity);
        payload.floor_number = Number(payload.floor_number);
        payload.dorm_building_id = Number(payload.dorm_building_id);

        try {
            if (editing) {
                await apiRequest<{ data: Room }>(`/dorm-rooms/${editing.id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                setMessage('Room updated.');
            } else {
                await apiRequest<{ data: Room }>('/dorm-rooms', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                setMessage('Room created.');
            }
            setEditing(null);
            await load();
        } catch (requestError) {
            setError(requestError instanceof Error ? requestError.message : 'Unable to save room.');
        }
    };

    const deleteRoom = async (room: Room) => {
        if (!window.confirm(`Delete room ${room.room_number}?`)) return;
        try {
            await apiRequest<void>(`/dorm-rooms/${room.id}`, { method: 'DELETE' });
            setMessage('Room deleted.');
            await load();
        } catch (requestError) {
            setError(requestError instanceof Error ? requestError.message : 'Unable to delete room.');
        }
    };

    const visibleRooms = rooms.filter((room) =>
        `${room.dorm_building?.name ?? ''} ${room.room_number}`.toLowerCase().includes(search.toLowerCase()),
    );

    return (
        <>
            <SystemHeader active="rooms" />
            <main className="page-container">
                <div className="page-heading"><div><p className="eyebrow">ROOM MANAGEMENT</p><h1>Rooms and bed spaces</h1><p className="intro">Add, update, and maintain dormitory rooms.</p></div>{isAdmin && <button className="primary-button compact-button" type="button" onClick={() => setEditing({} as Room)}>Add room</button>}</div>
                {message && <p className="status-banner">{message}</p>}
                {error && <p className="field-error banner-error">{error}</p>}
                {isAdmin && editing && (
                    <form className="management-form" onSubmit={saveRoom}>
                        <h2>{editing.id ? 'Edit room' : 'New room'}</h2>
                        <label>Building<select name="dorm_building_id" defaultValue={editing.dorm_building_id ?? ''} required><option value="" disabled>Select building</option>{buildings.map((building) => <option key={building.id} value={building.id}>{building.name}</option>)}</select></label>
                        <label>Room number<input name="room_number" defaultValue={editing.room_number ?? ''} required /></label>
                        <label>Floor<input name="floor_number" type="number" min="0" defaultValue={editing.floor_number ?? 1} required /></label>
                        <label>Bed capacity<input name="capacity" type="number" min="1" max="100" defaultValue={editing.capacity ?? 1} required /></label>
                        <label>Room type<select name="room_type" defaultValue={editing.room_type ?? 'shared'}><option value="single">Single</option><option value="double">Double</option><option value="shared">Shared</option></select></label>
                        <label>Status<select name="status" defaultValue={editing.status ?? 'active'}><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></select></label>
                        <div className="form-actions"><button className="secondary-button" type="button" onClick={() => setEditing(null)}>Cancel</button><button className="primary-button" type="submit">Save room</button></div>
                    </form>
                )}
                <div className="section-heading"><div><p className="eyebrow">ROOM DIRECTORY</p><h2>{rooms.length} rooms</h2></div><label className="search-field"><span>Search</span><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Room or building" /></label></div>
                <div className="table-scroll"><table><thead><tr><th>Building</th><th>Room</th><th>Floor</th><th>Beds</th><th>Type</th><th>Status</th>{isAdmin && <th>Actions</th>}</tr></thead><tbody>{visibleRooms.map((room) => (
                    <tr key={room.id}><td>{room.dorm_building?.name ?? 'Dormitory'}</td><td className="room-number">{room.room_number}</td><td>{room.floor_number}</td><td>{room.capacity}</td><td>{room.room_type}</td><td><span className={`status status-${room.status}`}>{room.status}</span></td>{isAdmin && <td><button className="text-button" type="button" onClick={() => setEditing(room)}>Edit</button><button className="text-button danger-button" type="button" onClick={() => void deleteRoom(room)}>Delete</button></td>}</tr>
                ))}{visibleRooms.length === 0 && <tr><td className="empty-row" colSpan={isAdmin ? 7 : 6}>No rooms found.</td></tr>}</tbody></table></div>
            </main>
        </>
    );
}

type Student = { id: number; student_number: string; first_name: string; last_name: string };
type BedSlot = { id: number; slot_number: number; dorm_room: { room_number: string; dorm_building?: { name: string } } };
type Contract = {
    id: number;
    student?: Student;
    bed_slot?: BedSlot;
    student_id: number;
    bed_slot_id: number;
    start_date: string;
    end_date?: string;
    monthly_rate: string;
    status: string;
};

function ContractsPage() {
    const isAdmin = props.role === 'admin';
    const [contracts, setContracts] = useState<Contract[]>([]);
    const [students, setStudents] = useState<Student[]>([]);
    const [bedSlots, setBedSlots] = useState<BedSlot[]>([]);
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [editing, setEditing] = useState<Contract | null>(null);

    const load = async () => {
        try {
            const response = await apiRequest<{ data: Contract[] }>('/dorm-contracts');
            setContracts((response as unknown as { data: Contract[] }).data);
            const dependencies = await apiRequest<{ data: { students: Student[]; bed_slots: BedSlot[] } }>('/dorm-contracts/create');
            setStudents(dependencies.data.students);
            setBedSlots(dependencies.data.bed_slots);
        } catch (requestError) {
            setError(requestError instanceof Error ? requestError.message : 'Unable to load contracts.');
        }
    };

    useEffect(() => { void load(); }, []);

    const saveContract = async (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setError('');
        setMessage('');
        const form = new FormData(event.currentTarget);
        const payload: Record<string, string> = {};
        form.forEach((value, key) => { payload[key] = String(value); });

        try {
            if (editing) {
                await apiRequest<{ data: Contract }>(`/dorm-contracts/${editing.id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                setMessage('Contract updated.');
            } else {
                await apiRequest<{ data: Contract }>('/dorm-contracts', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                setMessage('Contract created.');
            }
            setEditing(null);
            await load();
        } catch (requestError) {
            setError(requestError instanceof Error ? requestError.message : 'Unable to save contract.');
        }
    };

    return (
        <>
            <SystemHeader active="contracts" />
            <main className="page-container">
                <div className="page-heading"><div><p className="eyebrow">CONTRACT MANAGEMENT</p><h1>Student contracts</h1><p className="intro">Assign beds and track contract status.</p></div>{isAdmin && <button className="primary-button compact-button" type="button" onClick={() => setEditing({} as Contract)}>New contract</button>}</div>
                {message && <p className="status-banner">{message}</p>}
                {error && <p className="field-error banner-error">{error}</p>}
                {isAdmin && editing && (
                    <form className="management-form" onSubmit={saveContract}>
                        <h2>{editing.id ? 'Edit contract' : 'New contract'}</h2>
                        <label>Student<select name="student_id" defaultValue={editing.student_id ?? ''} required><option value="" disabled>Select student</option>{students.map((student) => <option key={student.id} value={student.id}>{student.student_number} - {student.first_name} {student.last_name}</option>)}</select></label>
                        <label>Bed slot<select name="bed_slot_id" defaultValue={editing.bed_slot_id ?? ''} required><option value="" disabled>Select available bed</option>{editing.bed_slot && <option value={editing.bed_slot_id}>{editing.bed_slot.dorm_room?.dorm_building?.name ?? 'Dormitory'} {editing.bed_slot.dorm_room?.room_number} - Bed {editing.bed_slot.slot_number}</option>}{bedSlots.map((slot) => <option key={slot.id} value={slot.id}>{slot.dorm_room?.dorm_building?.name ?? 'Dormitory'} {slot.dorm_room?.room_number} - Bed {slot.slot_number}</option>)}</select></label>
                        <label>Start date<input name="start_date" type="date" defaultValue={editing.start_date ?? ''} required /></label>
                        <label>End date<input name="end_date" type="date" defaultValue={editing.end_date ?? ''} /></label>
                        <label>Monthly rate<input name="monthly_rate" type="number" min="0" step="0.01" defaultValue={editing.monthly_rate ?? ''} required /></label>
                        <label>Status<select name="status" defaultValue={editing.status ?? 'pending'}><option value="pending">Pending</option><option value="active">Active</option>{editing.status === 'completed' && <option value="completed">Completed</option>}{editing.status === 'cancelled' && <option value="cancelled">Cancelled</option>}</select></label>
                        <label className="full-width">Notes<textarea name="notes" rows={3} /></label>
                        <div className="form-actions"><button className="secondary-button" type="button" onClick={() => setEditing(null)}>Cancel</button><button className="primary-button" type="submit">Save contract</button></div>
                    </form>
                )}
                <div className="table-scroll"><table><thead><tr><th>Student</th><th>Room</th><th>Bed</th><th>Start</th><th>End</th><th>Status</th></tr></thead><tbody>{contracts.map((contract) => (
                    <tr key={contract.id}><td>{contract.student ? `${contract.student.first_name} ${contract.student.last_name}` : 'Student'}</td><td>{contract.bed_slot?.dorm_room?.room_number ?? '-'}</td><td>{contract.bed_slot?.slot_number ? String.fromCharCode(64 + contract.bed_slot.slot_number) : '-'}</td><td>{contract.start_date}</td><td>{contract.end_date ?? 'Open ended'}</td><td>{isAdmin ? <button className="text-button" type="button" onClick={() => setEditing(contract)}><span className={`status status-${contract.status}`}>{contract.status}</span></button> : <span className={`status status-${contract.status}`}>{contract.status}</span>}</td></tr>
                ))}{contracts.length === 0 && <tr><td className="empty-row" colSpan={6}>No contracts found.</td></tr>}</tbody></table></div>
            </main>
        </>
    );
}

function Login() {
    const error = (field: string) => props.errors?.[field]?.[0];
    return (
        <main className="login-layout">
            <Brand href="/login" />
            <section className="login-panel" aria-labelledby="login-title">
                <p className="eyebrow">STAFF ACCESS</p><h1 id="login-title">Log in</h1><p className="login-intro">Sign in to manage rooms and bed space contracts.</p>
                {props.status && <p className="status-banner" role="status">{props.status}</p>}
                <form method="POST" action="/login" className="login-form">
                    <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement).content} />
                    <label htmlFor="email">Email address</label><input id="email" name="email" type="email" defaultValue={props.old?.email ?? ''} autoComplete="username" required autoFocus />{error('email') && <span className="field-error">{error('email')}</span>}
                    <label htmlFor="password">Password</label><input id="password" name="password" type="password" autoComplete="current-password" required />{error('password') && <span className="field-error">{error('password')}</span>}
                    <label className="remember-option" htmlFor="remember"><input id="remember" name="remember" type="checkbox" value="1" /><span>Keep me signed in</span></label>
                    <a className="password-link" href="/forgot-password">Forgot password?</a><button className="primary-button" type="submit">Log in</button>
                </form>
                <p className="login-footnote">Need an account? <a href="/register">Create account</a><br />Only create accounts for trusted staff.</p>
            </section>
        </main>
    );
}

function Register() {
    const error = (field: string) => props.errors?.[field]?.[0];
    return (
        <main className="login-layout">
            <Brand href="/login" />
            <section className="login-panel" aria-labelledby="register-title">
                <p className="eyebrow">STAFF ACCESS</p><h1 id="register-title">Create account</h1><p className="login-intro">Create a staff account to manage dormitory records.</p>
                <form method="POST" action="/register" className="login-form">
                    <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement).content} />
                    <label htmlFor="name">Full name</label><input id="name" name="name" type="text" defaultValue={props.old?.name ?? ''} autoComplete="name" required autoFocus />{error('name') && <span className="field-error">{error('name')}</span>}
                    <label htmlFor="email">Email address</label><input id="email" name="email" type="email" defaultValue={props.old?.email ?? ''} autoComplete="username" required />{error('email') && <span className="field-error">{error('email')}</span>}
                    <label htmlFor="password">Password</label><input id="password" name="password" type="password" autoComplete="new-password" required /><small className="password-hint">Use at least 8 characters.</small>{error('password') && <span className="field-error">{error('password')}</span>}
                    <label htmlFor="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autoComplete="new-password" required />
                    <button className="primary-button" type="submit">Create account</button>
                </form>
                <p className="login-footnote">Already have an account? <a href="/login">Log in</a></p>
            </section>
        </main>
    );
}

function ForgotPassword() {
    const error = (field: string) => props.errors?.[field]?.[0];
    return (
        <main className="login-layout"><Brand href="/login" /><section className="login-panel" aria-labelledby="forgot-title">
            <p className="eyebrow">STAFF ACCESS</p><h1 id="forgot-title">Reset password</h1><p className="login-intro">Enter your email to request a password reset link.</p>
            {props.status && <p className="status-banner" role="status">{props.status}</p>}
            <form method="POST" action="/forgot-password" className="login-form">
                <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement).content} />
                <label htmlFor="email">Email address</label><input id="email" name="email" type="email" defaultValue={props.old?.email ?? ''} autoComplete="username" required autoFocus />{error('email') && <span className="field-error">{error('email')}</span>}<button className="primary-button" type="submit">Send reset link</button>
            </form><p className="login-footnote"><a href="/login">Back to log in</a></p>
        </section></main>
    );
}

function ResetPassword() {
    const error = (field: string) => props.errors?.[field]?.[0];
    return (
        <main className="login-layout"><Brand href="/login" /><section className="login-panel" aria-labelledby="reset-title">
            <p className="eyebrow">STAFF ACCESS</p><h1 id="reset-title">Choose a new password</h1>
            <form method="POST" action="/reset-password" className="login-form">
                <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement).content} />
                <input type="hidden" name="token" value={props.token ?? ''} />
                <label htmlFor="email">Email address</label><input id="email" name="email" type="email" defaultValue={props.email ?? ''} autoComplete="username" required />
                <label htmlFor="password">Password</label><input id="password" name="password" type="password" autoComplete="new-password" required />
                <label htmlFor="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autoComplete="new-password" required />
                <button className="primary-button" type="submit">Reset password</button>
            </form>
        </section></main>
    );
}

const pages = { home: Home, rooms: RoomsPage, contracts: ContractsPage, login: Login, register: Register, 'forgot-password': ForgotPassword, 'reset-password': ResetPassword };
createRoot(document.getElementById('root')!).render(<React.StrictMode>{React.createElement(pages[props.page])}</React.StrictMode>);
