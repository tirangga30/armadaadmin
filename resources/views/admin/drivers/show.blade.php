@extends('layouts.admin')

@section('title', 'Detail Driver - ' . ($driver['driverName'] ?? 'Driver'))
@section('page_title', 'Profil & Riwayat Lokasi Driver')

@section('content')
<div class="toolbar-row">
    <a href="{{ route('admin.drivers.index') }}" class="btn btn-secondary btn-sm">Kembali ke Daftar Driver</a>
</div>

<div class="split-1-2">
    <div class="data-card">
        <div class="card-header-bar">
            <h3 class="card-title">Informasi Pengemudi</h3>
            <span class="badge badge-info">{{ $driver['operationalStatus'] ?? 'UNKNOWN' }}</span>
        </div>

        <div style="padding: 18px; display: flex; flex-direction: column; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div class="user-avatar" style="width: 42px; height: 42px; font-size: 16px;">
                    {{ strtoupper(substr($driver['driverName'] ?? 'D', 0, 1)) }}
                </div>
                <div>
                    <div style="font-size: 15px; font-weight: 700; color: var(--text-primary);">{{ $driver['driverName'] ?? 'Driver' }}</div>
                    <div class="mono-accent" style="font-size: 12px;">{{ $driver['employeeCode'] ?? '-' }}</div>
                </div>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 12px; display: flex; flex-direction: column; gap: 8px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between; gap: 8px;">
                    <span class="card-subtitle">ID Driver</span>
                    <span class="mono-muted" style="font-size: 11px;">{{ $driverId }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 8px;">
                    <span class="card-subtitle">Telepon</span>
                    <span>{{ $driver['phone'] ?? '-' }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 8px;">
                    <span class="card-subtitle">Kendaraan</span>
                    <span style="font-weight: 600;">{{ $driver['plateNumber'] ?? '-' }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 8px;">
                    <span class="card-subtitle">Delivery Aktif</span>
                    <span class="mono-muted" style="font-size: 11px;">{{ $driver['currentDeliveryId'] ?? '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="data-card">
        <div class="card-header-bar">
            <h3 class="card-title">Riwayat Titik Geospasial</h3>
            <span class="card-subtitle">{{ count($history) }} titik rekaman</span>
        </div>

        <div id="driver-history-map" class="fleet-map-container" style="height: 340px;"></div>

        <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
            <table class="armada-table">
                <thead>
                    <tr>
                        <th>Waktu Rekam</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Akurasi</th>
                        <th>Kecepatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $h)
                    <tr>
                        <td class="mono-muted" style="font-size: 12px;">
                            {{ !empty($h['recordedAt']) ? \Carbon\Carbon::parse($h['recordedAt'])->setTimezone('Asia/Jakarta')->format('d M H:i:s') : '-' }}
                        </td>
                        <td class="mono-muted">{{ $h['latitude'] ?? '-' }}</td>
                        <td class="mono-muted">{{ $h['longitude'] ?? '-' }}</td>
                        <td class="mono-muted">{{ isset($h['accuracyM']) ? $h['accuracyM'] . ' m' : '-' }}</td>
                        <td>{{ $h['speedMps'] ?? ($h['speed'] ?? '0') }} m/s</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="empty-cell">Belum ada riwayat koordinat GPS dari backend.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var currentLoc = @json($driver['location'] ?? null);
        var historyPoints = @json($history);

        var defaultLat = -6.2088;
        var defaultLng = 106.8456;
        var hasPoint = false;

        if (currentLoc && currentLoc.latitude != null && currentLoc.longitude != null) {
            defaultLat = parseFloat(currentLoc.latitude);
            defaultLng = parseFloat(currentLoc.longitude);
            hasPoint = true;
        } else if (historyPoints.length > 0 && historyPoints[0].latitude != null && historyPoints[0].longitude != null) {
            defaultLat = parseFloat(historyPoints[0].latitude);
            defaultLng = parseFloat(historyPoints[0].longitude);
            hasPoint = true;
        }

        var map = L.map('driver-history-map', {
            zoomControl: true,
            attributionControl: false
        }).setView([defaultLat, defaultLng], hasPoint ? 14 : 11);

        window.ArmadaTheme.attachTileLayer(map);

        var coords = [];
        historyPoints.forEach(function (pt) {
            if (pt.latitude != null && pt.longitude != null) {
                var lat = parseFloat(pt.latitude);
                var lng = parseFloat(pt.longitude);
                if (!isNaN(lat) && !isNaN(lng)) {
                    coords.push([lat, lng]);
                }
            }
        });

        if (coords.length > 1) {
            var line = L.polyline(coords, { color: '#2563eb', weight: 3 }).addTo(map);
            map.fitBounds(line.getBounds(), { padding: [25, 25], maxZoom: 15 });
        }

        if (hasPoint) {
            var marker = L.marker([defaultLat, defaultLng]).addTo(map);
            marker.bindPopup('<strong>{{ $driver["driverName"] ?? "Driver" }}</strong><br>' + defaultLat.toFixed(5) + ', ' + defaultLng.toFixed(5)).openPopup();
        }
    });
</script>
@endpush
