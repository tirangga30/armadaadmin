<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class FleetTrackingController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Live Fleet Tracking Command Center
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $deliveriesRes = $this->api->getDeliveries($token);

        $fleetDrivers = $this->api->extractList($fleetRes, 'drivers');
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');
        $drivers = $this->api->collectDrivers($fleetDrivers, $deliveries);

        return view('admin.fleet.index', [
            'drivers' => $drivers,
            'count' => count($drivers),
        ]);
    }

    /**
     * Realtime JSON API for Leaflet Map Poller
     */
    public function locationsApi()
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $deliveriesRes = $this->api->getDeliveries($token);

        $fleetDrivers = $this->api->extractList($fleetRes, 'drivers');
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');
        $drivers = $this->api->collectDrivers($fleetDrivers, $deliveries);

        return response()->json([
            'success' => $fleetRes['success'] ?? false,
            'drivers' => $drivers,
            'count' => count($drivers),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Driver Location Breadcrumbs History
     */
    public function driverHistory(string $driverId, Request $request)
    {
        $token = session('armada_access_token');
        $limit = $request->query('limit', 50);
        $res = $this->api->getDriverLocationHistory($driverId, ['limit' => $limit], $token);

        return response()->json($res);
    }
}
