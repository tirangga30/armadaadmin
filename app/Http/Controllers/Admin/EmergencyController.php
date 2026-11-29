<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class EmergencyController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * List all emergencies with filtering
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $res = $this->api->getEmergencies($token);
        $all = $this->api->extractList($res, 'emergencies');

        if (!($res['success'] ?? false)) {
            session()->now('error', 'Gagal memuat daftar insiden darurat: ' . ($res['error']['message'] ?? 'Backend tidak dapat dihubungi.'));
        }

        $filter = (string) $request->query('status', 'all');

        if ($filter === 'active') {
            $emergencies = array_filter($all, fn($e) => strtoupper($e['status'] ?? '') === 'TRIGGERED');
        } elseif ($filter === 'resolved') {
            $emergencies = array_filter($all, fn($e) => strtoupper($e['status'] ?? '') === 'RESOLVED');
        } else {
            $emergencies = $all;
        }

        $activeCount = count(array_filter($all, fn($e) => strtoupper($e['status'] ?? '') === 'TRIGGERED'));
        $resolvedCount = count(array_filter($all, fn($e) => strtoupper($e['status'] ?? '') === 'RESOLVED'));

        return view('admin.emergencies.index', [
            'emergencies' => array_values($emergencies),
            'filter' => $filter,
            'totalCount' => count($all),
            'activeCount' => $activeCount,
            'resolvedCount' => $resolvedCount,
        ]);
    }

    /**
     * Resolve Emergency Action
     */
    public function updateStatus(string $id, Request $request)
    {
        $token = session('armada_access_token');
        $validated = $request->validate([
            'status' => 'required|in:RESOLVED,ACKNOWLEDGED',
            'note' => 'nullable|string|max:500',
        ]);

        $res = $this->api->updateEmergencyStatus(
            $id,
            $validated['status'],
            $validated['note'] ?? 'Diselesaikan oleh Administrator via Portal Admin',
            $token
        );

        if (!$res['success']) {
            return back()->with('error', 'Gagal memperbarui status darurat: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', "Insiden darurat berhasil diperbarui menjadi status {$validated['status']}.");
    }
}
