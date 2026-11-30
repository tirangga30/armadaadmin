<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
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
     * Show Offline / Sync Conflicts & Delivery Exception / POD Review Queue
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $res = $this->api->getConflicts($token);
        $conflicts = $this->api->extractList($res, 'conflicts');

        if (!($res['success'] ?? false)) {
            session()->now('error', 'Gagal memuat daftar konflik sinkronisasi: ' . ($res['error']['message'] ?? 'Backend tidak dapat dihubungi.'));
        }

        // Also fetch deliveries that need POD / exception review (FAILED, CANCELLED, DELIVERED)
        $deliveriesRes = $this->api->getDeliveries($token);
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');
        $reviewDeliveries = array_values(array_filter($deliveries, function ($del) {
            return in_array(strtoupper((string) ($del['status'] ?? '')), ['FAILED', 'DELIVERED', 'CANCELLED'], true);
        }));

        return view('admin.conflicts.index', [
            'conflicts' => $conflicts,
            'reviewDeliveries' => array_slice($reviewDeliveries, 0, 15),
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

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Error';
            AdminAuditService::record('CONFLICT_RESOLVED', 'SyncConflict', $id, 'FAILED', "Gagal resolusi konflik ({$validated['resolutionStrategy']}): {$errMsg}");
            return back()->with('error', 'Gagal menyelesaikan konflik: ' . $errMsg);
        }

        AdminAuditService::record(
            'CONFLICT_RESOLVED',
            'SyncConflict',
            $id,
            'SUCCESS',
            "Konflik diselesaikan dengan strategi {$validated['resolutionStrategy']}. Catatan: " . ($validated['notes'] ?? '-')
        );

        return back()->with('success', 'Konflik berhasil diselesaikan.');
    }
}
