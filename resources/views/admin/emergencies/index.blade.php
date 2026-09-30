@extends('layouts.admin')

@section('title', 'Pusat Insiden Darurat & SOS')
@section('page_title', 'Pusat Manajemen Insiden Darurat (SOS Center)')

@section('content')
<!-- Header Stats & Filter Controls -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div style="display: flex; gap: 10px;">
        <a href="{{ route('admin.emergencies.index', ['status' => 'all']) }}" 
           class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-secondary' }}">
            <span>Semua Insiden ({{ $totalCount }})</span>
        </a>
        <a href="{{ route('admin.emergencies.index', ['status' => 'active']) }}" 
           class="btn {{ $filter === 'active' ? 'btn-danger' : 'btn-secondary' }}">
            <i data-lucide="alert-octagon" style="width: 14px; height: 14px;"></i>
            <span>Darurat Aktif / SOS ({{ $activeCount }})</span>
        </a>
        <a href="{{ route('admin.emergencies.index', ['status' => 'resolved']) }}" 
           class="btn {{ $filter === 'resolved' ? 'btn-primary' : 'btn-secondary' }}">
            <span>Selesai / Resolved ({{ $resolvedCount }})</span>
        </a>
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="shield-alert" style="width: 18px; height: 18px; color: #f87171;"></i>
            <h3 class="card-title">Log Insiden SOS Driver</h3>
        </div>
        <span style="font-size: 12px; color: var(--text-muted);">
            Menampilkan {{ count($emergencies) }} rekaman darurat
        </span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu Pemicu</th>
                    <th>Driver Pelapor</th>
                    <th>Kontak / Karyawan</th>
                    <th>Jenis Insiden</th>
                    <th>Kordinat Geospasial</th>
                    <th>Catatan Lapangan</th>
                    <th>Status</th>
                    <th>Aksi Tanggap</th>
                </tr>
            </thead>
            <tbody>
                @forelse($emergencies as $e)
                @php
                    $isTriggered = (strtoupper($e['status'] ?? '') === 'TRIGGERED');
                @endphp
                <tr style="{{ $isTriggered ? 'background-color: rgba(239, 68, 68, 0.05);' : '' }}">
                    <td style="font-family: var(--font-mono); font-size: 12px;">
                        {{ \Carbon\Carbon::parse($e['triggeredAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $e['driver']['displayName'] ?? 'Driver' }}
                    </td>
                    <td>
                        <div style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted);">
                            {{ $e['driver']['employeeCode'] ?? '-' }}
                        </div>
                        <div style="font-size: 12px; color: #38bdf8; font-weight: 500;">
                            {{ $e['driver']['phone'] ?? '-' }}
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $isTriggered ? 'badge-danger' : 'badge-neutral' }}">
                            {{ $e['emergencyType'] ?? 'ACCIDENT' }}
                        </span>
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 11px;">
                        <a href="https://maps.google.com/?q={{ $e['latitude'] }},{{ $e['longitude'] }}" target="_blank" style="color: #60a5fa; display: inline-flex; align-items: center; gap: 4px;">
                            <span>{{ $e['latitude'] }}, {{ $e['longitude'] }}</span>
                            <i data-lucide="external-link" style="width: 11px; height: 11px;"></i>
                        </a>
                    </td>
                    <td style="font-size: 12px; max-width: 200px;">
                        {{ $e['note'] ?? '-' }}
                        @if(!empty($e['resolvedAt']))
                            <div style="font-size: 10px; color: var(--text-muted); margin-top: 4px;">
                                Selesai pada: {{ \Carbon\Carbon::parse($e['resolvedAt'])->setTimezone('Asia/Jakarta')->format('d M H:i') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($isTriggered)
                            <span class="badge badge-danger">
                                <span class="status-dot danger" style="width: 6px; height: 6px;"></span>
                                <span>TRIGGERED</span>
                            </span>
                        @else
                            <span class="badge badge-success">RESOLVED</span>
                        @endif
                    </td>
                    <td>
                        @if($isTriggered)
                            <button type="button" class="btn btn-sm btn-danger" onclick="openResolveModal('{{ $e['id'] }}', '{{ $e['driver']['displayName'] ?? 'Driver' }}')">
                                <i data-lucide="check-circle-2" style="width: 12px; height: 12px;"></i>
                                <span>Tandai Selesai</span>
                            </button>
                        @else
                            <span style="font-size: 11px; color: var(--text-muted);">Terverifikasi Selesai</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        Tidak ada insiden darurat yang sesuai dengan filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Resolve Emergency -->
<div id="resolve-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="resolve-form" method="POST" action="">
            @csrf
            <input type="hidden" name="status" value="RESOLVED">

            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #10b981;"></i>
                    <span>Penyelesaian Insiden Darurat</span>
                </h3>
                <button type="button" onclick="closeResolveModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Anda akan menandai insiden darurat untuk pengemudi <strong id="modal-driver-name" style="color: var(--text-primary);"></strong> sebagai selesai (RESOLVED).
                </p>

                <div class="form-group">
                    <label class="form-label">Catatan Tindakan / Laporan Penyelesaian</label>
                    <textarea name="note" class="form-control" rows="3" placeholder="Contoh: Bantuan mekanik telah tiba di lokasi dan armada melanjutkan rute."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeResolveModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Konfirmasi Selesai</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openResolveModal(emergencyId, driverName) {
        const form = document.getElementById('resolve-form');
        form.action = `/admin/emergencies/${emergencyId}/status`;
        document.getElementById('modal-driver-name').textContent = driverName;
        document.getElementById('resolve-modal').classList.add('active');
    }

    function closeResolveModal() {
        document.getElementById('resolve-modal').classList.remove('active');
    }
</script>
@endpush
