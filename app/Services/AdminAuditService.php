<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminAuditService
{
    /**
     * Append an immutable audit record to admin_audit_logs.
     */
    public static function record(
        string $action,
        string $entityType,
        ?string $entityId,
        string $result = 'SUCCESS',
        string $details = '',
        ?array $actor = null,
        ?string $ipAddress = null
    ): void {
        try {
            if (!Schema::hasTable('admin_audit_logs')) {
                return;
            }

            $user = $actor ?? session('armada_user', []);
            $actorId = $user['id'] ?? 'system';
            $actorName = $user['username'] ?? ($user['displayName'] ?? 'System');
            $actorRole = strtoupper((string) ($user['role'] ?? 'ADMIN'));

            DB::table('admin_audit_logs')->insert([
                'actor_user_id' => (string) $actorId,
                'actor_name' => (string) $actorName,
                'actor_role' => $actorRole,
                'action' => strtoupper($action),
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'result' => strtoupper($result) === 'FAILED' ? 'FAILED' : 'SUCCESS',
                'ip_address' => $ipAddress ?? request()?->ip(),
                'details' => $details,
                'occurred_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never block operational flow if audit storage is unavailable
        }
    }
}
