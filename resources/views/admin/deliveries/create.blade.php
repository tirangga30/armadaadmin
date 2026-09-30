@extends('layouts.admin')

@section('title', 'Buat Surat Jalan Pengiriman Baru')
@section('page_title', 'Dispatch & Buat Order Pengiriman Baru')

@section('content')
<div style="margin-bottom: 20px;">
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">
        <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
        <span>Kembali ke Daftar Pengiriman</span>
    </a>
</div>

<div class="data-card" style="max-width: 800px;">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="file-plus" style="width: 18px; height: 18px; color: var(--brand-primary);"></i>
            <h3 class="card-title">Formulir Dispatch Pengiriman Barang</h3>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.deliveries.store') }}" style="padding: 24px;">
        @csrf

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label">Nomor Delivery Order (DO)</label>
                <input type="text" name="orderNumber" class="form-control" value="DO-{{ date('Ymd') }}-{{ rand(100, 999) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Nama Klien / Perusahaan Penerima</label>
                <input type="text" name="clientName" class="form-control" placeholder="Contoh: PT Sumber Rezeki Sentosa" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Lokasi Penjemputan (Origin / Warehouse)</label>
            <input type="text" name="origin" class="form-control" placeholder="Contoh: Warehouse Distribusi Marunda, Jakarta Utara" required>
        </div>

        <div class="form-group">
            <label class="form-label">Lokasi Pengantaran (Destination / Client Hub)</label>
            <input type="text" name="destination" class="form-control" placeholder="Contoh: Toko Cabang Sudirman Central, Jakarta Selatan" required>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label">Tugaskan Driver (Opsional)</label>
                <select name="driverId" class="form-control">
                    <option value="">-- Pilih Driver Tersedia --</option>
                    @foreach($drivers as $drv)
                        <option value="{{ $drv['driverId'] }}">
                            {{ $drv['driverName'] }} ({{ $drv['operationalStatus'] ?? 'AVAILABLE' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Jumlah Barang (Koli)</label>
                <input type="number" name="totalItems" class="form-control" value="1" min="1" required>
            </div>

            <div class="form-group">
                <label class="form-label">Total Berat (Kg)</label>
                <input type="number" step="0.1" name="totalWeightKg" class="form-control" value="10.0" min="0.1" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Catatan Tambahan untuk Driver / Dispatch</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="Instruksi bongkar muat khusus, kontak penanggung jawab penerima, dll."></textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i data-lucide="check" style="width: 15px; height: 15px;"></i>
                <span>Terbitkan & Buat Order</span>
            </button>
        </div>
    </form>
</div>
@endsection
