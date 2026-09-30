@extends('layouts.admin')

@section('title', 'Penyelesaian Konflik Sinkronisasi')
@section('page_title', 'Penyelesaian Konflik Data Offline (Conflict Resolution)')

@section('content')
<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="git-merge" style="width: 18px; height: 18px; color: #fbbf24;"></i>
            <h3 class="card-title">Daftar Konflik Sinkronisasi Outbox & Status ({{ count($conflicts) }})</h3>
        </div>
        <span style="font-size: 12px; color: var(--text-muted);">
            Resolusi Kebijakan: Server Authority / Client Override
        </span>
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
                    <th>Aksi Resolusi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conflicts as $c)
                <tr>
                    <td style="font-family: var(--font-mono); font-size: 12px; color: #38bdf8;">
                        {{ $c['id'] ?? '-' }}
                    </td>
                    <td style="font-weight: 600;">
                        {{ $c['entityType'] ?? 'DeliveryOrder' }} #{{ $c['entityId'] ?? '-' }}
                    </td>
                    <td>{{ $c['driverId'] ?? 'Driver Telemetry' }}</td>
                    <td style="font-family: var(--font-mono); font-size: 11px;">
                        Server: v{{ $c['serverVersion'] ?? '1' }} | Klien: v{{ $c['clientVersion'] ?? '2' }}
                    </td>
                    <td style="font-size: 12px; color: var(--text-muted);">
                        {{ $c['createdAt'] ?? now()->format('Y-m-d H:i') }}
                    </td>
                    <td>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="openResolveConflictModal('{{ $c['id'] }}')">
                            <i data-lucide="check" style="width: 12px; height: 12px;"></i>
                            <span>Resolusi</span>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        <i data-lucide="check-circle" style="width: 32px; height: 32px; color: #10b981; margin-bottom: 8px;"></i>
                        <div>Tidak ada konflik sinkronisasi yang tertunda. Semua operasi offline driver telah tersinkronisasi mulus.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Resolve Conflict -->
<div id="conflict-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="conflict-form" method="POST" action="">
            @csrf
            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary);">Resolusi Konflik Data</h3>
                <button type="button" onclick="closeResolveConflictModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;">&times;</button>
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
        document.getElementById('conflict-form').action = `/admin/conflicts/${id}/resolve`;
        document.getElementById('conflict-modal').classList.add('active');
    }
    function closeResolveConflictModal() {
        document.getElementById('conflict-modal').classList.remove('active');
    }
</script>
@endpush
