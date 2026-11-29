<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
     * Delivery Orders Overview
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
            $stopsText = strtolower(implode(' ', array_map(
                fn($s) => ($s['destinationName'] ?? '') . ' ' . ($s['address'] ?? ''),
                is_array($d['stops'] ?? null) ? $d['stops'] : []
            )));

            $matchesSearch = str_contains($code, $search)
                || str_contains($driverName, $search)
                || str_contains($plate, $search)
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
     * Show Delivery Creation Form
     */
    public function create()
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $deliveriesRes = $this->api->getDeliveries($token);

        $fleetDrivers = $this->api->extractList($fleetRes, 'drivers');
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        return view('admin.deliveries.create', [
            'drivers' => $this->api->collectDrivers($fleetDrivers, $deliveries),
            'vehicles' => $this->api->collectVehicles($fleetDrivers, $deliveries),
        ]);
    }

    /**
     * Store Delivery Order via Backend
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'deliveryCode' => 'required|string|max:60',
            'driverId' => 'nullable|string',
            'vehicleId' => 'nullable|string',
            'routeMode' => 'required|in:MANUAL,RECOMMENDED_2OPT,AUTOMATIC',
            'itemCode' => 'required|string|max:40',
            'itemName' => 'required|string|max:120',
            'quantity' => 'required|integer|min:1',
            'unit' => 'required|string|max:20',
            'weightKg' => 'nullable|numeric|min:0',
            'destinationName' => 'required|string|max:150',
            'address' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $token = session('armada_access_token');

        $payload = [
            'deliveryCode' => $validated['deliveryCode'],
            'routeMode' => $validated['routeMode'],
            'items' => [
                [
                    'itemCode' => $validated['itemCode'],
                    'itemName' => $validated['itemName'],
                    'quantity' => (int) $validated['quantity'],
                    'unit' => strtoupper($validated['unit']),
                    'weightKg' => isset($validated['weightKg']) ? (float) $validated['weightKg'] : null,
                ],
            ],
            'stops' => [
                [
                    'sequence' => 1,
                    'destinationName' => $validated['destinationName'],
                    'address' => $validated['address'],
                    'latitude' => (float) $validated['latitude'],
                    'longitude' => (float) $validated['longitude'],
                    'geofenceRadiusM' => 100,
                ],
            ],
        ];

        if (!empty($validated['driverId'])) {
            $payload['driverId'] = $validated['driverId'];
        }
        if (!empty($validated['vehicleId'])) {
            $payload['vehicleId'] = $validated['vehicleId'];
        }

        $res = $this->api->createDelivery($payload, $token);

        if (!($res['success'] ?? false)) {
            return back()->withInput()->with('error', 'Gagal membuat pengiriman: ' . ($res['error']['message'] ?? 'Ditolak backend.'));
        }

        return redirect()->route('admin.deliveries.index')->with('success', "Order pengiriman {$validated['deliveryCode']} berhasil dibuat.");
    }

    /**
     * Show Delivery Detail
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
            return back()->with('error', 'Gagal menyelesaikan pengiriman: ' . ($res['error']['message'] ?? 'Operasi ditolak backend.'));
        }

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
            return back()->with('error', 'Gagal membatalkan pengiriman: ' . ($res['error']['message'] ?? 'Operasi ditolak backend.'));
        }

        return back()->with('success', 'Pengiriman berhasil dibatalkan.');
    }
}
