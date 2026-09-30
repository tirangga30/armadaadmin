@extends('layouts.admin')

@section('title', 'Manajemen Pengiriman (Deliveries)')
@section('page_title', 'Manajemen Order Distribusi & Pengiriman')

@section('content')
<!-- Filter & Action Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <form action="{{ route('admin.deliveries.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center;">
        <input type="text" name="search" class="form-control" style="width: 250px;" placeholder="Cari nomor DO, klien, driver..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 170px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            <option value="ASSIGNED" {{ $statusFilter === 'ASSIGNED' ? 'selected' : '' }}>ASSIGNED</option>
            <option value="ACCEPTED" {{ $statusFilter === 'ACCEPTED' ? 'selected' : '' }}>ACCEPTED</option>
            <option value="EN_ROUTE" {{ $statusFilter === 'EN_ROUTE' ? 'selected' : '' }}>EN_ROUTE</option>
            <option value="DELIVERED" {{ $statusFilter === 'DELIVERED' ? 'selected' : '' }}>DELIVERED</option>
            <option value="COMPLETED" {{ $statusFilter === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
            <option value="CANCELLED" {{ $statusFilter === 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>

    <a href="{{ route('admin.deliveries.create') }}" class="btn btn-primary">
        <i data-lucide="plus" style="width: 15px; height: 15px;"></i>
        <span>Buat Order Pengiriman Baru</span>
    </a>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="truck" style="width: 18px; height: 18px; color: #60a5fa;"></i>
            <h3 class="card-title">Daftar Surat Jalan & Distribusi ({{ count($deliveries) }})</h3>
        </div>
        <span style="font-size: 12px; color: var(--text-muted);">State Machine: ASSIGNED &rarr; EN_ROUTE &rarr; DELIVERED &rarr; COMPLETED</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Nomor DO</th>
                    <th>Klien Penerima</th>
                    <th>Rute (Asal &rarr; Tujuan)</th>
                    <th>Driver & Kendaraan</th>
                    <th>Muatan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $del)
                @php
                    $status = strtoupper($del['status'] ?? 'PENDING');
                    $badge = match($status) {
                        'COMPLETED', 'DELIVERED' => 'badge-success',
                        'EN_ROUTE', 'ACCEPTED' => 'badge-info',
                        'ASSIGNED' => 'badge-warning',
                        'CANCELLED' => 'badge-danger',
                        default => 'badge-neutral',
                    };
                @endphp
                <tr>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: #38bdf8;">
                        {{ $del['orderNumber'] }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $del['clientName'] }}
                    </td>
                    <td style="font-size: 12px;">
                        <div><strong style="color: var(--text-muted);">Dari:</strong> {{ $del['origin'] }}</div>
                        <div style="margin-top: 3px;"><strong style="color: #60a5fa;">Ke:</strong> {{ $del['destination'] }}</div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $del['assignedDriver'] ?? 'Belum Ditugaskan' }}</div>
                        <div style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted);">{{ $del['plateNumber'] ?? '-' }}</div>
                    </td>
                    <td style="font-size: 12px;">
                        <div>{{ $del['totalItems'] }} Koli / Barang</div>
                        <div style="font-family: var(--font-mono); color: var(--text-muted); font-size: 11px;">{{ $del['totalWeightKg'] }} Kg</div>
                    </td>
                    <td>
                        <span class="badge {{ $badge }}">{{ $status }}</span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 6px;">
                            <a href="{{ route('admin.deliveries.show', $del['id']) }}" class="btn btn-secondary btn-sm" title="Lihat Detail & POD">
                                <i data-lucide="eye" style="width: 12px; height: 12px;"></i>
                                <span>Detail</span>
                            </a>

                            @if($status !== 'COMPLETED' && $status !== 'CANCELLED')
                                <form action="{{ route('admin.deliveries.complete', $del['id']) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm" title="Tandai Selesai" onclick="return confirm('Selesaikan pengiriman ini?')">
                                        <i data-lucide="check" style="width: 12px; height: 12px;"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        Belum ada order pengiriman. Klik tombol "Buat Order Pengiriman Baru" di atas.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
