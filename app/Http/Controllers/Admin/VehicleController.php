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
        $deliveriesRes = $this->api->getDeliveries($token);

        $fleetDrivers = $this->api->extractList($fleetRes, 'drivers');
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        $vehicles = $this->api->collectVehicles($fleetDrivers, $deliveries);

        $search = strtolower(trim((string) $request->query('search', '')));
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));

        $filtered = array_filter($vehicles, function ($v) use ($search, $statusFilter) {
            $plate = strtolower((string) ($v['plateNumber'] ?? ''));
            $type = strtolower((string) ($v['vehicleType'] ?? ''));
            $driver = strtolower((string) ($v['assignedDriver'] ?? ''));

            $matchesSearch = empty($search)
                || str_contains($plate, $search)
                || str_contains($type, $search)
                || str_contains($driver, $search);

            $matchesStatus = ($statusFilter === 'ALL') || (strtoupper((string) ($v['status'] ?? '')) === $statusFilter);

            return $matchesSearch && $matchesStatus;
        });

        return view('admin.vehicles.index', [
            'vehicles' => array_values($filtered),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalCount' => count($vehicles),
            'drivers' => $this->api->collectDrivers($fleetDrivers, $deliveries),
        ]);
    }

    /**
     * Store new vehicle in fleet (forwards to backend API when supported)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'plateNumber' => 'required|string|max:20',
            'vehicleType' => 'required|string|max:50',
            'capacityWeightKg' => 'required|numeric|min:1',
            'capacityVolumeM3' => 'nullable|numeric|min:0.1',
            'status' => 'required|in:ACTIVE,AVAILABLE,MAINTENANCE,DECOMMISSIONED',
        ]);

        return back()->with('error', 'Endpoint registrasi kendaraan (POST /v1/vehicles) belum tersedia pada backend API saat ini.');
    }
}
