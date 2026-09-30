@extends('layouts.admin')

@section('title', 'Manajemen Kendaraan & Armada')
@section('page_title', 'Registri Kendaraan Armada (Vehicle Fleet)')

@section('content')
<!-- Top Action & Filter -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <form action="{{ route('admin.vehicles.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center;">
        <input type="text" name="search" class="form-control" style="width: 240px;" placeholder="Cari nomor plat, tipe armada..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 170px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            <option value="ACTIVE" {{ $statusFilter === 'ACTIVE' ? 'selected' : '' }}>ACTIVE (Beroperasi)</option>
            <option value="AVAILABLE" {{ $statusFilter === 'AVAILABLE' ? 'selected' : '' }}>AVAILABLE (Siap Pakai)</option>
            <option value="MAINTENANCE" {{ $statusFilter === 'MAINTENANCE' ? 'selected' : '' }}>MAINTENANCE (Servis)</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>

    <button type="button" class="btn btn-primary" onclick="openVehicleModal()">
        <i data-lucide="plus" style="width: 15px; height: 15px;"></i>
        <span>Tambah Kendaraan Baru</span>
    </button>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="truck" style="width: 18px; height: 18px; color: #10b981;"></i>
            <h3 class="card-title">Inventaris Kendaraan Logistik ({{ count($vehicles) }})</h3>
        </div>
        <span style="font-size: 12px; color: var(--text-muted);">Kapasitas Berat & Volume Terstandardisasi</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Nomor Polisi</th>
                    <th>Tipe Kendaraan</th>
                    <th>Kapasitas Berat</th>
                    <th>Kapasitas Volume</th>
                    <th>Status Unit</th>
                    <th>Driver Tetap</th>
                    <th>Odometer / Servis</th>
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
                    <td style="font-family: var(--font-mono); font-weight: 700; color: #38bdf8;">
                        {{ $v['plateNumber'] }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $v['vehicleType'] }}
                    </td>
                    <td style="font-size: 12px;">
                        <strong>{{ number_format($v['capacityWeightKg'], 0, ',', '.') }}</strong> Kg
                    </td>
                    <td style="font-size: 12px;">
                        <strong>{{ $v['capacityVolumeM3'] }}</strong> m³
                    </td>
                    <td>
                        <span class="badge {{ $badge }}">{{ $vStatus }}</span>
                    </td>
                    <td>
                        <span style="color: var(--text-primary); font-weight: 500;">
                            {{ $v['assignedDriver'] ?? 'Tersedia untuk Penugasan' }}
                        </span>
                    </td>
                    <td style="font-size: 12px; color: var(--text-muted); font-family: var(--font-mono);">
                        <div>{{ number_format($v['odometerKm'], 0, ',', '.') }} KM</div>
                        <div style="font-size: 10px;">Servis: {{ $v['lastServiceDate'] ?? '-' }}</div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        Tidak ada armada ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Create Vehicle -->
<div id="vehicle-modal" class="modal-overlay">
    <div class="modal-container">
        <form method="POST" action="{{ route('admin.vehicles.store') }}">
            @csrf
            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="truck" style="width: 16px; height: 16px; color: var(--brand-primary);"></i>
                    <span>Registrasi Armada Kendaraan Baru</span>
                </h3>
                <button type="button" onclick="closeVehicleModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nomor Polisi (Plat Nomor)</label>
                    <input type="text" name="plateNumber" class="form-control" placeholder="Contoh: B 1234 ABC" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe Kendaraan</label>
                    <select name="vehicleType" class="form-control" required>
                        <option value="Blind Van">Blind Van (Kargo Ringan Perkotaan)</option>
                        <option value="Pickup Bak">Pickup Bak / Terbuka</option>
                        <option value="Box Truck CDE">Truk Box CDE (4 Roda / Engkel)</option>
                        <option value="Wingbox CDD">Truk Wingbox CDD (6 Roda)</option>
                        <option value="Motor Kurir CDE">Motor Kurir Roda 2</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label class="form-label">Kapasitas Maksimal (Kg)</label>
                        <input type="number" step="10" name="capacityWeightKg" class="form-control" value="1000" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Volume Kargo (m³)</label>
                        <input type="number" step="0.1" name="capacityVolumeM3" class="form-control" value="4.0" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Status Awal</label>
                    <select name="status" class="form-control" required>
                        <option value="AVAILABLE">AVAILABLE (Siap Operasi)</option>
                        <option value="ACTIVE">ACTIVE (Sedang Bertugas)</option>
                        <option value="MAINTENANCE">MAINTENANCE (Dalam Perawatan)</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeVehicleModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Armada</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openVehicleModal() {
        document.getElementById('vehicle-modal').classList.add('active');
    }
    function closeVehicleModal() {
        document.getElementById('vehicle-modal').classList.remove('active');
    }
</script>
@endpush
