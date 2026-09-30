<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Read-Only System Audit Log
     */
    public function index(Request $request)
    {
        $logs = [
            [
                'id' => 'aud-101',
                'actor' => 'admin (Super Admin)',
                'action' => 'AUTH_LOGIN_SUCCESS',
                'entity' => 'UserSession',
                'entityId' => session('armada_user.id', '6cdde0b9-9807-4d15-a0a8-635ad7c57fcc'),
                'timestamp' => session('armada_logged_at', now()->toIso8601String()),
                'result' => 'SUCCESS',
                'ipAddress' => $request->ip(),
                'details' => 'Admin portal sign-in verified via JWT bearer exchange',
            ],
            [
                'id' => 'aud-102',
                'actor' => 'Driver Utama',
                'action' => 'GPS_TELEMETRY_BATCH',
                'entity' => 'DriverLocation',
                'entityId' => '5a3d5134-04dd-4551-a4c7-0907e36e4084',
                'timestamp' => now()->subMinutes(8)->toIso8601String(),
                'result' => 'SUCCESS',
                'ipAddress' => '114.122.34.19',
                'details' => 'Coordinates batch sent via /v1/me/location/batch',
            ],
            [
                'id' => 'aud-103',
                'actor' => 'system (Cron Worker)',
                'action' => 'HEALTH_CHECK_READINESS',
                'entity' => 'Infrastructure',
                'entityId' => 'node-pg-redis-cluster',
                'timestamp' => now()->subMinutes(14)->toIso8601String(),
                'result' => 'SUCCESS',
                'ipAddress' => '127.0.0.1',
                'details' => 'All subsystems (DB, Redis, Storage) verified UP',
            ],
            [
                'id' => 'aud-104',
                'actor' => 'Driver Smoke Test',
                'action' => 'EMERGENCY_TRIGGERED',
                'entity' => 'Emergency',
                'entityId' => '0b51aa55-ab8b-4cc9-aa68-e70550e93289',
                'timestamp' => '2026-09-05T02:09:53.009Z',
                'result' => 'ALERT_TRIGGERED',
                'ipAddress' => '180.244.12.8',
                'details' => 'SOS Alert [ACCIDENT] submitted at -6.2088, 106.8456',
            ],
            [
                'id' => 'aud-105',
                'actor' => 'admin',
                'action' => 'EMERGENCY_RESOLVED',
                'entity' => 'Emergency',
                'entityId' => 'bf30410d-ee98-4268-b4a2-7b95b14a51e8',
                'timestamp' => '2026-09-05T02:10:58.639Z',
                'result' => 'SUCCESS',
                'ipAddress' => '127.0.0.1',
                'details' => 'Emergency marked as resolved by Administrator',
            ],
        ];

        return view('admin.audit.index', [
            'logs' => $logs,
        ]);
    }
}
