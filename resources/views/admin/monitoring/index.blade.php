@extends('layouts.admin')

@section('title', 'Pemantauan Sistem & Kesehatan API')
@section('page_title', 'Pemantauan Infrastruktur & Sub-Sistem Backend')

@section('content')
<!-- Top Status Bar & Ping Tool -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <span class="badge {{ $liveness['success'] ? 'badge-success' : 'badge-danger' }}" style="font-size: 13px; padding: 6px 12px;">
            <span class="status-dot {{ $liveness['success'] ? '' : 'danger' }}"></span>
            <span>BACKEND STATUS: {{ $liveness['success'] ? 'OPTIMAL' : 'GANGGUAN' }}</span>
        </span>
        <span style="font-size: 13px; color: var(--text-secondary); font-family: var(--font-mono);">
            Respons Gateway: <strong id="current-latency-display" style="color: #60a5fa;">{{ $latencyMs }} ms</strong>
        </span>
    </div>

    <div style="display: flex; gap: 10px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="pingServer()">
            <i data-lucide="radio" style="width: 14px; height: 14px; color: #10b981;"></i>
            <span>Uji Latensi Server (Ping)</span>
        </button>
        <a href="{{ route('admin.monitoring.index') }}" class="btn btn-primary btn-sm">
            <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
            <span>Segarkan Status</span>
        </a>
    </div>
</div>

<!-- Services Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px;">
    @foreach($services as $key => $srv)
    <div class="metric-card" style="position: relative; overflow: hidden;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h4 style="font-size: 14px; font-weight: 700; color: var(--text-primary);">{{ $srv['name'] }}</h4>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">{{ $srv['details'] }}</div>
            </div>
            <span class="badge {{ $srv['status'] === 'UP' ? 'badge-success' : 'badge-danger' }}">
                {{ $srv['status'] }}
            </span>
        </div>

        <div style="border-top: 1px solid var(--border-subtle); padding-top: 12px; margin-top: 4px; display: flex; justify-content: space-between; font-size: 12px;">
            <span style="color: var(--text-muted);">Latensi: <strong>{{ $srv['latency'] }}</strong></span>
            <span style="color: var(--text-muted);">Uptime: <strong>{{ $srv['uptime'] }}</strong></span>
        </div>
    </div>
    @endforeach
</div>

<!-- Raw Telemetry Payload Card -->
<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="terminal" style="width: 18px; height: 18px; color: #38bdf8;"></i>
            <h3 class="card-title">Respon Raw Backend Health API (/v1/health/readiness)</h3>
        </div>
        <span style="font-size: 11px; font-family: var(--font-mono); color: var(--text-muted);">
            Endpoint: {{ config('armada.api_base_url') }}/health/readiness
        </span>
    </div>

    <div style="padding: 16px 20px;">
        <pre style="background-color: var(--bg-main); border: 1px solid var(--border-prominent); border-radius: 6px; padding: 14px; font-family: var(--font-mono); font-size: 12px; color: #38bdf8; overflow-x: auto;">
{{ json_encode($rawHealth, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}
        </pre>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function pingServer() {
        const display = document.getElementById('current-latency-display');
        display.textContent = 'Menguji...';

        fetch("{{ route('admin.monitoring.ping') }}")
            .then(res => res.json())
            .then(data => {
                display.textContent = data.latencyMs + ' ms';
            })
            .catch(err => {
                display.textContent = 'Gagal';
            });
    }
</script>
@endpush
