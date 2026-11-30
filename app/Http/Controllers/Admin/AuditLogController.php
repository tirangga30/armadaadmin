<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLogController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Append-Only Audit Trail & Security Review
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $logs = [];

        // 1. Append-only audit records persisted by Admin Portal
        if (Schema::hasTable('admin_audit_logs')) {
            $rows = DB::table('admin_audit_logs')->orderByDesc('occurred_at')->limit(150)->get();
            foreach ($rows as $row) {
                $logs[] = [
                    'actorUserId' => $row->actor_user_id ?? '-',
                    'actor' => $row->actor_name . ' (' . $row->actor_role . ')',
                    'action' => $row->action,
                    'entityType' => $row->entity_type,
                    'entityId' => $row->entity_id ?? '-',
                    'timestamp' => $row->occurred_at,
                    'result' => strtoupper($row->result),
                    'ipAddress' => $row->ip_address ?? '-',
                    'details' => $row->details ?? '-',
                ];
            }
        }

        // 2. Historical emergency events from backend
        $emergenciesRes = $this->api->getEmergencies($token);
        foreach ($this->api->extractList($emergenciesRes, 'emergencies') as $em) {
            $driverName = $em['driver']['displayName'] ?? 'Driver';
            $driverId = $em['driverId'] ?? ($em['driver']['id'] ?? '-');
            if (!empty($em['triggeredAt'])) {
                $logs[] = [
                    'actorUserId' => $driverId,
                    'actor' => $driverName . ' (DRIVER)',
                    'action' => 'EMERGENCY_CREATED',
                    'entityType' => 'Emergency',
                    'entityId' => $em['id'] ?? '-',
                    'timestamp' => $em['triggeredAt'],
                    'result' => 'SUCCESS',
                    'ipAddress' => 'Mobile GPS',
                    'details' => 'SOS [' . ($em['emergencyType'] ?? 'INCIDENT') . '] ' . ($em['note'] ?? ''),
                ];
            }
            if (!empty($em['resolvedAt'])) {
                $logs[] = [
                    'actorUserId' => $em['resolvedBy'] ?? '-',
                    'actor' => 'Administrator / Owner',
                    'action' => 'EMERGENCY_RESOLVED',
                    'entityType' => 'Emergency',
                    'entityId' => $em['id'] ?? '-',
                    'timestamp' => $em['resolvedAt'],
                    'result' => 'SUCCESS',
                    'ipAddress' => 'Backend API',
                    'details' => 'Insiden darurat ditandai RESOLVED.',
                ];
            }
        }

        // 3. Historical delivery events from backend
        $deliveriesRes = $this->api->getDeliveries($token);
        foreach ($this->api->extractList($deliveriesRes, 'deliveries') as $del) {
            $code = $del['deliveryCode'] ?? '-';
            $status = strtoupper($del['status'] ?? 'UNKNOWN');
            $timestamp = $del['completedAt'] ?? ($del['updatedAt'] ?? ($del['createdAt'] ?? null));
            if ($timestamp) {
                $action = match ($status) {
                    'FAILED' => 'DELIVERY_FAILED',
                    'CANCELLED' => 'DELIVERY_CANCELLED',
                    'COMPLETED' => 'DELIVERY_COMPLETED',
                    default => 'DELIVERY_UPDATED',
                };
                $logs[] = [
                    'actorUserId' => $del['driver']['userId'] ?? ($del['createdBy'] ?? '-'),
                    'actor' => ($del['driver']['displayName'] ?? 'Owner/System'),
                    'action' => $action,
                    'entityType' => 'DeliveryOrder',
                    'entityId' => $del['id'] ?? '-',
                    'timestamp' => $timestamp,
                    'result' => $status === 'FAILED' ? 'FAILED' : 'SUCCESS',
                    'ipAddress' => 'Backend API',
                    'details' => "Order {$code} berstatus {$status}" . (!empty($del['vehicle']['plateNumber']) ? " ({$del['vehicle']['plateNumber']})" : ''),
                ];
            }
        }

        usort($logs, fn($a, $b) => strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? '')));

        $category = strtoupper((string) $request->query('category', 'ALL'));
        $resultFilter = strtoupper((string) $request->query('result', 'ALL'));
        $search = strtolower(trim((string) $request->query('search', '')));

        $filtered = array_filter($logs, function ($log) use ($category, $resultFilter, $search) {
            $act = strtoupper((string) ($log['action'] ?? ''));
            $res = strtoupper((string) ($log['result'] ?? ''));

            $matchesCategory = match ($category) {
                'AUTH_SESSION' => str_starts_with($act, 'AUTH_') || $act === 'SESSION_REVOKED',
                'USER_RBAC' => str_starts_with($act, 'USER_') || str_starts_with($act, 'ROLE_') || str_starts_with($act, 'PASSWORD_'),
                'OVERRIDE_EMG' => $act === 'ADMIN_OVERRIDE' || str_starts_with($act, 'EMERGENCY_') || $act === 'CONFLICT_RESOLVED',
                'OPERATIONAL' => str_starts_with($act, 'VEHICLE_') || str_starts_with($act, 'DELIVERY_'),
                default => true,
            };

            $matchesResult = ($resultFilter === 'ALL') || ($res === $resultFilter);

            $matchesSearch = empty($search)
                || str_contains(strtolower((string) ($log['actorUserId'] ?? '')), $search)
                || str_contains(strtolower((string) ($log['actor'] ?? '')), $search)
                || str_contains(strtolower($act), $search)
                || str_contains(strtolower((string) ($log['entityType'] ?? '')), $search)
                || str_contains(strtolower((string) ($log['entityId'] ?? '')), $search)
                || str_contains(strtolower((string) ($log['details'] ?? '')), $search);

            return $matchesCategory && $matchesResult && $matchesSearch;
        });

        $totalEvents = count($logs);
        $successCount = count(array_filter($logs, fn($l) => ($l['result'] ?? '') === 'SUCCESS'));
        $failedCount = count(array_filter($logs, fn($l) => ($l['result'] ?? '') === 'FAILED'));
        $securityCount = count(array_filter($logs, function ($l) {
            $a = $l['action'] ?? '';
            return str_starts_with($a, 'AUTH_') || in_array($a, ['SESSION_REVOKED', 'ADMIN_OVERRIDE', 'ROLE_CHANGED', 'USER_DISABLED', 'PASSWORD_RESET_INITIATED'], true);
        }));

        return view('admin.audit.index', [
            'logs' => array_values(array_slice($filtered, 0, 100)),
            'category' => $category,
            'resultFilter' => $resultFilter,
            'search' => $search,
            'stats' => [
                'total' => $totalEvents,
                'success' => $successCount,
                'failed' => $failedCount,
                'security' => $securityCount,
            ],
        ]);
    }
}
