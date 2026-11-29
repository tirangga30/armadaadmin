@extends('layouts.admin')

@section('title', 'Manajemen Pengguna & Hak Akses')
@section('page_title', 'Manajemen Akun Pengguna & RBAC')

@section('content')
<div class="toolbar-row">
    <form action="{{ route('admin.users.index') }}" method="GET" class="filter-form">
        <input type="text" name="search" class="form-control" style="width: 220px;" placeholder="Cari nama, kode, telepon..." value="{{ $search }}">

        <select name="role" class="form-control" style="width: 140px;">
            <option value="ALL" {{ $roleFilter === 'ALL' ? 'selected' : '' }}>Semua Role</option>
            <option value="ADMIN" {{ $roleFilter === 'ADMIN' ? 'selected' : '' }}>ADMIN</option>
            <option value="OWNER" {{ $roleFilter === 'OWNER' ? 'selected' : '' }}>OWNER</option>
            <option value="DRIVER" {{ $roleFilter === 'DRIVER' ? 'selected' : '' }}>DRIVER</option>
        </select>

        <select name="status" class="form-control" style="width: 150px;">
            <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
            <option value="ACTIVE" {{ $statusFilter === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
            <option value="PENDING_ACTIVATION" {{ $statusFilter === 'PENDING_ACTIVATION' ? 'selected' : '' }}>PENDING</option>
            <option value="SUSPENDED" {{ $statusFilter === 'SUSPENDED' ? 'selected' : '' }}>SUSPENDED</option>
            <option value="DISABLED" {{ $statusFilter === 'DISABLED' ? 'selected' : '' }}>DISABLED</option>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
        @if(!empty($search) || $roleFilter !== 'ALL' || $statusFilter !== 'ALL')
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <button type="button" class="btn btn-primary btn-sm" onclick="openCreateUserModal()">Tambah Pengguna</button>
</div>

<div class="data-card">
    <div class="card-header-bar">
        <h3 class="card-title">Daftar Pengguna Sistem ({{ count($users) }})</h3>
        <span class="card-subtitle">Total terdeteksi: {{ $totalCount }} akun dari sesi &amp; data backend</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Username / Nama</th>
                    <th>Email / Kode</th>
                    <th>Telepon</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Sumber / Tanggal</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                @php
                    $role = strtoupper($u['role'] ?? 'DRIVER');
                    $status = strtoupper($u['status'] ?? 'ACTIVE');
                    $uId = $u['id'] ?? '';
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $u['username'] ?? '-' }}</div>
                        <div class="mono-muted" style="font-size: 11px;">{{ substr($uId, 0, 12) }}...</div>
                    </td>
                    <td>{{ $u['email'] ?? '-' }}</td>
                    <td class="mono-muted" style="font-size: 12px;">{{ $u['phone'] ?? '-' }}</td>
                    <td>
                        @if($role === 'ADMIN' || $role === 'SUPER_ADMIN')
                            <span class="badge badge-info">{{ $role }}</span>
                        @elseif($role === 'OWNER')
                            <span class="badge badge-warning">OWNER</span>
                        @else
                            <span class="badge badge-neutral">{{ $role }}</span>
                        @endif
                    </td>
                    <td>
                        @if($status === 'ACTIVE')
                            <span class="badge badge-success">ACTIVE</span>
                        @elseif($status === 'PENDING_ACTIVATION')
                            <span class="badge badge-warning">PENDING</span>
                        @elseif($status === 'SUSPENDED')
                            <span class="badge badge-danger">SUSPENDED</span>
                        @else
                            <span class="badge badge-neutral">{{ $status }}</span>
                        @endif
                    </td>
                    <td style="font-size: 12px;">
                        <div class="card-subtitle">{{ $u['source'] ?? 'Backend' }}</div>
                        @if(!empty($u['createdAt']))
                            <div class="mono-muted" style="font-size: 11px;">{{ \Carbon\Carbon::parse($u['createdAt'])->format('d M Y') }}</div>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 6px;">
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-id="{{ $uId }}"
                                    data-username="{{ $u['username'] ?? '' }}"
                                    data-role="{{ $role }}"
                                    onclick="openRoleModal(this.dataset.id, this.dataset.username, this.dataset.role)">
                                Role
                            </button>
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-id="{{ $uId }}"
                                    data-username="{{ $u['username'] ?? '' }}"
                                    data-status="{{ $status }}"
                                    onclick="openStatusModal(this.dataset.id, this.dataset.username, this.dataset.status)">
                                Status
                            </button>
                            <button type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-id="{{ $uId }}"
                                    data-username="{{ $u['username'] ?? '' }}"
                                    onclick="openPasswordModal(this.dataset.id, this.dataset.username)">
                                Reset Sandi
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-cell">Tidak ada pengguna yang cocok dengan filter.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="create-user-modal" class="modal-overlay">
    <div class="modal-container">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="modal-header">
                <h3>Daftarkan Pengguna Baru</h3>
                <button type="button" class="modal-close-btn" onclick="closeCreateUserModal()">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: owner.puriabadi" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat Email</label>
                    <input type="email" name="email" class="form-control" placeholder="user@puriabadi.local" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="text" name="phone" class="form-control" placeholder="+628123456789">
                </div>

                <div class="form-group">
                    <label class="form-label">Role Akses</label>
                    <select name="role" class="form-control" required>
                        <option value="DRIVER">DRIVER (Driver Mobile)</option>
                        <option value="OWNER">OWNER (Owner Mobile)</option>
                        <option value="ADMIN">ADMIN (Admin Web)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Kata Sandi Awal</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeCreateUserModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Daftarkan Akun</button>
            </div>
        </form>
    </div>
