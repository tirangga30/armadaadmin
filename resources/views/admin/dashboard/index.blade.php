@extends('layouts.admin')

@section('title', 'Dashboard Operasional')
@section('page_title', 'Dashboard Operasional Distribusi')

@section('content')
@if($metrics['activeEmergenciesCount'] > 0)
<div class="alert alert-danger">
    <div>
        <strong>Peringatan Darurat Aktif (SOS):</strong>
        Terdapat <strong>{{ $metrics['activeEmergenciesCount'] }}</strong> insiden darurat yang memerlukan penanganan segera.
    </div>
    <a href="{{ route('admin.emergencies.index', ['status' => 'active']) }}" class="btn btn-danger btn-sm">
        Tinjau Insiden
    </a>
</div>
@endif

<div class="grid-metrics">
    <div class="metric-card">
        <div class="metric-label">Driver Terdaftar</div>
        <div class="metric-value">{{ $metrics['totalDrivers'] }}</div>
        <div class="metric-sub">
            <span class="badge badge-success">{{ $metrics['availableDrivers'] }} Siap</span>
            <span>{{ $metrics['activeDeliveryDrivers'] }} Bertugas</span>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Order Pengiriman</div>
        <div class="metric-value">{{ $metrics['totalDeliveriesCount'] }}</div>
        <div class="metric-sub">
            <span class="badge badge-info">{{ $metrics['activeDeliveriesCount'] }} Aktif</span>
            <span>Data Backend</span>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Insiden Darurat / SOS</div>
        <div class="metric-value">{{ $metrics['activeEmergenciesCount'] }}</div>
        <div class="metric-sub">
            @if($metrics['activeEmergenciesCount'] > 0)
                <span class="badge badge-danger">Aktif</span>
            @else
                <span class="badge badge-success">Normal</span>
            @endif
            <span>Total Riwayat: {{ $metrics['totalEmergenciesCount'] }}</span>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Konflik &amp; Infrastruktur</div>
        <div class="metric-value">{{ $metrics['unresolvedConflicts'] }}</div>
        <div class="metric-sub">
            <span class="badge {{ $metrics['unresolvedConflicts'] > 0 ? 'badge-warning' : 'badge-neutral' }}">
                {{ $metrics['unresolvedConflicts'] > 0 ? 'Perlu Resolusi' : 'Tersinkronisasi Penuh' }}
            </span>
            <span>API: {{ $metrics['systemHealth']['status'] }} ({{ $metrics['systemHealth']['uptimeFormatted'] }})</span>
        </div>
    </div>
</div>

