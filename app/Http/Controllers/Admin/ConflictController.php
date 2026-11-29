<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class ConflictController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Show Offline / Sync Conflicts
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $res = $this->api->getConflicts($token);
        $conflicts = $this->api->extractList($res, 'conflicts');

        if (!($res['success'] ?? false)) {
            session()->now('error', 'Gagal memuat daftar konflik sinkronisasi: ' . ($res['error']['message'] ?? 'Backend tidak dapat dihubungi.'));
        }

        return view('admin.conflicts.index', [
            'conflicts' => $conflicts,
        ]);
    }

    /**
     * Resolve conflict
     */
    public function resolve(string $id, Request $request)
    {
        $token = session('armada_access_token');
        $validated = $request->validate([
            'resolutionStrategy' => 'required|in:SERVER_WINS,CLIENT_WINS,MANUAL_MERGE',
            'notes' => 'nullable|string',
        ]);

        $res = $this->api->resolveConflict($id, $validated, $token);

        if (!$res['success']) {
            return back()->with('error', 'Gagal menyelesaikan konflik: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', 'Konflik berhasil diselesaikan.');
    }
}
