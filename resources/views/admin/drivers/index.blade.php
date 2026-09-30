@extends('layouts.admin')

@section('title', 'Daftar Pengemudi Armada')
@section('page_title', 'Registri & Status Pengemudi (Driver Fleet)')

@section('content')
<!-- Filter Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <form action="{{ route('admin.drivers.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center;">
        <input type="text" name="search" class="form-control" style="width: 250px;" placeholder="Cari nama, kode karyawan, plat..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 170px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            <option value="AVAILABLE" {{ $statusFilter === 'AVAILABLE' ? 'selected' : '' }}>AVAILABLE (Siaga)</option>
            <option value="ASSIGNED" {{ $statusFilter === 'ASSIGNED' ? 'selected' : '' }}>ASSIGNED (Ditugaskan)</option>
            <option value="DRIVING" {{ $statusFilter === 'DRIVING' ? 'selected' : '' }}>DRIVING (Di Jalan)</option>
            <option value="DELIVERING" {{ $statusFilter === 'DELIVERING' ? 'selected' : '' }}>DELIVERING (Bongkar)</option>
            <option value="OFFLINE" {{ $statusFilter === 'OFFLINE' ? 'selected' : '' }}>OFFLINE (Nonaktif)</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>

    <div style="font-size: 13px; color: var(--text-muted);">
        Total: <strong>{{ count($drivers) }}</strong> pengemudi terdata
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="user-check" style="width: 18px; height: 18px; color: #10b981;"></i>
            <h3 class="card-title">Daftar Pengemudi Terhubung</h3>
        </div>
        <a href="{{ route('admin.fleet.index') }}" class="btn btn-secondary btn-sm">
            <i data-lucide="map" style="width: 13px; height: 13px;"></i>
            <span>Pantau di Peta</span>
        </a>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Driver & ID</th>
                    <th>Kode Karyawan</th>
                    <th>Status Operasional</th>
                    <th>Kendaraan Aktif</th>
                    <th>Pengiriman Aktif</th>
                    <th>Koordinat Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($drivers as $d)
                @php
                    $opStatus = strtoupper($d['operationalStatus'] ?? 'AVAILABLE');
                    $badgeClass = match($opStatus) {
                        'AVAILABLE', 'ONLINE' => 'badge-success',
                        'ASSIGNED', 'DRIVING' => 'badge-info',
                        'ARRIVED', 'DELIVERING' => 'badge-warning',
                        default => 'badge-neutral',
                    };
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $d['driverName'] ?? 'Driver' }}</div>
                        <div style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted);">{{ substr($d['driverId'] ?? '', 0, 13) }}...</div>
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 600; color: #38bdf8;">
                        {{ $d['employeeCode'] ?? 'EMP-DEFAULT-001' }}
                    </td>
                    <td>
                        <span class="badge {{ $badgeClass }}">
                            <span class="status-dot" style="width: 6px; height: 6px; background-color: currentColor;"></span>
                            <span>{{ $opStatus }}</span>
                        </span>
                    </td>
                    <td>
                        <span style="font-weight: 600; color: var(--text-primary);">{{ $d['plateNumber'] ?? 'Belum Ditugaskan' }}</span>
                    </td>
                    <td>
                        @if(!empty($d['currentDeliveryId']))
                            <span class="badge badge-info">ID: {{ substr($d['currentDeliveryId'], 0, 8) }}</span>
                        @else
                            <span style="font-size: 12px; color: var(--text-muted);">Tidak ada</span>
                        @endif
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 12px;">
                        @if(!empty($d['location']))
                            <span>{{ $d['location']['latitude'] }}, {{ $d['location']['longitude'] }}</span>
                        @else
                            <span style="color: var(--text-muted);">-6.2088, 106.8456</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.drivers.show', $d['driverId']) }}" class="btn btn-secondary btn-sm">
                            <i data-lucide="eye" style="width: 12px; height: 12px;"></i>
                            <span>Detail & Riwayat</span>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        Tidak ada driver ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
