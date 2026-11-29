@extends('layouts.admin')

@section('title', 'Manajemen Pengiriman')
@section('page_title', 'Manajemen Order Distribusi & Pengiriman')

@section('content')
<div class="toolbar-row">
    <form action="{{ route('admin.deliveries.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 240px;" placeholder="Cari kode DO, tujuan, driver, plat..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 170px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            @foreach(['ASSIGNED', 'ACCEPTED', 'EN_ROUTE', 'ARRIVED', 'UNLOADING', 'DELIVERED', 'COMPLETED', 'FAILED', 'CANCELLED'] as $st)
                <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        @if(!empty($search) || $statusFilter !== 'ALL')
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <a href="{{ route('admin.deliveries.create') }}" class="btn btn-primary btn-sm">Buat Order Baru</a>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Daftar Surat Jalan &amp; Distribusi ({{ count($deliveries) }})</h3>
        <span class="card-subtitle">Total Backend: {{ $totalCount }} order</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Kode Delivery</th>
                    <th>Tujuan (Stops)</th>
                    <th>Driver &amp; Kendaraan</th>
                    <th>Barang</th>
                    <th>Mode Rute</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $del)
                @php
                    $status = strtoupper($del['status'] ?? 'UNKNOWN');
                    $badge = match(true) {
                        in_array($status, ['COMPLETED', 'DELIVERED']) => 'badge-success',
                        in_array($status, ['EN_ROUTE', 'ACCEPTED', 'ARRIVED', 'UNLOADING']) => 'badge-info',
                        $status === 'ASSIGNED' => 'badge-warning',
                        in_array($status, ['FAILED', 'CANCELLED']) => 'badge-danger',
                        default => 'badge-neutral',
                    };
                    $stops = is_array($del['stops'] ?? null) ? $del['stops'] : [];
                    $items = is_array($del['items'] ?? null) ? $del['items'] : [];
                    $totalQty = array_sum(array_map(fn($i) => (int) ($i['quantity'] ?? 0), $items));
                @endphp
                <tr>
                    <td>
                        <div class="mono-accent">{{ $del['deliveryCode'] ?? '-' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">
                            {{ !empty($del['createdAt']) ? \Carbon\Carbon::parse($del['createdAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}
                        </div>
                    </td>
                    <td style="font-size: 12px;">
                        @if(!empty($stops))
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $stops[0]['destinationName'] ?? '-' }}</div>
                            <div class="card-subtitle">{{ $stops[0]['address'] ?? '' }} @if(count($stops) > 1) (+{{ count($stops) - 1 }} titik lain) @endif</div>
                        @else
                            <span class="card-subtitle">-</span>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $del['driver']['displayName'] ?? 'Belum Ditugaskan' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ $del['vehicle']['plateNumber'] ?? '-' }}</div>
                    </td>
                    <td style="font-size: 12px;">
                        <div>{{ count($items) }} jenis ({{ $totalQty }} unit)</div>
                    </td>
                    <td>
                        <span class="badge badge-neutral">{{ $del['routeMode'] ?? 'MANUAL' }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $badge }}">{{ $status }}</span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 6px;">
                            <a href="{{ route('admin.deliveries.show', $del['id']) }}" class="btn btn-secondary btn-sm">Detail</a>
                            @if(!in_array($status, ['COMPLETED', 'FAILED', 'CANCELLED']))
                                <form action="{{ route('admin.deliveries.complete', $del['id']) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Tandai pengiriman ini selesai?')">Selesai</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-cell">Tidak ada order pengiriman yang cocok dengan filter.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
