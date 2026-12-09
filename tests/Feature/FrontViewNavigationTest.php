<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontViewNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_pages_show_return_to_frontview_link_below_sign_in_button_only(): void
    {
        $adminHost = 'http://admin.localhost:8001';

        foreach (['/login', '/staff/login', '/admin/login', '/field/login'] as $path) {
            $this->get($adminHost . $path)
                ->assertOk()
                ->assertSee('id="login-frontview-link"', false)
                ->assertSee('href="' . $adminHost . '"', false)
                ->assertSee('Return to Front View Webpage')
                ->assertDontSee('id="login-header-frontview-link"', false);
        }

        // Non-login auth screens do not show the extra login frontview navigation link
        $this->get($adminHost . '/forgot-password')
            ->assertOk()
            ->assertDontSee('id="auth-frontview-link"', false)
            ->assertDontSee('id="login-frontview-link"', false);
    }

    public function test_locked_admin_and_technician_servers_render_frontview_link_on_login_only(): void
    {
        config(['app.login_portal' => 'admin']);
        $this->get('http://admin.localhost:8001/login')
            ->assertOk()
            ->assertSee('id="login-frontview-link"', false)
            ->assertSee('href="http://admin.localhost:8001"', false)
            ->assertDontSee('id="login-header-frontview-link"', false);

        config(['app.login_portal' => 'technician']);
        $this->get('http://technician.localhost:8002/login')
            ->assertOk()
            ->assertSee('id="login-frontview-link"', false)
            ->assertSee('href="http://technician.localhost:8002"', false)
            ->assertDontSee('id="login-header-frontview-link"', false);
    }

    public function test_after_login_pages_do_not_show_frontview_button_in_sidebar_or_header_for_all_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $technician = User::factory()->create(['role' => 'technician']);
        $other = User::factory()->create(['role' => 'worker']);

        $cases = [
            [$admin, 'http://admin.localhost:8001/dashboard'],
            [$staff, 'http://admin.localhost:8001/dashboard'],
            [$technician, 'http://technician.localhost:8002/technician/dashboard'],
            [$other, 'http://admin.localhost:8001/profile'],
        ];

        foreach ($cases as [$user, $pageUrl]) {
            $this->actingAs($user)->get($pageUrl)
                ->assertOk()
                ->assertDontSee('id="sidebar-frontview-link"', false)
                ->assertDontSee('id="header-frontview-link"', false)
                ->assertDontSee('id="user-menu-frontview-link"', false);
        }
    }

    public function test_frontview_navbar_buttons_share_uniform_height_classes_for_all_users(): void
    {
        // Guest view on admin.localhost:8001 and technician.localhost:8002
        foreach (['http://admin.localhost:8001/', 'http://technician.localhost:8002/'] as $frontUrl) {
            $this->get($frontUrl)
                ->assertOk()
                ->assertSee('id="navbar-search-btn"', false)
                ->assertSee('id="theme-toggle"', false)
                ->assertSee('id="userDropdownGuestBtn"', false)
                ->assertSee('id="navbar-get-in-touch-btn"', false)
                ->assertSee('id="navbar-mobile-menu-btn"', false)
                ->assertSee('.front-nav-btn', false);
        }

        // Authenticated user views (admin, staff, technician)
        foreach (['admin', 'staff', 'technician'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $frontUrl = $role === 'technician' ? 'http://technician.localhost:8002/' : 'http://admin.localhost:8001/';

            $this->actingAs($user)->get($frontUrl)
                ->assertOk()
                ->assertSee('id="navbar-search-btn"', false)
                ->assertSee('id="theme-toggle"', false)
                ->assertSee('id="userDropdownBtn"', false)
                ->assertSee('id="navbar-get-in-touch-btn"', false)
                ->assertSee('id="navbar-mobile-menu-btn"', false);
        }
    }

    public function test_frontview_guest_portal_login_card_shows_technician_worker_erp_only_on_technician_portal(): void
    {
        foreach ([
            ['url' => 'http://technician.localhost:8002/', 'portal' => null],
            ['url' => 'http://technician.localhost:8002/', 'portal' => 'technician'],
        ] as $case) {
            config(['app.login_portal' => $case['portal']]);

            $this->get($case['url'])
                ->assertOk()
                ->assertSee('id="welcome-portal-login-card"', false)
                ->assertSee('Field &amp; Worker Access', false)
                ->assertSee('Technician &amp; Worker ERP', false)
                ->assertSee('Technician &amp; worker operations login', false)
                ->assertDontSee('Staff &amp; Admin ERP', false)
                ->assertDontSee('Internal operations login', false);
        }

        foreach ([
            ['url' => 'http://admin.localhost:8001/', 'portal' => null],
            ['url' => 'http://admin.localhost:8001/', 'portal' => 'admin'],
            ['url' => 'http://127.0.0.1:8000/', 'portal' => null],
        ] as $case) {
            config(['app.login_portal' => $case['portal']]);

            $this->get($case['url'])
                ->assertOk()
                ->assertSee('id="welcome-portal-login-card"', false)
                ->assertSee('Internal Access')
                ->assertSee('Staff &amp; Admin ERP', false)
                ->assertSee('Internal operations login')
                ->assertDontSee('Technician &amp; Worker ERP', false)
                ->assertDontSee('Technician &amp; worker operations login', false);
        }
    }

    public function test_forgot_password_page_uses_dark_navy_left_panel_and_operations_erp_logo_only_on_forgot_password(): void
    {
        foreach ([
            'http://technician.localhost:8002/forgot-password',
            'http://admin.localhost:8001/forgot-password',
            'http://127.0.0.1:8000/forgot-password',
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="forgot-left-panel"', false)
                ->assertSee('#121e3c', false)
                ->assertSee('logo-dark.png', false)
                ->assertSee('id="forgot-brand-logo"', false)
                ->assertSee('id="forgot-brand-badge"', false)
                ->assertSee('Operations ERP')
                ->assertDontSee('<span role="img" aria-label="Precision IT Systems"', false);
        }

        // Only forgot-password receives this design; reset-password keeps its existing layout
        $this->get('http://technician.localhost:8002/reset-password/sample-token')
            ->assertOk()
            ->assertDontSee('id="forgot-left-panel"', false)
            ->assertDontSee('id="forgot-brand-badge"', false);
    }
}
