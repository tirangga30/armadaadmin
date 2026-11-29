<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Driver Roster & Status Management
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $deliveriesRes = $this->api->getDeliveries($token);

        $drivers = $this->api->collectDrivers(
            $this->api->extractList($fleetRes, 'drivers'),
            $this->api->extractList($deliveriesRes, 'deliveries')
        );

        $search = strtolower((string) $request->query('search', ''));
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));

        $filtered = array_filter($drivers, function ($d) use ($search, $statusFilter) {
            $name = strtolower((string) ($d['driverName'] ?? ''));
            $code = strtolower((string) ($d['employeeCode'] ?? ''));
            $plate = strtolower((string) ($d['plateNumber'] ?? ''));

            $matchesSearch = empty($search) ||
                str_contains($name, $search) ||
                str_contains($code, $search) ||
                str_contains($plate, $search);

            $matchesStatus = ($statusFilter === 'ALL') || (strtoupper((string) ($d['operationalStatus'] ?? '')) === $statusFilter);

            return $matchesSearch && $matchesStatus;
        });

        return view('admin.drivers.index', [
            'drivers' => array_values($filtered),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalDrivers' => count($drivers),
        ]);
    }

    /**
     * Driver Detail with Location History
     */
    public function show(string $id, Request $request)
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $deliveriesRes = $this->api->getDeliveries($token);

        $drivers = $this->api->collectDrivers(
            $this->api->extractList($fleetRes, 'drivers'),
            $this->api->extractList($deliveriesRes, 'deliveries')
        );

        $driver = null;
        foreach ($drivers as $d) {
            if (($d['driverId'] ?? '') === $id) {
                $driver = $d;
                break;
            }
        }

        $historyRes = $this->api->getDriverLocationHistory($id, ['limit' => 50], $token);
        $history = $this->api->extractList($historyRes, 'locations');

        return view('admin.drivers.show', [
            'driver' => $driver,
            'driverId' => $id,
            'history' => $history,
        ]);
    }
}
