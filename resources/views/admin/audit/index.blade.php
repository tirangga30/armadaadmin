@extends('layouts.admin')

@section('title', 'Log Audit & Keamanan Sistem')
@section('page_title', 'Jejak Audit Keamanan & Operasional (Audit Trail)')

@section('content')
<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="shield-check" style="width: 18px; height: 18px; color: #10b981;"></i>
            <h3 class="card-title">Jejak Aktivitas & Peristiwa Sistem (Read-Only)</h3>
        </div>
        <span style="font-size: 12px; color: var(--text-muted);">Integritas Audit Terjamin</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Aktor / Pengguna</th>
                    <th>Aksi Dilakukan</th>
                    <th>Entitas Target</th>
                    <th>Alamat IP</th>
                    <th>Hasil</th>
                    <th>Detail Peristiwa</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                <tr>
                    <td style="font-family: var(--font-mono); font-size: 12px;">
                        {{ \Carbon\Carbon::parse($log['timestamp'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $log['actor'] }}
                    </td>
                    <td>
                        <span class="badge badge-info">{{ $log['action'] }}</span>
                    </td>
                    <td style="font-size: 12px;">
                        <span style="color: var(--text-secondary);">{{ $log['entity'] }}</span>
                        <div style="font-family: var(--font-mono); font-size: 10px; color: var(--text-muted);">{{ substr($log['entityId'], 0, 12) }}...</div>
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted);">
                        {{ $log['ipAddress'] }}
                    </td>
                    <td>
                        @if($log['result'] === 'SUCCESS')
                            <span class="badge badge-success">SUCCESS</span>
                        @elseif($log['result'] === 'ALERT_TRIGGERED')
                            <span class="badge badge-danger">ALERT</span>
                        @else
                            <span class="badge badge-warning">{{ $log['result'] }}</span>
                        @endif
                    </td>
                    <td style="font-size: 12px; color: var(--text-secondary); max-width: 250px;">
                        {{ $log['details'] }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
