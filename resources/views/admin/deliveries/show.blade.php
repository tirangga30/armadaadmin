@extends('layouts.admin')

@section('title', 'Detail Order ' . ($delivery['deliveryCode'] ?? 'Delivery'))
@section('page_title', 'Detail Pengiriman, POD Review & Controlled Override')

@section('content')
@php
    $status = strtoupper($delivery['status'] ?? 'UNKNOWN');
    $stops = is_array($delivery['stops'] ?? null) ? $delivery['stops'] : [];
    $items = is_array($delivery['items'] ?? null) ? $delivery['items'] : [];
    $isTerminal = in_array($status, ['COMPLETED', 'FAILED', 'CANCELLED'], true);
@endphp

<div class="toolbar-row">
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">Kembali ke Daftar</a>

    <div style="display: flex; gap: 8px;">
        <a href="{{ route('admin.conflicts.index') }}" class="btn btn-secondary btn-sm">Antrean Konflik &amp; POD</a>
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
                <h3 class="card-title">Peninjauan Proof of Delivery (POD Review)</h3>
                <span class="badge {{ !empty($pod) ? 'badge-success' : 'badge-neutral' }}">
                    {{ !empty($pod) ? 'Tersedia' : 'Belum Ada POD' }}
                </span>
            </div>
            <div style="padding: 18px;">
                @if(!empty($pod))
                    <div class="split-2" style="margin-bottom: 12px; font-size: 13px;">
                        <div>
                            <div class="metric-label">Nama Penerima</div>
                            <div style="font-weight: 600; color: var(--text-primary); margin-top: 2px;">{{ $pod['receiverName'] ?? ($pod['recipientName'] ?? '-') }}</div>
                        </div>
                        <div>
                            <div class="metric-label">Catatan Serah Terima</div>
                            <div style="margin-top: 2px;">{{ $pod['note'] ?? ($pod['notes'] ?? '-') }}</div>
                        </div>
                    </div>
                    @if(!empty($pod['photoUrl']))
                        <div style="margin-bottom: 10px;">
                            <a href="{{ $pod['photoUrl'] }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Buka Foto Bukti (Signed URL)</a>
                        </div>
                    @endif
                    <pre class="raw-json-box">{{ json_encode($pod, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <div class="card-subtitle">Belum ada dokumen foto, tanda tangan, atau metadata POD yang diunggah driver untuk order ini.</div>
                @endif
            </div>
        </div>
    </div>

    <div>
        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Informasi Penugasan &amp; Rute</h3>
            </div>
            <div style="padding: 16px 18px; display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
                <div>
                    <div class="metric-label">Pembuat / Owner ID</div>
                    <div class="mono-muted" style="font-size: 11px; margin-top: 2px;">{{ $delivery['createdBy'] ?? '-' }}</div>
                </div>
                <div>
                    <div class="metric-label">Driver Bertugas</div>
                    <div style="font-weight: 600; color: var(--text-primary); margin-top: 2px;">{{ $delivery['driver']['displayName'] ?? 'Belum Ditugaskan' }}</div>
                    <div class="mono-muted" style="font-size: 11px;">{{ $delivery['driver']['employeeCode'] ?? '-' }} &middot; {{ $delivery['driver']['phone'] ?? '-' }}</div>
                </div>
                <div>
                    <div class="metric-label">Kendaraan</div>
                    <div class="mono-accent" style="margin-top: 2px;">{{ $delivery['vehicle']['plateNumber'] ?? '-' }}</div>
                    <div class="card-subtitle">{{ $delivery['vehicle']['vehicleType'] ?? '-' }}</div>
                </div>
                <div>
                    <div class="metric-label">Mode Rute Terpilih</div>
                    <div style="margin-top: 2px;"><span class="badge badge-neutral">{{ $delivery['routeMode'] ?? '-' }}</span></div>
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

        <div class="data-card">
            <div class="card-header-bar">
                <h3 class="card-title">Controlled Emergency Override</h3>
            </div>
            <div style="padding: 16px 18px;">
                @if(!$isTerminal)
                    <p class="card-subtitle" style="margin-bottom: 12px;">
                        Gunakan hanya jika pengiriman macet, darurat, atau perlu intervensi Administrator. Setiap override dicatat di Audit Log.
                    </p>
                    <form action="{{ route('admin.deliveries.override', $delivery['id']) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Tindakan Override</label>
                            <select name="overrideAction" class="form-control" required>
                                <option value="EMERGENCY_CANCEL">EMERGENCY_CANCEL (Batalkan Darurat)</option>
                                <option value="EMERGENCY_FAIL">EMERGENCY_FAIL (Tandai Gagal / Exception)</option>
                                <option value="FORCE_COMPLETE">FORCE_COMPLETE (Paksa Selesai / COMPLETED)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Alasan / Justifikasi Override (Wajib)</label>
                            <textarea name="reason" class="form-control" rows="3" placeholder="Jelaskan kondisi darurat atau alasan intervensi admin..." required minlength="5"></textarea>
                        </div>

                        <button type="submit" class="btn btn-danger" style="width: 100%;" onclick="return confirm('Jalankan Controlled Emergency Override pada order ini? Aksi ini akan tercatat permanen di Audit Log.')">
                            Terapkan Override Darurat
                        </button>
                    </form>
                @else
                    <div class="card-subtitle">
                        Order ini sudah berada pada status akhir (<strong>{{ $status }}</strong>). Override tidak diperlukan.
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
