<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
            return back()->withInput($request->only('username'))->with('error', "Akses Ditolak: Role akun Anda adalah [{$role}]. Hanya Administrator yang diizinkan mengakses Admin Web.");
        }

        // Fetch user profile / permissions via getMe
        $meRes = $this->api->getMe($accessToken);
        if ($meRes['success'] && !empty($meRes['data'])) {
            $user = array_merge($user, $meRes['data']);
        }

        // Store in secure session
        session([
            'armada_access_token' => $accessToken,
            'armada_refresh_token' => $refreshToken,
            'armada_user' => $user,
            'armada_logged_at' => now()->toIso8601String(),
        ]);

        return redirect()->route('admin.dashboard')->with('success', "Selamat datang kembali, {$user['username']}! Anda berhasil masuk ke Armada Admin.");
    }

    /**
     * Handle Logout
     */
    public function logout(Request $request)
    {
        $token = session('armada_access_token');
        if ($token) {
            try {
                $this->api->logout($token);
            } catch (\Exception $e) {
                Log::warning('Logout API call exception: ' . $e->getMessage());
            }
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
