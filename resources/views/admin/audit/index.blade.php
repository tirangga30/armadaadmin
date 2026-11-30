@extends('layouts.admin')

@section('title', 'Audit Log & Kepatuhan Keamanan')
@section('page_title', 'Pusat Log Audit & Tinjauan Keamanan (Append-Only)')

@section('content')
<div class="grid-metrics">
    <div class="metric-card">
        <div class="metric-label">Total Jejak Audit</div>
        <div class="metric-value">{{ $stats['total'] }}</div>
        <div class="metric-sub"><span>Append-Only (Read-Only)</span></div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Status SUCCESS</div>
        <div class="metric-value">{{ $stats['success'] }}</div>
        <div class="metric-sub"><span class="badge badge-success">Terverifikasi</span></div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Status FAILED</div>
        <div class="metric-value">{{ $stats['failed'] }}</div>
        <div class="metric-sub"><span class="badge badge-danger">Gagal / Ditolak</span></div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Event Keamanan &amp; Override</div>
        <div class="metric-value">{{ $stats['security'] }}</div>
        <div class="metric-sub"><span class="badge badge-warning">Login, RBAC, Revoke, Override</span></div>
    </div>
</div>

<div class="toolbar-row">
    <form action="{{ route('admin.audit.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 230px;" placeholder="Cari actorUserId, entityId, aksi..." value="{{ $search }}">

        <select name="category" class="form-control" style="width: 200px;">
            <option value="ALL" {{ $category === 'ALL' ? 'selected' : '' }}>Semua Kategori</option>
            <option value="AUTH_SESSION" {{ $category === 'AUTH_SESSION' ? 'selected' : '' }}>Autentikasi &amp; Sesi</option>
            <option value="USER_RBAC" {{ $category === 'USER_RBAC' ? 'selected' : '' }}>Akun &amp; RBAC</option>
            <option value="OVERRIDE_EMG" {{ $category === 'OVERRIDE_EMG' ? 'selected' : '' }}>Override &amp; Darurat</option>
            <option value="OPERATIONAL" {{ $category === 'OPERATIONAL' ? 'selected' : '' }}>Armada &amp; Pengiriman</option>
        </select>

        <select name="result" class="form-control" style="width: 150px;">
            <option value="ALL" {{ $resultFilter === 'ALL' ? 'selected' : '' }}>Semua Hasil</option>
            <option value="SUCCESS" {{ $resultFilter === 'SUCCESS' ? 'selected' : '' }}>SUCCESS</option>
            <option value="FAILED" {{ $resultFilter === 'FAILED' ? 'selected' : '' }}>FAILED</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        @if(!empty($search) || $category !== 'ALL' || $resultFilter !== 'ALL')
            <a href="{{ route('admin.audit.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <span class="card-subtitle">Catatan tidak dapat diubah atau dihapus melalui antarmuka pengguna</span>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Log Audit Sistem Append-Only ({{ count($logs) }})</h3>
        <span class="card-subtitle">actorUserId &middot; action &middot; entityType &middot; entityId &middot; timestamp &middot; result</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Aktor (actorUserId)</th>
                    <th>Jenis Aksi (action)</th>
                    <th>Target (entityType / entityId)</th>
                    <th>Hasil</th>
                    <th>Detail &amp; Sumber</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                @php
                    $res = strtoupper($log['result'] ?? 'SUCCESS');
                @endphp
                <tr>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ !empty($log['timestamp']) ? \Carbon\Carbon::parse($log['timestamp'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : '-' }}
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $log['actor'] ?? '-' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">ID: {{ substr((string) ($log['actorUserId'] ?? '-'), 0, 16) }}</div>
                    </td>
                    <td>
                        <span class="badge badge-info">{{ $log['action'] ?? '-' }}</span>
                    </td>
                    <td style="font-size: 12px;">
                        <div style="font-weight: 600;">{{ $log['entityType'] ?? '-' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ substr((string) ($log['entityId'] ?? '-'), 0, 18) }}</div>
                    </td>
                    <td>
                        @if($res === 'SUCCESS')
                            <span class="badge badge-success">SUCCESS</span>
                        @else
                            <span class="badge badge-danger">FAILED</span>
                        @endif
                    </td>
                    <td style="font-size: 12px; color: var(--text-secondary); max-width: 300px;">
                        <div>{{ $log['details'] ?? '-' }}</div>
                        @if(!empty($log['ipAddress']))
                            <div class="mono-muted" style="font-size: 11px; margin-top: 2px;">IP/Sumber: {{ $log['ipAddress'] }}</div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Tidak ada catatan audit yang cocok dengan filter.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
