<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Show Admin Login Page
     */
    public function showLogin()
    {
        // If already logged in with admin session, redirect to dashboard
        if (session('armada_access_token') && session('armada_user')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login', [
            'defaultUsername' => config('armada.test_admin.username', 'admin'),
            'defaultPassword' => config('armada.test_admin.password', 'AdminPass123!'),
        ]);
    }

    /**
     * Handle Login Submission
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $response = $this->api->login($validated['username'], $validated['password']);

        if (!$response['success']) {
            $errorMsg = $response['error']['message'] ?? 'Login gagal. Periksa username dan password.';
            AdminAuditService::record(
                'AUTH_LOGIN_FAILED',
                'UserSession',
                null,
                'FAILED',
                "Percobaan login gagal untuk username: {$validated['username']} ({$errorMsg})",
                ['id' => 'anonymous', 'username' => $validated['username'], 'role' => 'UNKNOWN'],
                $request->ip()
            );
            return back()->withInput($request->only('username'))->with('error', $errorMsg);
        }

        $data = $response['data'];
        $accessToken = $data['accessToken'] ?? null;
        $refreshToken = $data['refreshToken'] ?? null;
        $user = $data['user'] ?? null;

        if (!$accessToken || !$user) {
            return back()->withInput($request->only('username'))->with('error', 'Respon server tidak valid: Token atau user tidak ditemukan.');
        }

        // Verify role
        $role = strtoupper($user['role'] ?? '');
        if (!in_array($role, ['ADMIN', 'SUPER_ADMIN'])) {
            AdminAuditService::record(
                'AUTH_LOGIN_DENIED',
                'UserSession',
                $user['id'] ?? null,
                'FAILED',
                "Akses Admin Web ditolak untuk role {$role}.",
                $user,
                $request->ip()
            );
            return back()->withInput($request->only('username'))->with('error', "Akses Ditolak: Role akun Anda adalah [{$role}]. Hanya Administrator yang diizinkan mengakses Admin Web.");
        }

        // Fetch user profile / permissions via getMe
        $meRes = $this->api->getMe($accessToken);
        if (($meRes['status'] ?? 0) === 401) {
            $errMsg = $meRes['error']['message'] ?? 'Token akun sedang ditolak oleh backend.';
            return back()->withInput($request->only('username'))->with('error', 'Login ditolak backend: ' . $errMsg);
        }
        if ($meRes['success'] && !empty($meRes['data'])) {
            $user = array_merge($user, $meRes['data']);
        }

        // Store in secure session
        $expiresIn = (int) ($data['expiresIn'] ?? 900);
        session([
            'armada_access_token' => $accessToken,
            'armada_refresh_token' => $refreshToken,
            'armada_token_expires_at' => now()->addSeconds(max(60, $expiresIn - 30))->timestamp,
            'armada_session_expired' => false,
            'armada_user' => $user,
            'armada_logged_at' => now()->toIso8601String(),
        ]);

        $sessionId = $request->session()->getId();
        if ($sessionId && Schema::hasTable('admin_device_sessions')) {
            DB::table('admin_device_sessions')->updateOrInsert(
                ['id' => $sessionId],
                [
                    'user_id' => (string) ($user['id'] ?? 'admin'),
                    'username' => (string) ($user['username'] ?? 'admin'),
                    'role' => $role,
                    'platform' => 'Admin Web',
                    'device_label' => substr((string) ($request->userAgent() ?: 'Web Browser'), 0, 180),
                    'ip_address' => $request->ip(),
                    'status' => 'ACTIVE',
                    'revoked_by_user_id' => null,
                    'revoked_reason' => null,
                    'revoked_at' => null,
                    'last_active_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        AdminAuditService::record(
            'AUTH_LOGIN_SUCCESS',
            'UserSession',
            $sessionId ?: ($user['id'] ?? null),
            'SUCCESS',
            'Admin berhasil masuk ke portal web via JWT backend.',
            $user,
            $request->ip()
        );

        return redirect()->route('admin.dashboard')->with('success', "Selamat datang kembali, {$user['username']}! Anda berhasil masuk ke Armada Admin.");
    }

    /**
     * Handle Logout
     */
    public function logout(Request $request)
    {
        $token = session('armada_access_token');
        $user = session('armada_user', []);
        $sessionId = $request->session()->getId();

        if ($token) {
            try {
                $this->api->logout($token);
            } catch (\Exception $e) {
                Log::warning('Logout API call exception: ' . $e->getMessage());
            }
        }

        if ($sessionId && Schema::hasTable('admin_device_sessions')) {
            DB::table('admin_device_sessions')->where('id', $sessionId)->update([
                'status' => 'REVOKED',
                'revoked_reason' => 'Logout oleh pengguna',
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!empty($user)) {
            AdminAuditService::record(
                'AUTH_LOGOUT',
                'UserSession',
                $sessionId ?: ($user['id'] ?? null),
                'SUCCESS',
                'Admin keluar dari portal web.',
                $user,
                $request->ip()
            );
        }

        session()->forget([
            'armada_access_token',
            'armada_refresh_token',
            'armada_user',
            'armada_logged_at',
        ]);
        session()->regenerateToken();

        return redirect()->route('admin.login')->with('info', 'Anda telah keluar dari sesi Administrator.');
    }
}
