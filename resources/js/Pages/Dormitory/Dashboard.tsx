import { Head, Link, usePage } from '@inertiajs/react';
import DormitoryLayout from './Layout';

type Contract = {
    id: number;
    lease_status: string;
    student: { student_name: string };
    bed_slot: {
        bed_slot: string;
        dorm_room: {
            room_number: string;
            dorm_building: { building_name: string };
        };
    };
};

type Props = {
    buildingCount: number;
    roomCount: number;
    studentCount: number;
    totalBeds: number;
    occupiedBeds: number;
    availableBeds: number;
    occupancyRate: number;
    activeContracts: number;
    totalPaid: number | string;
    recentContracts: Contract[];
};

export default function Dashboard(props: Props) {
    const { auth } = usePage().props as unknown as {
        auth: { user: { name: string; is_admin: boolean } };
    };

    return (
        <>
            <Head title="Overview" />
            <DormitoryLayout>
                <div className="welcome-row">
                    <div>
                        <p className="page-kicker">YOUR HOUSING AT A GLANCE</p>
                        <h2>Welcome to your dormitory dashboard</h2>
                        <p className="muted">Keep track of students, bed availability, and active leases in one place.</p>
                    </div>
                    {auth.user.is_admin && (
                        <Link className="button button-primary" href="/contracts">
                            <span aria-hidden="true">＋</span> Manage contracts
                        </Link>
                    )}
                </div>

                <div className="stats-grid">
                    <StatCard label="Buildings" value={props.buildingCount} caption="Residence buildings" />
                    <StatCard label="Rooms" value={props.roomCount} caption="Across all buildings" />
                    <StatCard label="Students" value={props.studentCount} caption="Registered residents" />
                    <StatCard label="Available beds" value={props.availableBeds} caption={`${props.occupiedBeds} of ${props.totalBeds} beds occupied`} />
                </div>

                <div className="dashboard-grid">
                    <section className="panel occupancy-panel">
                        <div className="panel-heading">
                            <div><p className="page-kicker">CAPACITY</p><h2>Bed occupancy</h2></div>
                            <span className="occupancy-value">{props.occupancyRate}%</span>
                        </div>
                        <div className="progress-track" role="progressbar" aria-valuenow={props.occupancyRate} aria-valuemin={0} aria-valuemax={100}>
                            <span className="progress-bar" style={{ width: `${props.occupancyRate}%` }} />
                        </div>
                        <div className="occupancy-legend">
                            <span><i className="legend-dot legend-occupied" /> Occupied <strong>{props.occupiedBeds}</strong></span>
                            <span><i className="legend-dot legend-vacant" /> Vacant <strong>{props.availableBeds}</strong></span>
                        </div>
                        <div className="metric-strip">
                            <div><span className="metric-caption">Active contracts</span><strong>{props.activeContracts}</strong></div>
                            <div><span className="metric-caption">Payments recorded</span><strong>{Number(props.totalPaid).toFixed(2)}</strong></div>
                        </div>
                    </section>

                    <section className="panel recent-panel">
                        <div className="panel-heading">
                            <div><p className="page-kicker">LATEST ACTIVITY</p><h2>Recent contracts</h2></div>
                            {auth.user.is_admin && <Link className="text-link" href="/contracts">View all →</Link>}
                        </div>
                        {props.recentContracts.length === 0 ? (
                            <div className="empty-state">
                                <span className="empty-icon" aria-hidden="true">▣</span>
                                <strong>No contracts yet</strong>
                                <span>New leases will appear here.</span>
                            </div>
                        ) : (
                            <div className="recent-list">
                                {props.recentContracts.map((contract) => (
                                    <div className="recent-item" key={contract.id}>
                                        <span className="resident-avatar">{contract.student.student_name.charAt(0)}</span>
                                        <div className="recent-detail">
                                            <strong>{contract.student.student_name}</strong>
                                            <span>
                                                {contract.bed_slot.dorm_room.dorm_building.building_name} · Room {contract.bed_slot.dorm_room.room_number} · Bed {contract.bed_slot.bed_slot}
                                            </span>
                                        </div>
                                        <span className={`badge badge-${contract.lease_status.toLowerCase()}`}>{contract.lease_status}</span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>

                {auth.user.is_admin && (
                    <section className="quick-actions">
                        <div>
                            <p className="page-kicker">GET STARTED</p>
                            <h2>Manage your residence</h2>
                            <p className="muted">Keep your normalized records connected and up to date.</p>
                        </div>
                        <div className="action-links">
                            <Link href="/students">Add a student <span aria-hidden="true">→</span></Link>
                            <Link href="/bed-slots">Update bed availability <span aria-hidden="true">→</span></Link>
                            <Link href="/buildings">Manage buildings <span aria-hidden="true">→</span></Link>
                        </div>
                    </section>
                )}
            </DormitoryLayout>
        </>
    );
}

function StatCard({ label, value, caption }: { label: string; value: number; caption: string }) {
    return (
        <article className="stat-card">
            <div className="stat-heading"><span>{label}</span></div>
            <strong>{value.toLocaleString()}</strong>
            <small>{caption}</small>
        </article>
    );
}

