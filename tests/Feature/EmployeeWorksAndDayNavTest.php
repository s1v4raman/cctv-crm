<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\ServiceTicket;
use App\Models\SiteSurvey;
use App\Models\User;
use App\Models\WorkDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeWorksAndDayNavTest extends TestCase
{
    use RefreshDatabase;

    public function test_previous_and_next_day_nav_icons_render_on_attendance_and_employee_works(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $tech = User::factory()->create(['role' => 'technician']);

        foreach ([$admin, $staff, $tech] as $user) {
            $attRes = $this->actingAs($user)->get(route('attendance.index', ['tab' => 'daily']));
            $attRes->assertOk()
                ->assertSee('btn-day-nav')
                ->assertSee('aria-label="Previous day"', false)
                ->assertSee('aria-label="Next day"', false)
                ->assertSee('Employee Works');

            $worksRes = $this->actingAs($user)->get(route('employee.works.index'));
            $worksRes->assertOk()
                ->assertSee('btn-day-nav')
                ->assertSee('aria-label="Previous day"', false)
                ->assertSee('aria-label="Next day"', false);
        }

        $workerAtt = $this->actingAs($admin)->get(route('workers.attendance.index', ['view' => 'day']));
        $workerAtt->assertOk()
            ->assertSee('btn-day-nav')
            ->assertSee('aria-label="Previous Day"', false)
            ->assertSee('aria-label="Next Day"', false);
    }

    public function test_employee_works_page_shows_all_five_work_categories_for_admin_and_technician(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tech = User::factory()->create(['role' => 'technician', 'name' => 'Arun Tech']);
        $otherTech = User::factory()->create(['role' => 'technician', 'name' => 'Bala Tech']);

        $lead = Lead::create([
            'customer_name' => 'Apex Hospital',
            'phone' => '9876543210',
            'status' => 'new',
            'created_by' => $admin->id,
        ]);

        // 1. Service-based work
        ServiceTicket::create([
            'ticket_no' => 'TKT-9001',
            'lead_id' => $lead->id,
            'assigned_technician_id' => $tech->id,
            'created_by_id' => $admin->id,
            'title' => 'NVR Offline Issue',
            'description' => 'Check NVR power and HDD',
            'priority' => 'high',
            'status' => 'open',
            'scheduled_date' => now()->toDateString(),
        ]);

        // 2. Software work (Project + ProjectTask)
        $swProject = Project::create([
            'project_code' => 'PRJ-SW-01',
            'title' => 'Attendance Web Portal',
            'project_type' => 'software_web',
            'status' => 'in_progress',
            'lead_technician_id' => $tech->id,
            'assigned_to' => $tech->id,
            'created_by' => $admin->id,
            'start_date' => now()->toDateString(),
        ]);

        ProjectTask::create([
            'project_id' => $swProject->id,
            'title' => 'Build Employee Works API',
            'status' => 'in_progress',
            'assigned_to' => $tech->id,
            'due_date' => now()->toDateString(),
        ]);

        // 3. Daily work
        WorkDay::create([
            'project_id' => $swProject->id,
            'work_date' => now()->toDateString(),
            'logged_by' => $tech->id,
            'total_cabling_metres' => 120,
            'total_cameras_installed' => 4,
            'notes' => 'Completed rack termination',
        ]);

        // 4. Site survey
        SiteSurvey::create([
            'lead_id' => $lead->id,
            'surveyed_by' => $tech->id,
            'survey_date' => now()->toDateString(),
            'site_address' => 'Velappanchavadi Campus',
            'status' => 'completed',
        ]);

        // Other tech's ticket (should NOT show when logged in as $tech)
        ServiceTicket::create([
            'ticket_no' => 'TKT-9002',
            'lead_id' => $lead->id,
            'assigned_technician_id' => $otherTech->id,
            'created_by_id' => $admin->id,
            'title' => 'Other Tech Ticket',
            'description' => 'Check camera feed',
            'priority' => 'low',
            'status' => 'open',
            'scheduled_date' => now()->toDateString(),
        ]);

        // Admin sees everything
        $adminRes = $this->actingAs($admin)->get(route('employee.works.index'));
        $adminRes->assertOk()
            ->assertSee('TKT-9001')
            ->assertSee('TKT-9002')
            ->assertSee('Completed rack termination')
            ->assertSee('Velappanchavadi Campus')
            ->assertSee('Attendance Web Portal')
            ->assertSee('Build Employee Works API');

        // Technician sees only their own work
        $techRes = $this->actingAs($tech)->get(route('employee.works.index'));
        $techRes->assertOk()
            ->assertSee('TKT-9001')
            ->assertDontSee('TKT-9002')
            ->assertSee('Attendance Web Portal');
    }
}
