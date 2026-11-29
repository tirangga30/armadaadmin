@extends('layouts.admin')

@section('title', 'Log Aktivitas & Audit Sistem')
@section('page_title', 'Jejak Aktivitas Operasional & Audit (Read-Only)')

@section('content')
<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Log Aktivitas Sistem ({{ count($logs) }})</h3>
        <span class="card-subtitle">Agregasi event aktual dari sesi admin, SOS, dan pengiriman backend</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Aktor</th>
                    <th>Aksi</th>
                    <th>Entitas</th>
                    <th>Hasil</th>
                    <th>Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ !empty($log['timestamp']) ? \Carbon\Carbon::parse($log['timestamp'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : '-' }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $log['actor'] ?? '-' }}
                    </td>
                    <td>
                        <span class="badge badge-info">{{ $log['action'] ?? '-' }}</span>
                    </td>
                    <td style="font-size: 12px;">
                        <div>{{ $log['entity'] ?? '-' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ substr((string) ($log['entityId'] ?? '-'), 0, 12) }}</div>
                    </td>
                    <td>
                        @if(($log['result'] ?? '') === 'SUCCESS')
                            <span class="badge badge-success">SUCCESS</span>
                        @elseif(($log['result'] ?? '') === 'ALERT')
                            <span class="badge badge-danger">ALERT</span>
                        @else
                            <span class="badge badge-warning">{{ $log['result'] ?? '-' }}</span>
                        @endif
                    </td>
                    <td style="font-size: 12px; color: var(--text-secondary); max-width: 280px;">
                        {{ $log['details'] ?? '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Belum ada catatan aktivitas yang tersedia.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
