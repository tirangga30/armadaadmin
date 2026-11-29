<?php

namespace Tests\Feature;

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
        // First login
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'AdminPass123!',
        ]);

        $response = $this->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Operasional Distribusi');
        $response->assertSee('Status Sub-Sistem Backend');
    }

    /**
     * Test live fleet locations API
     */
    public function test_fleet_locations_api(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'AdminPass123!',
        ]);

        $response = $this->get('/admin/fleet/locations-api');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'drivers',
            'count',
        ]);
    }

    /**
     * Test emergencies page
     */
    public function test_emergencies_page_is_accessible(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'AdminPass123!',
        ]);

        $response = $this->get('/admin/emergencies');

        $response->assertStatus(200);
        $response->assertSee('Pusat Manajemen Insiden Darurat');
    }

    /**
     * Test system monitoring page
     */
    public function test_system_monitoring_page_is_accessible(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'AdminPass123!',
        ]);

        $response = $this->get('/admin/monitoring');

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

        $this->withSession($session)->get('/admin/communication')
            ->assertStatus(200)
            ->assertSee('Belum ada percakapan aktif pada backend.')
            ->assertDontSee('tol lingkar luar Cakung');

        $this->withSession($session)->get('/admin/audit-logs')
            ->assertStatus(200)
            ->assertSee('DELIVERY_EN_ROUTE')
            ->assertDontSee('aud-101');
    }

    /**
     * Test live conflicts page is accessible
     */
    public function test_conflicts_page_is_accessible(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'AdminPass123!',
        ]);

        $response = $this->get('/admin/conflicts');

        $response->assertStatus(200);
        $response->assertSee('Penyelesaian Konflik Data Offline (Conflict Resolution)');
        $response->assertSee('Daftar Konflik Sinkronisasi Outbox & Status');
    }
}
