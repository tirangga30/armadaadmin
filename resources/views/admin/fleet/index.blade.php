@extends('layouts.admin')

@section('title', 'Pelacakan Armada & GPS Live')
@section('page_title', 'Peta Operasional & Pelacakan Driver')

@section('content')
<div class="split-2-1" style="height: calc(100vh - 130px); margin-bottom: 0;">
    <div class="data-card" style="display: flex; flex-direction: column; margin-bottom: 0; height: 100%;">
        <div class="card-header-bar">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="status-dot"></span>
                <span style="font-weight: 600; font-size: 13px;">Telemetry GPS</span>
                <span id="last-updated-tag" class="mono-muted" style="font-size: 11px;">
                    Diperbarui: {{ now()->format('H:i:s') }}
                </span>
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <label style="font-size: 12px; color: var(--text-secondary); display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" id="auto-refresh-toggle" checked>
                    <span>Auto-Refresh (10d)</span>
                </label>
                <button type="button" class="btn btn-secondary btn-sm" onclick="fetchLiveLocations()">Segarkan</button>
            </div>
        </div>

        <div id="fleet-live-map" class="fleet-map-container" style="flex: 1; height: auto; min-height: 360px;"></div>
    </div>

    <div class="data-card" style="display: flex; flex-direction: column; margin-bottom: 0; height: 100%;">
        <div class="card-header-bar" style="flex-direction: column; align-items: stretch;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 class="card-title">Daftar Driver ({{ $count }})</h3>
            </div>
            <input type="text" id="driver-search-input" class="form-control" placeholder="Cari nama atau kode driver..." onkeyup="filterDriverList()">
        </div>

        <div id="drivers-list-container" style="flex: 1; overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 8px;">
            @forelse($drivers as $d)
                @php
                    $status = strtoupper($d['operationalStatus'] ?? 'OFFLINE');
                    $isAvail = in_array($status, ['AVAILABLE', 'ONLINE']);
                    $hasLoc = !empty($d['location']) && isset($d['location']['latitude'], $d['location']['longitude']);
                @endphp
                <div class="driver-card-item"
                     data-name="{{ strtolower($d['driverName'] ?? '') }}"
                     data-code="{{ strtolower($d['employeeCode'] ?? '') }}"
                     onclick="focusDriver('{{ $d['driverId'] }}')"
                     style="background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 10px 12px; cursor: pointer;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; gap: 6px;">
                        <span style="font-weight: 600; font-size: 13px; color: var(--text-primary);">{{ $d['driverName'] ?? 'Driver' }}</span>
                        <span class="badge {{ $isAvail ? 'badge-success' : 'badge-info' }}">{{ $status }}</span>
                    </div>

                    <div class="mono-muted" style="font-size: 11px; margin-bottom: 6px;">
                        {{ $d['employeeCode'] ?? '-' }} &middot; {{ $hasLoc ? 'GPS Aktif' : 'Belum ada GPS' }}
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-secondary);">
                        <span>Plat: <strong>{{ $d['plateNumber'] ?? '-' }}</strong></span>
                        <a href="{{ route('admin.drivers.show', $d['driverId']) }}" onclick="event.stopPropagation()">Detail</a>
                    </div>
                </div>
            @empty
                <div class="empty-cell">Tidak ada driver terdata dari backend.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    var map;
    var markersLayer = L.layerGroup();
    var driverCoords = {};

    document.addEventListener("DOMContentLoaded", function () {
        map = L.map('fleet-live-map', {
            zoomControl: true,
            attributionControl: false
        }).setView([-6.2088, 106.8456], 11);

        window.ArmadaTheme.attachTileLayer(map);
        markersLayer.addTo(map);

        renderDrivers(@json($drivers), true);

        setInterval(function () {
            var toggle = document.getElementById('auto-refresh-toggle');
            if (toggle && toggle.checked) {
                fetchLiveLocations();
            }
        }, 10000);
    });

    function renderDrivers(drivers, fitInitial) {
        markersLayer.clearLayers();
        var bounds = [];

        drivers.forEach(function (d) {
            if (!d.location || d.location.latitude == null || d.location.longitude == null) {
                return;
            }
            var lat = parseFloat(d.location.latitude);
            var lng = parseFloat(d.location.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            driverCoords[d.driverId] = [lat, lng];
            bounds.push([lat, lng]);

            var isAvail = (d.operationalStatus === 'AVAILABLE' || d.operationalStatus === 'ONLINE');
            var color = isAvail ? '#059669' : '#2563eb';

            var customIcon = L.divIcon({
                className: 'fleet-driver-pin',
                html: '<div style="background-color:' + color + ';width:14px;height:14px;border-radius:50%;border:2px solid #fff;"></div>',
                iconSize: [14, 14]
            });

            var m = L.marker([lat, lng], { icon: customIcon });
            m.bindPopup(
                '<div style="font-family:var(--font-sans);padding:2px;min-width:170px;">' +
                '<div style="font-weight:700;color:var(--text-primary);font-size:13px;">' + (d.driverName || 'Driver') + '</div>' +
                '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);margin-bottom:4px;">' + (d.employeeCode || '-') + '</div>' +
                '<div style="font-size:11px;color:var(--text-secondary);">Status: <strong>' + (d.operationalStatus || '-') + '</strong></div>' +
                '<div style="font-size:11px;color:var(--text-secondary);">Kendaraan: <strong>' + (d.plateNumber || '-') + '</strong></div>' +
                '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);margin-top:4px;">' + lat.toFixed(5) + ', ' + lng.toFixed(5) + '</div>' +
                '</div>'
            );
            markersLayer.addLayer(m);
        });

        if (fitInitial) {
            if (bounds.length === 1) {
                map.setView(bounds[0], 13);
            } else if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        }
    }

    function fetchLiveLocations() {
        fetch("{{ route('admin.fleet.locationsApi') }}")
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success && data.drivers) {
                    renderDrivers(data.drivers, false);
                    var tag = document.getElementById('last-updated-tag');
                    if (tag) tag.textContent = 'Diperbarui: ' + new Date().toLocaleTimeString('id-ID');
                }
            })
            .catch(function (e) { console.error("Telemetry fetch error:", e); });
    }

    function focusDriver(driverId) {
        if (driverCoords[driverId]) {
            map.flyTo(driverCoords[driverId], 15, { animate: true, duration: 0.8 });
        }
    }

    function filterDriverList() {
        var query = document.getElementById('driver-search-input').value.toLowerCase();
        document.querySelectorAll('.driver-card-item').forEach(function (el) {
            var name = el.getAttribute('data-name') || '';
            var code = el.getAttribute('data-code') || '';
            el.style.display = (name.includes(query) || code.includes(query)) ? 'block' : 'none';
        });
    }
</script>
@endpush
