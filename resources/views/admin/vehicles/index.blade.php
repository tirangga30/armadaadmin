@extends('layouts.admin')

@section('title', 'Manajemen Armada & Kendaraan')
@section('page_title', 'Master Data Armada & Assignment Kendaraan')

@section('content')
<div class="toolbar-row">
    <form action="{{ route('admin.vehicles.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 240px;" placeholder="Cari nomor plat, tipe, driver..." value="{{ $search }}">

        <select name="status" class="form-control" style="width: 180px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            <option value="AVAILABLE" {{ $statusFilter === 'AVAILABLE' ? 'selected' : '' }}>AVAILABLE</option>
            <option value="IN_USE" {{ $statusFilter === 'IN_USE' ? 'selected' : '' }}>IN_USE</option>
            <option value="MAINTENANCE" {{ $statusFilter === 'MAINTENANCE' ? 'selected' : '' }}>MAINTENANCE</option>
            <option value="DECOMMISSIONED" {{ $statusFilter === 'DECOMMISSIONED' ? 'selected' : '' }}>DECOMMISSIONED</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        @if(!empty($search) || $statusFilter !== 'ALL')
            <a href="{{ route('admin.vehicles.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <button type="button" class="btn btn-primary btn-sm" onclick="openVehicleModal()">Tambah Kendaraan</button>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Inventaris Kendaraan Distribusi ({{ count($vehicles) }})</h3>
        <span class="card-subtitle">Total master terdaftar: {{ $totalCount }} unit armada</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Plat Nomor</th>
                    <th>Tipe Kendaraan</th>
                    <th>Kapasitas Berat</th>
                    <th>Kubikasi</th>
                    <th>Status</th>
                    <th>Driver Dialokasikan</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicles as $v)
                @php
                    $vStatus = strtoupper($v['status'] ?? 'AVAILABLE');
                    $badge = match($vStatus) {
                        'AVAILABLE' => 'badge-success',
                        'IN_USE', 'ACTIVE' => 'badge-info',
                        'MAINTENANCE' => 'badge-warning',
                        'DECOMMISSIONED' => 'badge-danger',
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
                    <td>{{ $v['assignedDriver'] ?: 'Belum Dialokasikan' }}</td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-id="{{ $v['id'] }}"
                                    data-plate="{{ $v['plateNumber'] ?? '' }}"
                                    data-type="{{ $v['vehicleType'] ?? '' }}"
                                    data-weight="{{ $v['capacityWeightKg'] ?? '' }}"
                                    data-volume="{{ $v['capacityVolumeM3'] ?? '' }}"
                                    data-status="{{ $vStatus }}"
                                    data-notes="{{ $v['notes'] ?? '' }}"
                                    onclick="openEditVehicleModal(this)">
                                Edit
                            </button>
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-id="{{ $v['id'] }}"
                                    data-plate="{{ $v['plateNumber'] ?? '' }}"
                                    data-driver-id="{{ $v['assignedDriverId'] ?? '' }}"
                                    onclick="openAssignVehicleModal(this.dataset.id, this.dataset.plate, this.dataset.driverId)">
                                Assign Driver
                            </button>
                            <form action="{{ route('admin.vehicles.destroy', $v['id']) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('{{ $vStatus === 'DECOMMISSIONED' ? 'Hapus permanen kendaraan ini?' : 'Nonaktifkan (DECOMMISSIONED) kendaraan ini?' }}')">
                                    {{ $vStatus === 'DECOMMISSIONED' ? 'Hapus' : 'Nonaktifkan' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-cell">Belum ada data kendaraan tercatat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Kendaraan -->
<div id="vehicle-modal" class="modal-overlay">
    <div class="modal-container">
        <form method="POST" action="{{ route('admin.vehicles.store') }}">
            @csrf
            <div class="modal-header">
                <h3>Tambah Kendaraan Armada</h3>
                <button type="button" class="modal-close-btn" onclick="closeVehicleModal()">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nomor Plat Polisi</label>
                    <input type="text" name="plateNumber" class="form-control" placeholder="Contoh: Z 1234 PA" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe / Jenis Kendaraan</label>
                    <select name="vehicleType" class="form-control" required>
                        <option value="VAN">VAN / Blind Van</option>
                        <option value="PICKUP">Pickup</option>
                        <option value="BOX_CDE">Truk Box CDE</option>
                        <option value="WINGBOX_CDD">Truk Wingbox CDD</option>
                        <option value="MOTOR">Motor Kurir</option>
                    </select>
                </div>

                <div class="split-2">
                    <div class="form-group">
                        <label class="form-label">Kapasitas Berat (Kg)</label>
                        <input type="number" step="10" name="capacityWeightKg" class="form-control" value="1000" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kapasitas Kubikasi (m³)</label>
                        <input type="number" step="0.1" name="capacityVolumeM3" class="form-control" value="4.5">
                    </div>
                </div>

                <div class="split-2">
                    <div class="form-group">
                        <label class="form-label">Status Kendaraan</label>
                        <select name="status" class="form-control" required>
                            <option value="AVAILABLE">AVAILABLE</option>
                            <option value="IN_USE">IN_USE</option>
                            <option value="MAINTENANCE">MAINTENANCE</option>
                            <option value="DECOMMISSIONED">DECOMMISSIONED</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Alokasi Driver (Opsional)</label>
                        <select name="assignedDriverId" class="form-control">
                            <option value="">-- Tidak dialokasikan --</option>
                            @foreach($drivers as $drv)
                                <option value="{{ $drv['driverId'] }}">{{ $drv['driverName'] ?? 'Driver' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Catatan kondisi atau servis...">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeVehicleModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kendaraan -->
<div id="edit-vehicle-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="edit-vehicle-form" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h3>Ubah Data &amp; Status Kendaraan</h3>
                <button type="button" class="modal-close-btn" onclick="closeEditVehicleModal()">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nomor Plat Polisi</label>
                    <input type="text" id="edit-plate" name="plateNumber" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe / Jenis Kendaraan</label>
                    <input type="text" id="edit-type" name="vehicleType" class="form-control" required>
                </div>

                <div class="split-2">
                    <div class="form-group">
                        <label class="form-label">Kapasitas Berat (Kg)</label>
                        <input type="number" step="10" id="edit-weight" name="capacityWeightKg" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kapasitas Kubikasi (m³)</label>
                        <input type="number" step="0.1" id="edit-volume" name="capacityVolumeM3" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Status Kendaraan</label>
                    <select id="edit-status" name="status" class="form-control" required>
                        <option value="AVAILABLE">AVAILABLE</option>
                        <option value="IN_USE">IN_USE</option>
                        <option value="MAINTENANCE">MAINTENANCE</option>
                        <option value="DECOMMISSIONED">DECOMMISSIONED</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <input type="text" id="edit-notes" name="notes" class="form-control">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditVehicleModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Assign Driver -->
<div id="assign-vehicle-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="assign-vehicle-form" method="POST" action="">
            @csrf
            <div class="modal-header">
                <h3>Alokasi Kendaraan ke Driver</h3>
                <button type="button" class="modal-close-btn" onclick="closeAssignVehicleModal()">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Kendaraan: <strong id="assign-vehicle-plate" style="color: var(--text-primary);"></strong>
                </p>

                <div class="form-group">
                    <label class="form-label">Pilih Driver Aktif</label>
                    <select id="assign-driver-select" name="driverId" class="form-control">
                        <option value="">-- Lepas Alokasi (AVAILABLE) --</option>
                        @foreach($drivers as $drv)
                            <option value="{{ $drv['driverId'] }}">
                                {{ $drv['driverName'] ?? 'Driver' }} ({{ $drv['operationalStatus'] ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAssignVehicleModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Assignment</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openVehicleModal() { document.getElementById('vehicle-modal').classList.add('active'); }
    function closeVehicleModal() { document.getElementById('vehicle-modal').classList.remove('active'); }

    function openEditVehicleModal(btn) {
        var id = btn.getAttribute('data-id');
        document.getElementById('edit-vehicle-form').action = '/admin/vehicles/' + encodeURIComponent(id);
        document.getElementById('edit-plate').value = btn.getAttribute('data-plate') || '';
        document.getElementById('edit-type').value = btn.getAttribute('data-type') || '';
        document.getElementById('edit-weight').value = btn.getAttribute('data-weight') || '1000';
        document.getElementById('edit-volume').value = btn.getAttribute('data-volume') || '';
        document.getElementById('edit-status').value = btn.getAttribute('data-status') || 'AVAILABLE';
        document.getElementById('edit-notes').value = btn.getAttribute('data-notes') || '';
        document.getElementById('edit-vehicle-modal').classList.add('active');
    }
    function closeEditVehicleModal() { document.getElementById('edit-vehicle-modal').classList.remove('active'); }

    function openAssignVehicleModal(id, plate, driverId) {
        document.getElementById('assign-vehicle-form').action = '/admin/vehicles/' + encodeURIComponent(id) + '/assign';
        document.getElementById('assign-vehicle-plate').textContent = plate || '-';
        document.getElementById('assign-driver-select').value = driverId || '';
        document.getElementById('assign-vehicle-modal').classList.add('active');
    }
    function closeAssignVehicleModal() { document.getElementById('assign-vehicle-modal').classList.remove('active'); }
</script>
@endpush
