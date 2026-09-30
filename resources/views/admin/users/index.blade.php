@extends('layouts.admin')

@section('title', 'Manajemen Pengguna & Hak Akses')
@section('page_title', 'Manajemen Akun Pengguna & RBAC')

@section('content')
<!-- Action Bar & Filters -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <!-- Filter Form -->
    <form action="{{ route('admin.users.index') }}" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
        <input type="text" name="search" class="form-control" style="width: 220px;" placeholder="Cari nama, email, username..." value="{{ $search }}">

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

        <button type="submit" class="btn btn-secondary btn-sm">
            <i data-lucide="filter" style="width: 13px; height: 13px;"></i>
            <span>Terapkan</span>
        </button>

        @if(!empty($search) || $roleFilter !== 'ALL' || $statusFilter !== 'ALL')
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm" style="color: var(--text-muted);">Reset</a>
        @endif
    </form>

    <!-- Create User Button -->
    <button type="button" class="btn btn-primary" onclick="openCreateUserModal()">
        <i data-lucide="user-plus" style="width: 15px; height: 15px;"></i>
        <span>Tambah Pengguna Baru</span>
    </button>
</div>

<!-- Users Table Card -->
<div class="data-card">
    <div class="card-header-bar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i data-lucide="users" style="width: 18px; height: 18px; color: #60a5fa;"></i>
            <h3 class="card-title">Daftar Pengguna Sistem ({{ count($users) }})</h3>
        </div>
        <span style="font-size: 12px; color: var(--text-muted);">Role Authority: Backend NestJS Guard</span>
    </div>

    <div class="table-responsive">
        <table class="armada-table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Nomor Telepon</th>
                    <th>Role Akses</th>
                    <th>Status Akun</th>
                    <th>Terdaftar Sejak</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td>
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $u['username'] }}</div>
                        <div style="font-size: 11px; font-family: var(--font-mono); color: var(--text-muted);">ID: {{ substr($u['id'], 0, 8) }}...</div>
                    </td>
                    <td>{{ $u['email'] }}</td>
                    <td style="font-family: var(--font-mono); font-size: 12px;">{{ $u['phone'] ?? '-' }}</td>
                    <td>
                        @php
                            $role = strtoupper($u['role'] ?? 'DRIVER');
                        @endphp
                        @if($role === 'ADMIN' || $role === 'SUPER_ADMIN')
                            <span class="badge badge-info">{{ $role }}</span>
                        @elseif($role === 'OWNER')
                            <span class="badge badge-warning">OWNER</span>
                        @else
                            <span class="badge badge-neutral">DRIVER</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $status = strtoupper($u['status'] ?? 'ACTIVE');
                        @endphp
                        @if($status === 'ACTIVE')
                            <span class="badge badge-success">ACTIVE</span>
                        @elseif($status === 'PENDING_ACTIVATION')
                            <span class="badge badge-warning">PENDING</span>
                        @elseif($status === 'SUSPENDED')
                            <span class="badge badge-danger">SUSPENDED</span>
                        @else
                            <span class="badge badge-neutral">DISABLED</span>
                        @endif
                    </td>
                    <td style="font-size: 12px; color: var(--text-muted);">
                        {{ \Carbon\Carbon::parse($u['createdAt'])->format('d M Y') }}
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 6px;">
                            <!-- Edit Role Button -->
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openRoleModal('{{ $u['id'] }}', '{{ $u['username'] }}', '{{ $u['role'] }}')" title="Ubah Role">
                                <i data-lucide="shield" style="width: 12px; height: 12px;"></i>
                                <span>Role</span>
                            </button>

                            <!-- Edit Status Button -->
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openStatusModal('{{ $u['id'] }}', '{{ $u['username'] }}', '{{ $u['status'] }}')" title="Ubah Status">
                                <i data-lucide="toggle-left" style="width: 12px; height: 12px;"></i>
                                <span>Status</span>
                            </button>

                            <!-- Reset Password Button -->
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openPasswordModal('{{ $u['id'] }}', '{{ $u['username'] }}')" title="Reset Password">
                                <i data-lucide="key" style="width: 12px; height: 12px;"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-muted);">
                        Tidak ada pengguna yang cocok dengan kriteria pencarian.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Create User -->
