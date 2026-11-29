<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Display the Admin Command Center Dashboard
     */
    public function index()
    {
        $token = session('armada_access_token');
        $user = session('armada_user');

        $fleetRes = $this->api->getFleetLocations($token);
        $fleetDrivers = $this->api->extractList($fleetRes, 'drivers');

        $deliveriesRes = $this->api->getDeliveries($token);
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        $drivers = $this->api->collectDrivers($fleetDrivers, $deliveries);
        $totalDrivers = count($drivers);

        $availableDrivers = 0;
        $activeDeliveryDrivers = 0;
        $offlineDrivers = 0;

        foreach ($drivers as $d) {
            $status = strtoupper($d['operationalStatus'] ?? '');
            if (in_array($status, ['AVAILABLE', 'ONLINE'], true)) {
                $availableDrivers++;
            } elseif (in_array($status, ['ON_DELIVERY', 'ASSIGNED', 'DRIVING', 'ARRIVED', 'DELIVERING', 'UNLOADING'], true)) {
                $activeDeliveryDrivers++;
            } else {
                $offlineDrivers++;
            }
        }

        $activeDeliveriesCount = count(array_filter($deliveries, function ($del) {
            return in_array(strtoupper($del['status'] ?? ''), ['ASSIGNED', 'ACCEPTED', 'EN_ROUTE', 'ARRIVED', 'UNLOADING'], true);
        }));

        $emergenciesRes = $this->api->getEmergencies($token);
        $emergenciesList = $this->api->extractList($emergenciesRes, 'emergencies');
        $activeEmergencies = array_filter($emergenciesList, function ($e) {
            return strtoupper($e['status'] ?? '') === 'TRIGGERED';
        });

        $conflictsRes = $this->api->getConflicts($token);
        $conflictsList = $this->api->extractList($conflictsRes, 'conflicts');
        $unresolvedConflicts = count($conflictsList);

        $healthRes = $this->api->getReadiness();
        $healthInfo = $healthRes['data']['info'] ?? [];
        $livenessRes = $this->api->getLiveness();
        $uptimeSeconds = (float) ($livenessRes['data']['uptime'] ?? 0);

        $metrics = [
            'totalDrivers' => $totalDrivers,
            'availableDrivers' => $availableDrivers,
            'activeDeliveryDrivers' => $activeDeliveryDrivers,
            'offlineDrivers' => $offlineDrivers,
            'totalDeliveriesCount' => count($deliveries),
            'activeDeliveriesCount' => $activeDeliveriesCount,
            'activeEmergenciesCount' => count($activeEmergencies),
            'totalEmergenciesCount' => count($emergenciesList),
            'unresolvedConflicts' => $unresolvedConflicts,
            'systemHealth' => [
                'status' => $healthRes['success'] ? 'OPTIMAL' : 'DEGRADED',
                'database' => $healthInfo['database']['status'] ?? 'unknown',
                'redis' => $healthInfo['redis']['status'] ?? 'unknown',
                'storage' => $healthInfo['storage']['status'] ?? 'unknown',
                'memory' => $healthInfo['memory_heap']['status'] ?? 'unknown',
                'uptimeFormatted' => $this->formatUptime($uptimeSeconds),
            ],
        ];

        return view('admin.dashboard.index', [
            'user' => $user,
            'metrics' => $metrics,
            'drivers' => $drivers,
            'recentDeliveries' => array_slice($deliveries, 0, 5),
            'recentEmergencies' => array_slice($emergenciesList, 0, 5),
            'activeEmergencies' => array_values($activeEmergencies),
        ]);
    }

    /**
     * JSON Endpoint for Live Dashboard Ticker / Telemetry Polling
     */
    public function telemetry(Request $request)
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $emergenciesRes = $this->api->getEmergencies($token);
        $healthRes = $this->api->getReadiness();

        $drivers = $this->api->extractList($fleetRes, 'drivers');
        $emergencies = $this->api->extractList($emergenciesRes, 'emergencies');
        $activeEmergencies = array_values(array_filter($emergencies, fn($e) => strtoupper($e['status'] ?? '') === 'TRIGGERED'));

        return response()->json([
            'success' => true,
            'timestamp' => now()->toIso8601String(),
            'totalDrivers' => count($drivers),
            'activeEmergencies' => count($activeEmergencies),
            'health' => $healthRes['success'] ? 'UP' : 'ISSUES',
            'drivers' => $drivers,
            'emergencies' => $activeEmergencies,
        ]);
    }

    private function formatUptime(float $seconds): string
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        return "{$hours}j {$minutes}m";
    }
}
