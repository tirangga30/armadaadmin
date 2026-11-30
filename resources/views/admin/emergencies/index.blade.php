@extends('layouts.admin')

@section('title', 'Pusat Insiden Darurat & SOS')
@section('page_title', 'Pusat Manajemen Insiden Darurat (SOS Center)')

@section('content')
<div class="toolbar-row">
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ route('admin.emergencies.index', ['status' => 'all']) }}"
           class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
            Semua Insiden ({{ $totalCount }})
        </a>
        <a href="{{ route('admin.emergencies.index', ['status' => 'active']) }}"
           class="btn {{ $filter === 'active' ? 'btn-danger' : 'btn-secondary' }} btn-sm">
            Darurat Aktif ({{ $activeCount }})
        </a>
        <a href="{{ route('admin.emergencies.index', ['status' => 'resolved']) }}"
           class="btn {{ $filter === 'resolved' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
            Selesai ({{ $resolvedCount }})
        </a>
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Log Sinyal Darurat (Emergency SOS) Driver</h3>
        <span class="card-subtitle">Menampilkan {{ count($emergencies) }} rekaman lengkap dengan koordinat &amp; armada terkait</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu Pemicu (WIB)</th>
                    <th>Driver &amp; Kontak</th>
                    <th>Armada &amp; Order Terkait</th>
                    <th>Jenis SOS</th>
                    <th>Koordinat Terakhir</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th style="text-align: right;">Aksi &amp; Override</th>
                </tr>
            </thead>
            <tbody>
                @forelse($emergencies as $e)
                @php
                    $status = strtoupper($e['status'] ?? '');
                    $isTriggered = ($status === 'TRIGGERED' || $status === 'ACKNOWLEDGED');
                    $driverName = $e['driver']['displayName'] ?? 'Driver';
                    $fleetInfo = $e['fleetInfo'] ?? null;
                    $relatedDel = $e['relatedDelivery'] ?? ($e['delivery'] ?? null);
                @endphp
                <tr>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ !empty($e['triggeredAt']) ? \Carbon\Carbon::parse($e['triggeredAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : '-' }}
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $driverName }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ $e['driver']['employeeCode'] ?? '-' }} &middot; {{ $e['driver']['phone'] ?? '-' }}</div>
                    </td>
                    <td style="font-size: 12px;">
                        <div class="mono-accent">{{ $relatedDel['vehicle']['plateNumber'] ?? ($fleetInfo['plateNumber'] ?? '-') }}</div>
                        @if(!empty($relatedDel['id']))
                            <a href="{{ route('admin.deliveries.show', $relatedDel['id']) }}" style="font-size: 11px;">
                                Order: {{ $relatedDel['deliveryCode'] ?? substr($relatedDel['id'], 0, 8) }}
                            </a>
                        @else
                            <span class="card-subtitle">Tidak terikat order</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $isTriggered ? 'badge-danger' : 'badge-neutral' }}">
                            {{ $e['emergencyType'] ?? 'INCIDENT' }}
                        </span>
                    </td>
                    <td class="mono-muted" style="font-size: 11px;">
                        @if(isset($e['latitude'], $e['longitude']))
                            <a href="https://maps.google.com/?q={{ $e['latitude'] }},{{ $e['longitude'] }}" target="_blank" rel="noopener">
                                {{ $e['latitude'] }}, {{ $e['longitude'] }}
                            </a>
                        @else
                            -
                        @endif
                    </td>
                    <td style="font-size: 12px; max-width: 220px;">
                        {{ $e['note'] ?? '-' }}
                        @if(!empty($e['resolvedAt']))
                            <div class="card-subtitle" style="font-size: 11px; margin-top: 3px;">
                                Selesai: {{ \Carbon\Carbon::parse($e['resolvedAt'])->setTimezone('Asia/Jakarta')->format('d M H:i') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($status === 'TRIGGERED')
                            <span class="badge badge-danger">TRIGGERED</span>
                        @elseif($status === 'ACKNOWLEDGED')
                            <span class="badge badge-warning">ACKNOWLEDGED</span>
                        @else
                            <span class="badge badge-success">RESOLVED</span>
                        @endif
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div style="display: inline-flex; align-items: center; gap: 8px; justify-content: flex-end; flex-wrap: nowrap;">
                            @if(!empty($relatedDel['id']) && !in_array(strtoupper($relatedDel['status'] ?? ''), ['COMPLETED', 'FAILED', 'CANCELLED']))
                                <a href="{{ route('admin.deliveries.show', $relatedDel['id']) }}" class="btn btn-secondary btn-sm">Override Order</a>
                            @endif

                            @if($isTriggered && !empty($e['id']))
                                <button type="button"
                                        class="btn btn-sm btn-danger"
                                        data-emergency-id="{{ $e['id'] }}"
                                        data-driver-name="{{ $driverName }}"
                                        onclick="openResolveModal(this.dataset.emergencyId, this.dataset.driverName)">
                                    Tangani / Selesai
                                </button>
                            @else
                                <span class="badge badge-neutral">Selesai</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="empty-cell">Tidak ada insiden darurat yang sesuai dengan filter.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="resolve-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="resolve-form" method="POST" action="">
            @csrf

            <div class="modal-header">
                <h3>Penanganan Insiden Darurat SOS</h3>
                <button type="button" class="modal-close-btn" onclick="closeResolveModal()">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Perbarui status insiden untuk pengemudi <strong id="modal-driver-name" style="color: var(--text-primary);"></strong>.
                </p>

                <div class="form-group">
                    <label class="form-label">Status Penanganan</label>
                    <select name="status" class="form-control" required>
                        <option value="RESOLVED">RESOLVED (Insiden Selesai Ditangani)</option>
                        <option value="ACKNOWLEDGED">ACKNOWLEDGED (Sedang Dalam Penanganan)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Tindakan</label>
                    <textarea name="note" class="form-control" rows="3" placeholder="Contoh: Tim bantuan tiba di lokasi dan pengiriman dialihkan."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeResolveModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Status</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openResolveModal(emergencyId, driverName) {
        if (!emergencyId) return;
        document.getElementById('resolve-form').action = '/admin/emergencies/' + encodeURIComponent(emergencyId) + '/status';
        document.getElementById('modal-driver-name').textContent = driverName || 'Driver';
        document.getElementById('resolve-modal').classList.add('active');
    }

    function closeResolveModal() {
        document.getElementById('resolve-modal').classList.remove('active');
    }
</script>
@endpush
