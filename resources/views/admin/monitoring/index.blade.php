@extends('layouts.admin')

@section('title', 'Pemantauan Sistem & Kesehatan API')
@section('page_title', 'Pemantauan Infrastruktur & Sub-Sistem Backend')

@section('content')
<div class="toolbar-row">
    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
        <span class="badge {{ $liveness['success'] ? 'badge-success' : 'badge-danger' }}" style="font-size: 12px; padding: 5px 10px;">
            BACKEND STATUS: {{ $liveness['success'] ? 'OPTIMAL' : 'GANGGUAN' }}
        </span>
        <span class="mono-muted" style="font-size: 13px;">
            Latensi Gateway: <strong id="current-latency-display" class="mono-accent">{{ $latencyMs }} ms</strong>
        </span>
    </div>

    <div style="display: flex; gap: 8px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="pingServer()">Uji Latensi (Ping)</button>
        <a href="{{ route('admin.monitoring.index') }}" class="btn btn-primary btn-sm">Segarkan Status</a>
    </div>
</div>

<div class="grid-metrics" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    @foreach($services as $key => $srv)
    <div class="metric-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
            <div>
                <h4 style="font-size: 14px; font-weight: 700; color: var(--text-primary);">{{ $srv['name'] }}</h4>
                <div class="card-subtitle" style="margin-top: 2px;">{{ $srv['details'] }}</div>
            </div>
            <span class="badge {{ $srv['status'] === 'UP' ? 'badge-success' : 'badge-danger' }}">
                {{ $srv['status'] }}
            </span>
        </div>

        <div style="border-top: 1px solid var(--border-subtle); padding-top: 10px; margin-top: 4px; display: flex; justify-content: space-between; font-size: 12px; color: var(--text-muted);">
            <span>Latensi: <strong style="color: var(--text-primary);">{{ $srv['latency'] }}</strong></span>
            <span>Uptime: <strong style="color: var(--text-primary);">{{ $srv['uptime'] }}</strong></span>
        </div>
    </div>
    @endforeach
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Respon Raw Backend Health API (/v1/health/readiness)</h3>
        <span class="mono-muted" style="font-size: 11px;">{{ config('armada.api_base_url') }}/health/readiness</span>
    </div>

    <div style="padding: 16px;">
        <pre class="raw-json-box">{{ json_encode($rawHealth, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function pingServer() {
        var display = document.getElementById('current-latency-display');
        display.textContent = 'Menguji...';

        fetch("{{ route('admin.monitoring.ping') }}")
            .then(function (res) { return res.json(); })
            .then(function (data) {
                display.textContent = data.latencyMs + ' ms';
            })
            .catch(function () {
                display.textContent = 'Gagal';
            });
    }
</script>
@endpush
