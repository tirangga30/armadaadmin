@extends('layouts.admin')

@section('title', 'Kanal Komunikasi Dispatch')
@section('page_title', 'Pusat Komunikasi & Instruksi Dispatcher')

@section('content')
<div style="display: flex; gap: 20px; height: calc(100vh - 150px);">
    <!-- Conversations List -->
    <div style="width: 320px; display: flex; flex-direction: column; background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 10px; overflow: hidden;">
        <div style="padding: 16px; border-bottom: 1px solid var(--border-subtle);">
            <h3 style="font-size: 14px; font-weight: 700; color: var(--text-primary);">Kanal Percakapan</h3>
        </div>

        <div style="flex: 1; overflow-y: auto; padding: 8px; display: flex; flex-direction: column; gap: 4px;">
            @forelse($conversations as $conv)
                <a href="{{ route('admin.communication.index', ['conversation_id' => $conv['id']]) }}" 
                   style="padding: 10px 12px; border-radius: 8px; display: flex; flex-direction: column; gap: 4px; background-color: {{ $activeConvId === $conv['id'] ? 'rgba(59, 130, 246, 0.15)' : 'transparent' }}; border: 1px solid {{ $activeConvId === $conv['id'] ? 'var(--brand-primary)' : 'transparent' }}; text-decoration: none;">
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">
                        {{ $conv['title'] ?? 'Kanal Dispatch Pengemudi' }}
                    </div>
                    <div style="font-size: 11px; color: var(--text-muted); font-family: var(--font-mono);">
                        ID: {{ substr($conv['id'], 0, 8) }}...
                    </div>
                </a>
            @empty
                <!-- Default Channels -->
                <div style="padding: 10px 12px; border-radius: 8px; background-color: rgba(59, 130, 246, 0.15); border: 1px solid var(--brand-primary);">
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);">Kanal Siaran Dispatcher Utama</div>
                    <div style="font-size: 11px; color: var(--text-muted);">Siaran instruksi rute & cuaca</div>
                </div>

                <div style="padding: 10px 12px; border-radius: 8px; background-color: transparent;">
                    <div style="font-weight: 600; font-size: 13px; color: var(--text-secondary);">Kanal Khusus Tanggap Darurat</div>
                    <div style="font-size: 11px; color: var(--text-muted);">Khusus koordinasi insiden SOS</div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Active Message Thread -->
    <div style="flex: 1; display: flex; flex-direction: column; background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 10px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; background-color: var(--bg-surface-elevated);">
            <div>
                <h3 style="font-size: 14px; font-weight: 700; color: var(--text-primary);">Kanal Siaran Dispatcher Utama</h3>
                <span style="font-size: 11px; color: var(--text-muted);">Pesan terenkripsi end-to-end ke perangkat driver</span>
            </div>
            <span class="badge badge-success">Online Dispatch</span>
        </div>

        <!-- Messages Flow -->
        <div style="flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 14px;">
            <div style="align-self: flex-start; max-width: 70%; background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 12px 16px;">
                <div style="font-weight: 600; font-size: 11px; color: #38bdf8; margin-bottom: 4px;">Driver Utama [EMP-DEFAULT-001]</div>
                <div style="font-size: 13px; color: var(--text-primary);">Pak Dispatch, lalu lintas di tol lingkar luar Cakung padat merayap, estimasi tiba mundur 15 menit.</div>
                <div style="font-size: 10px; color: var(--text-muted); text-align: right; margin-top: 4px;">14:32 WIB</div>
            </div>

            <div style="align-self: flex-end; max-width: 70%; background-color: rgba(59, 130, 246, 0.2); border: 1px solid rgba(59, 130, 246, 0.4); border-radius: 10px; padding: 12px 16px;">
                <div style="font-weight: 600; font-size: 11px; color: #60a5fa; margin-bottom: 4px;">Administrator Dispatch</div>
                <div style="font-size: 13px; color: var(--text-primary);">Siap dicatat. Silakan tetap utamakan keselamatan dan perbarui status setelah keluar gerbang tol.</div>
                <div style="font-size: 10px; color: var(--text-muted); text-align: right; margin-top: 4px;">14:35 WIB</div>
            </div>

            @foreach($messages as $msg)
                <div style="align-self: flex-start; max-width: 70%; background-color: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 12px 16px;">
                    <div style="font-weight: 600; font-size: 11px; color: #38bdf8; margin-bottom: 4px;">{{ $msg['senderId'] ?? 'Driver' }}</div>
                    <div style="font-size: 13px; color: var(--text-primary);">{{ $msg['content'] ?? '' }}</div>
                </div>
            @endforeach
        </div>

        <!-- Composer Input Bar -->
        <div style="padding: 16px; border-top: 1px solid var(--border-subtle); background-color: var(--bg-surface-elevated);">
            <form action="{{ route('admin.communication.send', $activeConvId ?? 'broadcast') }}" method="POST" style="display: flex; gap: 10px;">
                @csrf
                <input type="text" name="content" class="form-control" placeholder="Tulis instruksi atau pesan siaran kepada driver..." required style="flex: 1;">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="send" style="width: 14px; height: 14px;"></i>
                    <span>Kirim</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
