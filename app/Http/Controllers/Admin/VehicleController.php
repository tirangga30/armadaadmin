<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Vehicle Fleet Management
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $drivers = $fleetRes['data']['drivers'] ?? [];

        $vehicles = session('armada_vehicles', [
            [
                'id' => 'vh-001',
                'plateNumber' => 'B 9281 SXZ',
                'vehicleType' => 'Blind Van',
                'capacityWeightKg' => 1000,
                'capacityVolumeM3' => 4.5,
                'status' => 'ACTIVE',
                'assignedDriver' => 'Driver Utama',
                'lastServiceDate' => '2026-08-15',
                'odometerKm' => 42100,
            ],
            [
                'id' => 'vh-002',
                'plateNumber' => 'B 1045 TYY',
                'vehicleType' => 'Box Truck CDE',
                'capacityWeightKg' => 2500,
                'capacityVolumeM3' => 9.2,
                'status' => 'ACTIVE',
                'assignedDriver' => 'Driver Smoke Test',
                'lastServiceDate' => '2026-08-20',
                'odometerKm' => 78400,
            ],
            [
                'id' => 'vh-003',
                'plateNumber' => 'B 3390 PKL',
                'vehicleType' => 'Pickup Bak',
                'capacityWeightKg' => 1200,
                'capacityVolumeM3' => 3.8,
                'status' => 'MAINTENANCE',
                'assignedDriver' => null,
                'lastServiceDate' => '2026-09-25',
                'odometerKm' => 95200,
            ],
            [
                'id' => 'vh-004',
                'plateNumber' => 'B 8812 WQQ',
                'vehicleType' => 'Wingbox CDD',
                'capacityWeightKg' => 5000,
                'capacityVolumeM3' => 18.0,
                'status' => 'AVAILABLE',
                'assignedDriver' => null,
                'lastServiceDate' => '2026-09-01',
                'odometerKm' => 54100,
            ],
        ]);

        $search = strtolower($request->query('search', ''));
        $statusFilter = strtoupper($request->query('status', 'ALL'));

        $filtered = array_filter($vehicles, function ($v) use ($search, $statusFilter) {
            $matchesSearch = empty($search) ||
                str_contains(strtolower($v['plateNumber']), $search) ||
                str_contains(strtolower($v['vehicleType']), $search);

            $matchesStatus = ($statusFilter === 'ALL') || ($v['status'] === $statusFilter);

            return $matchesSearch && $matchesStatus;
        });

        return view('admin.vehicles.index', [
            'vehicles' => array_values($filtered),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalCount' => count($vehicles),
            'drivers' => $drivers,
        ]);
    }

    /**
     * Store new vehicle in fleet
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'plateNumber' => 'required|string|max:20',
            'vehicleType' => 'required|string',
            'capacityWeightKg' => 'required|numeric|min:1',
            'capacityVolumeM3' => 'required|numeric|min:0.1',
            'status' => 'required|in:ACTIVE,AVAILABLE,MAINTENANCE,DECOMMISSIONED',
            'assignedDriver' => 'nullable|string',
        ]);

        $vehicles = session('armada_vehicles', []);
        $newVehicle = [
            'id' => 'vh-' . uniqid(),
            'plateNumber' => strtoupper($validated['plateNumber']),
            'vehicleType' => $validated['vehicleType'],
            'capacityWeightKg' => (float) $validated['capacityWeightKg'],
            'capacityVolumeM3' => (float) $validated['capacityVolumeM3'],
            'status' => $validated['status'],
            'assignedDriver' => $validated['assignedDriver'] ?? null,
            'lastServiceDate' => now()->format('Y-m-d'),
            'odometerKm' => 0,
        ];
        array_unshift($vehicles, $newVehicle);
        session(['armada_vehicles' => $vehicles]);

        return back()->with('success', "Kendaraan '{$validated['plateNumber']}' berhasil didaftarkan ke armada!");
    }
}
