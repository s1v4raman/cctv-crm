<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaStandaloneManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_pit_admin_and_pit_field_manifests_are_distinct_and_root_scoped_standalone(): void
    {
        $adminManifest = $this->get('/manifest.json');
        $adminManifest->assertStatus(200);
        $adminManifest->assertHeader('Content-Type', 'application/manifest+json');
        $adminData = $adminManifest->json();
        $this->assertSame('/erp-app', $adminData['id']);
        $this->assertSame('PIT ADMIN', $adminData['name']);
        $this->assertSame('PIT ADMIN', $adminData['short_name']);
        $this->assertSame('/erp/start', $adminData['start_url']);
        $this->assertSame('/', $adminData['scope']);
        $this->assertSame('standalone', $adminData['display']);
        $this->assertSame('#ffffff', $adminData['theme_color']);

        $fieldManifest = $this->get('/field/manifest.webmanifest');
        $fieldManifest->assertStatus(200);
        $fieldManifest->assertHeader('Content-Type', 'application/manifest+json');
        $fieldData = $fieldManifest->json();
        $this->assertSame('/technician-app', $fieldData['id']);
        $this->assertSame('PIT FIELD', $fieldData['name']);
        $this->assertSame('PIT FIELD', $fieldData['short_name']);
        $this->assertSame('/field/tasks?source=tech-app', $fieldData['start_url']);
        $this->assertSame('/', $fieldData['scope']);
        $this->assertSame('standalone', $fieldData['display']);
        $this->assertSame('#ffffff', $fieldData['theme_color']);
    }

    public function test_root_service_worker_is_public_with_root_scope_header(): void
    {
        $response = $this->get('/sw.js');
        $response->assertStatus(200);
        $response->assertHeader('Service-Worker-Allowed', '/');
        $response->assertSee("const CACHE_NAME = 'precision-field-v3';", false);
    }

    public function test_app_icons_are_publicly_accessible_for_admin_and_technician(): void
    {
        foreach ([
            '/icons/icon-192x192.png',
            '/icons/icon-512x512.png',
            '/icons/icon-maskable-512x512.png',
            '/icons/field-192.png',
            '/icons/field-512.png',
            '/icons/field-maskable-512.png',
        ] as $iconPath) {
            $iconResponse = $this->get($iconPath);
            $iconResponse->assertStatus(200);
            $iconResponse->assertHeader('Content-Type', 'image/png');
        }
    }

    public function test_start_routes_redirect_to_their_respective_portals(): void
    {
        $this->get('/erp/start')->assertRedirect(route('login', ['source' => 'app']));
        $this->get('/field/tasks')->assertRedirect(route('field.login', ['source' => 'app']));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/erp/start')->assertRedirect(route('dashboard'));

        $technician = User::factory()->create(['role' => 'technician']);
        $this->actingAs($technician)->get('/field/tasks')->assertRedirect(route('technician.dashboard'));
    }

    public function test_login_pages_use_separate_manifests_and_install_labels(): void
    {
        $adminLogin = $this->get('/login');
        $adminLogin->assertStatus(200);
        $adminLogin->assertSee('/manifest.json', false);
        $adminLogin->assertSee('<meta name="theme-color" content="#ffffff">', false);
        $adminLogin->assertDontSee('/field/manifest.webmanifest', false);
        $adminLogin->assertSee('Install PIT ADMIN App', false);
        $adminLogin->assertSee('theme-toggle hidden lg:inline-flex', false);
        $adminLogin->assertSee("navigator.serviceWorker.register('/sw.js', { scope: '/' })", false);

        $techLogin = $this->get('/field/login');
        $techLogin->assertStatus(200);
        $techLogin->assertSee('/field/manifest.webmanifest', false);
        $techLogin->assertSee('<meta name="theme-color" content="#ffffff">', false);
        $techLogin->assertSee('Install PIT FIELD App', false);
        $techLogin->assertSee('theme-toggle hidden lg:inline-flex', false);
        $techLogin->assertSee("navigator.serviceWorker.register('/sw.js', { scope: '/' })", false);
    }

    public function test_admin_employee_and_technician_dashboards_use_separate_manifests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $adminResponse = $this->actingAs($admin)->get('/dashboard');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('/manifest.json', false);
        $adminResponse->assertSee('<meta name="theme-color" content="', false);
        $adminResponse->assertSee('syncMobileStatusBarColor', false);
        $adminResponse->assertDontSee('/field/manifest.webmanifest', false);
        $adminResponse->assertDontSee('aria-label="Field sections"', false);
        $adminResponse->assertSee('PIT ADMIN', false);

        $darkAdmin = User::factory()->create(['role' => 'admin', 'theme_mode' => 'night']);
        $darkResponse = $this->actingAs($darkAdmin)->get('/dashboard');
        $darkResponse->assertStatus(200);
        $darkResponse->assertSee('<meta name="theme-color" content="#0f172a">', false);

        $lightAdmin = User::factory()->create(['role' => 'admin', 'theme_mode' => 'day']);
        $lightResponse = $this->actingAs($lightAdmin)->get('/dashboard');
        $lightResponse->assertStatus(200);
        $lightResponse->assertSee('<meta name="theme-color" content="#ffffff">', false);

        $employee = User::factory()->create(['role' => 'staff']);
        $employeeResponse = $this->actingAs($employee)->get('/dashboard');
        $employeeResponse->assertStatus(200);
        $employeeResponse->assertSee('/manifest.json', false);
        $employeeResponse->assertDontSee('/field/manifest.webmanifest', false);
        $employeeResponse->assertDontSee('aria-label="Field sections"', false);
        $employeeResponse->assertSee('PIT ADMIN', false);

        $technician = User::factory()->create(['role' => 'technician']);
        $techResponse = $this->actingAs($technician)->get('/technician/dashboard');
        $techResponse->assertStatus(200);
        $techResponse->assertSee('/field/manifest.webmanifest', false);
        $techResponse->assertSee('syncMobileStatusBarColor', false);
        $techResponse->assertDontSee('aria-label="Field sections"', false);
        $techResponse->assertSee('PIT FIELD', false);
    }

    public function test_locked_technician_portal_serves_pit_field_at_root(): void
    {
        config(['app.login_portal' => 'technician']);

        $manifestResponse = $this->get('/manifest.json');
        $manifestResponse->assertStatus(200);
        $this->assertSame('/technician-app', $manifestResponse->json()['id']);
        $this->assertSame('PIT FIELD', $manifestResponse->json()['name']);

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('/field/manifest.webmanifest', false);
        $loginResponse->assertSee('Install PIT FIELD App', false);

        $this->get('/field/tasks')->assertRedirect(route('login', ['source' => 'app']));
    }

    public function test_welcome_webpage_uses_separate_render_urls_when_configured(): void
    {
        config([
            'app.login_portal' => null,
            'app.admin_app_url' => 'https://precisionitsystem.onrender.com',
            'app.field_app_url' => 'https://pit-field.onrender.com',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('https://precisionitsystem.onrender.com/login', false);
        $response->assertSee('https://pit-field.onrender.com/login', false);
    }
}
