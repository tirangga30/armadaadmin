<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Portal') - Armada Distribution System</title>

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Leaflet CSS for Maps -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

    <!-- Armada Enterprise Admin CSS -->
    <link rel="stylesheet" href="{{ asset('css/armada-admin.css') }}">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    @stack('styles')
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <aside class="app-sidebar">
            <div class="sidebar-header">
                <div class="brand-logo-icon">A</div>
                <div class="brand-text-container">
                    <span class="brand-title">Armada Admin</span>
                    <span class="brand-subtitle">Distribution & Tracking</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-title">Core Operations</div>
                
                <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="icon"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.fleet.index') }}" class="nav-item {{ request()->routeIs('admin.fleet*') ? 'active' : '' }}">
                    <i data-lucide="map-pin" class="icon"></i>
                    <span>Fleet & Live Map</span>
                </a>

                <a href="{{ route('admin.emergencies.index') }}" class="nav-item {{ request()->routeIs('admin.emergencies*') ? 'active' : '' }}">
                    <i data-lucide="alert-triangle" class="icon"></i>
                    <span>SOS & Emergencies</span>
                    <span id="sidebar-sos-badge" class="nav-badge danger" style="display: none;">0</span>
                </a>

                <a href="{{ route('admin.deliveries.index') }}" class="nav-item {{ request()->routeIs('admin.deliveries*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="icon"></i>
                    <span>Deliveries</span>
                </a>

                <div class="nav-section-title">Management</div>

                <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                    <i data-lucide="users" class="icon"></i>
                    <span>User Accounts</span>
                </a>

                <a href="{{ route('admin.drivers.index') }}" class="nav-item {{ request()->routeIs('admin.drivers*') ? 'active' : '' }}">
                    <i data-lucide="user-check" class="icon"></i>
                    <span>Driver Registry</span>
                </a>

                <a href="{{ route('admin.vehicles.index') }}" class="nav-item {{ request()->routeIs('admin.vehicles*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="icon"></i>
                    <span>Vehicle Fleet</span>
                </a>

                <div class="nav-section-title">System & Dispatch</div>

                <a href="{{ route('admin.communication.index') }}" class="nav-item {{ request()->routeIs('admin.communication*') ? 'active' : '' }}">
                    <i data-lucide="message-square" class="icon"></i>
                    <span>Dispatch Chat</span>
                </a>

                <a href="{{ route('admin.conflicts.index') }}" class="nav-item {{ request()->routeIs('admin.conflicts*') ? 'active' : '' }}">
                    <i data-lucide="git-merge" class="icon"></i>
                    <span>Sync Conflicts</span>
                </a>

                <a href="{{ route('admin.monitoring.index') }}" class="nav-item {{ request()->routeIs('admin.monitoring*') ? 'active' : '' }}">
                    <i data-lucide="activity" class="icon"></i>
                    <span>System Health</span>
                </a>

                <a href="{{ route('admin.audit.index') }}" class="nav-item {{ request()->routeIs('admin.audit*') ? 'active' : '' }}">
                    <i data-lucide="shield-check" class="icon"></i>
                    <span>Audit Log</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="system-status-indicator">
                    <span id="backend-status-dot" class="status-dot"></span>
                    <span id="backend-status-text">Core API: Connected</span>
                </div>
            </div>
        </aside>

        <!-- Main Content Viewport -->
        <div class="app-main">
            <!-- Topbar Header -->
            <header class="app-topbar">
                <div class="topbar-left">
                    <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
                </div>

                <div class="topbar-right">
                    <!-- Live Telemetry Pill -->
                    <div class="telemetry-pill">
                        <i data-lucide="radio" style="width: 14px; height: 14px; color: var(--status-success);"></i>
                        <span id="topbar-clock">{{ now()->format('H:i:s') }} WIB</span>
                    </div>

                    <!-- User Profile & Logout -->
                    @php
                        $sessionUser = session('armada_user', []);
                        $displayName = $sessionUser['username'] ?? 'Administrator';
                        $roleCode = $sessionUser['role'] ?? 'ADMIN';
                    @endphp
                    <div class="user-profile-badge">
                        <div class="user-avatar">{{ strtoupper(substr($displayName, 0, 1)) }}</div>
                        <div class="user-meta">
                            <span class="user-name">{{ $displayName }}</span>
                            <span class="user-role-tag">{{ $roleCode }}</span>
                        </div>
                    </div>

                    <!-- Logout Button -->
                    <form action="{{ route('admin.logout') }}" method="POST" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm" title="Keluar dari Portal">
                            <i data-lucide="log-out" style="width: 14px; height: 14px;"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page Content Body -->
            <main class="page-content">
                <!-- Flash Alerts -->
                @if(session('success'))
                    <div class="alert alert-success">
                        <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger">
                        <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if(session('info'))
                    <div class="alert alert-info">
                        <i data-lucide="info" style="width: 18px; height: 18px;"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Global Scripts -->
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // Topbar Clock
        setInterval(() => {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
            const el = document.getElementById('topbar-clock');
            if (el) el.textContent = timeStr;
        }, 1000);

        // Telemetry Heartbeat Checker
        function checkTelemetry() {
            fetch("{{ route('admin.dashboard.telemetry') }}")
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const dot = document.getElementById('backend-status-dot');
                        const txt = document.getElementById('backend-status-text');
                        const sosBadge = document.getElementById('sidebar-sos-badge');

                        if (dot && txt) {
                            dot.className = data.health === 'UP' ? 'status-dot' : 'status-dot danger';
                            txt.textContent = data.health === 'UP' ? 'Core API: Healthy' : 'Core API: Warning';
                        }

                        if (sosBadge) {
                            if (data.activeEmergencies > 0) {
                                sosBadge.textContent = data.activeEmergencies;
                                sosBadge.style.display = 'inline-block';
                            } else {
                                sosBadge.style.display = 'none';
                            }
                        }
                    }
                })
                .catch(err => {
                    const dot = document.getElementById('backend-status-dot');
                    const txt = document.getElementById('backend-status-text');
                    if (dot && txt) {
                        dot.className = 'status-dot danger';
                        txt.textContent = 'Core API: Disconnected';
                    }
                });
        }

        // Run telemetry every 25 seconds
        setInterval(checkTelemetry, 25000);
        checkTelemetry();
    </script>

    @stack('scripts')
</body>
</html>
