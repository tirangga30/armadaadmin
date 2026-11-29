<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Portal') - Puri Abadi Distribution</title>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('armada_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <link rel="stylesheet" href="{{ asset('css/armada-admin.css') }}">

    @stack('styles')
</head>
<body>
    <div class="app-container">
        <aside id="app-sidebar" class="app-sidebar">
            <div class="sidebar-header">
                <div class="brand-logo-mark">PA</div>
                <div class="brand-text-container">
                    <span class="brand-title">Puri Abadi Admin</span>
                    <span class="brand-subtitle">Distribution System</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-title">Operasional</div>

                <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.fleet.index') }}" class="nav-item {{ request()->routeIs('admin.fleet*') ? 'active' : '' }}">
                    <span>Peta Armada</span>
                </a>

                <a href="{{ route('admin.deliveries.index') }}" class="nav-item {{ request()->routeIs('admin.deliveries*') ? 'active' : '' }}">
                    <span>Pengiriman</span>
                </a>

                <a href="{{ route('admin.emergencies.index') }}" class="nav-item {{ request()->routeIs('admin.emergencies*') ? 'active' : '' }}">
                    <span>Insiden SOS</span>
                    <span id="sidebar-sos-badge" class="nav-badge danger" style="display: none;">0</span>
                </a>

                <div class="nav-section-title">Master Data</div>

                <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                    <span>Pengguna &amp; Role</span>
                </a>

                <a href="{{ route('admin.drivers.index') }}" class="nav-item {{ request()->routeIs('admin.drivers*') ? 'active' : '' }}">
                    <span>Driver</span>
                </a>

                <a href="{{ route('admin.vehicles.index') }}" class="nav-item {{ request()->routeIs('admin.vehicles*') ? 'active' : '' }}">
                    <span>Kendaraan</span>
                </a>

                <div class="nav-section-title">Sistem &amp; Dukungan</div>

                <a href="{{ route('admin.communication.index') }}" class="nav-item {{ request()->routeIs('admin.communication*') ? 'active' : '' }}">
                    <span>Komunikasi</span>
                </a>

                <a href="{{ route('admin.conflicts.index') }}" class="nav-item {{ request()->routeIs('admin.conflicts*') ? 'active' : '' }}">
                    <span>Konflik Sinkronisasi</span>
                </a>

                <a href="{{ route('admin.monitoring.index') }}" class="nav-item {{ request()->routeIs('admin.monitoring*') ? 'active' : '' }}">
                    <span>Kesehatan Sistem</span>
                </a>

                <a href="{{ route('admin.audit.index') }}" class="nav-item {{ request()->routeIs('admin.audit*') ? 'active' : '' }}">
                    <span>Log Aktivitas</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="system-status-indicator">
                    <span id="backend-status-dot" class="status-dot"></span>
                    <span id="backend-status-text">API: Memeriksa...</span>
                </div>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" onclick="document.getElementById('app-sidebar').classList.toggle('open')">Menu</button>
                    <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
                </div>

                <div class="topbar-right">
                    <div class="telemetry-pill">
                        <span class="status-dot"></span>
                        <span id="topbar-clock">{{ now()->format('H:i:s') }} WIB</span>
                    </div>

                    <button type="button" id="theme-toggle-btn" class="theme-toggle-btn" onclick="window.ArmadaTheme.toggle()">
                        Mode Gelap
                    </button>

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

                    <form action="{{ route('admin.logout') }}" method="POST" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="page-content">
                @if(session('success'))
                    <div class="alert alert-success">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if(session('info'))
                    <div class="alert alert-info">
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
        window.ArmadaTheme = {
            getTheme: function () {
                return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            },
            apply: function (theme) {
                var next = (theme === 'dark') ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('armada_theme', next); } catch (e) {}
                var btn = document.getElementById('theme-toggle-btn');
                if (btn) {
                    btn.textContent = next === 'dark' ? 'Mode Cerah' : 'Mode Gelap';
                }
                window.dispatchEvent(new CustomEvent('armada:theme-change', { detail: { theme: next } }));
            },
            toggle: function () {
                this.apply(this.getTheme() === 'dark' ? 'light' : 'dark');
            },
            attachTileLayer: function (map) {
                var currentLayer = null;
                function tileUrl(theme) {
                    return theme === 'dark'
                        ? 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'
                        : 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png';
                }
                function sync(theme) {
                    if (currentLayer) {
                        map.removeLayer(currentLayer);
                    }
                    currentLayer = L.tileLayer(tileUrl(theme), { maxZoom: 19 }).addTo(map);
                }
                sync(window.ArmadaTheme.getTheme());
                window.addEventListener('armada:theme-change', function (ev) {
                    sync(ev.detail.theme);
                });
            }
        };

        window.ArmadaTheme.apply(window.ArmadaTheme.getTheme());

        setInterval(function () {
            var now = new Date();
            var el = document.getElementById('topbar-clock');
            if (el) el.textContent = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        }, 1000);

        function checkTelemetry() {
            fetch("{{ route('admin.dashboard.telemetry') }}")
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data.success) return;
                    var dot = document.getElementById('backend-status-dot');
                    var txt = document.getElementById('backend-status-text');
                    var sosBadge = document.getElementById('sidebar-sos-badge');

                    if (dot && txt) {
                        dot.className = data.health === 'UP' ? 'status-dot' : 'status-dot danger';
                        txt.textContent = data.health === 'UP' ? 'API: Terhubung' : 'API: Gangguan';
                    }

                    if (sosBadge) {
                        if (data.activeEmergencies > 0) {
                            sosBadge.textContent = data.activeEmergencies;
                            sosBadge.style.display = 'inline-block';
                        } else {
                            sosBadge.style.display = 'none';
                        }
                    }
                })
                .catch(function () {
                    var dot = document.getElementById('backend-status-dot');
                    var txt = document.getElementById('backend-status-text');
                    if (dot && txt) {
                        dot.className = 'status-dot danger';
                        txt.textContent = 'API: Terputus';
                    }
                });
        }

        setInterval(checkTelemetry, 25000);
        checkTelemetry();
    </script>

    @stack('scripts')
</body>
</html>
