<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaStandaloneManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_and_field_manifests_enforce_root_scope_standalone_display(): void
    {
        $rootResponse = $this->get('/manifest.json');
        $rootResponse->assertStatus(200);
        $rootResponse->assertHeader('Content-Type', 'application/manifest+json');
        $rootData = $rootResponse->json();
        $this->assertSame('/', $rootData['scope']);
        $this->assertSame('standalone', $rootData['display']);

        $fieldResponse = $this->get('/field/manifest.webmanifest');
        $fieldResponse->assertStatus(200);
        $fieldResponse->assertHeader('Content-Type', 'application/manifest+json');
        $fieldData = $fieldResponse->json();
        $this->assertSame('/', $fieldData['scope']);
        $this->assertSame('standalone', $fieldData['display']);
    }

    public function test_root_service_worker_is_public_with_root_scope_header(): void
    {
        $response = $this->get('/sw.js');
        $response->assertStatus(200);
        $response->assertHeader('Service-Worker-Allowed', '/');
        $response->assertSee("const CACHE_NAME = 'precision-field-v2';", false);
    }

    public function test_guest_and_offline_pages_use_root_manifest_and_service_worker(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('/manifest.json', false);
        $loginResponse->assertDontSee('/field/manifest.webmanifest', false);
        $loginResponse->assertSee("navigator.serviceWorker.register('/sw.js', { scope: '/' })", false);

        $offlineResponse = $this->get('/offline');
        $offlineResponse->assertStatus(200);
        $offlineResponse->assertSee('/manifest.json', false);
        $offlineResponse->assertDontSee('/field/manifest.webmanifest', false);

        $forgotResponse = $this->get('/forgot-password');
        $forgotResponse->assertStatus(200);
        $forgotResponse->assertSee('/manifest.json', false);
    }

    public function test_admin_employee_and_technician_dashboards_use_root_manifest_and_service_worker(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $adminResponse = $this->actingAs($admin)->get('/dashboard');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('/manifest.json', false);
        $adminResponse->assertDontSee('/field/manifest.webmanifest', false);
        $adminResponse->assertSee("navigator.serviceWorker.register('/sw.js', { scope: '/' })", false);

        $employee = User::factory()->create(['role' => 'staff']);
        $employeeResponse = $this->actingAs($employee)->get('/dashboard');
        $employeeResponse->assertStatus(200);
        $employeeResponse->assertSee('/manifest.json', false);
        $employeeResponse->assertDontSee('/field/manifest.webmanifest', false);

        $technician = User::factory()->create(['role' => 'technician']);
        $techResponse = $this->actingAs($technician)->get('/technician/dashboard');
        $techResponse->assertStatus(200);
        $techResponse->assertSee('/manifest.json', false);
        $techResponse->assertDontSee('/field/manifest.webmanifest', false);
        $techResponse->assertSee("navigator.serviceWorker.register('/sw.js', { scope: '/' })", false);
    }
}