<div class="split-2-1">
    <div class="data-card" style="margin-bottom: 0;">
        <div class="card-header-bar">
            <h3 class="card-title">Peta Operasional Armada Terkini</h3>
            <a href="{{ route('admin.fleet.index') }}" class="btn btn-secondary btn-sm">Buka Peta Penuh</a>
        </div>
        <div id="dashboard-map" class="fleet-map-container"></div>
    </div>

    <div class="data-card" style="margin-bottom: 0;">
        <div class="card-header-bar">
            <h3 class="card-title">Status Sub-Sistem Backend</h3>
            <a href="{{ route('admin.monitoring.index') }}" class="btn btn-secondary btn-sm">Detail</a>
        </div>
        <div style="padding: 16px 18px; display: flex; flex-direction: column; gap: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">PostgreSQL + PostGIS</div>
                    <div class="card-subtitle">Database Utama &amp; Spasial GPS</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['database'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['database']) }}
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Redis Cache</div>
                    <div class="card-subtitle">Buffer Telemetry &amp; Pub/Sub</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['redis'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['redis']) }}
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Object Storage</div>
                    <div class="card-subtitle">Proof of Delivery (POD) &amp; Media</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['storage'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['storage']) }}
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Node.js Memory Heap</div>
                    <div class="card-subtitle">Memori Runtime API</div>
                </div>
                <span class="badge {{ $metrics['systemHealth']['memory'] === 'up' ? 'badge-success' : 'badge-danger' }}">
                    {{ strtoupper($metrics['systemHealth']['memory']) }}
                </span>
            </div>
        </div>
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Pengiriman Terbaru</h3>
        <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Kode Delivery</th>
                    <th>Driver &amp; Kendaraan</th>
                    <th>Tujuan</th>
                    <th>Mode Rute</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentDeliveries as $del)
                @php
                    $dStatus = strtoupper($del['status'] ?? 'UNKNOWN');
                    $dBadge = match(true) {
                        in_array($dStatus, ['COMPLETED', 'DELIVERED']) => 'badge-success',
                        in_array($dStatus, ['EN_ROUTE', 'ACCEPTED', 'ARRIVED', 'UNLOADING']) => 'badge-info',
                        $dStatus === 'ASSIGNED' => 'badge-warning',
                        in_array($dStatus, ['FAILED', 'CANCELLED']) => 'badge-danger',
                        default => 'badge-neutral',
                    };
                    $firstStop = is_array($del['stops'] ?? null) && !empty($del['stops']) ? $del['stops'][0] : null;
                @endphp
                <tr>
                    <td class="mono-accent">{{ $del['deliveryCode'] ?? '-' }}</td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $del['driver']['displayName'] ?? 'Belum ditugaskan' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ $del['vehicle']['plateNumber'] ?? '-' }}</div>
                    </td>
                    <td>{{ $firstStop['destinationName'] ?? '-' }} ({{ count($del['stops'] ?? []) }} titik)</td>
                    <td><span class="badge badge-neutral">{{ $del['routeMode'] ?? 'MANUAL' }}</span></td>
                    <td><span class="badge {{ $dBadge }}">{{ $dStatus }}</span></td>
                    <td>
                        <a href="{{ route('admin.deliveries.show', $del['id']) }}" class="btn btn-secondary btn-sm">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Belum ada data pengiriman dari backend.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Insiden Darurat &amp; Log SOS Terakhir</h3>
        <a href="{{ route('admin.emergencies.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Insiden</a>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu Kejadian</th>
                    <th>Nama Driver</th>
                    <th>Kode / Telepon</th>
                    <th>Tipe</th>
                    <th>Koordinat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentEmergencies as $em)
                <tr>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ !empty($em['triggeredAt']) ? \Carbon\Carbon::parse($em['triggeredAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : '-' }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $em['driver']['displayName'] ?? 'Driver' }}
                    </td>
                    <td>
                        <div class="mono-muted" style="font-size: 11px;">{{ $em['driver']['employeeCode'] ?? '-' }}</div>
                        <div class="mono-accent" style="font-size: 11px;">{{ $em['driver']['phone'] ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge badge-danger">{{ $em['emergencyType'] ?? 'INCIDENT' }}</span>
                    </td>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ $em['latitude'] ?? '-' }}, {{ $em['longitude'] ?? '-' }}
                    </td>
                    <td>
                        @if(strtoupper($em['status'] ?? '') === 'TRIGGERED')
                            <span class="badge badge-danger">TRIGGERED</span>
                        @else
                            <span class="badge badge-success">RESOLVED</span>
                        @endif
                    </td>
                    <td>
                        @if(strtoupper($em['status'] ?? '') === 'TRIGGERED' && !empty($em['id']))
                            <form action="{{ route('admin.emergencies.updateStatus', $em['id']) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="RESOLVED">
                                <input type="hidden" name="note" value="Ditangani langsung via Admin Dashboard">
                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Tandai insiden darurat ini sebagai RESOLVED?')">
                                    Selesaikan
                                </button>
                            </form>
                        @else
                            <span class="card-subtitle">Selesai</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-cell">Tidak ada catatan insiden darurat.</td>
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
        var map = L.map('dashboard-map', {
            zoomControl: true,
            attributionControl: false
        }).setView([-6.2088, 106.8456], 11);

        window.ArmadaTheme.attachTileLayer(map);

        var drivers = @json($drivers);
        var emergencies = @json($recentEmergencies);
        var bounds = [];

        drivers.forEach(function (d) {
            if (!d.location || d.location.latitude == null || d.location.longitude == null) {
                return;
            }
            var lat = parseFloat(d.location.latitude);
            var lng = parseFloat(d.location.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            bounds.push([lat, lng]);
            var isAvailable = (d.operationalStatus === 'AVAILABLE' || d.operationalStatus === 'ONLINE');
            var color = isAvailable ? '#059669' : '#2563eb';

            var customIcon = L.divIcon({
                className: 'driver-map-pin',
                html: '<div style="background-color:' + color + ';width:12px;height:12px;border-radius:50%;border:2px solid #fff;"></div>',
                iconSize: [12, 12]
            });

            var m = L.marker([lat, lng], { icon: customIcon }).addTo(map);
            m.bindPopup(
                '<div style="font-family:var(--font-sans);padding:2px;">' +
                '<div style="font-weight:700;color:var(--text-primary);">' + (d.driverName || 'Driver') + '</div>' +
                '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);">' + (d.employeeCode || '-') + '</div>' +
                '<div style="margin-top:4px;font-size:11px;">Status: ' + (d.operationalStatus || '-') + '</div>' +
                '<div style="font-size:11px;color:var(--text-secondary);">Kendaraan: ' + (d.plateNumber || '-') + '</div>' +
                '</div>'
            );
        });

        emergencies.forEach(function (em) {
            if (em.latitude == null || em.longitude == null) return;
            var lat = parseFloat(em.latitude);
            var lng = parseFloat(em.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            bounds.push([lat, lng]);
            var isTriggered = (em.status === 'TRIGGERED');
            var color = isTriggered ? '#dc2626' : '#64748b';
            var customIcon = L.divIcon({
                className: 'emergency-map-pin',
                html: '<div style="background-color:' + color + ';width:14px;height:14px;border-radius:50%;border:2px solid #fff;"></div>',
                iconSize: [14, 14]
            });

            var m = L.marker([lat, lng], { icon: customIcon }).addTo(map);
            m.bindPopup(
                '<div style="font-family:var(--font-sans);padding:2px;">' +
                '<div style="font-weight:700;color:var(--status-danger-text);">INSIDEN: ' + (em.emergencyType || 'SOS') + '</div>' +
                '<div style="font-size:12px;color:var(--text-primary);margin-top:2px;">' + (em.driver ? em.driver.displayName : 'Driver') + '</div>' +
                '<div style="font-size:11px;color:var(--text-muted);">Status: ' + (em.status || '-') + '</div>' +
                '</div>'
            );
        });

        if (bounds.length === 1) {
            map.setView(bounds[0], 13);
        } else if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
        }

        setTimeout(function () { map.invalidateSize(); }, 250);
    });
</script>
@endpush
