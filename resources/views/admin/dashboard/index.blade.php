@extends('layouts.admin')

@section('title', 'Dashboard Operasional')
@section('page_title', 'Dashboard Operasional Distribusi')

@section('content')
@if($metrics['activeEmergenciesCount'] > 0)
<div class="alert alert-danger">
    <div>
        <strong>Peringatan Darurat Aktif (SOS):</strong>
        Terdapat <strong>{{ $metrics['activeEmergenciesCount'] }}</strong> insiden darurat yang memerlukan penanganan segera.
    </div>
    <a href="{{ route('admin.emergencies.index', ['status' => 'active']) }}" class="btn btn-danger btn-sm">
        Tinjau Insiden
    </a>
</div>
@endif

<div class="grid-metrics">
    <div class="metric-card">
        <div class="metric-label">Driver Terdaftar</div>
        <div class="metric-value">{{ $metrics['totalDrivers'] }}</div>
        <div class="metric-sub">
            <span class="badge badge-success">{{ $metrics['availableDrivers'] }} Siap</span>
            <span>{{ $metrics['activeDeliveryDrivers'] }} Bertugas</span>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Order Pengiriman</div>
        <div class="metric-value">{{ $metrics['totalDeliveriesCount'] }}</div>
        <div class="metric-sub">
            <span class="badge badge-info">{{ $metrics['activeDeliveriesCount'] }} Aktif</span>
            <span>Lintas Owner</span>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Insiden Darurat / SOS</div>
        <div class="metric-value">{{ $metrics['activeEmergenciesCount'] }}</div>
        <div class="metric-sub">
            @if($metrics['activeEmergenciesCount'] > 0)
                <span class="badge badge-danger">Aktif</span>
            @else
                <span class="badge badge-success">Normal</span>
            @endif
            <span>Total Riwayat: {{ $metrics['totalEmergenciesCount'] }}</span>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-label">Konflik Pengiriman</div>
        <div class="metric-value">{{ $metrics['unresolvedConflicts'] }}</div>
        <div class="metric-sub">
            <span class="badge {{ $metrics['unresolvedConflicts'] > 0 ? 'badge-warning' : 'badge-neutral' }}">
                {{ $metrics['unresolvedConflicts'] > 0 ? 'Perlu Resolusi' : 'Tersinkronisasi Penuh' }}
            </span>
            <span>Peninjauan POD</span>
        </div>
    </div>
</div>

