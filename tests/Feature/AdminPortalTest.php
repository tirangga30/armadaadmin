<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    /**
     * Test login page renders successfully
     */
    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertSee('ARMADA DISTRIBUTION');
        $response->assertSee('admin');
    }

    /**
     * Test unauthenticated access to dashboard redirects to login
     */
    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/admin/login');
    }

    /**
     * Test admin login with backend test credentials
     */
    public function test_admin_authentication_flow(): void
    {
        Http::fake([
            '*/v1/auth/login' => Http::response([
                'success' => true,
                'data' => [
                    'accessToken' => 'fake-access-token',
                    'refreshToken' => 'fake-refresh-token',
                    'expiresIn' => 900,
                    'user' => [
                        'id' => 'admin-1',
                        'username' => 'admin',
                        'role' => 'ADMIN',
                        'driverId' => null,
                    ],
                ],
            ], 200),
            '*/v1/users/me' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 'admin-1',
                    'username' => 'admin',
                    'role' => 'ADMIN',
                    'permissions' => ['user:manage'],
                ],
            ], 200),
        ]);

        $response = $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'AdminPass123!',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $response->assertSessionHas('armada_access_token');
        $response->assertSessionHas('armada_user');
    }

    /**
     * Test authenticated dashboard view with live data
     */
    public function test_authenticated_admin_can_view_dashboard(): void
    {
        Http::fake([
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
            '*/v1/fleet/locations' => Http::response(['success' => true, 'data' => ['drivers' => []]], 200),
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
            '*/v1/conflicts' => Http::response(['success' => true, 'data' => ['conflicts' => []]], 200),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'fake-admin-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Operasional Distribusi');
        $response->assertSee('Ringkasan Operasional');
        $response->assertSee('Kesiapan Armada');
        $response->assertDontSee('cartocdn');
        $response->assertDontSee('leaflet');
    }

    /**
     * Test emergencies page
     */
    public function test_emergencies_page_is_accessible(): void
    {
        Http::fake([
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
            '*/v1/fleet/locations' => Http::response(['success' => true, 'data' => ['drivers' => []]], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'fake-admin-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/emergencies');

        $response->assertStatus(200);
        $response->assertSee('Pusat Manajemen Insiden Darurat');
    }

    /**
     * Test system monitoring page
     */
    public function test_system_monitoring_page_is_accessible(): void
    {
        $response = $this->withSession([
            'armada_access_token' => 'fake-admin-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/monitoring');

        $response->assertStatus(200);
        $response->assertSee('Pemantauan Infrastruktur & Sub-Sistem Backend');
    }

    /**
     * Test conflicts page handles empty wrapped API response without array key error
     */
    public function test_conflicts_page_handles_empty_wrapped_api_response(): void
    {
        Http::fake([
            '*/v1/conflicts' => Http::response([
                'success' => true,
                'data' => [
                    'conflicts' => [],
                ],
                'error' => null,
            ], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/conflicts');

        $response->assertStatus(200);
        $response->assertSee('Daftar Konflik Sinkronisasi Outbox & Status (0)');
        $response->assertSee('Tidak ada konflik sinkronisasi yang tertunda.');
    }

    /**
     * Test conflicts page renders valid entries and safely handles entries missing an id
     */
    public function test_conflicts_page_handles_populated_and_missing_id_entries(): void
    {
        Http::fake([
            '*/v1/conflicts' => Http::response([
                'success' => true,
                'data' => [
                    'conflicts' => [
                        [
                            'id' => 'cnf-101',
                            'entityType' => 'DeliveryOrder',
                            'entityId' => 'DO-101',
                            'driverId' => 'drv-1',
                            'serverVersion' => 3,
                            'clientVersion' => 2,
                            'createdAt' => '2026-11-12T03:00:00Z',
                        ],
                        [
                            'entityType' => 'DeliveryOrder',
                            'entityId' => 'DO-102',
                        ],
                    ],
                ],
                'error' => null,
            ], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/conflicts');

        $response->assertStatus(200);
        $response->assertSee('Daftar Konflik Sinkronisasi Outbox & Status (2)');
        $response->assertSee('cnf-101');
        $response->assertSee('DO-101');
        $response->assertSee('DO-102');
    }

    /**
     * Test dashboard counts wrapped empty conflicts array as zero
     */
    public function test_dashboard_counts_wrapped_empty_conflicts_as_zero(): void
    {
        Http::fake([
            '*/v1/fleet/locations' => Http::response(['success' => true, 'data' => ['drivers' => [], 'count' => 0]], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
            '*/v1/conflicts' => Http::response(['success' => true, 'data' => ['conflicts' => []]], 200),
            '*/v1/health/readiness' => Http::response(['success' => true, 'data' => ['info' => []]], 200),
            '*/v1/health/liveness' => Http::response(['success' => true, 'data' => ['uptime' => 120]], 200),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Tersinkronisasi Penuh');
        $response->assertSee('Mode Gelap');
        $response->assertDontSee('data-lucide', false);
        $response->assertDontSee('Perlu Resolusi');
    }

    /**
     * Test deliveries, drivers, vehicles, communication, and audit pages use backend data without dummy records
     */
    public function test_admin_modules_render_backend_data_without_dummy_records(): void
    {
        $sampleDelivery = [
            'id' => 'del-uuid-1',
            'deliveryCode' => 'DO-PURI-001',
            'status' => 'EN_ROUTE',
            'routeMode' => 'RECOMMENDED_2OPT',
            'createdAt' => '2026-11-28T08:00:00Z',
            'driver' => [
                'id' => 'drv-uuid-1',
                'userId' => 'usr-uuid-1',
                'employeeCode' => 'EMP-PA-01',
                'displayName' => 'Budi Santoso',
                'phone' => '+628123456789',
                'operationalStatus' => 'ON_DELIVERY',
            ],
            'vehicle' => [
                'id' => 'veh-uuid-1',
                'plateNumber' => 'Z 1234 PA',
                'vehicleType' => 'VAN',
                'capacityWeightKg' => '1500',
                'capacityVolumeM3' => null,
                'status' => 'ACTIVE',
            ],
            'items' => [
                ['id' => 'itm-1', 'itemCode' => 'BRG-1', 'itemName' => 'Beras Premium', 'quantity' => 10, 'unit' => 'SAK', 'weightKg' => 250],
            ],
            'stops' => [
                ['id' => 'stp-1', 'sequence' => 1, 'destinationName' => 'Toko Berkah', 'address' => 'Jl. Raya Tasik', 'latitude' => '-7.3274', 'longitude' => '108.2207', 'status' => 'PENDING'],
            ],
        ];

        Http::fake([
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => [$sampleDelivery]], 200),
            '*/v1/deliveries/del-uuid-1' => Http::response(['success' => true, 'data' => $sampleDelivery], 200),
            '*/v1/deliveries/del-uuid-1/pod' => Http::response(['success' => false, 'data' => null], 404),
            '*/v1/deliveries/del-uuid-1/routes/current' => Http::response(['success' => false, 'data' => null], 404),
            '*/v1/fleet/locations' => Http::response(['success' => true, 'data' => ['drivers' => [], 'count' => 0]], 200),
            '*/v1/users/me' => Http::response(['success' => true, 'data' => ['id' => 'admin-1', 'username' => 'admin', 'email' => 'admin@puriabadi.local', 'role' => 'ADMIN', 'status' => 'ACTIVE']], 200),
            '*/v1/conversations' => Http::response(['success' => true, 'data' => []], 200),
            '*/v1/notifications' => Http::response(['success' => true, 'data' => ['notifications' => []]], 200),
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
        ]);

        $session = [
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ];

        $this->withSession($session)->get('/admin/deliveries')
            ->assertStatus(200)
            ->assertSee('DO-PURI-001')
            ->assertSee('Toko Berkah')
            ->assertDontSee('PT Mitra Sejahtera Logistik');

        $this->withSession($session)->get('/admin/deliveries/del-uuid-1')
            ->assertStatus(200)
            ->assertSee('Beras Premium')
            ->assertSee('Z 1234 PA');

        $this->withSession($session)->get('/admin/vehicles')
            ->assertStatus(200)
            ->assertSee('Z 1234 PA')
            ->assertDontSee('B 9281 SXZ');

        $this->withSession($session)->get('/admin/drivers')
            ->assertStatus(200)
            ->assertSee('Budi Santoso');

        $this->withSession($session)->get('/admin/users')
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertDontSee('owner-id-1');

        $this->withSession($session)->get('/admin/audit-logs')
            ->assertStatus(200)
            ->assertSee('DELIVERY_UPDATED')
            ->assertDontSee('aud-101');

        // Ensure non-Admin (Owner/Driver mobile) routes are removed from Admin Web
        $this->withSession($session)->get('/admin/fleet')->assertStatus(404);
        $this->withSession($session)->get('/admin/communication')->assertStatus(404);
        $this->withSession($session)->get('/admin/deliveries/create')->assertStatus(404);
    }

    /**
     * Test user lifecycle creation, creator identity audit, and session revocation
     */
    public function test_user_lifecycle_creator_audit_and_session_revocation(): void
    {
        $this->artisan('migrate');

        Http::fake([
            '*/v1/auth/register' => Http::response([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => 'owner-uuid-99',
                        'username' => 'owner.puri',
                        'email' => 'owner@puriabadi.local',
                        'role' => 'OWNER',
                        'status' => 'ACTIVE',
                    ],
                ],
            ], 201),
            '*/v1/users/me' => Http::response(['success' => true, 'data' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN', 'status' => 'ACTIVE']], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
            '*/v1/fleet/locations' => Http::response(['success' => true, 'data' => ['drivers' => [], 'count' => 0]], 200),
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
        ]);

        $session = [
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ];

        $this->withSession($session)->post('/admin/users', [
            'username' => 'owner.puri',
            'email' => 'owner@puriabadi.local',
            'password' => 'SecretPass123!',
            'role' => 'OWNER',
            'initialStatus' => 'ACTIVE',
        ])->assertRedirect();

        $this->withSession($session)->get('/admin/users')
            ->assertStatus(200)
            ->assertSee('owner.puri')
            ->assertSee('admin (admin-1)');

        $this->withSession($session)->post('/admin/users/sessions/mobile-drv-test1/revoke', [
            'reason' => 'Perangkat hilang',
        ])->assertRedirect();

        $this->assertDatabaseHas('admin_device_sessions', [
            'id' => 'mobile-drv-test1',
            'status' => 'REVOKED',
        ]);

        $this->withSession($session)->get('/admin/audit-logs')
            ->assertStatus(200)
            ->assertSee('USER_CREATED')
            ->assertSee('SESSION_REVOKED');
    }

    /**
     * Test vehicle CRUD, statuses (AVAILABLE, IN_USE, MAINTENANCE, DECOMMISSIONED), and driver assignment
     */
    public function test_vehicle_crud_status_and_driver_assignment(): void
    {
        $this->artisan('migrate');

        Http::fake([
            '*/v1/fleet/locations' => Http::response([
                'success' => true,
                'data' => [
                    'drivers' => [
                        ['driverId' => 'drv-1', 'driverName' => 'Driver Andi', 'operationalStatus' => 'AVAILABLE'],
                    ],
                ],
            ], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
        ]);

        $session = [
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ];

        $this->withSession($session)->post('/admin/vehicles', [
            'plateNumber' => 'Z 8899 PA',
            'vehicleType' => 'BOX_CDE',
            'capacityWeightKg' => 2500,
            'capacityVolumeM3' => 8.5,
            'status' => 'AVAILABLE',
        ])->assertRedirect();

        $vehicle = DB::table('admin_vehicles')->where('plate_number', 'Z 8899 PA')->first();
        $this->assertNotNull($vehicle);

        $this->withSession($session)->post("/admin/vehicles/{$vehicle->id}/assign", [
            'driverId' => 'drv-1',
        ])->assertRedirect();

        $this->assertDatabaseHas('admin_vehicles', [
            'id' => $vehicle->id,
            'status' => 'IN_USE',
            'assigned_driver_id' => 'drv-1',
        ]);

        $this->withSession($session)->patch("/admin/vehicles/{$vehicle->id}", [
            'plateNumber' => 'Z 8899 PA',
            'vehicleType' => 'BOX_CDE',
            'capacityWeightKg' => 2500,
            'capacityVolumeM3' => 8.5,
            'status' => 'MAINTENANCE',
        ])->assertRedirect();

        $this->withSession($session)->delete("/admin/vehicles/{$vehicle->id}")->assertRedirect();

        $this->assertDatabaseHas('admin_vehicles', [
            'id' => $vehicle->id,
            'status' => 'DECOMMISSIONED',
        ]);
    }

    /**
     * Test controlled emergency override and append-only audit logging
     */
    public function test_delivery_controlled_emergency_override_and_audit_log(): void
    {
        $this->artisan('migrate');

        Http::fake([
            '*/v1/deliveries/del-99/cancel' => Http::response(['success' => true, 'data' => ['id' => 'del-99', 'status' => 'CANCELLED']], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
            '*/v1/emergencies' => Http::response(['success' => true, 'data' => ['emergencies' => []]], 200),
        ]);

        $session = [
            'armada_access_token' => 'test-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ];

        $this->withSession($session)->post('/admin/deliveries/del-99/override', [
            'overrideAction' => 'EMERGENCY_CANCEL',
            'reason' => 'Kendaraan mogok di jalan tol sehingga order dialihkan',
        ])->assertRedirect();

        $this->withSession($session)->get('/admin/audit-logs?category=OVERRIDE_EMG')
            ->assertStatus(200)
            ->assertSee('ADMIN_OVERRIDE')
            ->assertSee('del-99')
            ->assertSee('SUCCESS');
    }

    /**
     * Test live conflicts page is accessible
     */
    public function test_conflicts_page_is_accessible(): void
    {
        Http::fake([
            '*/v1/conflicts' => Http::response(['success' => true, 'data' => ['conflicts' => []]], 200),
            '*/v1/deliveries' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'fake-admin-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/conflicts');

        $response->assertStatus(200);
        $response->assertSee('Resolusi Konflik Sinkronisasi & Peninjauan POD Pengiriman');
        $response->assertSee('Daftar Konflik Sinkronisasi Outbox & Status');
    }

    /**
     * Test expired access token automatically refreshes and retries request
     */
    public function test_expired_access_token_auto_refreshes_and_retries_request(): void
    {
        Http::fake([
            '*/v1/auth/refresh' => Http::response([
                'success' => true,
                'data' => [
                    'accessToken' => 'fresh-access-token',
                    'refreshToken' => 'fresh-refresh-token',
                    'expiresIn' => 900,
                ],
            ], 200),
            '*/v1/deliveries' => function ($request) {
                if ($request->header('Authorization') === ['Bearer expired-token']) {
                    return Http::response([
                        'success' => false,
                        'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Unauthorized'],
                    ], 401);
                }

                return Http::response([
                    'success' => true,
                    'data' => [
                        [
                            'id' => 'del-refreshed',
                            'deliveryCode' => 'DO-REFRESH-OK',
                            'status' => 'ASSIGNED',
                            'routeMode' => 'MANUAL',
                            'items' => [],
                            'stops' => [],
                        ],
                    ],
                ], 200);
            },
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'expired-token',
            'armada_refresh_token' => 'valid-refresh-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/deliveries');

        $response->assertStatus(200);
        $response->assertSee('DO-REFRESH-OK');
        $response->assertDontSee('Unauthorized');
        $response->assertSessionHas('armada_access_token', 'fresh-access-token');
        $response->assertSessionHas('armada_refresh_token', 'fresh-refresh-token');
    }

    /**
     * Test unrecoverable 401 session redirects cleanly to login
     */
    public function test_unrecoverable_unauthorized_session_redirects_to_login(): void
    {
        Http::fake([
            '*/v1/auth/refresh' => Http::response([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Invalid refresh token'],
            ], 401),
            '*/v1/deliveries' => Http::response([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Unauthorized'],
            ], 401),
        ]);

        $response = $this->withSession([
            'armada_access_token' => 'dead-token',
            'armada_refresh_token' => 'dead-refresh-token',
            'armada_user' => ['id' => 'admin-1', 'username' => 'admin', 'role' => 'ADMIN'],
        ])->get('/admin/deliveries');

        $response->assertRedirect('/admin/login');
        $response->assertSessionMissing('armada_access_token');
    }
}
