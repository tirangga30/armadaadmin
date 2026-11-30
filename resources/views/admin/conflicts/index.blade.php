@extends('layouts.admin')

@section('title', 'Resolusi Konflik & POD Review')
@section('page_title', 'Resolusi Konflik Sinkronisasi & Peninjauan POD Pengiriman')

@section('content')
<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Daftar Konflik Sinkronisasi Outbox &amp; Status ({{ count($conflicts) }})</h3>
        <span class="card-subtitle">Kebijakan: Server Authority / Client Override</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>ID Konflik</th>
                    <th>Entitas / Pengiriman</th>
                    <th>Driver Terkait</th>
                    <th>Versi Server vs Klien</th>
                    <th>Waktu Kejadian</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conflicts as $c)
                @php
                    $conflictId = $c['id'] ?? ($c['conflictId'] ?? null);
                    $entityType = $c['entityType'] ?? 'DeliveryOrder';
                    $entityId = $c['entityId'] ?? null;
                    $driverLabel = is_array($c['driver'] ?? null)
                        ? ($c['driver']['displayName'] ?? ($c['driver']['name'] ?? 'Pengemudi Tidak Terdata'))
                        : ($c['driverName'] ?? ($c['driverId'] ?? 'Pengemudi Tidak Terdata'));
                @endphp
                <tr>
                    <td class="mono-accent" style="font-size: 12px;">
                        {{ $conflictId ?? '-' }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $entityType }} #{{ $entityId ?? '-' }}
                    </td>
                    <td>{{ is_scalar($driverLabel) ? $driverLabel : 'Pengemudi Tidak Terdata' }}</td>
                    <td class="mono-muted" style="font-size: 11px;">
                        Server: v{{ $c['serverVersion'] ?? '1' }} | Klien: v{{ $c['clientVersion'] ?? '2' }}
                    </td>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ $c['createdAt'] ?? now()->format('Y-m-d H:i') }}
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 6px;">
                            @if(!empty($entityId) && str_contains(strtolower((string) $entityType), 'delivery'))
                                <a href="{{ route('admin.deliveries.show', $entityId) }}" class="btn btn-secondary btn-sm">Tinjau POD</a>
                            @endif
                            @if(!empty($conflictId))
                                <button type="button"
                                        class="btn btn-primary btn-sm"
                                        data-conflict-id="{{ $conflictId }}"
                                        onclick="openResolveConflictModal(this.dataset.conflictId)">
                                    Resolusi
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">
                        Tidak ada konflik sinkronisasi yang tertunda. Semua operasi offline driver telah tersinkronisasi mulus.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Peninjauan Pengecualian &amp; Bukti Pengiriman (POD Review)</h3>
        <span class="card-subtitle">Order berstatus DELIVERED, FAILED, atau CANCELLED untuk verifikasi perselisihan bukti</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Kode Delivery</th>
                    <th>Driver &amp; Armada</th>
                    <th>Tujuan</th>
                    <th>Status</th>
                    <th>Waktu Pembaruan</th>
                    <th style="text-align: right;">Tinjauan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviewDeliveries ?? [] as $rd)
                @php
                    $rStatus = strtoupper($rd['status'] ?? 'UNKNOWN');
                    $rBadge = $rStatus === 'DELIVERED' ? 'badge-success' : 'badge-danger';
                    $firstStop = is_array($rd['stops'] ?? null) && !empty($rd['stops']) ? $rd['stops'][0] : null;
                @endphp
                <tr>
                    <td class="mono-accent">{{ $rd['deliveryCode'] ?? '-' }}</td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $rd['driver']['displayName'] ?? '-' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ $rd['vehicle']['plateNumber'] ?? '-' }}</div>
                    </td>
                    <td>{{ $firstStop['destinationName'] ?? '-' }}</td>
                    <td><span class="badge {{ $rBadge }}">{{ $rStatus }}</span></td>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ !empty($rd['updatedAt']) ? \Carbon\Carbon::parse($rd['updatedAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.deliveries.show', $rd['id']) }}" class="btn btn-secondary btn-sm">Tinjau POD &amp; Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-cell">Tidak ada pengecualian pengiriman yang perlu ditinjau.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="conflict-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="conflict-form" method="POST" action="">
            @csrf
            <div class="modal-header">
                <h3>Resolusi Konflik Data</h3>
                <button type="button" class="modal-close-btn" onclick="closeResolveConflictModal()">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Strategi Resolusi</label>
                    <select name="resolutionStrategy" class="form-control" required>
                        <option value="SERVER_WINS">SERVER_WINS (Pertahankan versi server)</option>
                        <option value="CLIENT_WINS">CLIENT_WINS (Terapkan perubahan driver)</option>
                        <option value="MANUAL_MERGE">MANUAL_MERGE (Penggabungan data manual)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Admin</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Alasan pemilihan strategi resolusi..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeResolveConflictModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Terapkan Resolusi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openResolveConflictModal(id) {
        if (!id) return;
        document.getElementById('conflict-form').action = '/admin/conflicts/' + encodeURIComponent(id) + '/resolve';
        document.getElementById('conflict-modal').classList.add('active');
    }

    function closeResolveConflictModal() {
        document.getElementById('conflict-modal').classList.remove('active');
    }
</script>
@endpush
