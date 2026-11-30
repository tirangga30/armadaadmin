<?php

namespace App\Http\Middleware;

use App\Services\ArmadaApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function __construct(protected ArmadaApiClient $api)
    {
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = session('armada_access_token');
        $user = session('armada_user');

        if (!$token || !$user) {
            return $this->unauthorizedResponse($request, 'Silakan login terlebih dahulu untuk mengakses portal Admin.');
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        if ($sessionId && Schema::hasTable('admin_device_sessions')) {
            $sessionRow = DB::table('admin_device_sessions')->where('id', $sessionId)->first();
            if ($sessionRow && strtoupper($sessionRow->status) === 'REVOKED') {
                session()->flush();
                return $this->unauthorizedResponse($request, 'Sesi Anda telah dicabut oleh Administrator (Force Logout).');
            }
        }

        $role = strtoupper($user['role'] ?? '');
        if (!in_array($role, ['ADMIN', 'SUPER_ADMIN'])) {
            session()->flush();
            return $this->forbiddenResponse($request);
        }

        // Proactively refresh expired access token before controllers run
        $expiresAt = session('armada_token_expires_at');
        if ($expiresAt && time() >= (int) $expiresAt && session('armada_refresh_token')) {
            $refreshed = $this->api->attemptSessionTokenRefresh($token);
            if (!$refreshed) {
                session()->flush();
                return $this->unauthorizedResponse($request, 'Sesi login Anda telah berakhir. Silakan login kembali.');
            }
        }

        $response = $next($request);

        // If a downstream backend API call returned 401 and refresh failed, terminate stale session cleanly
        if (session()->pull('armada_session_expired')) {
            $reason = session()->pull('armada_session_expired_reason');
            session()->flush();
            $msg = $reason
                ? "Sesi backend berakhir ({$reason}). Silakan login kembali."
                : 'Token sesi backend telah kedaluwarsa. Silakan login kembali.';
            return $this->unauthorizedResponse($request, $msg);
        }

        return $response;
    }

    private function unauthorizedResponse(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('admin/dashboard/telemetry')) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 401);
        }

        return redirect()->route('admin.login')->with('error', $message);
    }

    private function forbiddenResponse(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Admin privilege required.',
            ], 403);
        }

        return redirect()->route('admin.login')->with('error', 'Akses ditolak: Akun Anda tidak memiliki hak akses Administrator.');
    }
}
