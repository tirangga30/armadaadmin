@extends('layouts.admin')

@section('title', 'Komunikasi & Notifikasi')
@section('page_title', 'Pusat Komunikasi & Notifikasi Sistem')

@section('content')
<div class="split-1-2" style="height: calc(100vh - 140px);">
    <div class="data-card" style="display: flex; flex-direction: column; margin-bottom: 0; height: 100%;">
        <div class="card-header-bar">
            <h3 class="card-title">Percakapan ({{ count($conversations) }})</h3>
        </div>

        <div style="flex: 1; overflow-y: auto; padding: 10px; display: flex; flex-direction: column; gap: 6px;">
            @forelse($conversations as $conv)
                @php
                    $convId = $conv['id'] ?? '';
                    $isActive = $activeConvId === $convId;
                @endphp
                <a href="{{ route('admin.communication.index', ['conversation_id' => $convId]) }}"
                   style="padding: 10px 12px; border-radius: 6px; border: 1px solid {{ $isActive ? 'var(--brand-primary)' : 'var(--border-subtle)' }}; background-color: {{ $isActive ? 'var(--brand-soft-bg)' : 'var(--bg-surface-elevated)' }}; text-decoration: none;">
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">
                        {{ $conv['title'] ?? ($conv['name'] ?? 'Kanal Percakapan') }}
                    </div>
                    <div class="mono-muted" style="font-size: 11px;">
                        ID: {{ substr($convId, 0, 12) }}
                    </div>
                </a>
            @empty
                <div class="empty-cell" style="font-size: 12px;">
                    Belum ada percakapan aktif pada backend.
                </div>
            @endforelse

            @if(!empty($notifications))
                <div class="nav-section-title" style="padding: 8px 4px 4px;">Notifikasi Terbaru ({{ count($notifications) }})</div>
                @foreach($notifications as $notif)
                    <div style="padding: 8px 10px; border: 1px solid var(--border-subtle); border-radius: 6px; font-size: 12px;">
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $notif['title'] ?? 'Notifikasi' }}</div>
                        <div class="card-subtitle">{{ $notif['body'] ?? ($notif['message'] ?? '-') }}</div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <div class="data-card" style="display: flex; flex-direction: column; margin-bottom: 0; height: 100%;">
        <div class="card-header-bar">
            <div>
                <h3 class="card-title">{{ $activeConversation['title'] ?? ($activeConversation['name'] ?? 'Thread Pesan') }}</h3>
                <span class="card-subtitle">Data langsung dari /v1/conversations</span>
            </div>
            <span class="badge {{ $activeConvId ? 'badge-success' : 'badge-neutral' }}">
                {{ $activeConvId ? 'Terpilih' : 'Kosong' }}
            </span>
        </div>

        <div style="flex: 1; overflow-y: auto; padding: 18px; display: flex; flex-direction: column; gap: 10px;">
            @forelse($messages as $msg)
                <div style="align-self: flex-start; max-width: 75%; background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 10px 14px;">
                    <div style="font-weight: 600; font-size: 11px; color: var(--text-accent); margin-bottom: 3px;">
                        {{ $msg['senderName'] ?? ($msg['senderId'] ?? 'Pengguna') }}
                    </div>
                    <div style="font-size: 13px; color: var(--text-primary);">{{ $msg['content'] ?? ($msg['body'] ?? '') }}</div>
                    @if(!empty($msg['createdAt']))
                        <div class="mono-muted" style="font-size: 10px; margin-top: 4px; text-align: right;">
                            {{ \Carbon\Carbon::parse($msg['createdAt'])->setTimezone('Asia/Jakarta')->format('d M H:i') }} WIB
                        </div>
                    @endif
                </div>
            @empty
                <div class="empty-cell">
                    @if($activeConvId)
                        Belum ada pesan pada percakapan ini.
                    @else
                        Pilih percakapan di sebelah kiri untuk melihat atau mengirim pesan.
                    @endif
                </div>
            @endforelse
        </div>

        <div style="padding: 14px 16px; border-top: 1px solid var(--border-subtle); background-color: var(--bg-subtle-tint);">
            @if($activeConvId)
                <form action="{{ route('admin.communication.send', $activeConvId) }}" method="POST" style="display: flex; gap: 8px;">
                    @csrf
                    <input type="text" name="content" class="form-control" placeholder="Tulis pesan..." required style="flex: 1;">
                    <button type="submit" class="btn btn-primary btn-sm">Kirim</button>
                </form>
            @else
                <div class="card-subtitle">Form kirim pesan aktif ketika terdapat percakapan yang dipilih.</div>
            @endif
        </div>
    </div>
</div>
@endsection
