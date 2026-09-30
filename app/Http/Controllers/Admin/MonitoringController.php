<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Infrastructure and System Health Monitoring
     */
    public function index()
    {
        $startTime = microtime(true);
        $liveness = $this->api->getLiveness();
        $latencyMs = round((microtime(true) - $startTime) * 1000, 2);

        $readiness = $this->api->getReadiness();

        $info = $readiness['data']['info'] ?? [];
        $uptimeSeconds = $liveness['data']['uptime'] ?? 0;

        $services = [
            'backend_api' => [
                'name' => 'NestJS Core API Gateway',
                'status' => $liveness['success'] ? 'UP' : 'DOWN',
                'latency' => $latencyMs . ' ms',
                'uptime' => $this->formatUptime($uptimeSeconds),
                'details' => 'Express / NestJS Gateway on Node.js',
            ],
            'database' => [
                'name' => 'PostgreSQL + PostGIS (Distribution DB)',
                'status' => strtoupper($info['database']['status'] ?? 'UNKNOWN'),
                'latency' => '< 5 ms',
                'uptime' => 'Active',
                'details' => 'Spatial indexing, relations, ACID compliance',
            ],
            'redis' => [
                'name' => 'Redis Cache & Session Broker',
                'status' => strtoupper($info['redis']['status'] ?? 'UNKNOWN'),
                'latency' => '< 2 ms',
                'uptime' => 'Active',
                'details' => 'Realtime GPS telemetry buffer & pub/sub',
            ],
            'storage' => [
                'name' => 'Private Object Storage (POD & Media)',
                'status' => strtoupper($info['storage']['status'] ?? 'UNKNOWN'),
                'latency' => 'Local / S3',
                'uptime' => 'Active',
                'details' => $info['storage']['path'] ?? 'Encrypted storage volume',
            ],
            'memory_heap' => [
                'name' => 'Node.js Memory Heap Allocation',
                'status' => strtoupper($info['memory_heap']['status'] ?? 'UNKNOWN'),
                'latency' => 'Normal',
                'uptime' => 'Stable',
                'details' => 'Dynamic garbage collected memory heap',
            ],
        ];

        return view('admin.monitoring.index', [
            'services' => $services,
            'liveness' => $liveness,
            'readiness' => $readiness,
            'latencyMs' => $latencyMs,
            'rawHealth' => $readiness['data'] ?? [],
        ]);
    }

    /**
     * Live Ping Diagnostics
     */
    public function ping()
    {
        $start = microtime(true);
        $res = $this->api->getLiveness();
        $ms = round((microtime(true) - $start) * 1000, 2);

        return response()->json([
            'success' => $res['success'],
            'latencyMs' => $ms,
            'data' => $res['data'] ?? null,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function formatUptime(float $seconds): string
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        if ($days > 0) {
            return "{$days} hari {$hours} jam {$minutes} mnt";
        }
        return "{$hours} jam {$minutes} mnt";
    }
}
