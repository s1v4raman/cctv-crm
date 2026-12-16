<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IstTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_defaults_to_asia_kolkata_ist_timezone(): void
    {
        $this->assertSame('Asia/Kolkata', config('app.timezone'));
        $this->assertSame('Asia/Kolkata', date_default_timezone_get());
        $this->assertSame('Asia/Kolkata', now()->timezoneName);
    }

    public function test_technician_clock_in_records_and_displays_ist_time(): void
    {
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 16, 10, 0, 0, 'Asia/Kolkata'));
        $technician = User::factory()->create(['role' => 'technician']);

        $response = $this->actingAs($technician)->post(route('attendance.clock-in'));
        $response->assertRedirect();
        $response->assertSessionHas('status', 'Clocked in at 10:00 AM IST! Attendance recorded automatically.');

        $dashboard = $this->actingAs($technician)->get('/technician/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('10:00 AM IST', false);
    }

    public function test_admin_dashboard_renders_live_ist_clock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Asia/Kolkata', false);
        $response->assertSee('IST', false);
    }
}
