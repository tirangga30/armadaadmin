@extends('layouts.admin')

@section('title', 'Detail Order ' . ($delivery['orderNumber'] ?? 'Delivery'))
@section('page_title', 'Detail & Bukti Pengiriman (POD)')

@section('content')
<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">
        <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
        <span>Kembali ke Daftar</span>
    </a>

    <div style="display: flex; gap: 8px;">
        @if(($delivery['status'] ?? '') !== 'COMPLETED' && ($delivery['status'] ?? '') !== 'CANCELLED')
            <form action="{{ route('admin.deliveries.complete', $delivery['id']) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Selesaikan pengiriman ini?')">
                    <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i>
                    <span>Tandai Selesai (COMPLETED)</span>
                </button>
            </form>

            <form action="{{ route('admin.deliveries.cancel', $delivery['id']) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan pengiriman ini?')">
                    <i data-lucide="x-circle" style="width: 14px; height: 14px;"></i>
                    <span>Batalkan Pengiriman</span>
                </button>
            </form>
        @endif
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
    <!-- Main Delivery Info -->
    <div class="data-card">
        <div class="card-header-bar">
            <h3 class="card-title">Surat Jalan: {{ $delivery['orderNumber'] ?? 'DO-...' }}</h3>
            <span class="badge badge-info">{{ $delivery['status'] ?? 'PENDING' }}</span>
        </div>

        <div style="padding: 24px; display: flex; flex-direction: column; gap: 20px;">
            <!-- Origin & Destination Timeline -->
            <div style="background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 16px;">
                <div style="display: flex; align-items: flex-start; gap: 12px; margin-bottom: 16px;">
                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: #3b82f6; margin-top: 4px; flex-shrink: 0;"></div>
                    <div>
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Titik Asal / Penjemputan (Origin)</div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin-top: 2px;">{{ $delivery['origin'] ?? '-' }}</div>
                    </div>
                </div>

                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: #10b981; margin-top: 4px; flex-shrink: 0;"></div>
                    <div>
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Titik Tujuan / Penerima (Destination)</div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin-top: 2px;">{{ $delivery['destination'] ?? '-' }}</div>
                        <div style="font-size: 12px; color: #60a5fa; margin-top: 2px;">Klien: {{ $delivery['clientName'] ?? '-' }}</div>
                    </div>
                </div>
            </div>

            <!-- Goods Details -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div style="background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 14px;">
                    <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Jumlah Barang</div>
                    <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">{{ $delivery['totalItems'] ?? '1' }} Koli</div>
                </div>

                <div style="background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 14px;">
                    <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Total Berat Muatan</div>
                    <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">{{ $delivery['totalWeightKg'] ?? '0' }} Kg</div>
                </div>
            </div>

            <!-- Proof of Delivery (POD) Section -->
            <div style="border-top: 1px solid var(--border-subtle); padding-top: 18px;">
                <h4 style="font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="check-square" style="width: 16px; height: 16px; color: #10b981;"></i>
                    <span>Bukti Pengiriman (Proof of Delivery - POD)</span>
                </h4>

                @if(!empty($pod))
                    <div style="background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 16px;">
                        <div style="font-size: 13px; color: var(--text-secondary);">Tanda Tangan & Foto Penerimaan Telah Terverifikasi di Private Storage.</div>
                        <div style="margin-top: 8px; font-size: 11px; font-family: var(--font-mono); color: var(--text-muted);">
                            File Key: {{ $pod['fileKey'] ?? 'pod-verified-doc' }}
                        </div>
                    </div>
                @else
                    <div style="background-color: rgba(255, 255, 255, 0.02); border: 1px dashed var(--border-prominent); border-radius: 8px; padding: 20px; text-align: center; color: var(--text-muted); font-size: 13px;">
                        POD akan diunggah otomatis oleh Driver Mobile saat tiba di lokasi pembongkaran.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Assigned Fleet & Driver Sidebar Card -->
    <div class="data-card">
        <div class="card-header-bar">
            <h3 class="card-title">Armada Ditugaskan</h3>
        </div>

        <div style="padding: 20px; display: flex; flex-direction: column; gap: 16px;">
            <div>
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Driver Bertugas</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-primary); margin-top: 2px;">{{ $delivery['assignedDriver'] ?? 'Belum Ditugaskan' }}</div>
            </div>

            <div>
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Nomor Polisi Kendaraan</div>
                <div style="font-size: 14px; font-weight: 600; font-family: var(--font-mono); color: #38bdf8; margin-top: 2px;">{{ $delivery['plateNumber'] ?? 'Tersedia' }}</div>
            </div>

            <div>
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Waktu Diterbitkan</div>
                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">{{ $delivery['createdAt'] ?? now()->format('Y-m-d H:i') }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
