@extends('layouts.admin')

@section('title', 'Dashboard Operasional')
@section('page_title', 'Dashboard Operasional Distribusi')

@section('content')
<!-- Active Emergency Banner if Triggered -->
@if($metrics['activeEmergenciesCount'] > 0)
<div class="alert alert-danger" style="border-left: 4px solid #ef4444; animation: pulse-danger 3s infinite;">
    <i data-lucide="alert-octagon" style="width: 24px; height: 24px; flex-shrink: 0; color: #ef4444;"></i>
    <div style="flex: 1;">
        <strong style="font-size: 14px;">PERINGATAN DARURAT AKTIF (SOS):</strong>
        <span style="font-size: 13px;">Terdapat <strong>{{ $metrics['activeEmergenciesCount'] }}</strong> insiden darurat yang memerlukan tindakan dan penanganan segera.</span>
    </div>
    <a href="{{ route('admin.emergencies.index', ['status' => 'active']) }}" class="btn btn-danger btn-sm">
        <span>Tinjau Insiden SOS</span>
        <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
    </a>
</div>
@endif

<!-- Key Metrics Grid -->
<div class="grid-metrics">
    <!-- Total Drivers Card -->
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Driver Terdaftar</span>
            <div class="metric-icon-wrap primary">
                <i data-lucide="users" style="width: 20px; height: 20px;"></i>
            </div>
        </div>
        <div class="metric-value">{{ $metrics['totalDrivers'] }}</div>
        <div class="metric-sub">
            <span class="badge badge-success">{{ $metrics['availableDrivers'] }} Siap Operasi</span>
            <span style="color: var(--text-muted);">| {{ $metrics['activeDeliveryDrivers'] }} En Route</span>
        </div>
    </div>

    <!-- Active Emergencies Card -->
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Insiden Darurat / SOS</span>
            <div class="metric-icon-wrap {{ $metrics['activeEmergenciesCount'] > 0 ? 'danger' : 'success' }}">
                <i data-lucide="alert-triangle" style="width: 20px; height: 20px;"></i>
            </div>
        </div>
        <div class="metric-value" style="{{ $metrics['activeEmergenciesCount'] > 0 ? 'color: #f87171;' : '' }}">
            {{ $metrics['activeEmergenciesCount'] }}
        </div>
        <div class="metric-sub">
            @if($metrics['activeEmergenciesCount'] > 0)
                <span class="badge badge-danger">Memerlukan Penanganan</span>
            @else
                <span class="badge badge-success">Kondisi Normal</span>
            @endif
            <span style="color: var(--text-muted);">Total Riwayat: {{ $metrics['totalEmergenciesCount'] }}</span>
        </div>
    </div>

    <!-- Sync Conflicts Card -->
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Konflik Sinkronisasi</span>
            <div class="metric-icon-wrap {{ $metrics['unresolvedConflicts'] > 0 ? 'warning' : 'primary' }}">
                <i data-lucide="git-pull-request" style="width: 20px; height: 20px;"></i>
            </div>
        </div>
        <div class="metric-value">{{ $metrics['unresolvedConflicts'] }}</div>
        <div class="metric-sub">
            <span class="badge {{ $metrics['unresolvedConflicts'] > 0 ? 'badge-warning' : 'badge-neutral' }}">
                {{ $metrics['unresolvedConflicts'] > 0 ? 'Perlu Resolusi' : 'Tersinkronisasi Penuh' }}
            </span>
        </div>
    </div>

    <!-- System Health Card -->
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Kesiapan Infrastruktur</span>
            <div class="metric-icon-wrap success">
                <i data-lucide="server" style="width: 20px; height: 20px;"></i>
            </div>
        </div>
        <div class="metric-value" style="font-size: 22px; color: #34d399;">
            {{ $metrics['systemHealth']['status'] }}
        </div>
        <div class="metric-sub">
            <span style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted);">
                Uptime API: {{ $metrics['systemHealth']['uptimeFormatted'] }}
            </span>
        </div>
    </div>
</div>

