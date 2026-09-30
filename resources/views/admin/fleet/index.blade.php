@extends('layouts.admin')

@section('title', 'Pelacakan Armada & GPS Live')
@section('page_title', 'Peta Operasional & Pelacakan Driver Real-Time')

@section('content')
<div style="display: flex; gap: 20px; height: calc(100vh - 140px);">
    <!-- Map Canvas Area -->
    <div style="flex: 1; display: flex; flex-direction: column; background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 10px; overflow: hidden;">
        <!-- Map Control Bar -->
        <div style="padding: 12px 16px; background-color: var(--bg-surface-elevated); border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="status-dot"></span>
                <span style="font-weight: 600; font-size: 13px;">Live Telemetry Stream</span>
                <span id="last-updated-tag" style="font-size: 11px; color: var(--text-muted); font-family: var(--font-mono);">
                    Diperbarui: {{ now()->format('H:i:s') }}
                </span>
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <label style="font-size: 12px; color: var(--text-secondary); display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" id="auto-refresh-toggle" checked>
                    <span>Auto-Refresh (10s)</span>
                </label>
                <button type="button" class="btn btn-secondary btn-sm" onclick="fetchLiveLocations()">
                    <i data-lucide="refresh-cw" style="width: 13px; height: 13px;"></i>
                    <span>Segarkan Sekarang</span>
                </button>
            </div>
        </div>

        <!-- Fullscreen Map Element -->
        <div id="fleet-live-map" style="flex: 1; width: 100%; min-height: 400px; background-color: #0f172a;"></div>
    </div>

    <!-- Drivers Sidebar List -->
    <div style="width: 340px; display: flex; flex-direction: column; background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 10px; overflow: hidden;">
        <div style="padding: 16px; border-bottom: 1px solid var(--border-subtle);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h3 style="font-size: 14px; font-weight: 700; color: var(--text-primary);">Daftar Driver Aktif</h3>
                <span class="badge badge-success">{{ $count }} Unit</span>
            </div>
            <input type="text" id="driver-search-input" class="form-control" placeholder="Cari nama atau kode driver..." onkeyup="filterDriverList()">
        </div>

        <div id="drivers-list-container" style="flex: 1; overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 8px;">
            @forelse($drivers as $d)
                @php
                    $isAvail = in_array(strtoupper($d['operationalStatus'] ?? ''), ['AVAILABLE', 'ONLINE']);
                @endphp
                <div class="driver-card-item" 
                     data-name="{{ strtolower($d['driverName'] ?? '') }}" 
                     data-code="{{ strtolower($d['employeeCode'] ?? '') }}"
                     onclick="focusDriver('{{ $d['driverId'] }}')"
                     style="background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.15s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                        <span style="font-weight: 600; font-size: 13px; color: var(--text-primary);">{{ $d['driverName'] ?? 'Driver Utama' }}</span>
                        <span class="badge {{ $isAvail ? 'badge-success' : 'badge-info' }}">{{ $d['operationalStatus'] ?? 'ONLINE' }}</span>
                    </div>

                    <div style="font-size: 11px; font-family: var(--font-mono); color: var(--text-muted); margin-bottom: 6px;">
                        {{ $d['employeeCode'] ?? 'EMP-DEFAULT-001' }}
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-secondary);">
                        <span>Plat: <strong>{{ $d['plateNumber'] ?? 'Tersedia' }}</strong></span>
                        <a href="{{ route('admin.drivers.show', $d['driverId']) }}" style="color: #60a5fa; font-weight: 600;">Lihat Detail &rarr;</a>
                    </div>
                </div>
            @empty
                <div style="text-align: center; color: var(--text-muted); padding: 30px 10px; font-size: 12px;">
                    Tidak ada driver aktif yang terhubung.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let map;
    let markersLayer = L.layerGroup();
    const driverCoords = {};

    document.addEventListener("DOMContentLoaded", function () {
        map = L.map('fleet-live-map', {
            zoomControl: true,
            attributionControl: false
        }).setView([-6.2088, 106.8456], 12);

        // Dark Logistics Tile Layer
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19
        }).addTo(map);

        markersLayer.addTo(map);

        renderDrivers(@json($drivers));

        // Auto Refresh Timer
        setInterval(() => {
            const toggle = document.getElementById('auto-refresh-toggle');
            if (toggle && toggle.checked) {
                fetchLiveLocations();
            }
        }, 10000);
    });

    function renderDrivers(drivers) {
        markersLayer.clearLayers();

        drivers.forEach((d, index) => {
            let lat = -6.2088 + (index * 0.015) - 0.02;
            let lng = 106.8456 + (index * 0.015) - 0.02;

            if (d.location && d.location.latitude && d.location.longitude) {
                lat = parseFloat(d.location.latitude);
                lng = parseFloat(d.location.longitude);
            }

            driverCoords[d.driverId] = [lat, lng];

            const isAvail = (d.operationalStatus === 'AVAILABLE' || d.operationalStatus === 'ONLINE');
            const color = isAvail ? '#10b981' : '#3b82f6';

            const iconHtml = `<div style="background-color: ${color}; width: 16px; height: 16px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 12px ${color};"></div>`;
            const customIcon = L.divIcon({
                className: 'fleet-driver-pin',
                html: iconHtml,
                iconSize: [16, 16]
            });

            const m = L.marker([lat, lng], { icon: customIcon });
            m.bindPopup(`
                <div style="font-family: var(--font-sans); padding: 4px; min-width: 180px;">
                    <div style="font-weight: 700; color: #f8fafc; font-size: 14px;">${d.driverName || 'Driver'}</div>
                    <div style="font-size: 11px; color: #94a3b8; font-family: var(--font-mono); margin-bottom: 6px;">${d.employeeCode || '-'}</div>
                    <div style="margin-bottom: 6px;"><span class="badge ${isAvail ? 'badge-success' : 'badge-info'}">${d.operationalStatus || 'ONLINE'}</span></div>
                    <div style="font-size: 11px; color: #cbd5e1; margin-bottom: 2px;">Kendaraan: <strong>${d.plateNumber || 'Standar'}</strong></div>
                    <div style="font-size: 11px; color: #94a3b8; font-family: var(--font-mono); margin-top: 6px;">Lat: ${lat.toFixed(5)}, Lng: ${lng.toFixed(5)}</div>
                </div>
            `);
            markersLayer.addLayer(m);
        });
    }

    function fetchLiveLocations() {
        fetch("{{ route('admin.fleet.locationsApi') }}")
            .then(res => res.json())
            .then(data => {
                if (data.success && data.drivers) {
                    renderDrivers(data.drivers);
                    const tag = document.getElementById('last-updated-tag');
                    if (tag) tag.textContent = 'Diperbarui: ' + new Date().toLocaleTimeString('id-ID');
                }
            })
            .catch(e => console.error("Telemetry fetch error:", e));
    }

    function focusDriver(driverId) {
        if (driverCoords[driverId]) {
            map.flyTo(driverCoords[driverId], 15, { animate: true, duration: 1 });
        }
    }

    function filterDriverList() {
        const query = document.getElementById('driver-search-input').value.toLowerCase();
        const items = document.querySelectorAll('.driver-card-item');

        items.forEach(el => {
            const name = el.getAttribute('data-name');
            const code = el.getAttribute('data-code');
            if (name.includes(query) || code.includes(query)) {
                el.style.display = 'block';
            } else {
                el.style.display = 'none';
            }
        });
    }
</script>
@endpush
