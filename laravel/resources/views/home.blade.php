<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173c33">
    <title>Dormitory Overview | {{ config('app.name', 'Dormitory') }}</title>
    <link rel="stylesheet" href="{{ asset('css/dormitory-simple.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">D</span>
                <span>Dormitory<span class="brand-subtitle">BED SPACE MANAGEMENT</span></span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a class="active" href="#summary">Overview</a>
                <a href="#rooms">Rooms</a>
                <a href="#contracts">Contracts</a>
            </nav>
            <div class="account-actions">
                <span class="account-name">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button" type="submit">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="page-container">
        <section class="page-heading" id="summary">
            <div>
                <p class="eyebrow">{{ now()->format('l, F j, Y') }}</p>
                <h1>Dormitory overview</h1>
                <p class="intro">See bed availability, rooms, and current contracts.</p>
            </div>
            <span class="welcome-label">Signed in as {{ auth()->user()->name }}</span>
        </section>

        <section class="summary-grid" aria-label="Dormitory summary">
            <article class="summary-item summary-occupied">
                <span>Occupied beds</span>
                <strong>{{ number_format($occupiedBeds) }} <small>/ {{ number_format($totalBeds) }}</small></strong>
                <p>{{ $occupancyRate }}% of active bed spaces</p>
            </article>
            <article class="summary-item">
                <span>Available beds</span>
                <strong>{{ number_format($availableBeds) }}</strong>
                <p>ready for assignment</p>
            </article>
            <article class="summary-item">
                <span>Rooms</span>
                <strong>{{ number_format($roomCount) }}</strong>
                <p>in {{ number_format($buildingCount) }} buildings</p>
            </article>
            <article class="summary-item">
                <span>Contracts</span>
                <strong>{{ number_format($activeContractCount) }}</strong>
                <p>{{ number_format($pendingContractCount) }} pending sign-off</p>
            </article>
        </section>

        <section class="content-section" id="rooms">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">ROOM DIRECTORY</p>
                    <h2>Rooms and bed spaces</h2>
                </div>
                <label class="search-field">
                    <span aria-hidden="true">Search</span>
                    <input type="search" placeholder="Room or building" aria-label="Search rooms" data-room-search>
                </label>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Building</th>
                            <th>Room</th>
                            <th>Floor</th>
                            <th>Occupied</th>
                            <th>Available</th>
                            <th>Room status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rooms as $room)
                            <tr data-room-row data-search-text="{{ strtolower($room->dormBuilding->name.' '.$room->room_number) }}">
                                <td>{{ $room->dormBuilding->name }}</td>
                                <td class="room-number">{{ $room->room_number }}</td>
                                <td>{{ $room->floor_number }}</td>
                                <td>{{ $room->occupied_bed_slots_count }} / {{ $room->bed_slots_count }}</td>
                                <td>{{ $room->available_bed_slots_count }}</td>
                                <td><span class="status status-{{ $room->status }}">{{ ucfirst($room->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td class="empty-row" colspan="6">No rooms have been added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p class="no-results" data-no-results hidden>No rooms match your search.</p>
            </div>
        </section>

        <section class="content-section contracts-section" id="contracts">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">LATEST ACTIVITY</p>
                    <h2>Recent contracts</h2>
                </div>
                <span class="subtle-count">{{ $recentContracts->count() }} records</span>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Building</th>
                            <th>Room</th>
                            <th>Bed</th>
                            <th>Start date</th>
                            <th>End date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentContracts as $contract)
                            <tr>
                                <td>{{ $contract->bedSlot->dormRoom->dormBuilding->name }}</td>
                                <td>{{ $contract->bedSlot->dormRoom->room_number }}</td>
                                <td>{{ chr(64 + $contract->bedSlot->slot_number) }}</td>
                                <td>{{ $contract->start_date->format('M j, Y') }}</td>
                                <td>{{ $contract->end_date?->format('M j, Y') ?? 'Open ended' }}</td>
                                <td><span class="status status-{{ $contract->status }}">{{ ucfirst($contract->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td class="empty-row" colspan="6">No active or pending contracts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="page-footer">University Dormitory Bed Space Management</footer>
    </main>

    <script>
        const searchInput = document.querySelector('[data-room-search]');
        const roomRows = [...document.querySelectorAll('[data-room-row]')];
        const noResults = document.querySelector('[data-no-results]');

        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            roomRows.forEach((row) => {
                const isVisible = row.dataset.searchText.includes(searchTerm);
                row.hidden = !isVisible;
                visibleCount += Number(isVisible);
            });

            noResults.hidden = visibleCount > 0 || roomRows.length === 0;
        });
    </script>
</body>
</html>
