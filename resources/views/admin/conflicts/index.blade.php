@extends('layouts.admin')

@section('title', 'Penyelesaian Konflik Sinkronisasi')
@section('page_title', 'Penyelesaian Konflik Data Offline (Conflict Resolution)')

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
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conflicts as $c)
                @php
                    $conflictId = $c['id'] ?? ($c['conflictId'] ?? null);
                    $driverLabel = is_array($c['driver'] ?? null)
                        ? ($c['driver']['displayName'] ?? ($c['driver']['name'] ?? 'Driver Telemetry'))
                        : ($c['driverName'] ?? ($c['driverId'] ?? 'Driver Telemetry'));
                @endphp
                <tr>
                    <td class="mono-accent" style="font-size: 12px;">
                        {{ $conflictId ?? '-' }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $c['entityType'] ?? 'DeliveryOrder' }} #{{ $c['entityId'] ?? '-' }}
                    </td>
                    <td>{{ is_scalar($driverLabel) ? $driverLabel : 'Driver Telemetry' }}</td>
                    <td class="mono-muted" style="font-size: 11px;">
                        Server: v{{ $c['serverVersion'] ?? '1' }} | Klien: v{{ $c['clientVersion'] ?? '2' }}
                    </td>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ $c['createdAt'] ?? now()->format('Y-m-d H:i') }}
                    </td>
                    <td>
                        @if(!empty($conflictId))
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-conflict-id="{{ $conflictId }}"
                                    onclick="openResolveConflictModal(this.dataset.conflictId)">
                                Resolusi
                            </button>
                        @else
                            <span class="card-subtitle">-</span>
                        @endif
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