<div id="create-user-modal" class="modal-overlay">
    <div class="modal-container">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="user-plus" style="width: 16px; height: 16px; color: var(--brand-primary);"></i>
                    <span>Daftarkan Pengguna Baru</span>
                </h3>
                <button type="button" onclick="closeCreateUserModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: owner.cabang" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat Email</label>
                    <input type="email" name="email" class="form-control" placeholder="user@armada.local" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" class="form-control" placeholder="+628123456789">
                </div>

                <div class="form-group">
                    <label class="form-label">Role Akses</label>
                    <select name="role" class="form-control" required>
                        <option value="DRIVER">DRIVER (Aplikasi Driver Mobile)</option>
                        <option value="OWNER">OWNER (Aplikasi Owner Mobile & Manajemen)</option>
                        <option value="ADMIN">ADMIN (Akses Portal Administrator)</option>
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

<!-- Modal Update Role -->
<div id="role-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="role-form" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary);">Perbarui Role Pengguna</h3>
                <button type="button" onclick="closeRoleModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Ubah peran otorisasi untuk pengguna: <strong id="role-modal-username" style="color: var(--text-primary);"></strong>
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
                <button type="submit" class="btn btn-primary">Simpan Role</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Update Status -->
<div id="status-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="status-form" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary);">Ubah Status Akun</h3>
                <button type="button" onclick="closeStatusModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Ubah status aktivasi akun untuk: <strong id="status-modal-username" style="color: var(--text-primary);"></strong>
                </p>

                <div class="form-group">
                    <label class="form-label">Status Baru</label>
                    <select id="status-select" name="status" class="form-control" required>
                        <option value="ACTIVE">ACTIVE (Aktif Normal)</option>
                        <option value="PENDING_ACTIVATION">PENDING_ACTIVATION (Menunggu Verifikasi)</option>
                        <option value="SUSPENDED">SUSPENDED (Ditangguhkan Sementara)</option>
                        <option value="DISABLED">DISABLED (Dinonaktifkan Permanen)</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password -->
<div id="password-modal" class="modal-overlay">
    <div class="modal-container">
        <form id="password-form" method="POST" action="">
            @csrf
            <div class="modal-header">
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary);">Reset Kata Sandi Akun</h3>
                <button type="button" onclick="closePasswordModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;">&times;</button>
            </div>

            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Tetapkan kata sandi baru untuk pengguna: <strong id="password-modal-username" style="color: var(--text-primary);"></strong>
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
    function openCreateUserModal() {
        document.getElementById('create-user-modal').classList.add('active');
    }
    function closeCreateUserModal() {
        document.getElementById('create-user-modal').classList.remove('active');
    }

    function openRoleModal(userId, username, currentRole) {
        document.getElementById('role-form').action = `/admin/users/${userId}/role`;
        document.getElementById('role-modal-username').textContent = username;
        document.getElementById('role-select').value = currentRole;
        document.getElementById('role-modal').classList.add('active');
    }
    function closeRoleModal() {
        document.getElementById('role-modal').classList.remove('active');
    }

    function openStatusModal(userId, username, currentStatus) {
        document.getElementById('status-form').action = `/admin/users/${userId}/status`;
        document.getElementById('status-modal-username').textContent = username;
        document.getElementById('status-select').value = currentStatus;
        document.getElementById('status-modal').classList.add('active');
    }
    function closeStatusModal() {
        document.getElementById('status-modal').classList.remove('active');
    }

    function openPasswordModal(userId, username) {
        document.getElementById('password-form').action = `/admin/users/${userId}/reset-password`;
        document.getElementById('password-modal-username').textContent = username;
        document.getElementById('password-modal').classList.add('active');
    }
    function closePasswordModal() {
        document.getElementById('password-modal').classList.remove('active');
    }
</script>
@endpush
