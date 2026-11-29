@extends('layouts.admin')

@section('title', 'Manajemen Kendaraan & Armada')
@section('page_title', 'Registri Kendaraan Armada (Vehicle Fleet)')

@section('content')
<div class="toolbar-row">
    <form action="{{ route('admin.vehicles.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 240px;" placeholder="Cari nomor plat, tipe, driver..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 170px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            <option value="ACTIVE" {{ $statusFilter === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
            <option value="AVAILABLE" {{ $statusFilter === 'AVAILABLE' ? 'selected' : '' }}>AVAILABLE</option>
            <option value="MAINTENANCE" {{ $statusFilter === 'MAINTENANCE' ? 'selected' : '' }}>MAINTENANCE</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>

    <button type="button" class="btn btn-primary btn-sm" onclick="openVehicleModal()">Tambah Kendaraan</button>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Inventaris Kendaraan Logistik ({{ count($vehicles) }})</h3>
        <span class="card-subtitle">Disinkronkan dari data pengiriman &amp; armada aktif backend</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Nomor Polisi</th>
                    <th>Tipe Kendaraan</th>
                    <th>Kapasitas Berat</th>
                    <th>Kapasitas Volume</th>
                    <th>Status</th>
                    <th>Driver Terkait</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicles as $v)
                @php
                    $vStatus = strtoupper($v['status'] ?? 'AVAILABLE');
                    $badge = match($vStatus) {
                        'ACTIVE', 'AVAILABLE' => 'badge-success',
                        'MAINTENANCE' => 'badge-warning',
                        default => 'badge-neutral',
                    };
                @endphp
                <tr>
                    <td class="mono-accent">{{ $v['plateNumber'] ?? '-' }}</td>
                    <td style="font-weight: 600; color: var(--text-primary);">{{ $v['vehicleType'] ?? '-' }}</td>
                    <td>
                        @if(isset($v['capacityWeightKg']) && $v['capacityWeightKg'] !== null)
                            <strong>{{ number_format((float) $v['capacityWeightKg'], 0, ',', '.') }}</strong> Kg
                        @else
                            <span class="card-subtitle">-</span>
                        @endif
                    </td>
                    <td>
                        @if(isset($v['capacityVolumeM3']) && $v['capacityVolumeM3'] !== null)
                            <strong>{{ $v['capacityVolumeM3'] }}</strong> m³
                        @else
                            <span class="card-subtitle">-</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $badge }}">{{ $vStatus }}</span></td>
                    <td>{{ $v['assignedDriver'] ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Belum ada data kendaraan tercatat di backend.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="vehicle-modal" class="modal-overlay">
    <div class="modal-container">
        <form method="POST" action="{{ route('admin.vehicles.store') }}">
            @csrf
            <div class="modal-header">
                <h3>Registrasi Kendaraan Baru</h3>
                <button type="button" class="modal-close-btn" onclick="closeVehicleModal()">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nomor Polisi (Plat Nomor)</label>
                    <input type="text" name="plateNumber" class="form-control" placeholder="Contoh: Z 1234 AB" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe Kendaraan</label>
                    <select name="vehicleType" class="form-control" required>
                        <option value="VAN">VAN / Blind Van</option>
                        <option value="PICKUP">Pickup</option>
                        <option value="TRUCK_CDE">Truk CDE</option>
                        <option value="TRUCK_CDD">Truk CDD</option>
                    </select>
                </div>

                <div class="split-2">
                    <div class="form-group">
                        <label class="form-label">Kapasitas Maksimal (Kg)</label>
                        <input type="number" step="10" name="capacityWeightKg" class="form-control" value="1000" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Volume Kargo (m³)</label>
                        <input type="number" step="0.1" name="capacityVolumeM3" class="form-control" value="4.0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Status Awal</label>
                    <select name="status" class="form-control" required>
                        <option value="AVAILABLE">AVAILABLE</option>
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="MAINTENANCE">MAINTENANCE</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeVehicleModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openVehicleModal() { document.getElementById('vehicle-modal').classList.add('active'); }
    function closeVehicleModal() { document.getElementById('vehicle-modal').classList.remove('active'); }
</script>
@endpush
