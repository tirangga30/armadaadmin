@extends('layouts.admin')

@section('title', 'Detail Driver - ' . ($driver['driverName'] ?? 'Driver'))
@section('page_title', 'Profil & Riwayat Lokasi Driver')

@section('content')
<div style="margin-bottom: 20px;">
    <a href="{{ route('admin.drivers.index') }}" class="btn btn-secondary btn-sm">
        <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
        <span>Kembali ke Daftar Driver</span>
    </a>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    <!-- Driver Info Card -->
    <div class="data-card">
        <div class="card-header-bar">
            <h3 class="card-title">Informasi Pengemudi</h3>
            <span class="badge badge-success">{{ $driver['operationalStatus'] ?? 'AVAILABLE' }}</span>
        </div>

        <div style="padding: 20px; display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div class="user-avatar" style="width: 48px; height: 48px; font-size: 20px; border-radius: 10px;">
                    {{ strtoupper(substr($driver['driverName'] ?? 'D', 0, 1)) }}
                </div>
                <div>
                    <h2 style="font-size: 16px; font-weight: 700; color: var(--text-primary);">{{ $driver['driverName'] ?? 'Driver Utama' }}</h2>
                    <div style="font-size: 12px; font-family: var(--font-mono); color: #38bdf8;">{{ $driver['employeeCode'] ?? 'EMP-DEFAULT-001' }}</div>
                </div>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 14px; display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">ID Driver:</span>
                    <span style="font-family: var(--font-mono); font-size: 11px;">{{ $driverId }}</span>
                </div>

                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">Kendaraan Aktif:</span>
                    <span style="font-weight: 600; color: var(--text-primary);">{{ $driver['plateNumber'] ?? 'Tersedia' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">Pengiriman Berjalan:</span>
                    <span style="font-weight: 600;">{{ $driver['currentDeliveryId'] ?? 'Tidak ada pengiriman aktif' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Map & Location History Breadcrumbs -->
    <div class="data-card">
        <div class="card-header-bar">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="navigation" style="width: 18px; height: 18px; color: #60a5fa;"></i>
                <h3 class="card-title">Riwayat Titik Geospasial (Location Breadcrumbs)</h3>
            </div>
            <span style="font-size: 12px; color: var(--text-muted);">
                {{ count($history) }} Titik Rekaman Terakhir
            </span>
        </div>

        <div id="driver-history-map" class="fleet-map-container" style="height: 380px;"></div>

        <div style="padding: 16px 20px;">
            <h4 style="font-size: 13px; font-weight: 600; margin-bottom: 10px; color: var(--text-secondary);">Log Riwayat Titik</h4>
            <div style="max-height: 180px; overflow-y: auto;">
                <table class="armada-table" style="font-size: 12px;">
                    <thead>
                        <tr>
                            <th>Waktu Rekam</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                            <th>Kecepatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $h)
                        <tr>
                            <td style="font-family: var(--font-mono);">
                                {{ \Carbon\Carbon::parse($h['recordedAt'] ?? now())->setTimezone('Asia/Jakarta')->format('H:i:s') }}
                            </td>
                            <td style="font-family: var(--font-mono);">{{ $h['latitude'] ?? '-' }}</td>
                            <td style="font-family: var(--font-mono);">{{ $h['longitude'] ?? '-' }}</td>
                            <td>{{ $h['speed'] ?? '0' }} km/jam</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 16px;">
                                Menggunakan koordinat dasar Jakarta (-6.2088, 106.8456). Belum ada rekaman batch lokasi baru.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const map = L.map('driver-history-map', {
            zoomControl: true,
            attributionControl: false
        }).setView([-6.2088, 106.8456], 13);

        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19
        }).addTo(map);

        const currentMarker = L.marker([-6.2088, 106.8456]).addTo(map);
        currentMarker.bindPopup("<b>Posisi Driver Saat Ini</b><br>Jakarta Pusat").openPopup();
    });
</script>
@endpush