</div>

<div id="role-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="role-form" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h3>Perbarui Role Pengguna</h3>
                <button type="button" class="modal-close-btn" onclick="closeRoleModal()">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Pengguna: <strong id="role-modal-username" style="color: var(--text-primary);"></strong>
                </p>

                <div class="form-group">
                    <label class="form-label">Role Baru</label>
                    <select id="role-select" name="roleCode" class="form-control" required>
                        <option value="ADMIN">ADMIN</option>
                        <option value="OWNER">OWNER</option>
                        <option value="DRIVER">DRIVER</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeRoleModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="status-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="status-form" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h3>Ubah Status Akun</h3>
                <button type="button" class="modal-close-btn" onclick="closeStatusModal()">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Pengguna: <strong id="status-modal-username" style="color: var(--text-primary);"></strong>
                </p>

                <div class="form-group">
                    <label class="form-label">Status Baru</label>
                    <select id="status-select" name="status" class="form-control" required>
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="PENDING_ACTIVATION">PENDING_ACTIVATION</option>
                        <option value="SUSPENDED">SUSPENDED</option>
                        <option value="DISABLED">DISABLED</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<div id="password-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="password-form" method="POST" action="">
            @csrf
            <div class="modal-header">
                <h3>Reset Kata Sandi</h3>
                <button type="button" class="modal-close-btn" onclick="closePasswordModal()">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Pengguna: <strong id="password-modal-username" style="color: var(--text-primary);"></strong>
                </p>

                <div class="form-group">
                    <label class="form-label">Kata Sandi Baru</label>
                    <input type="password" name="newPassword" class="form-control" placeholder="Minimal 8 karakter" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closePasswordModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Reset Sandi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openCreateUserModal() { document.getElementById('create-user-modal').classList.add('active'); }
    function closeCreateUserModal() { document.getElementById('create-user-modal').classList.remove('active'); }

    function openRoleModal(userId, username, currentRole) {
        document.getElementById('role-form').action = '/admin/users/' + encodeURIComponent(userId) + '/role';
        document.getElementById('role-modal-username').textContent = username;
        document.getElementById('role-select').value = currentRole;
        document.getElementById('role-modal').classList.add('active');
    }
    function closeRoleModal() { document.getElementById('role-modal').classList.remove('active'); }

    function openStatusModal(userId, username, currentStatus) {
        document.getElementById('status-form').action = '/admin/users/' + encodeURIComponent(userId) + '/status';
        document.getElementById('status-modal-username').textContent = username;
        document.getElementById('status-select').value = currentStatus;
        document.getElementById('status-modal').classList.add('active');
    }
    function closeStatusModal() { document.getElementById('status-modal').classList.remove('active'); }

    function openPasswordModal(userId, username) {
        document.getElementById('password-form').action = '/admin/users/' + encodeURIComponent(userId) + '/reset-password';
        document.getElementById('password-modal-username').textContent = username;
        document.getElementById('password-modal').classList.add('active');
    }
    function closePasswordModal() { document.getElementById('password-modal').classList.remove('active'); }
</script>
@endpush
