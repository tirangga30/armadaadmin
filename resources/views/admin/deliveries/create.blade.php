@extends('layouts.admin')

@section('title', 'Buat Order Pengiriman Baru')
@section('page_title', 'Buat Order Pengiriman Baru')

@section('content')
<div class="toolbar-row">
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">Kembali ke Daftar</a>
</div>

<div class="data-card" style="max-width: 820px;">
    <div class="card-header-bar">
        <h3 class="card-title">Formulir Pengiriman Barang</h3>
        <span class="card-subtitle">Dikirim langsung ke Backend API</span>
    </div>

    <form method="POST" action="{{ route('admin.deliveries.store') }}" style="padding: 20px;">
        @csrf

        <div class="split-2">
            <div class="form-group">
                <label class="form-label">Kode Delivery (DO)</label>
                <input type="text" name="deliveryCode" class="form-control" value="{{ old('deliveryCode', 'DO-' . date('Ymd') . '-' . rand(100, 999)) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Mode Rute</label>
                <select name="routeMode" class="form-control" required>
                    <option value="MANUAL" {{ old('routeMode') === 'MANUAL' ? 'selected' : '' }}>MANUAL</option>
                    <option value="RECOMMENDED_2OPT" {{ old('routeMode', 'RECOMMENDED_2OPT') === 'RECOMMENDED_2OPT' ? 'selected' : '' }}>RECOMMENDED_2OPT</option>
                    <option value="AUTOMATIC" {{ old('routeMode') === 'AUTOMATIC' ? 'selected' : '' }}>AUTOMATIC</option>
                </select>
            </div>
        </div>

        <div class="split-2">
            <div class="form-group">
                <label class="form-label">Driver (Opsional)</label>
                <select name="driverId" class="form-control">
                    <option value="">-- Belum ditugaskan --</option>
                    @foreach($drivers as $drv)
                        <option value="{{ $drv['driverId'] }}" {{ old('driverId') === $drv['driverId'] ? 'selected' : '' }}>
                            {{ $drv['driverName'] }} ({{ $drv['operationalStatus'] ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Kendaraan (Opsional)</label>
                <select name="vehicleId" class="form-control">
                    <option value="">-- Pilih kendaraan --</option>
                    @foreach($vehicles as $veh)
                        <option value="{{ $veh['id'] }}" {{ old('vehicleId') === $veh['id'] ? 'selected' : '' }}>
                            {{ $veh['plateNumber'] }} ({{ $veh['vehicleType'] ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <hr style="border: none; border-top: 1px solid var(--border-subtle); margin: 14px 0;">

        <div class="split-2">
            <div class="form-group">
                <label class="form-label">Nama Tujuan / Toko Penerima</label>
                <input type="text" name="destinationName" class="form-control" placeholder="Contoh: Toko Maju Jaya" value="{{ old('destinationName') }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Alamat Tujuan</label>
                <input type="text" name="address" class="form-control" placeholder="Contoh: Jl. Sudirman No. 12" value="{{ old('address') }}" required>
            </div>
        </div>

        <div class="split-2">
            <div class="form-group">
                <label class="form-label">Latitude Tujuan</label>
                <input type="number" step="any" name="latitude" class="form-control" value="{{ old('latitude', '-7.3274') }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Longitude Tujuan</label>
                <input type="number" step="any" name="longitude" class="form-control" value="{{ old('longitude', '108.2207') }}" required>
            </div>
        </div>

        <hr style="border: none; border-top: 1px solid var(--border-subtle); margin: 14px 0;">

        <div class="split-2">
            <div class="form-group">
                <label class="form-label">Kode Barang</label>
                <input type="text" name="itemCode" class="form-control" value="{{ old('itemCode', 'BRG-01') }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Nama Barang</label>
                <input type="text" name="itemName" class="form-control" placeholder="Contoh: Paket Sembako" value="{{ old('itemName') }}" required>
            </div>
        </div>

        <div class="split-3">
            <div class="form-group">
                <label class="form-label">Jumlah</label>
                <input type="number" name="quantity" class="form-control" value="{{ old('quantity', 1) }}" min="1" required>
            </div>

            <div class="form-group">
                <label class="form-label">Satuan</label>
                <input type="text" name="unit" class="form-control" value="{{ old('unit', 'BOX') }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Berat Total (Kg)</label>
                <input type="number" step="0.1" name="weightKg" class="form-control" value="{{ old('weightKg', '10') }}" min="0">
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px;">
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Order</button>
        </div>
    </form>
</div>
@endsection
