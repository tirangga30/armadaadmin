@extends('layouts.admin')

@section('title', 'Pemantauan & Override Pengiriman')
@section('page_title', 'Daftar Seluruh Delivery Order (Lintas Owner)')

@section('content')
<div class="toolbar-row">
    <form action="{{ route('admin.deliveries.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 240px;" placeholder="Cari kode DO, owner, driver, tujuan..." value="{{ $search }}">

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

    <span class="card-subtitle">Pembuatan order dikelola melalui Owner Mobile; Admin memantau &amp; melakukan override</span>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Monitoring Delivery Order Lintas Owner ({{ count($deliveries) }})</h3>
        <span class="card-subtitle">Total: {{ $totalCount }} order</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Kode Delivery &amp; Pembuat</th>
                    <th>Tujuan &amp; Rute</th>
                    <th>Driver &amp; Armada</th>
                    <th>Muatan</th>
                    <th>Status Real-Time</th>
                    <th style="text-align: right;">Aksi</th>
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
                            Owner: {{ !empty($del['createdBy']) ? substr((string) $del['createdBy'], 0, 8) : '-' }}
                            &middot; {{ !empty($del['createdAt']) ? \Carbon\Carbon::parse($del['createdAt'])->setTimezone('Asia/Jakarta')->format('d M H:i') : '-' }}
                        </div>
                    </td>
                    <td style="font-size: 12px;">
                        @if(!empty($stops))
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $stops[0]['destinationName'] ?? '-' }}</div>
                            <div class="card-subtitle">{{ $stops[0]['address'] ?? '' }} @if(count($stops) > 1) (+{{ count($stops) - 1 }} stop) @endif</div>
                        @else
                            <span class="card-subtitle">-</span>
                        @endif
                        <div style="margin-top: 4px;"><span class="badge badge-neutral">{{ $del['routeMode'] ?? 'MANUAL' }}</span></div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $del['driver']['displayName'] ?? 'Belum Ditugaskan' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ $del['vehicle']['plateNumber'] ?? '-' }}</div>
                    </td>
                    <td style="font-size: 12px;">
                        <div>{{ count($items) }} jenis ({{ $totalQty }} unit)</div>
                    </td>
                    <td>
                        <span class="badge {{ $badge }}">{{ $status }}</span>
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 6px;">
                            <a href="{{ route('admin.deliveries.show', $del['id']) }}" class="btn btn-secondary btn-sm">Detail / POD / Override</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Tidak ada order pengiriman yang cocok dengan filter.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
