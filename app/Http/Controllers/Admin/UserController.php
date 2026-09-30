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
        $currentUser = session('armada_user');

        // Fetch Fleet Drivers as user references
        $fleetRes = $this->api->getFleetLocations($token);
        $fleetDrivers = $fleetRes['data']['drivers'] ?? [];

        // Build known users list from active session, fleet drivers, and test accounts
        $users = [];

        // Add currently logged in admin
        $users[$currentUser['id'] ?? 'admin'] = [
            'id' => $currentUser['id'] ?? 'admin-id',
            'username' => $currentUser['username'] ?? 'admin',
            'email' => $currentUser['email'] ?? 'admin@armada.local',
            'phone' => $currentUser['phone'] ?? '+628111111111',
            'role' => $currentUser['role'] ?? 'ADMIN',
            'status' => $currentUser['status'] ?? 'ACTIVE',
            'createdAt' => $currentUser['createdAt'] ?? now()->toIso8601String(),
        ];

        // Add standard registered roles if present
        $standardUsers = [
            [
                'id' => 'owner-id-1',
                'username' => 'owner',
                'email' => 'owner@armada.local',
                'phone' => '+628122222222',
                'role' => 'OWNER',
                'status' => 'ACTIVE',
                'createdAt' => '2026-09-01T00:00:00.000Z',
            ],
            [
                'id' => 'driver-id-1',
                'username' => 'driver',
                'email' => 'driver@armada.local',
                'phone' => '+628133333333',
                'role' => 'DRIVER',
                'status' => 'ACTIVE',
                'createdAt' => '2026-09-02T00:00:00.000Z',
            ],
        ];

        foreach ($standardUsers as $su) {
            $users[$su['id']] = $su;
        }

        // Add drivers from fleet
        foreach ($fleetDrivers as $drv) {
            $dId = $drv['driverId'] ?? null;
            if ($dId && !isset($users[$dId])) {
                $users[$dId] = [
                    'id' => $dId,
                    'username' => strtolower(str_replace(' ', '.', $drv['driverName'] ?? 'driver')),
                    'email' => strtolower(str_replace(' ', '', $drv['driverName'] ?? 'driver')) . '@armada.local',
                    'phone' => '+628' . substr(crc32($dId), 0, 9),
                    'role' => 'DRIVER',
                    'status' => 'ACTIVE',
                    'employeeCode' => $drv['employeeCode'] ?? null,
                    'displayName' => $drv['driverName'] ?? 'Driver',
                    'createdAt' => now()->subDays(5)->toIso8601String(),
                ];
            }
        }

        // Apply filters
        $search = strtolower($request->query('search', ''));
        $roleFilter = strtoupper($request->query('role', 'ALL'));
        $statusFilter = strtoupper($request->query('status', 'ALL'));

        $filtered = array_filter($users, function ($u) use ($search, $roleFilter, $statusFilter) {
            $matchesSearch = empty($search) ||
                str_contains(strtolower($u['username']), $search) ||
                str_contains(strtolower($u['email']), $search) ||
                str_contains(strtolower($u['phone'] ?? ''), $search);

            $matchesRole = ($roleFilter === 'ALL') || ($u['role'] === $roleFilter);
            $matchesStatus = ($statusFilter === 'ALL') || ($u['status'] === $statusFilter);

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

        if (!$res['success']) {
            return back()->withInput()->with('error', 'Gagal mendaftarkan user: ' . ($res['error']['message'] ?? 'Unknown error'));
        }

        return back()->with('success', "User '{$validated['username']}' dengan role [{$validated['role']}] berhasil didaftarkan ke sistem backend.");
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

        if (!$res['success']) {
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

        if (!$res['success']) {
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

        if (!$res['success']) {
            return back()->with('error', 'Gagal mereset password: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', "Password user berhasil direset.");
    }
}
