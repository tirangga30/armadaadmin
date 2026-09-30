<?php

namespace Tests\Feature;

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
}
