@extends('layouts.admin')

@section('title', 'Detail Order ' . ($delivery['deliveryCode'] ?? 'Delivery'))
@section('page_title', 'Detail Pengiriman & Bukti Serah Terima (POD)')

@section('content')
@php
    $status = strtoupper($delivery['status'] ?? 'UNKNOWN');
    $stops = is_array($delivery['stops'] ?? null) ? $delivery['stops'] : [];
    $items = is_array($delivery['items'] ?? null) ? $delivery['items'] : [];
@endphp

<div class="toolbar-row">
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">Kembali ke Daftar</a>

    <div style="display: flex; gap: 8px;">
        @if(!in_array($status, ['COMPLETED', 'FAILED', 'CANCELLED']))
            <form action="{{ route('admin.deliveries.complete', $delivery['id']) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Selesaikan pengiriman ini?')">Tandai Selesai</button>
            </form>

            <form action="{{ route('admin.deliveries.cancel', $delivery['id']) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan pengiriman ini?')">Batalkan</button>
            </form>
        @endif
    </div>
</div>

<div class="split-2-1">
    <div>
        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Order: {{ $delivery['deliveryCode'] ?? ($delivery['id'] ?? '-') }}</h3>
                <span class="badge badge-info">{{ $status }}</span>
            </div>

            <div class="table-responsive">
                <table class="armada-table">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Titik Tujuan</th>
                            <th>Alamat</th>
                            <th>Koordinat</th>
                            <th>Status Stop</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stops as $stop)
                        <tr>
                            <td class="mono-accent">#{{ $stop['sequence'] ?? '-' }}</td>
                            <td style="font-weight: 600; color: var(--text-primary);">{{ $stop['destinationName'] ?? '-' }}</td>
                            <td>{{ $stop['address'] ?? '-' }}</td>
                            <td class="mono-muted" style="font-size: 11px;">{{ $stop['latitude'] ?? '-' }}, {{ $stop['longitude'] ?? '-' }}</td>
                            <td><span class="badge badge-neutral">{{ strtoupper($stop['status'] ?? '-') }}</span></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="empty-cell">Tidak ada data titik tujuan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Daftar Barang Muatan ({{ count($items) }})</h3>
            </div>
            <div class="table-responsive">
                <table class="armada-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Berat (Kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td class="mono-accent">{{ $item['itemCode'] ?? '-' }}</td>
                            <td style="font-weight: 600; color: var(--text-primary);">{{ $item['itemName'] ?? '-' }}</td>
                            <td>{{ $item['quantity'] ?? 0 }} {{ $item['unit'] ?? '' }}</td>
                            <td class="mono-muted">{{ $item['weightKg'] ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="empty-cell">Tidak ada daftar barang tercatat.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Proof of Delivery (POD)</h3>
            </div>
            <div style="padding: 18px;">
                @if(!empty($pod))
                    <div style="font-size: 13px; color: var(--text-secondary);">Bukti pengiriman tercatat pada sistem penyimpanan backend.</div>
                    <pre class="raw-json-box" style="margin-top: 10px;">{{ json_encode($pod, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <div class="card-subtitle">Belum ada data Proof of Delivery (POD) untuk order ini.</div>
                @endif
            </div>
        </div>
    </div>

    <div>
        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Informasi Penugasan</h3>
            </div>
            <div style="padding: 16px 18px; display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
                <div>
                    <div class="metric-label">Driver</div>
                    <div style="font-weight: 600; color: var(--text-primary); margin-top: 2px;">{{ $delivery['driver']['displayName'] ?? 'Belum Ditugaskan' }}</div>
                    <div class="mono-muted" style="font-size: 11px;">{{ $delivery['driver']['employeeCode'] ?? '-' }} &middot; {{ $delivery['driver']['phone'] ?? '-' }}</div>
                </div>
                <div>
                    <div class="metric-label">Kendaraan</div>
                    <div class="mono-accent" style="margin-top: 2px;">{{ $delivery['vehicle']['plateNumber'] ?? '-' }}</div>
                    <div class="card-subtitle">{{ $delivery['vehicle']['vehicleType'] ?? '-' }}</div>
                </div>
                <div>
                    <div class="metric-label">Mode Rute</div>
                    <div style="margin-top: 2px;">{{ $delivery['routeMode'] ?? '-' }}</div>
                </div>
                <div>
                    <div class="metric-label">Waktu Dibuat</div>
                    <div class="mono-muted" style="font-size: 12px; margin-top: 2px;">
                        {{ !empty($delivery['createdAt']) ? \Carbon\Carbon::parse($delivery['createdAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB' : '-' }}
                    </div>
                </div>
                @if(!empty($delivery['completedAt']))
                <div>
                    <div class="metric-label">Waktu Selesai</div>
                    <div class="mono-muted" style="font-size: 12px; margin-top: 2px;">
                        {{ \Carbon\Carbon::parse($delivery['completedAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB' }}
                    </div>
                </div>
                @endif
            </div>
        </div>

        @if(!empty($route))
        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Data Rute Aktif</h3>
            </div>
            <div style="padding: 14px;">
                <pre class="raw-json-box">{{ json_encode($route, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
