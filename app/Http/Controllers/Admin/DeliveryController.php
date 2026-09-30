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

        // Fetch drivers to know who is assigned
        $fleetRes = $this->api->getFleetLocations($token);
        $drivers = $fleetRes['data']['drivers'] ?? [];

        // Deliveries state machine: ASSIGNED, ACCEPTED, EN_ROUTE, ARRIVED, DELIVERED, COMPLETED, CANCELLED
        $deliveries = session('armada_local_deliveries', [
            [
                'id' => 'del-001',
                'orderNumber' => 'DO-2026-0901',
                'clientName' => 'PT Mitra Sejahtera Logistik',
                'origin' => 'Warehouse Cakung, Jakarta Timur',
                'destination' => 'Retail Hub Sudirman, Jakarta Selatan',
                'status' => 'DELIVERED',
                'assignedDriver' => 'Driver Utama',
                'driverId' => '5a3d5134-04dd-4551-a4c7-0907e36e4084',
                'plateNumber' => 'B 9281 SXZ',
                'totalItems' => 12,
                'totalWeightKg' => 450,
                'createdAt' => '2026-09-30 08:30:00',
            ],
            [
                'id' => 'del-002',
                'orderNumber' => 'DO-2026-0902',
                'clientName' => 'Indo Perkasa Retail',
                'origin' => 'DC Marunda, Jakarta Utara',
                'destination' => 'Supermarket Puri, Jakarta Barat',
                'status' => 'EN_ROUTE',
                'assignedDriver' => 'Driver Smoke Test',
                'driverId' => '74cd640e-536f-4ad5-9595-4eb9335ca31d',
                'plateNumber' => 'B 1045 TYY',
                'totalItems' => 8,
                'totalWeightKg' => 280,
                'createdAt' => '2026-09-30 11:15:00',
            ],
        ]);

        $statusFilter = strtoupper($request->query('status', 'ALL'));
        $search = strtolower($request->query('search', ''));

        $filtered = array_filter($deliveries, function ($d) use ($statusFilter, $search) {
            $matchesStatus = ($statusFilter === 'ALL') || ($d['status'] === $statusFilter);
            $matchesSearch = empty($search) ||
                str_contains(strtolower($d['orderNumber']), $search) ||
                str_contains(strtolower($d['clientName']), $search) ||
                str_contains(strtolower($d['assignedDriver'] ?? ''), $search);

            return $matchesStatus && $matchesSearch;
        });

        return view('admin.deliveries.index', [
            'deliveries' => array_values($filtered),
            'statusFilter' => $statusFilter,
            'search' => $search,
            'totalCount' => count($deliveries),
            'drivers' => $drivers,
        ]);
    }

    /**
     * Show Delivery Creation Form
     */
    public function create()
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $drivers = $fleetRes['data']['drivers'] ?? [];

        return view('admin.deliveries.create', [
            'drivers' => $drivers,
        ]);
    }

    /**
     * Store Delivery Order via Backend
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'orderNumber' => 'required|string',
            'clientName' => 'required|string',
            'origin' => 'required|string',
            'destination' => 'required|string',
            'driverId' => 'nullable|string',
            'totalItems' => 'required|integer|min:1',
            'totalWeightKg' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        $token = session('armada_access_token');

        // Call backend create delivery API
        $payload = [
            'code' => $validated['orderNumber'],
            'recipientName' => $validated['clientName'],
            'pickupAddress' => $validated['origin'],
            'deliveryAddress' => $validated['destination'],
            'weight' => (float) $validated['totalWeightKg'],
            'itemsCount' => (int) $validated['totalItems'],
            'notes' => $validated['notes'] ?? '',
        ];

        $res = $this->api->createDelivery($payload, $token);

        // Store also in session store for instant admin portal browsing
        $current = session('armada_local_deliveries', []);
        $newDel = [
            'id' => $res['data']['id'] ?? ('del-' . uniqid()),
            'orderNumber' => $validated['orderNumber'],
            'clientName' => $validated['clientName'],
            'origin' => $validated['origin'],
            'destination' => $validated['destination'],
            'status' => !empty($validated['driverId']) ? 'ASSIGNED' : 'PENDING',
            'assignedDriver' => 'Assigned',
            'driverId' => $validated['driverId'] ?? null,
            'plateNumber' => 'B ' . rand(1000, 9999) . ' XYZ',
            'totalItems' => $validated['totalItems'],
            'totalWeightKg' => $validated['totalWeightKg'],
            'createdAt' => now()->format('Y-m-d H:i:s'),
        ];
        array_unshift($current, $newDel);
        session(['armada_local_deliveries' => $current]);

        return redirect()->route('admin.deliveries.index')->with('success', "Order Pengiriman {$validated['orderNumber']} berhasil dibuat!");
    }

    /**
     * Show Delivery Detail
     */
    public function show(string $id)
    {
        $token = session('armada_access_token');
        $deliveries = session('armada_local_deliveries', []);

        $delivery = null;
        foreach ($deliveries as $d) {
            if ($d['id'] === $id) {
                $delivery = $d;
                break;
            }
        }

        if (!$delivery) {
            $apiRes = $this->api->getDelivery($id, $token);
            if ($apiRes['success']) {
                $delivery = $apiRes['data'];
            }
        }

        if (!$delivery) {
            return redirect()->route('admin.deliveries.index')->with('error', 'Delivery tidak ditemukan.');
        }

        // Fetch POD & Route if available
        $podRes = $this->api->getDeliveryPod($id, $token);
        $routeRes = $this->api->getDeliveryRoute($id, $token);

        return view('admin.deliveries.show', [
            'delivery' => $delivery,
            'pod' => $podRes['data'] ?? null,
            'route' => $routeRes['data'] ?? null,
        ]);
    }

    /**
     * Complete Delivery
     */
    public function complete(string $id)
    {
        $token = session('armada_access_token');
        $this->api->completeDelivery($id, $token);

        // Update local session
        $deliveries = session('armada_local_deliveries', []);
        foreach ($deliveries as &$d) {
            if ($d['id'] === $id) {
                $d['status'] = 'COMPLETED';
            }
        }
        session(['armada_local_deliveries' => $deliveries]);

        return back()->with('success', 'Status pengiriman berhasil diselesaikan (COMPLETED).');
    }

    /**
     * Cancel Delivery
     */
    public function cancel(string $id, Request $request)
    {
        $token = session('armada_access_token');
        $reason = $request->input('reason', 'Dibatalkan oleh Administrator');
        $this->api->cancelDelivery($id, $reason, $token);

        $deliveries = session('armada_local_deliveries', []);
        foreach ($deliveries as &$d) {
            if ($d['id'] === $id) {
                $d['status'] = 'CANCELLED';
            }
        }
        session(['armada_local_deliveries' => $deliveries]);

        return back()->with('success', 'Pengiriman telah dibatalkan.');
    }
}
