<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * User Lifecycle, Creator Audit & Device Session Management
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $currentUser = session('armada_user', []);

        $meRes = $this->api->getMe($token);
        if (($meRes['success'] ?? false) && is_array($meRes['data'] ?? null)) {
            $currentUser = array_merge($currentUser, $meRes['data']);
        }

        $users = [];
        if (!empty($currentUser['id'])) {
            $users[$currentUser['id']] = [
                'id' => $currentUser['id'],
                'username' => $currentUser['username'] ?? 'admin',
                'email' => $currentUser['email'] ?? '-',
                'phone' => $currentUser['phone'] ?? '-',
                'role' => strtoupper($currentUser['role'] ?? 'ADMIN'),
                'status' => strtoupper($currentUser['status'] ?? 'ACTIVE'),
                'createdAt' => $currentUser['createdAt'] ?? null,
                'createdBy' => 'System Bootstrap',
                'source' => 'Sesi Aktif',
            ];
        }

        // Load locally tracked user lifecycle metadata (including creator identity)
        if (Schema::hasTable('admin_user_metadata')) {
            foreach (DB::table('admin_user_metadata')->orderByDesc('created_at')->get() as $meta) {
                $users[$meta->user_id] = [
                    'id' => $meta->user_id,
                    'username' => $meta->username,
                    'email' => $meta->email ?? '-',
                    'phone' => $meta->phone ?? '-',
                    'role' => strtoupper($meta->role),
                    'status' => strtoupper($meta->status),
                    'createdAt' => $meta->created_at,
                    'createdBy' => $meta->created_by_username
                        ? "{$meta->created_by_username} (" . substr((string) $meta->created_by_user_id, 0, 8) . ')'
                        : 'Admin Portal',
                    'source' => 'Registrasi Admin',
                ];
            }
        }

        // Collect real user references from backend deliveries & fleet
        $deliveriesRes = $this->api->getDeliveries($token);
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        foreach ($deliveries as $del) {
            $drv = $del['driver'] ?? null;
            if (is_array($drv) && !empty($drv['userId'])) {
                $uid = $drv['userId'];
                if (!isset($users[$uid])) {
                    $users[$uid] = [
                        'id' => $uid,
                        'username' => $drv['displayName'] ?? ($drv['employeeCode'] ?? 'Driver'),
                        'email' => $drv['employeeCode'] ?? '-',
                        'phone' => $drv['phone'] ?? '-',
                        'role' => 'DRIVER',
                        'status' => 'ACTIVE',
                        'createdAt' => $del['createdAt'] ?? null,
                        'createdBy' => 'Backend Sync',
                        'source' => 'Backend Driver',
                    ];
                }
            }
        }

        $search = strtolower(trim((string) $request->query('search', '')));
        $roleFilter = strtoupper((string) $request->query('role', 'ALL'));
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));
        $activeTab = (string) $request->query('tab', 'accounts');

        $filtered = array_filter($users, function ($u) use ($search, $roleFilter, $statusFilter) {
            $matchesSearch = empty($search)
                || str_contains(strtolower((string) ($u['username'] ?? '')), $search)
                || str_contains(strtolower((string) ($u['email'] ?? '')), $search)
                || str_contains(strtolower((string) ($u['phone'] ?? '')), $search)
                || str_contains(strtolower((string) ($u['createdBy'] ?? '')), $search);

            $matchesRole = ($roleFilter === 'ALL') || (($u['role'] ?? '') === $roleFilter);
            $matchesStatus = ($statusFilter === 'ALL') || (($u['status'] ?? '') === $statusFilter);

            return $matchesSearch && $matchesRole && $matchesStatus;
        });

        // Collect Device & Session records
        $sessions = $this->collectDeviceSessions($token, $request->session()->getId(), $deliveries);

        return view('admin.users.index', [
            'users' => array_values($filtered),
            'sessions' => $sessions,
            'activeTab' => $activeTab,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'totalCount' => count($users),
            'activeSessionCount' => count(array_filter($sessions, fn($s) => ($s['status'] ?? '') === 'ACTIVE')),
            'currentSessionId' => $request->session()->getId(),
        ]);
    }

    /**
     * Register New Account (Owner / Driver / Admin) with Creator Identity Audit
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|min:3|max:50',
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:8',
            'role' => 'required|in:ADMIN,OWNER,DRIVER',
            'phone' => 'nullable|string',
            'initialStatus' => 'nullable|in:PENDING_ACTIVATION,ACTIVE',
        ]);

        $token = session('armada_access_token');
        $adminUser = session('armada_user', []);
        $res = $this->api->registerUser($validated, $token);

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Unknown error';
            AdminAuditService::record(
                'USER_CREATED',
                'User',
                null,
                'FAILED',
                "Gagal mendaftarkan {$validated['username']} ({$validated['role']}): {$errMsg}"
            );
            return back()->withInput()->with('error', 'Gagal mendaftarkan user: ' . $errMsg);
        }

        $createdUser = $res['data']['user'] ?? ($res['data'] ?? []);
        $newUserId = (string) ($createdUser['id'] ?? ('usr-' . uniqid()));
        $finalStatus = strtoupper((string) ($validated['initialStatus'] ?? ($createdUser['status'] ?? 'ACTIVE')));

        if ($finalStatus === 'PENDING_ACTIVATION' && !empty($createdUser['id'])) {
            $this->api->updateUserStatus($newUserId, 'PENDING_ACTIVATION', $token);
        }

        if (Schema::hasTable('admin_user_metadata')) {
            DB::table('admin_user_metadata')->updateOrInsert(
                ['user_id' => $newUserId],
                [
                    'username' => $createdUser['username'] ?? $validated['username'],
                    'email' => $createdUser['email'] ?? $validated['email'],
                    'phone' => $createdUser['phone'] ?? ($validated['phone'] ?? '-'),
                    'role' => strtoupper($createdUser['role'] ?? $validated['role']),
                    'status' => $finalStatus,
                    'created_by_user_id' => (string) ($adminUser['id'] ?? 'admin'),
                    'created_by_username' => (string) ($adminUser['username'] ?? 'admin'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        AdminAuditService::record(
            'USER_CREATED',
            'User',
            $newUserId,
            'SUCCESS',
            "Akun {$validated['username']} (role {$validated['role']}, status {$finalStatus}) dibuat oleh " . ($adminUser['username'] ?? 'admin') . '.'
        );

        return back()->with('success', "Akun '{$validated['username']}' ({$validated['role']}) berhasil didaftarkan dan dicatat identitas pembuatnya.");
    }

    /**
     * Update User Role
     */
    public function updateRole(string $id, Request $request)
    {
        $validated = $request->validate([
            'roleCode' => 'required|in:ADMIN,OWNER,DRIVER',
        ]);

        $token = session('armada_access_token');
        $res = $this->api->updateUserRole($id, $validated['roleCode'], $token);

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Error';
            AdminAuditService::record('ROLE_CHANGED', 'User', $id, 'FAILED', "Gagal mengubah role menjadi {$validated['roleCode']}: {$errMsg}");
            return back()->with('error', 'Gagal mengubah role: ' . $errMsg);
        }

        if (Schema::hasTable('admin_user_metadata')) {
            DB::table('admin_user_metadata')->where('user_id', $id)->update([
                'role' => $validated['roleCode'],
                'updated_at' => now(),
            ]);
        }

        AdminAuditService::record('ROLE_CHANGED', 'User', $id, 'SUCCESS', "Role akun diubah menjadi {$validated['roleCode']}.");

        return back()->with('success', "Role user berhasil diperbarui menjadi {$validated['roleCode']}.");
    }

    /**
     * Update User Account Lifecycle Status
     */
    public function updateStatus(string $id, Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:ACTIVE,PENDING_ACTIVATION,SUSPENDED,DISABLED',
        ]);

        $token = session('armada_access_token');
        $res = $this->api->updateUserStatus($id, $validated['status'], $token);

        $actionName = in_array($validated['status'], ['DISABLED', 'SUSPENDED'], true) ? 'USER_DISABLED' : 'USER_UPDATED';

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Error';
            AdminAuditService::record($actionName, 'User', $id, 'FAILED', "Gagal mengubah status menjadi {$validated['status']}: {$errMsg}");
            return back()->with('error', 'Gagal mengubah status: ' . $errMsg);
        }

        if (Schema::hasTable('admin_user_metadata')) {
            DB::table('admin_user_metadata')->where('user_id', $id)->update([
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);
        }

        AdminAuditService::record($actionName, 'User', $id, 'SUCCESS', "Status siklus hidup akun diubah menjadi {$validated['status']}.");

        return back()->with('success', "Status akun berhasil diubah menjadi {$validated['status']}.");
    }

    /**
     * Reset Password
     */
    public function resetPassword(string $id, Request $request)
    {
        $validated = $request->validate([
            'newPassword' => 'required|string|min:8',
        ]);

        $token = session('armada_access_token');
        $res = $this->api->resetUserPassword($id, $validated['newPassword'], $token);

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Error';
            AdminAuditService::record('PASSWORD_RESET_INITIATED', 'User', $id, 'FAILED', "Gagal mereset kata sandi: {$errMsg}");
            return back()->with('error', 'Gagal mereset password: ' . $errMsg);
        }

        AdminAuditService::record('PASSWORD_RESET_INITIATED', 'User', $id, 'SUCCESS', 'Admin melakukan reset kata sandi akun.');

        return back()->with('success', 'Password user berhasil direset.');
    }

    /**
     * Revoke a specific device/login session (Force Logout)
     */
    public function revokeSession(string $sessionId, Request $request)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $reason = trim((string) ($validated['reason'] ?? 'Dicabut oleh Administrator (Keamanan / Perangkat Kompromi)'));
        $adminUser = session('armada_user', []);

        if (Schema::hasTable('admin_device_sessions')) {
            $existing = DB::table('admin_device_sessions')->where('id', $sessionId)->first();
            DB::table('admin_device_sessions')->updateOrInsert(
                ['id' => $sessionId],
                [
                    'user_id' => $existing->user_id ?? $sessionId,
                    'username' => $existing->username ?? 'Perangkat Terhubung',
                    'role' => $existing->role ?? 'USER',
                    'platform' => $existing->platform ?? 'Mobile/Web',
                    'device_label' => $existing->device_label ?? 'Registered Device',
                    'ip_address' => $existing->ip_address ?? null,
                    'status' => 'REVOKED',
                    'revoked_by_user_id' => (string) ($adminUser['id'] ?? 'admin'),
                    'revoked_reason' => $reason,
                    'revoked_at' => now(),
                    'updated_at' => now(),
                    'created_at' => $existing->created_at ?? now(),
                ]
            );
        }

        // Remove Laravel web session record if applicable
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('id', $sessionId)->delete();
        }

        AdminAuditService::record(
            'SESSION_REVOKED',
            'UserSession',
            $sessionId,
            'SUCCESS',
            "Force logout / pencabutan sesi perangkat. Alasan: {$reason}"
        );

        if ($sessionId === $request->session()->getId()) {
            session()->flush();
            return redirect()->route('admin.login')->with('info', 'Sesi Anda telah dicabut (Force Logout).');
        }

        return redirect()->route('admin.users.index', ['tab' => 'sessions'])
            ->with('success', 'Sesi perangkat berhasil dicabut (Force Logout).');
    }

    /**
     * Revoke all active sessions for a specific user
     */
    public function revokeAllUserSessions(string $userId, Request $request)
    {
        $reason = trim((string) $request->input('reason', 'Pencabutan seluruh sesi oleh Administrator'));
        $adminUser = session('armada_user', []);

        if (Schema::hasTable('admin_device_sessions')) {
            DB::table('admin_device_sessions')
                ->where('user_id', $userId)
                ->where('status', 'ACTIVE')
                ->update([
                    'status' => 'REVOKED',
                    'revoked_by_user_id' => (string) ($adminUser['id'] ?? 'admin'),
                    'revoked_reason' => $reason,
                    'revoked_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        AdminAuditService::record(
            'SESSION_REVOKED',
            'User',
            $userId,
            'SUCCESS',
            "Seluruh sesi perangkat user dicabut. Alasan: {$reason}"
        );

        return redirect()->route('admin.users.index', ['tab' => 'sessions'])
            ->with('success', 'Seluruh sesi perangkat milik pengguna tersebut telah dicabut.');
    }

    private function collectDeviceSessions(?string $token, string $currentSessionId, array $deliveries): array
    {
        $sessions = [];

        if (Schema::hasTable('admin_device_sessions')) {
            foreach (DB::table('admin_device_sessions')->orderByDesc('last_active_at')->get() as $row) {
                $sessions[$row->id] = [
                    'id' => $row->id,
                    'userId' => $row->user_id,
                    'username' => $row->username,
                    'role' => $row->role,
                    'platform' => $row->platform,
                    'deviceLabel' => $row->device_label ?? 'Web Browser',
                    'ipAddress' => $row->ip_address ?? '-',
                    'status' => strtoupper($row->status),
                    'revokedReason' => $row->revoked_reason,
                    'lastActiveAt' => $row->last_active_at ?? $row->updated_at,
                    'isCurrent' => $row->id === $currentSessionId,
                ];
            }
        }

        // Ensure current active web session always appears
        $me = session('armada_user', []);
        if ($currentSessionId && !isset($sessions[$currentSessionId]) && !empty($me)) {
            $sessions[$currentSessionId] = [
                'id' => $currentSessionId,
                'userId' => $me['id'] ?? 'admin',
                'username' => $me['username'] ?? 'admin',
                'role' => strtoupper($me['role'] ?? 'ADMIN'),
                'platform' => 'Admin Web',
                'deviceLabel' => 'Sesi Admin Saat Ini',
                'ipAddress' => request()->ip(),
                'status' => 'ACTIVE',
                'revokedReason' => null,
                'lastActiveAt' => session('armada_logged_at', now()->toIso8601String()),
                'isCurrent' => true,
            ];
        }

        // Include active Driver Mobile telemetry devices detected from fleet/locations
        $fleetRes = $token ? $this->api->getFleetLocations($token) : ['data' => []];
        foreach ($this->api->extractList($fleetRes, 'drivers') as $drv) {
            $drvId = $drv['driverId'] ?? null;
            if (!$drvId) {
                continue;
            }
            $devSessionId = 'mobile-drv-' . $drvId;
            if (!isset($sessions[$devSessionId])) {
                $sessions[$devSessionId] = [
                    'id' => $devSessionId,
                    'userId' => $drv['userId'] ?? $drvId,
                    'username' => $drv['driverName'] ?? 'Driver',
                    'role' => 'DRIVER',
                    'platform' => 'Driver Mobile',
                    'deviceLabel' => 'Smartphone GPS (' . ($drv['employeeCode'] ?? '-') . ')',
                    'ipAddress' => 'Mobile Telemetry',
                    'status' => 'ACTIVE',
                    'revokedReason' => null,
                    'lastActiveAt' => $drv['location']['receivedAt'] ?? ($drv['location']['recordedAt'] ?? now()->toIso8601String()),
                    'isCurrent' => false,
                ];
            }
        }

        return array_values($sessions);
    }
}
