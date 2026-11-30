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
                {{-- Bagian 1: Pemantauan & Override --}}
                <div class="nav-section-group open" id="nav-group-pemantauan">
                    <button type="button" class="nav-section-header" onclick="toggleNavSection('nav-group-pemantauan')" aria-expanded="true">
                        <svg class="nav-section-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                        <span class="nav-section-label">Pemantauan &amp; Override</span>
                    </button>
                    <div class="nav-section-items">
                        <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('admin.deliveries.index') }}" class="nav-item {{ request()->routeIs('admin.deliveries*') ? 'active' : '' }}">
                            <span>Pengiriman &amp; Override</span>
                        </a>

                        <a href="{{ route('admin.emergencies.index') }}" class="nav-item {{ request()->routeIs('admin.emergencies*') ? 'active' : '' }}">
                            <span>Emergency &amp; SOS</span>
                            <span id="sidebar-sos-badge" class="nav-badge danger" style="display: none;">0</span>
                        </a>

                        <a href="{{ route('admin.conflicts.index') }}" class="nav-item {{ request()->routeIs('admin.conflicts*') ? 'active' : '' }}">
                            <span>Konflik &amp; POD Review</span>
                        </a>
                    </div>
                </div>

                {{-- Bagian 2: Manajemen Akun & Armada --}}
                <div class="nav-section-group open" id="nav-group-manajemen">
                    <button type="button" class="nav-section-header" onclick="toggleNavSection('nav-group-manajemen')" aria-expanded="true">
                        <svg class="nav-section-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                        <span class="nav-section-label">Manajemen Akun &amp; Armada</span>
                    </button>
                    <div class="nav-section-items">
                        <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                            <span>Pengguna &amp; Sesi</span>
                        </a>

                        <a href="{{ route('admin.drivers.index') }}" class="nav-item {{ request()->routeIs('admin.drivers*') ? 'active' : '' }}">
                            <span>Driver</span>
                        </a>

                        <a href="{{ route('admin.vehicles.index') }}" class="nav-item {{ request()->routeIs('admin.vehicles*') ? 'active' : '' }}">
                            <span>Armada &amp; Kendaraan</span>
                        </a>
                    </div>
                </div>

                {{-- Bagian 3: Audit & Keamanan --}}
                <div class="nav-section-group open" id="nav-group-audit">
                    <button type="button" class="nav-section-header" onclick="toggleNavSection('nav-group-audit')" aria-expanded="true">
                        <svg class="nav-section-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                        <span class="nav-section-label">Audit &amp; Keamanan</span>
                    </button>
                    <div class="nav-section-items">
                        <a href="{{ route('admin.audit.index') }}" class="nav-item {{ request()->routeIs('admin.audit*') ? 'active' : '' }}">
                            <span>Audit Log</span>
                        </a>
                    </div>
                </div>
            </nav>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" onclick="document.getElementById('app-sidebar').classList.toggle('open')">Menu</button>
                    <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
                </div>

                <div class="topbar-right">
                    <div class="topbar-clock-widget">
                        <span class="live-pulse-dot"></span>
                        <span id="topbar-clock">{{ now()->format('H:i:s') }} WIB</span>
                    </div>

                    <button type="button" id="theme-toggle-btn" class="theme-icon-btn" onclick="window.ArmadaTheme.toggle()" title="Mode Gelap" aria-label="Mode Gelap">
                        <svg class="theme-svg sun-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="5"></circle>
                            <line x1="12" y1="1" x2="12" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="23"></line>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                            <line x1="1" y1="12" x2="3" y2="12"></line>
                            <line x1="21" y1="12" x2="23" y2="12"></line>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                        </svg>
                        <svg class="theme-svg moon-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                        <span class="sr-only" id="theme-text-label">Mode Gelap</span>
                    </button>

                    @php
                        $sessionUser = session('armada_user', []);
                        $displayName = $sessionUser['username'] ?? 'Administrator';
                        $roleCode = $sessionUser['role'] ?? 'ADMIN';
                    @endphp
                    <div class="user-capsule">
                        <div class="user-avatar-circle">{{ strtoupper(substr($displayName, 0, 1)) }}</div>
                        <div class="user-info">
                            <span class="user-name-text">{{ $displayName }}</span>
                            <span class="user-role-badge">{{ $roleCode }}</span>
                        </div>
                        <div class="user-divider"></div>
                        <form action="{{ route('admin.logout') }}" method="POST" style="margin: 0; display: inline-flex;">
                            @csrf
                            <button type="submit" class="logout-btn-clean" title="Keluar dari sesi admin">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <polyline points="16 17 21 12 16 7"></polyline>
                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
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

    <script>
        window.ArmadaTheme = {
            getTheme: function () {
                return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            },
            apply: function (theme) {
                var next = (theme === 'dark') ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('armada_theme', next); } catch (e) {}
                var lbl = document.getElementById('theme-text-label');
                if (lbl) {
                    lbl.textContent = next === 'dark' ? 'Mode Cerah' : 'Mode Gelap';
                }
                var btn = document.getElementById('theme-toggle-btn');
                if (btn) {
                    btn.setAttribute('title', next === 'dark' ? 'Ganti ke Mode Cerah' : 'Ganti ke Mode Gelap');
                    btn.setAttribute('aria-label', next === 'dark' ? 'Mode Cerah' : 'Mode Gelap');
                }
            },
            toggle: function () {
                this.apply(this.getTheme() === 'dark' ? 'light' : 'dark');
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
                .then(function (res) {
                    if (res.status === 401) {
                        window.location.href = "{{ route('admin.login') }}";
                        return null;
                    }
                    return res.json();
                })
                .then(function (data) {
                    if (!data || !data.success) return;
                    var sosBadge = document.getElementById('sidebar-sos-badge');
                    if (sosBadge) {
                        if (data.activeEmergencies > 0) {
                            sosBadge.textContent = data.activeEmergencies;
                            sosBadge.style.display = 'inline-block';
                        } else {
                            sosBadge.style.display = 'none';
                        }
                    }
                })
                .catch(function () {});
        }

        // Collapsible sidebar sub-menus
        function toggleNavSection(id) {
            var group = document.getElementById(id);
            if (!group) return;
            var btn = group.querySelector('.nav-section-header');
            var isOpen = group.classList.toggle('open');
            if (btn) {
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
            try {
                localStorage.setItem('sidebar_section_' + id, isOpen ? '1' : '0');
            } catch (e) {}
        }

        document.addEventListener('DOMContentLoaded', function () {
            var groups = document.querySelectorAll('.nav-section-group');
            groups.forEach(function (group) {
                var id = group.id;
                var hasActiveChild = group.querySelector('.nav-item.active') !== null;
                var savedState = null;
                try {
                    savedState = localStorage.getItem('sidebar_section_' + id);
                } catch (e) {}

                // If section contains the currently active menu item, keep it expanded
                if (hasActiveChild) {
                    group.classList.add('open');
                    var btn = group.querySelector('.nav-section-header');
                    if (btn) btn.setAttribute('aria-expanded', 'true');
                } else if (savedState === '0') {
                    group.classList.remove('open');
                    var btn = group.querySelector('.nav-section-header');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            });
        });

        setInterval(checkTelemetry, 25000);
        checkTelemetry();
    </script>

    @stack('scripts')
</body>
</html>