<!-- Main Row: Live Fleet Map & System Health -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px;">
    <!-- Live Map Preview Card -->
    <div class="data-card" style="margin-bottom: 0;">
        <div class="card-header-bar">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="map" style="width: 18px; height: 18px; color: #60a5fa;"></i>
                <h3 class="card-title">Peta Operasional Armada Terkini</h3>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('admin.fleet.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="maximize-2" style="width: 13px; height: 13px;"></i>
                    <span>Buka Peta Penuh</span>
                </a>
            </div>
        </div>
        <div id="dashboard-map" class="fleet-map-container" style="height: 380px;"></div>
    </div>

    <!-- Backend Services Status Card -->
    <div class="data-card" style="margin-bottom: 0;">
        <div class="card-header-bar">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="cpu" style="width: 18px; height: 18px; color: #34d399;"></i>
                <h3 class="card-title">Status Sub-Sistem Backend</h3>
            </div>
            <a href="{{ route('admin.monitoring.index') }}" class="btn btn-secondary btn-sm" title="Detail Pemantauan">
                <i data-lucide="external-link" style="width: 13px; height: 13px;"></i>
            </a>
        </div>
        <div style="padding: 16px 20px; display: flex; flex-direction: column; gap: 14px;">
            <!-- Database -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">PostgreSQL + PostGIS</div>
                    <div style="font-size: 11px; color: var(--text-muted);">Database Utama & Spasial GPS</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['database'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['database']) }}
                </span>
            </div>

            <!-- Redis -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">Redis In-Memory</div>
                    <div style="font-size: 11px; color: var(--text-muted);">GPS Buffer & Pub/Sub Gateway</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['redis'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['redis']) }}
                </span>
            </div>

            <!-- Storage -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">Private Storage Volume</div>
                    <div style="font-size: 11px; color: var(--text-muted);">Proof of Delivery (POD) & Dokumen</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['storage'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['storage']) }}
                </span>
            </div>

            <!-- Memory Heap -->
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">Node.js Memory Heap</div>
                    <div style="font-size: 11px; color: var(--text-muted);">Alokasi Memori Layanan API</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['memory'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['memory']) }}
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Recent Emergency Alerts Section -->
<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="bell" style="width: 18px; height: 18px; color: #f87171;"></i>
            <h3 class="card-title">Insiden Darurat & Log SOS Terakhir</h3>
        </div>
        <a href="{{ route('admin.emergencies.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Insiden</a>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu Kejadian</th>
                    <th>Nama Driver</th>
                    <th>Kode / Telepon</th>
                    <th>Tipe Darurat</th>
                    <th>Koordinat Lokasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentEmergencies as $em)
                <tr>
                    <td style="font-family: var(--font-mono); font-size: 12px;">
                        {{ \Carbon\Carbon::parse($em['triggeredAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $em['driver']['displayName'] ?? 'Driver' }}
                    </td>
                    <td>
                        <span style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted);">
                            {{ $em['driver']['employeeCode'] ?? '-' }}
                        </span>
                        <div style="font-size: 11px; color: #38bdf8;">{{ $em['driver']['phone'] ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge badge-danger">
                            {{ $em['emergencyType'] ?? 'ACCIDENT' }}
                        </span>
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 12px;">
                        {{ $em['latitude'] }}, {{ $em['longitude'] }}
                    </td>
                    <td>
                        @if(strtoupper($em['status'] ?? '') === 'TRIGGERED')
                            <span class="badge badge-danger">ACTIVE / TRIGGERED</span>
                        @else
                            <span class="badge badge-success">RESOLVED</span>
                        @endif
                    </td>
                    <td>
                        <div style="display: flex; gap: 6px;">
                            @if(strtoupper($em['status'] ?? '') === 'TRIGGERED')
                                <form action="{{ route('admin.emergencies.updateStatus', $em['id']) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status" value="RESOLVED">
                                    <input type="hidden" name="note" value="Ditangani langsung via Admin Dashboard">
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Tandai insiden darurat ini sebagai SELESAI (RESOLVED)?')">
                                        <i data-lucide="check-check" style="width: 12px; height: 12px;"></i>
                                        <span>Selesaikan</span>
                                    </button>
                                </form>
                            @else
                                <span style="font-size: 11px; color: var(--text-muted);">Selesai</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-muted);">
                        Tidak ada catatan insiden darurat. Semua armada aman terkendali.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Initialize Leaflet Map
        const map = L.map('dashboard-map', {
            zoomControl: true,
            attributionControl: false
        }).setView([-6.2088, 106.8456], 12); // Jakarta Center

        // Dark Logistics Tile Layer
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19
        }).addTo(map);

        // Render Driver Markers from Live Data
        const drivers = @json($drivers);
        const emergencies = @json($recentEmergencies);

        const markers = [];

        // Add Active Drivers
        drivers.forEach(d => {
            let lat = -6.2088 + (Math.random() - 0.5) * 0.05;
            let lng = 106.8456 + (Math.random() - 0.5) * 0.05;
            if (d.location && d.location.latitude && d.location.longitude) {
                lat = parseFloat(d.location.latitude);
                lng = parseFloat(d.location.longitude);
            }

            const isAvailable = (d.operationalStatus === 'AVAILABLE' || d.operationalStatus === 'ONLINE');
            const color = isAvailable ? '#10b981' : '#3b82f6';

            const iconHtml = `<div style="background-color: ${color}; width: 14px; height: 14px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 10px ${color};"></div>`;
            const customIcon = L.divIcon({
                className: 'driver-map-pin',
                html: iconHtml,
                iconSize: [14, 14]
            });

            const m = L.marker([lat, lng], { icon: customIcon }).addTo(map);
            m.bindPopup(`
                <div style="font-family: var(--font-sans); padding: 4px;">
                    <div style="font-weight: 700; color: #f8fafc; font-size: 13px;">${d.driverName || 'Driver'}</div>
                    <div style="font-size: 11px; color: #94a3b8; font-family: var(--font-mono); margin-bottom: 4px;">${d.employeeCode || '-'}</div>
                    <span class="badge ${isAvailable ? 'badge-success' : 'badge-info'}">${d.operationalStatus || 'ONLINE'}</span>
                    <div style="margin-top: 6px; font-size: 11px; color: #cbd5e1;">Kendaraan: ${d.plateNumber || 'Tersedia'}</div>
                </div>
            `);
            markers.push(m);
        });

        // Add Emergency Markers
        emergencies.forEach(em => {
            if (em.latitude && em.longitude) {
                const isTriggered = (em.status === 'TRIGGERED');
                const lat = parseFloat(em.latitude);
                const lng = parseFloat(em.longitude);

                const iconHtml = `<div style="background-color: ${isTriggered ? '#ef4444' : '#64748b'}; width: 16px; height: 16px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 12px ${isTriggered ? '#ef4444' : '#64748b'};"></div>`;
                const customIcon = L.divIcon({
                    className: 'emergency-map-pin',
                    html: iconHtml,
                    iconSize: [16, 16]
                });

                const m = L.marker([lat, lng], { icon: customIcon }).addTo(map);
                m.bindPopup(`
                    <div style="font-family: var(--font-sans); padding: 4px;">
                        <div style="font-weight: 700; color: #ef4444; font-size: 13px;">🚨 INSIDEN: ${em.emergencyType}</div>
                        <div style="font-size: 12px; color: #f8fafc; margin-top: 4px;">${em.driver ? em.driver.displayName : 'Driver'}</div>
                        <div style="font-size: 11px; color: #94a3b8; font-family: var(--font-mono);">${em.driver ? em.driver.phone : '-'}</div>
                        <div style="margin-top: 4px;"><span class="badge ${isTriggered ? 'badge-danger' : 'badge-neutral'}">${em.status}</span></div>
                    </div>
                `);
                markers.push(m);
            }
        });

        // Invalidate map size after DOM render
        setTimeout(() => { map.invalidateSize(); }, 300);
    });
</script>
@endpush
