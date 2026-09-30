<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = session('armada_access_token');
        $user = session('armada_user');

        if (!$token || !$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated session',
                ], 401);
            }

            return redirect()->route('admin.login')->with('error', 'Silakan login terlebih dahulu untuk mengakses portal Admin.');
        }

        $role = strtoupper($user['role'] ?? '');

        if (!in_array($role, ['ADMIN', 'SUPER_ADMIN'])) {
            session()->flush();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Admin privilege required.',
                ], 403);
            }

            return redirect()->route('admin.login')->with('error', 'Akses ditolak: Akun Anda tidak memiliki hak akses Administrator.');
        }

        return $next($request);
    }
}