<div class="split-2-1">
    <div class="data-card" style="margin-bottom: 0;">
        <div class="card-header-bar">
            <h3 class="card-title">Pengiriman Terbaru (Lintas Owner)</h3>
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="armada-table">
                <thead>
                    <tr>
                        <th>Kode Delivery</th>
                        <th>Driver &amp; Kendaraan</th>
                        <th>Tujuan</th>
                        <th>Mode Rute</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentDeliveries as $del)
                    @php
                        $dStatus = strtoupper($del['status'] ?? 'UNKNOWN');
                        $dBadge = match(true) {
                            in_array($dStatus, ['COMPLETED', 'DELIVERED']) => 'badge-success',
                            in_array($dStatus, ['EN_ROUTE', 'ACCEPTED', 'ARRIVED', 'UNLOADING']) => 'badge-info',
                            $dStatus === 'ASSIGNED' => 'badge-warning',
                            in_array($dStatus, ['FAILED', 'CANCELLED']) => 'badge-danger',
                            default => 'badge-neutral',
                        };
                        $firstStop = is_array($del['stops'] ?? null) && !empty($del['stops']) ? $del['stops'][0] : null;
                    @endphp
                    <tr>
                        <td class="mono-accent">{{ $del['deliveryCode'] ?? '-' }}</td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $del['driver']['displayName'] ?? 'Belum ditugaskan' }}</div>
                            <div class="mono-muted" style="font-size: 11px;">{{ $del['vehicle']['plateNumber'] ?? '-' }}</div>
                        </td>
                        <td>{{ $firstStop['destinationName'] ?? '-' }} ({{ count($del['stops'] ?? []) }} titik)</td>
                        <td><span class="badge badge-neutral">{{ $del['routeMode'] ?? 'MANUAL' }}</span></td>
                        <td><span class="badge {{ $dBadge }}">{{ $dStatus }}</span></td>
                        <td>
                            <a href="{{ route('admin.deliveries.show', $del['id']) }}" class="btn btn-secondary btn-sm">Detail</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Belum ada data pengiriman yang terdata.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="data-card" style="margin-bottom: 0;">
        <div class="card-header-bar">
            <h3 class="card-title">Ringkasan Operasional</h3>
            <a href="{{ route('admin.vehicles.index') }}" class="btn btn-secondary btn-sm">Kelola Armada</a>
        </div>
        <div style="padding: 16px 18px; display: flex; flex-direction: column; gap: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Kesiapan Armada</div>
                    <div class="card-subtitle">Driver tersedia siap ditugaskan</div>
                </div>
                <span class="badge badge-success">{{ $metrics['availableDrivers'] ?? 0 }} Siap</span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Pengemudi Bertugas</div>
                    <div class="card-subtitle">Driver dalam tugas pengiriman</div>
                </div>
                <span class="badge badge-info">{{ $metrics['activeDeliveryDrivers'] ?? 0 }} Driver</span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Konflik Sinkronisasi</div>
                    <div class="card-subtitle">Memerlukan peninjauan POD</div>
                </div>
                <span class="badge {{ ($metrics['unresolvedConflicts'] ?? 0) > 0 ? 'badge-warning' : 'badge-neutral' }}">
                    {{ $metrics['unresolvedConflicts'] ?? 0 }} Kasus
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Insiden Darurat (SOS)</div>
                    <div class="card-subtitle">Sinyal darurat belum terselesaikan</div>
                </div>
                <span class="badge {{ ($metrics['activeEmergenciesCount'] ?? 0) > 0 ? 'badge-danger' : 'badge-neutral' }}">
                    {{ $metrics['activeEmergenciesCount'] ?? 0 }} Sinyal
                </span>
            </div>
        </div>
    </div>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Insiden Darurat &amp; Log SOS Terakhir</h3>
        <a href="{{ route('admin.emergencies.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Insiden</a>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Waktu Kejadian</th>
                    <th>Nama Driver</th>
                    <th>Kode / Telepon</th>
                    <th>Tipe</th>
                    <th>Koordinat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentEmergencies as $em)
                <tr>
                    <td class="mono-muted" style="font-size: 12px;">
                        {{ !empty($em['triggeredAt']) ? \Carbon\Carbon::parse($em['triggeredAt'])->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : '-' }}
                    </td>
                    <td style="font-weight: 600; color: var(--text-primary);">
                        {{ $em['driver']['displayName'] ?? 'Driver' }}
                    </td>
                    <td>
                        <div class="mono-muted" style="font-size: 11px;">{{ $em['driver']['employeeCode'] ?? '-' }}</div>
                        <div class="mono-accent" style="font-size: 11px;">{{ $em['driver']['phone'] ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge badge-danger">{{ $em['emergencyType'] ?? 'INCIDENT' }}</span>
                    </td>
                    <td class="mono-muted" style="font-size: 12px;">
                        @if(isset($em['latitude'], $em['longitude']))
                            <a href="https://maps.google.com/?q={{ $em['latitude'] }},{{ $em['longitude'] }}" target="_blank" rel="noopener">
                                {{ $em['latitude'] }}, {{ $em['longitude'] }}
                            </a>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if(strtoupper($em['status'] ?? '') === 'TRIGGERED')
                            <span class="badge badge-danger">TRIGGERED</span>
                        @else
                            <span class="badge badge-success">RESOLVED</span>
                        @endif
                    </td>
                    <td>
                        @if(strtoupper($em['status'] ?? '') === 'TRIGGERED' && !empty($em['id']))
                            <form action="{{ route('admin.emergencies.updateStatus', $em['id']) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="RESOLVED">
                                <input type="hidden" name="note" value="Ditangani langsung via Admin Dashboard">
                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Tandai insiden darurat ini sebagai RESOLVED?')">
                                    Selesaikan
                                </button>
                            </form>
                        @else
                            <span class="card-subtitle">Selesai</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-cell">Tidak ada catatan insiden darurat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
