@extends('layouts.admin')

@section('title', 'Daftar Pengemudi Armada')
@section('page_title', 'Registri & Status Pengemudi (Driver Fleet)')

@section('content')
<div class="toolbar-row">
    <form action="{{ route('admin.drivers.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 240px;" placeholder="Cari nama, kode karyawan, plat..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 170px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            @foreach(['AVAILABLE', 'ON_DELIVERY', 'ASSIGNED', 'DRIVING', 'DELIVERING', 'OFFLINE'] as $st)
                <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>

    <span class="card-subtitle">Total: <strong>{{ count($drivers) }}</strong> pengemudi terdata</span>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Daftar Pengemudi Terhubung</h3>
        <a href="{{ route('admin.fleet.index') }}" class="btn btn-secondary btn-sm">Pantau di Peta</a>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Driver</th>
                    <th>Kode Karyawan</th>
                    <th>Status Operasional</th>
                    <th>Kendaraan</th>
                    <th>Koordinat Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($drivers as $d)
                @php
                    $opStatus = strtoupper($d['operationalStatus'] ?? 'OFFLINE');
                    $badgeClass = match($opStatus) {
                        'AVAILABLE', 'ONLINE' => 'badge-success',
                        'ON_DELIVERY', 'ASSIGNED', 'DRIVING' => 'badge-info',
                        'ARRIVED', 'DELIVERING' => 'badge-warning',
                        default => 'badge-neutral',
                    };
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $d['driverName'] ?? 'Driver' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ $d['phone'] ?? ($d['driverId'] ?? '-') }}</div>
                    </td>
                    <td class="mono-accent">{{ $d['employeeCode'] ?? '-' }}</td>
                    <td><span class="badge {{ $badgeClass }}">{{ $opStatus }}</span></td>
                    <td style="font-weight: 600; color: var(--text-primary);">{{ $d['plateNumber'] ?? '-' }}</td>
                    <td class="mono-muted" style="font-size: 12px;">
                        @if(!empty($d['location']) && isset($d['location']['latitude'], $d['location']['longitude']))
                            {{ $d['location']['latitude'] }}, {{ $d['location']['longitude'] }}
                        @else
                            <span class="card-subtitle">Belum ada data GPS</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.drivers.show', $d['driverId']) }}" class="btn btn-secondary btn-sm">Detail &amp; Riwayat</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Tidak ada driver ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
