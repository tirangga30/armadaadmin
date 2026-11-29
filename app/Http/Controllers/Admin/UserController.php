<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * User Management Listing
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
                'source' => 'Sesi Aktif',
            ];
        }

        // Collect real user references from backend deliveries
        $deliveriesRes = $this->api->getDeliveries($token);
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        foreach ($deliveries as $del) {
            $drv = $del['driver'] ?? null;
            if (is_array($drv) && !empty($drv['userId']) && !isset($users[$drv['userId']])) {
                $users[$drv['userId']] = [
                    'id' => $drv['userId'],
                    'username' => $drv['displayName'] ?? ($drv['employeeCode'] ?? 'Driver'),
                    'email' => $drv['employeeCode'] ?? '-',
                    'phone' => $drv['phone'] ?? '-',
                    'role' => 'DRIVER',
                    'status' => 'ACTIVE',
                    'createdAt' => $del['createdAt'] ?? null,
                    'source' => 'Backend Driver',
                ];
            }
        }

        // Include users registered via /auth/register during current admin session
        foreach (session('armada_registered_users', []) as $reg) {
            if (!empty($reg['id']) && !isset($users[$reg['id']])) {
                $users[$reg['id']] = $reg;
            }
        }

        $search = strtolower(trim((string) $request->query('search', '')));
        $roleFilter = strtoupper((string) $request->query('role', 'ALL'));
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));

        $filtered = array_filter($users, function ($u) use ($search, $roleFilter, $statusFilter) {
            $matchesSearch = empty($search)
                || str_contains(strtolower((string) ($u['username'] ?? '')), $search)
                || str_contains(strtolower((string) ($u['email'] ?? '')), $search)
                || str_contains(strtolower((string) ($u['phone'] ?? '')), $search);

            $matchesRole = ($roleFilter === 'ALL') || (($u['role'] ?? '') === $roleFilter);
            $matchesStatus = ($statusFilter === 'ALL') || (($u['status'] ?? '') === $statusFilter);

            return $matchesSearch && $matchesRole && $matchesStatus;
        });

        return view('admin.users.index', [
            'users' => array_values($filtered),
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'totalCount' => count($users),
        ]);
    }

    /**
     * Create / Register New User
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|min:3|max:50',
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:8',
            'role' => 'required|in:ADMIN,OWNER,DRIVER',
            'phone' => 'nullable|string',
            'fullName' => 'nullable|string',
        ]);

        $token = session('armada_access_token');
        $res = $this->api->registerUser($validated, $token);

        if (!($res['success'] ?? false)) {
            return back()->withInput()->with('error', 'Gagal mendaftarkan user: ' . ($res['error']['message'] ?? 'Unknown error'));
        }

        $createdUser = $res['data']['user'] ?? ($res['data'] ?? []);
        if (!empty($createdUser['id'])) {
            $registered = session('armada_registered_users', []);
            $registered[] = [
                'id' => $createdUser['id'],
                'username' => $createdUser['username'] ?? $validated['username'],
                'email' => $createdUser['email'] ?? $validated['email'],
                'phone' => $createdUser['phone'] ?? ($validated['phone'] ?? '-'),
                'role' => strtoupper($createdUser['role'] ?? $validated['role']),
                'status' => strtoupper($createdUser['status'] ?? 'ACTIVE'),
                'createdAt' => $createdUser['createdAt'] ?? now()->toIso8601String(),
                'source' => 'Registrasi Baru',
            ];
            session(['armada_registered_users' => $registered]);
        }

        return back()->with('success', "User '{$validated['username']}' ({$validated['role']}) berhasil didaftarkan.");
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
            return back()->with('error', 'Gagal mengubah role: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', "Role user berhasil diperbarui menjadi {$validated['roleCode']}.");
    }

    /**
     * Update User Status
     */
    public function updateStatus(string $id, Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:ACTIVE,PENDING_ACTIVATION,SUSPENDED,DISABLED',
        ]);

        $token = session('armada_access_token');
        $res = $this->api->updateUserStatus($id, $validated['status'], $token);

        if (!($res['success'] ?? false)) {
            return back()->with('error', 'Gagal mengubah status: ' . ($res['error']['message'] ?? 'Error'));
        }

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
            return back()->with('error', 'Gagal mereset password: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', 'Password user berhasil direset.');
    }
}
