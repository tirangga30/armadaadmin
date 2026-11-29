<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Read-Only System Activity & Audit Feed aggregated from backend events
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $user = session('armada_user', []);

        $logs = [];

        // Current admin session event
        $logs[] = [
            'actor' => ($user['username'] ?? 'admin') . ' (' . strtoupper($user['role'] ?? 'ADMIN') . ')',
            'action' => 'ADMIN_SESSION_ACTIVE',
            'entity' => 'UserSession',
            'entityId' => $user['id'] ?? '-',
            'timestamp' => session('armada_logged_at', now()->toIso8601String()),
            'result' => 'SUCCESS',
            'details' => 'Sesi login Admin Web terverifikasi via JWT backend.',
        ];

        // Emergency events from backend
        $emergenciesRes = $this->api->getEmergencies($token);
        foreach ($this->api->extractList($emergenciesRes, 'emergencies') as $em) {
            $driverName = $em['driver']['displayName'] ?? 'Driver';
            if (!empty($em['triggeredAt'])) {
                $logs[] = [
                    'actor' => $driverName,
                    'action' => 'EMERGENCY_TRIGGERED',
                    'entity' => 'Emergency',
                    'entityId' => $em['id'] ?? '-',
                    'timestamp' => $em['triggeredAt'],
                    'result' => 'ALERT',
                    'details' => 'SOS [' . ($em['emergencyType'] ?? 'INCIDENT') . '] ' . ($em['note'] ?? ''),
                ];
            }
            if (!empty($em['resolvedAt'])) {
                $logs[] = [
                    'actor' => $em['resolvedBy'] ?? 'Admin/Owner',
                    'action' => 'EMERGENCY_RESOLVED',
                    'entity' => 'Emergency',
                    'entityId' => $em['id'] ?? '-',
                    'timestamp' => $em['resolvedAt'],
                    'result' => 'SUCCESS',
                    'details' => 'Insiden darurat ditandai RESOLVED.',
                ];
            }
        }

        // Delivery lifecycle events from backend
        $deliveriesRes = $this->api->getDeliveries($token);
        foreach ($this->api->extractList($deliveriesRes, 'deliveries') as $del) {
            $code = $del['deliveryCode'] ?? '-';
            $status = strtoupper($del['status'] ?? 'UNKNOWN');
            $timestamp = $del['completedAt'] ?? ($del['updatedAt'] ?? ($del['createdAt'] ?? null));
            if ($timestamp) {
                $logs[] = [
                    'actor' => $del['driver']['displayName'] ?? ($del['createdBy'] ?? 'System'),
                    'action' => 'DELIVERY_' . $status,
                    'entity' => 'DeliveryOrder',
                    'entityId' => $del['id'] ?? '-',
                    'timestamp' => $timestamp,
                    'result' => in_array($status, ['FAILED', 'CANCELLED'], true) ? 'WARNING' : 'SUCCESS',
                    'details' => "Order {$code} berstatus {$status}" . (!empty($del['vehicle']['plateNumber']) ? " ({$del['vehicle']['plateNumber']})" : ''),
                ];
            }
        }

        usort($logs, fn($a, $b) => strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? '')));

        return view('admin.audit.index', [
            'logs' => array_slice($logs, 0, 50),
        ]);
    }
}
