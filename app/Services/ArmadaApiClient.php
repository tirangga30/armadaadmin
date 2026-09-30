<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class ArmadaApiClient
{
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('armada.api_base_url', 'https://armada-api.prizftm.my.id/v1'), '/');
        $this->timeout = (int) config('armada.timeout', 15);
    }

    /**
     * Build HTTP client with standard headers
     */
    protected function client(?string $token = null)
    {
        $req = Http::timeout($this->timeout)
            ->acceptJson()
            ->withHeaders([
                'X-Client-Platform' => 'Laravel-Admin-Web',
                'X-Client-Version' => '1.0.0',
            ]);

        if ($token) {
            $req = $req->withToken($token);
        }

        return $req;
    }

    /**
     * Perform HTTP request and wrap response
     */
    protected function send(string $method, string $path, array $data = [], ?string $token = null): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');

        try {
            $client = $this->client($token);

            $response = match (strtoupper($method)) {
                'GET' => $client->get($url, $data),
                'POST' => $client->post($url, $data),
                'PATCH' => $client->patch($url, $data),
                'PUT' => $client->put($url, $data),
                'DELETE' => $client->delete($url, $data),
                default => throw new Exception("Unsupported HTTP method: $method"),
            };

            $json = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'data' => $json['data'] ?? $json,
                    'raw' => $json,
                    'requestId' => $json['requestId'] ?? null,
                ];
            }

            $errorMessage = $json['error']['message'] ?? $response->body() ?: 'Request failed with status ' . $response->status();
            $errorCode = $json['error']['code'] ?? 'HTTP_' . $response->status();

            Log::warning("Armada API Error [{$method} {$path}]: {$errorCode} - {$errorMessage}", [
                'status' => $response->status(),
                'response' => $json,
            ]);

            return [
                'success' => false,
                'status' => $response->status(),
                'error' => [
                    'code' => $errorCode,
                    'message' => $errorMessage,
                ],
                'data' => null,
                'requestId' => $json['requestId'] ?? null,
            ];
        } catch (Exception $e) {
            Log::error("Armada API Exception [{$method} {$path}]: " . $e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'error' => [
                    'code' => 'CONNECTION_ERROR',
                    'message' => 'Unable to reach backend service: ' . $e->getMessage(),
                ],
                'data' => null,
                'requestId' => null,
            ];
        }
    }

    /* -------------------------------------------------------------------------- */
    /*                               HEALTH CHECK                                  */
    /* -------------------------------------------------------------------------- */

    public function getLiveness(): array
    {
        return $this->send('GET', 'health/liveness');
    }

    public function getReadiness(): array
    {
        return $this->send('GET', 'health/readiness');
    }

    /* -------------------------------------------------------------------------- */
    /*                               AUTHENTICATION                               */
    /* -------------------------------------------------------------------------- */

    public function login(string $username, string $password): array
    {
        return $this->send('POST', 'auth/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }

    public function logout(string $token): array
    {
        return $this->send('POST', 'auth/logout', [], $token);
    }

    public function registerUser(array $userData, ?string $token = null): array
    {
        return $this->send('POST', 'auth/register', $userData, $token);
    }

    /* -------------------------------------------------------------------------- */
    /*                              USER MANAGEMENT                               */
    /* -------------------------------------------------------------------------- */

    public function getMe(string $token): array
    {
        return $this->send('GET', 'users/me', [], $token);
    }

    public function updateUserRole(string $userId, string $roleCode, string $token): array
    {
        return $this->send('PATCH', "users/{$userId}/role", [
            'roleCode' => $roleCode,
        ], $token);
    }

    public function updateUserStatus(string $userId, string $status, string $token): array
    {
        return $this->send('PATCH', "users/{$userId}/status", [
            'status' => $status,
        ], $token);
    }

    public function resetUserPassword(string $userId, string $newPassword, string $token): array
    {
        return $this->send('POST', "users/{$userId}/reset-password", [
            'newPassword' => $newPassword,
        ], $token);
    }

    /* -------------------------------------------------------------------------- */
    /*                           FLEET & DRIVERS TRACKING                         */
    /* -------------------------------------------------------------------------- */

    public function getFleetLocations(string $token): array
    {
        return $this->send('GET', 'fleet/locations', [], $token);
    }

    public function getDriverLocationHistory(string $driverId, array $query, string $token): array
    {
        return $this->send('GET', "drivers/{$driverId}/location-history", $query, $token);
    }

    /* -------------------------------------------------------------------------- */
    /*                                EMERGENCIES                                 */
    /* -------------------------------------------------------------------------- */

    public function getEmergencies(string $token): array
    {
        return $this->send('GET', 'emergencies', [], $token);
    }

    public function getEmergency(string $id, string $token): array
    {
        return $this->send('GET', "emergencies/{$id}", [], $token);
    }

    public function updateEmergencyStatus(string $id, string $status, ?string $note, string $token): array
    {
        return $this->send('PATCH', "emergencies/{$id}/status", [
            'status' => $status,
            'note' => $note,
        ], $token);
    }

    /* -------------------------------------------------------------------------- */
    /*                                 DELIVERIES                                 */
    /* -------------------------------------------------------------------------- */

    public function createDelivery(array $data, string $token): array
    {
        return $this->send('POST', 'deliveries', $data, $token);
    }

    public function getDelivery(string $id, string $token): array
    {
        return $this->send('GET', "deliveries/{$id}", [], $token);
    }

    public function assignDelivery(string $id, string $driverId, ?string $vehicleId, string $token): array
    {
        return $this->send('POST', "deliveries/{$id}/assign", [
            'driverId' => $driverId,
            'vehicleId' => $vehicleId,
        ], $token);
    }

    public function completeDelivery(string $id, string $token): array
    {
        return $this->send('POST', "deliveries/{$id}/complete", [], $token);
    }

    public function cancelDelivery(string $id, ?string $reason, string $token): array
    {
        return $this->send('POST', "deliveries/{$id}/cancel", [
            'reason' => $reason,
        ], $token);
    }

    public function getDeliveryPod(string $id, string $token): array
    {
        return $this->send('GET', "deliveries/{$id}/pod", [], $token);
    }

    public function getDeliveryRoute(string $id, string $token): array
    {
        return $this->send('GET', "deliveries/{$id}/routes/current", [], $token);
    }

    /* -------------------------------------------------------------------------- */
    /*                                 CONFLICTS                                  */
    /* -------------------------------------------------------------------------- */

    public function getConflicts(string $token): array
    {
        return $this->send('GET', 'conflicts', [], $token);
    }

    public function resolveConflict(string $id, array $resolutionData, string $token): array
    {
        return $this->send('POST', "conflicts/{$id}/resolve", $resolutionData, $token);
    }

    /* -------------------------------------------------------------------------- */
    /*                        CONVERSATIONS & NOTIFICATIONS                       */
    /* -------------------------------------------------------------------------- */

    public function getConversations(string $token): array
    {
        return $this->send('GET', 'conversations', [], $token);
    }

    public function getConversationMessages(string $id, string $token): array
    {
        return $this->send('GET', "conversations/{$id}/messages", [], $token);
    }

    public function sendConversationMessage(string $id, string $content, string $token): array
    {
        return $this->send('POST', "conversations/{$id}/messages", [
            'content' => $content,
        ], $token);
    }

    public function getNotifications(string $token): array
    {
        return $this->send('GET', 'notifications', [], $token);
    }
}
