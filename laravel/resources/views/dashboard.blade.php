<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183d34">
    <title>Residence Overview | {{ config('app.name', 'Dormitory') }}</title>
    <link rel="stylesheet" href="{{ asset('css/dormitory.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="{{ route('home') }}" aria-label="Residence overview">
                <span class="brand-mark">R</span>
                <span class="brand-copy">Residence<span>SPACE MANAGEMENT</span></span>
            </a>

            <div class="nav-group">
                <p class="nav-caption">WORKSPACE</p>
                <a class="nav-link is-active" href="#overview"><span class="nav-index">01</span>Overview</a>
                <a class="nav-link" href="#rooms"><span class="nav-index">02</span>Room inventory</a>
                <a class="nav-link" href="#contracts"><span class="nav-index">03</span>Contracts</a>
            </div>

            <div class="sidebar-bottom">
                <div class="connection-state"><span class="connection-dot"></span>Database connected</div>
                <p>{{ strtoupper(config('database.default')) }} · LIVE DATA</p>
            </div>
        </aside>

        <div class="main-panel">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="sidebar" data-menu-toggle>Menu</button>
                <div class="breadcrumb"><span>Residence</span><span class="breadcrumb-divider">/</span><strong>Overview</strong></div>
                <div class="topbar-meta"><span class="today-label">{{ now()->format('D, M j') }}</span><span class="profile-mark" aria-label="Dormitory management">DM</span></div>
            </header>

            <main id="overview" class="content-wrap">
                <section class="page-heading">
                    <div>
                        <p class="eyebrow">UNIVERSITY HOUSING · {{ now()->format('l, F j, Y') }}</p>
                        <h1>Residence overview</h1>
                        <p class="page-subtitle">A clear view of rooms, bed availability, and lease activity.</p>
                    </div>
                    <a class="text-action" href="#rooms">View room inventory <span aria-hidden="true">↘</span></a>
                </section>

                <section class="overview-grid" aria-label="Occupancy overview">
                    <article class="occupancy-panel">
                        <div class="occupancy-heading">
                            <div>
                                <p class="panel-kicker">BED SPACE OCCUPANCY</p>
                                <h2>Campus capacity</h2>
                            </div>
                            <span class="occupancy-stamp">CURRENT</span>
                        </div>
                        <div class="occupancy-main">
                            <div class="occupancy-number">{{ $occupancyRate }}<span>%</span></div>
                            <div class="occupancy-copy">
                                <strong>{{ number_format($occupiedBeds) }} of {{ number_format($totalBeds) }} beds occupied</strong>
                                <span>{{ number_format($availableBeds) }} bed spaces currently available</span>
                            </div>
                        </div>
                        <div class="occupancy-track" role="progressbar" aria-label="Bed occupancy" aria-valuenow="{{ $occupancyRate }}" aria-valuemin="0" aria-valuemax="100">
                            <span style="width: {{ $occupancyRate }}%"></span>
                        </div>
                        <div class="occupancy-foot"><span>0%</span><span>100% capacity</span></div>
                        <div class="occupancy-decoration" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                    </article>

                    <div class="metric-stack">
                        <article class="metric-card metric-lime">
                            <div class="metric-top"><span>BUILDINGS</span><span class="metric-mark">B</span></div>
                            <div class="metric-value">{{ number_format($buildingCount) }}</div>
                            <p>residential locations</p>
                        </article>
                        <article class="metric-card metric-white">
                            <div class="metric-top"><span>ROOMS</span><span class="metric-mark">R</span></div>
                            <div class="metric-value">{{ number_format($roomCount) }}</div>
                            <p>rooms in the inventory</p>
                        </article>
                        <article class="metric-card metric-coral">
                            <div class="metric-top"><span>ACTIVE CONTRACTS</span><span class="metric-mark">C</span></div>
                            <div class="metric-value">{{ number_format($activeContractCount) }}</div>
                            <p>{{ number_format($pendingContractCount) }} awaiting sign-off</p>
                        </article>
                    </div>
                </section>

                <section class="details-grid">
                    <section class="building-section" aria-labelledby="buildings-title">
                        <div class="section-heading">
                            <div>
                                <p class="eyebrow">THE CAMPUS</p>
                                <h2 id="buildings-title">Buildings</h2>
                            </div>
                            <span class="count-label">{{ str_pad((string) $buildings->count(), 2, '0', STR_PAD_LEFT) }} LOCATIONS</span>
                        </div>
                        @forelse ($buildings as $building)
                            <a class="building-row" href="#rooms" data-building-filter="{{ strtolower($building->name) }}">
                                <span class="building-monogram">{{ strtoupper(substr($building->name, 0, 1)) }}</span>
                                <span class="building-name">{{ $building->name }}<small>{{ $building->dorm_rooms_count }} {{ \Illuminate\Support\Str::plural('room', $building->dorm_rooms_count) }}</small></span>
                                <span class="building-arrow" aria-hidden="true">↗</span>
                            </a>
                        @empty
                            <div class="empty-state compact-empty"><strong>No buildings yet</strong><span>Building records will appear here when added.</span></div>
                        @endforelse
                    </section>

                    <section class="contracts-section" id="contracts" aria-labelledby="contracts-title">
                        <div class="section-heading">
                            <div>
                                <p class="eyebrow">LEASE ACTIVITY</p>
                                <h2 id="contracts-title">Recent contracts</h2>
                            </div>
                            <span class="count-label">{{ $recentContracts->count() }} RECENT</span>
                        </div>
                        @forelse ($recentContracts as $contract)
                            <article class="contract-row">
                                <span class="contract-date">{{ $contract->start_date->format('d') }}<small>{{ $contract->start_date->format('M') }}</small></span>
                                <span class="contract-description">
                                    <strong>{{ $contract->bedSlot->dormRoom->dormBuilding->name }} · Room {{ $contract->bedSlot->dormRoom->room_number }}</strong>
                                    <small>Bed {{ chr(64 + $contract->bedSlot->slot_number) }} · {{ $contract->start_date->format('M j, Y') }}</small>
                                </span>
                                <span class="status-pill status-{{ $contract->status }}">{{ ucfirst($contract->status) }}</span>
                            </article>
                        @empty
                            <div class="empty-state compact-empty"><strong>No contracts yet</strong><span>New lease activity will appear here.</span></div>
                        @endforelse
                    </section>
                </section>

                <section class="rooms-section" id="rooms" aria-labelledby="rooms-title">
                    <div class="section-heading rooms-heading">
                        <div>
                            <p class="eyebrow">ROOM DIRECTORY</p>
                            <h2 id="rooms-title">Room inventory</h2>
                        </div>
                        <div class="room-tools">
                            <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" placeholder="Search rooms or buildings" aria-label="Search rooms or buildings" data-room-search></label>
                            <div class="filter-group" role="group" aria-label="Filter rooms">
                                <button class="filter-button is-selected" type="button" data-room-filter="all">All</button>
                                <button class="filter-button" type="button" data-room-filter="available">Available</button>
                                <button class="filter-button" type="button" data-room-filter="full">Full</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="room-table">
                            <thead>
                                <tr><th>ROOM</th><th>BUILDING</th><th>FLOOR</th><th>BED SPACES</th><th>AVAILABILITY</th><th>STATUS</th></tr>
                            </thead>
                            <tbody data-room-table>
                                @forelse ($rooms as $room)
                                    <tr data-room-row data-room-state="{{ $room->available_bed_slots_count > 0 ? 'available' : 'full' }}" data-search-text="{{ strtolower($room->room_number.' '.$room->dormBuilding->name) }}">
                                        <td><span class="room-number">{{ $room->room_number }}</span><small class="room-type">{{ ucfirst($room->room_type) }}</small></td>
                                        <td><span class="building-cell">{{ $room->dormBuilding->name }}</span></td>
                                        <td><span class="floor-cell">{{ $room->floor_number }}</span></td>
                                        <td><span class="bed-count">{{ $room->occupied_bed_slots_count }}<small> / {{ $room->bed_slots_count }}</small></span></td>
                                        <td>
                                            <div class="availability-cell">
                                                <div class="mini-track"><span style="width: {{ $room->occupancy_percent }}%"></span></div>
                                                <small>{{ $room->available_bed_slots_count }} open</small>
                                            </div>
                                        </td>
                                        <td><span class="room-status status-{{ $room->status }}"><i></i>{{ ucfirst($room->status) }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><strong>No rooms in the inventory</strong><span>Room records will appear here when added.</span></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="no-results" data-no-results hidden>No rooms match your search.</div>
                    </div>
                    <div class="table-foot"><span>Showing {{ $rooms->count() }} of {{ $roomCount }} rooms</span><span>Updated {{ now()->format('g:i A') }}</span></div>
                </section>

                <footer class="page-footer"><span>Residence operations</span><span>University housing · {{ now()->format('Y') }}</span></footer>
            </main>
        </div>
    </div>

    <script>
        const searchInput = document.querySelector('[data-room-search]');
        const roomRows = [...document.querySelectorAll('[data-room-row]')];
        const filterButtons = [...document.querySelectorAll('[data-room-filter]')];
        const noResults = document.querySelector('[data-no-results]');
        let activeRoomFilter = 'all';

        function filterRooms() {
            const searchTerm = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            roomRows.forEach((row) => {
                const matchesSearch = row.dataset.searchText.includes(searchTerm);
                const matchesFilter = activeRoomFilter === 'all' || row.dataset.roomState === activeRoomFilter;
                const isVisible = matchesSearch && matchesFilter;

                row.hidden = !isVisible;
                visibleCount += Number(isVisible);
            });

            noResults.hidden = visibleCount > 0 || roomRows.length === 0;
        }

        searchInput.addEventListener('input', filterRooms);
        filterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                activeRoomFilter = button.dataset.roomFilter;
                filterButtons.forEach((filterButton) => filterButton.classList.toggle('is-selected', filterButton === button));
                filterRooms();
            });
        });

        document.querySelectorAll('[data-building-filter]').forEach((buildingLink) => {
            buildingLink.addEventListener('click', () => {
                searchInput.value = buildingLink.dataset.buildingFilter;
                activeRoomFilter = 'all';
                filterButtons.forEach((button) => button.classList.toggle('is-selected', button.dataset.roomFilter === 'all'));
                filterRooms();
            });
        });

        const menuToggle = document.querySelector('[data-menu-toggle]');
        const sidebar = document.querySelector('#sidebar');

        menuToggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });

        sidebar.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                sidebar.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });
    </script>
</body>
</html>
