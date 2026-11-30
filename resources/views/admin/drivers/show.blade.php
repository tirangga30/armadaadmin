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
                <div style="display: flex; justify-content: space-between; gap: 8px;">
                    <span class="card-subtitle">Koordinat Terakhir</span>
                    <span class="mono-muted" style="font-size: 11px;">
                        @if(!empty($driver['location']) && isset($driver['location']['latitude'], $driver['location']['longitude']))
                            <a href="https://maps.google.com/?q={{ $driver['location']['latitude'] }},{{ $driver['location']['longitude'] }}" target="_blank" rel="noopener">
                                {{ $driver['location']['latitude'] }}, {{ $driver['location']['longitude'] }}
                            </a>
                        @else
                            Belum ada GPS
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="data-card">
        <div class="card-header-bar">
            <h3 class="card-title">Riwayat Titik Lokasi GPS</h3>
            <span class="card-subtitle">{{ count($history) }} titik rekaman</span>
        </div>

        <div class="table-responsive">
            <table class="armada-table">
                <thead>
                    <tr>
                        <th>Waktu Rekam (WIB)</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Akurasi</th>
                        <th>Kecepatan</th>
                        <th>Tautan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $h)
                    <tr>
                        <td class="mono-muted" style="font-size: 12px;">
                            {{ !empty($h['recordedAt']) ? \Carbon\Carbon::parse($h['recordedAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : '-' }}
                        </td>
                        <td class="mono-muted">{{ $h['latitude'] ?? '-' }}</td>
                        <td class="mono-muted">{{ $h['longitude'] ?? '-' }}</td>
                        <td class="mono-muted">{{ isset($h['accuracyM']) ? $h['accuracyM'] . ' m' : '-' }}</td>
                        <td>{{ $h['speedMps'] ?? ($h['speed'] ?? '0') }} m/s</td>
                        <td>
                            @if(isset($h['latitude'], $h['longitude']))
                                <a href="https://maps.google.com/?q={{ $h['latitude'] }},{{ $h['longitude'] }}" target="_blank" rel="noopener">Buka Peta</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Belum ada riwayat koordinat GPS.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
