<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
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
     * List all emergencies with filtering and enriched fleet/delivery details
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $res = $this->api->getEmergencies($token);
        $all = $this->api->extractList($res, 'emergencies');

        if (!($res['success'] ?? false)) {
            session()->now('error', 'Gagal memuat daftar insiden darurat: ' . ($res['error']['message'] ?? 'Backend tidak dapat dihubungi.'));
        }

        // Enrich emergencies with vehicle / active delivery info from fleet & deliveries
        $fleetDrivers = $this->api->extractList($this->api->getFleetLocations($token), 'drivers');
        $deliveries = $this->api->extractList($this->api->getDeliveries($token), 'deliveries');

        $driverMap = [];
        foreach ($this->api->collectDrivers($fleetDrivers, $deliveries) as $drv) {
            if (!empty($drv['driverId'])) {
                $driverMap[$drv['driverId']] = $drv;
            }
        }

        $deliveryMap = [];
        foreach ($deliveries as $del) {
            if (!empty($del['id'])) {
                $deliveryMap[$del['id']] = $del;
            }
        }

        foreach ($all as &$em) {
            $dId = $em['driverId'] ?? ($em['driver']['id'] ?? null);
            $delId = $em['deliveryId'] ?? ($driverMap[$dId]['currentDeliveryId'] ?? null);
            $em['fleetInfo'] = $dId ? ($driverMap[$dId] ?? null) : null;
            $em['relatedDelivery'] = $delId ? ($deliveryMap[$delId] ?? null) : null;
        }
        unset($em);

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
     * Resolve or Acknowledge Emergency Action
     */
    public function updateStatus(string $id, Request $request)
    {
        $token = session('armada_access_token');
        $validated = $request->validate([
            'status' => 'required|in:RESOLVED,ACKNOWLEDGED',
            'note' => 'nullable|string|max:500',
        ]);

        $note = $validated['note'] ?? 'Ditangani oleh Administrator via Portal Admin';
        $res = $this->api->updateEmergencyStatus($id, $validated['status'], $note, $token);

        $auditAction = $validated['status'] === 'RESOLVED' ? 'EMERGENCY_RESOLVED' : 'EMERGENCY_ACKNOWLEDGED';

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Error';
            AdminAuditService::record($auditAction, 'Emergency', $id, 'FAILED', "Gagal mengubah status darurat: {$errMsg}");
            return back()->with('error', 'Gagal memperbarui status darurat: ' . $errMsg);
        }

        AdminAuditService::record($auditAction, 'Emergency', $id, 'SUCCESS', "Insiden darurat diubah menjadi {$validated['status']}. Catatan: {$note}");

        return back()->with('success', "Insiden darurat berhasil diperbarui menjadi status {$validated['status']}.");
    }
}
