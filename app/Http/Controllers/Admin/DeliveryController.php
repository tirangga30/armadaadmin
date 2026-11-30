<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Delivery Orders Overview (Cross-Owner Oversight)
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');

        $deliveriesRes = $this->api->getDeliveries($token);
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        if (!($deliveriesRes['success'] ?? false)) {
            session()->now('error', 'Gagal memuat daftar pengiriman: ' . ($deliveriesRes['error']['message'] ?? 'Backend tidak dapat dihubungi.'));
        }

        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));
        $search = strtolower(trim((string) $request->query('search', '')));

        $filtered = array_filter($deliveries, function ($d) use ($statusFilter, $search) {
            $status = strtoupper((string) ($d['status'] ?? ''));
            $matchesStatus = ($statusFilter === 'ALL') || ($status === $statusFilter);

            if (empty($search)) {
                return $matchesStatus;
            }

            $code = strtolower((string) ($d['deliveryCode'] ?? ($d['orderNumber'] ?? '')));
            $driverName = strtolower((string) ($d['driver']['displayName'] ?? ''));
            $plate = strtolower((string) ($d['vehicle']['plateNumber'] ?? ''));
            $ownerId = strtolower((string) ($d['createdBy'] ?? ''));
            $stopsText = strtolower(implode(' ', array_map(
                fn($s) => ($s['destinationName'] ?? '') . ' ' . ($s['address'] ?? ''),
                is_array($d['stops'] ?? null) ? $d['stops'] : []
            )));

            $matchesSearch = str_contains($code, $search)
                || str_contains($driverName, $search)
                || str_contains($plate, $search)
                || str_contains($ownerId, $search)
                || str_contains($stopsText, $search);

            return $matchesStatus && $matchesSearch;
        });

        return view('admin.deliveries.index', [
            'deliveries' => array_values($filtered),
            'statusFilter' => $statusFilter,
            'search' => $search,
            'totalCount' => count($deliveries),
        ]);
    }

    /**
     * Show Delivery Detail & POD Review
     */
    public function show(string $id)
    {
        $token = session('armada_access_token');
        $apiRes = $this->api->getDelivery($id, $token);

        if (!($apiRes['success'] ?? false) || empty($apiRes['data'])) {
            return redirect()->route('admin.deliveries.index')->with('error', 'Detail pengiriman tidak ditemukan di backend.');
        }

        $podRes = $this->api->getDeliveryPod($id, $token);
        $routeRes = $this->api->getDeliveryRoute($id, $token);

        return view('admin.deliveries.show', [
            'delivery' => $apiRes['data'],
            'pod' => ($podRes['success'] ?? false) ? ($podRes['data'] ?? null) : null,
            'route' => ($routeRes['success'] ?? false) ? ($routeRes['data'] ?? null) : null,
        ]);
    }

    /**
     * Complete Delivery
     */
    public function complete(string $id)
    {
        $token = session('armada_access_token');
        $res = $this->api->completeDelivery($id, $token);

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Operasi ditolak backend.';
            AdminAuditService::record('DELIVERY_UPDATED', 'DeliveryOrder', $id, 'FAILED', "Gagal complete delivery: {$errMsg}");
            return back()->with('error', 'Gagal menyelesaikan pengiriman: ' . $errMsg);
        }

        AdminAuditService::record('DELIVERY_UPDATED', 'DeliveryOrder', $id, 'SUCCESS', 'Pengiriman ditandai COMPLETED oleh Admin.');

        return back()->with('success', 'Pengiriman berhasil diselesaikan (COMPLETED).');
    }

    /**
     * Cancel Delivery
     */
    public function cancel(string $id, Request $request)
    {
        $token = session('armada_access_token');
        $reason = (string) $request->input('reason', 'Dibatalkan oleh Administrator');
        $res = $this->api->cancelDelivery($id, $reason, $token);

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Operasi ditolak backend.';
            AdminAuditService::record('ADMIN_OVERRIDE', 'DeliveryOrder', $id, 'FAILED', "Gagal pembatalan: {$errMsg}");
            return back()->with('error', 'Gagal membatalkan pengiriman: ' . $errMsg);
        }

        AdminAuditService::record('ADMIN_OVERRIDE', 'DeliveryOrder', $id, 'SUCCESS', "Pengiriman dibatalkan. Alasan: {$reason}");

        return back()->with('success', 'Pengiriman berhasil dibatalkan.');
    }

    /**
     * Controlled Emergency Override for stuck/problematic deliveries
     */
    public function override(string $id, Request $request)
    {
        $validated = $request->validate([
            'overrideAction' => 'required|in:FORCE_COMPLETE,EMERGENCY_FAIL,EMERGENCY_CANCEL',
            'reason' => 'required|string|min:5|max:500',
        ]);

        $token = session('armada_access_token');
        $reason = trim($validated['reason']);

        $res = match ($validated['overrideAction']) {
            'FORCE_COMPLETE' => $this->api->completeDelivery($id, $token),
            'EMERGENCY_FAIL' => $this->api->failDelivery($id, $reason, $token),
            'EMERGENCY_CANCEL' => $this->api->cancelDelivery($id, $reason, $token),
        };

        if (!($res['success'] ?? false)) {
            $errMsg = $res['error']['message'] ?? 'Operasi ditolak backend.';
            AdminAuditService::record(
                'ADMIN_OVERRIDE',
                'DeliveryOrder',
                $id,
                'FAILED',
                "Override [{$validated['overrideAction']}] ditolak backend: {$errMsg}. Alasan: {$reason}"
            );
            return back()->with('error', 'Override gagal: ' . $errMsg);
        }

        AdminAuditService::record(
            'ADMIN_OVERRIDE',
            'DeliveryOrder',
            $id,
            'SUCCESS',
            "Controlled Emergency Override [{$validated['overrideAction']}] berhasil. Alasan: {$reason}"
        );

        return back()->with('success', "Controlled Emergency Override ({$validated['overrideAction']}) berhasil diterapkan dan dicatat di Audit Log.");
    }
}
