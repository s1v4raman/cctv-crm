<?php

namespace Tests\Feature;

use App\Models\AmcContract;
use App\Models\AmcVisit;
use App\Models\InstallationJob;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\ServiceTicket;
use App\Models\SiteSurvey;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $customer;
    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->technician = User::factory()->create(['role' => 'technician']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('calendar.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('calendar.events'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_and_staff_can_access_calendar_page(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('calendar.index'));
        $response->assertOk();
        $response->assertSee('Calendar and Tasks');

        $this->actingAs($this->staff);
        $response = $this->get(route('calendar.index'));
        $response->assertOk();
        $response->assertSee('Calendar and Tasks');
    }

    public function test_customer_cannot_access_calendar(): void
    {
        $this->actingAs($this->customer);
        $response = $this->get(route('calendar.index'));
        $response->assertStatus(403);
    }

    public function test_calendar_aggregates_events_across_models(): void
    {
        $this->actingAs($this->admin);

        // 1. Lead & Site Survey
        $lead = Lead::create([
            'customer_name' => 'John Enterprise',
            'site_address'  => '123 Tech Park, Bangalore',
            'phone'         => '9876543210',
            'status'        => 'new',
        ]);
        $survey = SiteSurvey::create([
            'lead_id'                   => $lead->id,
            'surveyed_by'               => $this->technician->id,
            'survey_date'               => now()->toDateString(),
            'site_address'              => '123 Tech Park, Bangalore',
            'contact_phone'             => '9876543210',
            'camera_count_recommended'  => 8,
            'status'                    => 'pending',
        ]);

        // 2. Installation Job
        $quotation = Quotation::create([
            'lead_id'      => $lead->id,
            'quotation_no' => 'QT-20260918-0001',
            'status'       => 'accepted',
        ]);
        $job = InstallationJob::create([
            'quotation_id'           => $quotation->id,
            'job_no'                 => 'JOB-9999',
            'scheduled_date'         => now()->toDateString(),
            'assigned_technician_id' => $this->technician->id,
            'status'                 => 'scheduled',
            'installation_notes'     => 'Install 8 IP cameras and NVR',
        ]);

        // 3. AMC Routine Visit
        $contract = AmcContract::create([
            'lead_id'       => $lead->id,
            'contract_no'   => 'AMC-8888',
            'frequency'     => 'quarterly',
            'start_date'    => now()->startOfYear(),
            'end_date'      => now()->endOfYear(),
            'status'        => 'active',
            'value'         => 25000.00,
        ]);
        $visit = AmcVisit::create([
            'amc_contract_id'        => $contract->id,
            'assigned_technician_id' => $this->technician->id,
            'scheduled_date'         => now()->toDateString(),
            'status'                 => 'pending',
            'completion_notes'       => 'Quarterly sensor check',
        ]);

        // 4. Service Ticket
        $ticket = ServiceTicket::create([
            'ticket_no'              => 'TCK-7777',
            'lead_id'                => $lead->id,
            'assigned_technician_id' => $this->technician->id,
            'created_by_id'          => $this->admin->id,
            'title'                  => 'Main Gate Camera Offline',
            'issue_type'             => 'camera_offline',
            'priority'               => 'high',
            'status'                 => 'assigned',
            'scheduled_date'         => now()->toDateString(),
            'description'            => 'Video feed flickering intermittently',
        ]);

        // Test Index view with events
        $response = $this->get(route('calendar.index'));
        $response->assertOk();
        $response->assertSee('John Enterprise');

        // Test JSON API endpoint
        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();
        $jsonResponse = $this->getJson(route('calendar.events', ['start' => $start, 'end' => $end]));
        $jsonResponse->assertOk();

        $data = $jsonResponse->json();
        $this->assertCount(4, $data);

        $types = collect($data)->pluck('type')->toArray();
        $this->assertContains('survey', $types);
        $this->assertContains('job', $types);
        $this->assertContains('amc', $types);
        $this->assertContains('ticket', $types);

        // Verify structure of an event item
        $jobEvent = collect($data)->firstWhere('type', 'job');
        $this->assertStringContainsString('JOB-9999', $jobEvent['title']);
        $this->assertEquals('John Enterprise', $jobEvent['customer']);
        $this->assertEquals($this->technician->name, $jobEvent['tech']);
        $this->assertEquals('blue', $jobEvent['color']);
    }

    public function test_calendar_handles_soft_deleted_and_missing_project_tasks_safely(): void
    {
        $this->actingAs($this->admin);

        $project = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-TEST',
            'title'        => 'Test Deletable Project',
            'company_name' => 'Acme Inc',
            'site_address' => '100 Industrial Road',
            'status'       => 'active',
            'budget'       => 50000,
        ]);

        $task = \App\Models\ProjectTask::create([
            'project_id'   => $project->id,
            'phase_name'   => 'Phase 1',
            'title'        => 'Task Under Deleted Project',
            'priority'     => 'medium',
            'status'       => 'in_progress',
            'due_date'     => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'order_column' => 1,
        ]);

        // Soft-delete the project
        $project->delete();

        // Also add an orphan task whose project does not exist at all. The foreign key check is
        // deferred to commit, which never comes: the test transaction is rolled back.
        \Illuminate\Support\Facades\DB::statement('PRAGMA defer_foreign_keys = ON');
        \App\Models\ProjectTask::create([
            'project_id'   => 999999,
            'phase_name'   => 'Phase 2',
            'title'        => 'Task With Missing Project Record',
            'priority'     => 'high',
            'status'       => 'pending',
            'due_date'     => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'order_column' => 2,
        ]);

        $response = $this->get(route('calendar.index'));
        $response->assertOk();
        $response->assertSee('Task Under Deleted Project');
        $response->assertSee('Task With Missing Project Record');
    }

    public function test_technician_can_access_calendar_with_field_controls_while_worker_is_forbidden(): void
    {
        $techResponse = $this->actingAs($this->technician)->get(route('calendar.index'));
        $techResponse->assertOk();
        $techResponse->assertSee('Calendar and Tasks');
        $techResponse->assertSee('Field Work Orders');
        $techResponse->assertDontSee('Schedule Survey');

        $worker = User::factory()->create(['role' => 'worker']);
        $this->actingAs($worker)->get(route('calendar.index'))->assertForbidden();
        $this->actingAs($worker)->getJson(route('calendar.events'))->assertForbidden();
    }

    public function test_office_users_can_create_and_reassign_tasks_while_technicians_cannot(): void
    {
        $project = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-TASK-1',
            'title'        => 'Perimeter Camera Expansion',
            'company_name' => 'Apex Logistics',
            'site_address' => 'Dock A, Chennai',
            'status'       => 'active',
            'budget'       => 85000,
        ]);

        // Technician cannot create tasks
        $this->actingAs($this->technician)
            ->post(route('calendar.tasks.store'), [
                'project_id' => $project->id,
                'title'      => 'Unauthorized Tech Task',
                'priority'   => 'medium',
                'status'     => 'pending',
            ])
            ->assertForbidden();

        // Staff can create a task via calendar.tasks.store
        $createRes = $this->actingAs($this->staff)
            ->post(route('calendar.tasks.store'), [
                'project_id'      => $project->id,
                'phase_name'      => 'Cabling',
                'title'           => 'Pull Armored Cat6 To Gate 4',
                'description'     => 'Label both ends cleanly.',
                'assigned_to'     => $this->technician->id,
                'priority'        => 'high',
                'status'          => 'pending',
                'shift'           => 'Morning Shift',
                'location'        => 'Main Gate 4',
                'start_date'      => now()->toDateString(),
                'due_date'        => now()->addDay()->toDateString(),
                'estimated_hours' => 3.5,
            ]);
        $createRes->assertRedirect();

        $task = \App\Models\ProjectTask::where('title', 'Pull Armored Cat6 To Gate 4')->firstOrFail();
        $this->assertEquals($this->technician->id, $task->assigned_to);
        $this->assertEquals('Morning Shift', $task->shift);

        // Admin can reassign the task to another technician
        $secondTech = User::factory()->create(['role' => 'technician']);
        $this->actingAs($this->technician)
            ->put(route('calendar.tasks.assign', $task), ['assigned_to' => $secondTech->id])
            ->assertForbidden();

        $assignRes = $this->actingAs($this->admin)
            ->put(route('calendar.tasks.assign', $task), [
                'assigned_to' => $secondTech->id,
                'shift'       => 'Evening Shift',
                'location'    => 'North Loading Bay',
            ]);
        $assignRes->assertRedirect();

        $task->refresh();
        $this->assertEquals($secondTech->id, $task->assigned_to);
        $this->assertEquals('Evening Shift', $task->shift);
        $this->assertEquals('North Loading Bay', $task->location);
        $this->assertEquals('pending', $task->status);
    }

    public function test_assignee_can_accept_and_reject_assigned_task_and_others_cannot(): void
    {
        $project = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-TASK-2',
            'title'        => 'NVR Rack Consolidation',
            'company_name' => 'Apex Logistics',
            'site_address' => 'Server Room B',
            'status'       => 'active',
            'budget'       => 60000,
        ]);

        $task = \App\Models\ProjectTask::create([
            'project_id'   => $project->id,
            'phase_name'   => 'Configuration',
            'title'        => 'Configure 32CH RAID Array',
            'assigned_to'  => $this->technician->id,
            'priority'     => 'medium',
            'status'       => 'pending',
            'due_date'     => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'order_column' => 1,
        ]);

        $otherTech = User::factory()->create(['role' => 'technician']);
        $this->actingAs($otherTech)->post(route('calendar.tasks.accept', $task))->assertForbidden();
        $this->actingAs($otherTech)->post(route('calendar.tasks.reject', $task), ['rejection_reason' => 'Not mine'])->assertForbidden();

        // Assignee accepts task
        $this->actingAs($this->technician)->post(route('calendar.tasks.accept', $task))->assertRedirect();
        $this->assertEquals('in_progress', $task->fresh()->status);

        // Reject requires valid reason
        $this->actingAs($this->technician)
            ->post(route('calendar.tasks.reject', $task), ['rejection_reason' => 'no'])
            ->assertSessionHasErrors('rejection_reason');

        // Assignee rejects with reason
        $this->actingAs($this->technician)
            ->post(route('calendar.tasks.reject', $task), ['rejection_reason' => 'Access permit pending from security'])
            ->assertRedirect();

        $task->refresh();
        $this->assertEquals('rejected', $task->status);
        $this->assertEquals('Access permit pending from security', $task->rejection_reason);
        $this->assertEquals($this->technician->id, $task->rejected_by);
    }

    public function test_calendar_overall_tasks_tab_filters_correctly(): void
    {
        $project = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-FILTER',
            'title'        => 'Warehouse CCTV Grid',
            'company_name' => 'South Port Hub',
            'site_address' => 'Berth 7',
            'status'       => 'active',
            'budget'       => 120000,
        ]);

        \App\Models\ProjectTask::create([
            'project_id'   => $project->id,
            'phase_name'   => 'Cabling',
            'title'        => 'Match Target Conduit Task',
            'assigned_to'  => $this->technician->id,
            'priority'     => 'high',
            'status'       => 'pending',
            'due_date'     => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'order_column' => 1,
        ]);

        \App\Models\ProjectTask::create([
            'project_id'   => $project->id,
            'phase_name'   => 'Testing',
            'title'        => 'Unmatched Completed Task',
            'assigned_to'  => $this->staff->id,
            'priority'     => 'low',
            'status'       => 'completed',
            'due_date'     => now()->addDays(10)->toDateString(),
            'start_date'   => now()->addDays(10)->toDateString(),
            'order_column' => 2,
        ]);

        $response = $this->actingAs($this->admin)->get(route('calendar.index', [
            'tab'       => 'overall_tasks',
            'search'    => 'Conduit',
            'status'    => 'pending',
            'category'  => 'Cabling',
            'assignee'  => $this->technician->id,
            'from_date' => now()->subDay()->toDateString(),
            'to_date'   => now()->addDay()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('overallTasksCount', 1);
        $groupedTitles = collect($response->viewData('overallTasksGrouped'))
            ->flatten(1)
            ->pluck('title')
            ->all();
        $this->assertEquals(['Match Target Conduit Task'], $groupedTitles);
        $this->assertNotContains('Unmatched Completed Task', $groupedTitles);
    }

    public function test_only_admin_sees_view_edit_delete_controls_on_scheduled_tasks(): void
    {
        $project = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-CRUD',
            'title'        => 'Campus Perimeter Surveillance',
            'company_name' => 'Metro Campus',
            'site_address' => 'North Gate',
            'status'       => 'active',
            'budget'       => 85000,
        ]);

        $task = \App\Models\ProjectTask::create([
            'project_id'   => $project->id,
            'phase_name'   => 'Cabling',
            'title'        => 'Terminate Fiber Core',
            'assigned_to'  => $this->technician->id,
            'priority'     => 'high',
            'status'       => 'pending',
            'due_date'     => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'order_column' => 1,
        ]);

        $adminPage = $this->actingAs($this->admin)->get(route('calendar.index', ['tab' => 'overall_tasks']));
        $adminPage->assertOk()
            ->assertSee("open-create-task-modal", false)
            ->assertDontSee("openCreateTaskModal = true\" class=\"crm-btn-primary self-start", false)
            ->assertSee('data-bucket-filter="overdue"', false)
            ->assertSee('data-bucket-filter="today"', false)
            ->assertSee('data-bucket-filter="tomorrow"', false)
            ->assertSee('data-bucket-filter="this-week"', false)
            ->assertSee('data-bucket-filter="later"', false)
            ->assertSee('openViewTaskModal', false)
            ->assertSee('openEditTaskModal', false)
            ->assertSee('action="' . route('calendar.tasks.destroy', $task) . '"', false)
            ->assertSee('Edit Scheduled Task', false)
            ->assertSee('Task Details', false);

        $staffPage = $this->actingAs($this->staff)->get(route('calendar.index', ['tab' => 'overall_tasks']));
        $staffPage->assertOk()
            ->assertSee("open-create-task-modal", false)
            ->assertDontSee("openCreateTaskModal = true\" class=\"crm-btn-primary self-start", false)
            ->assertSee('data-bucket-filter="overdue"', false)
            ->assertSee('data-bucket-filter="later"', false)
            ->assertSee('openReassignModal', false)
            ->assertDontSee('openViewTaskModal', false)
            ->assertDontSee('openEditTaskModal', false)
            ->assertDontSee('action="' . route('calendar.tasks.destroy', $task) . '"', false)
            ->assertDontSee('Edit Scheduled Task', false);

        $techPage = $this->actingAs($this->technician)->get(route('calendar.index', ['tab' => 'my_tasks']));
        $techPage->assertOk()
            ->assertSee('data-bucket-filter="overdue"', false)
            ->assertSee('data-bucket-filter="later"', false)
            ->assertDontSee('openViewTaskModal', false)
            ->assertDontSee('openEditTaskModal', false)
            ->assertDontSee('action="' . route('calendar.tasks.destroy', $task) . '"', false);

        $adminEvents = $this->actingAs($this->admin)->getJson(route('calendar.events'))->assertOk()->json();
        $adminTaskEvent = collect($adminEvents)->firstWhere('id', 'task-' . $task->id);
        $this->assertNotNull($adminTaskEvent);
        $this->assertSame($task->id, $adminTaskEvent['task']['id'] ?? null);

        $staffEvents = $this->actingAs($this->staff)->getJson(route('calendar.events'))->assertOk()->json();
        $staffTaskEvent = collect($staffEvents)->firstWhere('id', 'task-' . $task->id);
        $this->assertNotNull($staffTaskEvent);
        $this->assertNull($staffTaskEvent['task'] ?? null);
    }

    public function test_only_admin_can_update_scheduled_task_from_calendar(): void
    {
        $projectA = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-UPD-A',
            'title'        => 'Project Alpha',
            'company_name' => 'Alpha Corp',
            'site_address' => 'Block A',
            'status'       => 'active',
            'budget'       => 50000,
        ]);

        $projectB = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-UPD-B',
            'title'        => 'Project Beta',
            'company_name' => 'Beta Corp',
            'site_address' => 'Block B',
            'status'       => 'active',
            'budget'       => 75000,
        ]);

        $task = \App\Models\ProjectTask::create([
            'project_id'      => $projectA->id,
            'phase_name'      => 'Cabling',
            'title'           => 'Initial Trunk Pull',
            'description'     => 'Initial scope',
            'assigned_to'     => $this->technician->id,
            'priority'        => 'low',
            'status'          => 'pending',
            'shift'           => 'Day Shift',
            'location'        => 'Ground Floor',
            'start_date'      => now()->toDateString(),
            'due_date'        => now()->addDay()->toDateString(),
            'estimated_hours' => 3.5,
            'order_column'    => 1,
        ]);

        $payload = [
            'project_id'      => $projectB->id,
            'title'           => 'Updated Backbone Termination',
            'phase_name'      => 'Testing',
            'description'     => 'Verify OTDR trace on all 12 cores',
            'assigned_to'     => $this->staff->id,
            'priority'        => 'urgent',
            'status'          => 'completed',
            'shift'           => 'Night Shift',
            'location'        => 'Data Hall B',
            'start_date'      => now()->toDateString(),
            'due_date'        => now()->addDays(2)->toDateString(),
            'estimated_hours' => 6.5,
            'redirect_tab'    => 'overall_tasks',
        ];

        $this->actingAs($this->staff)->put(route('calendar.tasks.update', $task), $payload)->assertForbidden();
        $this->actingAs($this->technician)->put(route('calendar.tasks.update', $task), $payload)->assertForbidden();
        $this->actingAs($this->customer)->put(route('calendar.tasks.update', $task), $payload)->assertForbidden();

        $this->assertEquals('Initial Trunk Pull', $task->fresh()->title);

        $invalidPayload = array_merge($payload, [
            'start_date' => now()->addDays(5)->toDateString(),
            'due_date'   => now()->addDays(2)->toDateString(),
        ]);
        $this->actingAs($this->admin)
            ->from(route('calendar.index', ['tab' => 'overall_tasks']))
            ->put(route('calendar.tasks.update', $task), $invalidPayload)
            ->assertSessionHasErrors('due_date');

        $this->actingAs($this->admin)
            ->put(route('calendar.tasks.update', $task), $payload)
            ->assertRedirect(route('calendar.index', ['tab' => 'overall_tasks']))
            ->assertSessionHas('status');

        $updated = $task->fresh();
        $this->assertSame($projectB->id, $updated->project_id);
        $this->assertSame('Updated Backbone Termination', $updated->title);
        $this->assertSame('Testing', $updated->phase_name);
        $this->assertSame('Verify OTDR trace on all 12 cores', $updated->description);
        $this->assertSame($this->staff->id, $updated->assigned_to);
        $this->assertSame('urgent', $updated->priority);
        $this->assertSame('completed', $updated->status);
        $this->assertSame('Night Shift', $updated->shift);
        $this->assertSame('Data Hall B', $updated->location);
        $this->assertNotNull($updated->completed_at);
        $this->assertSame($this->admin->id, $updated->completed_by);

        $this->assertDatabaseHas('project_audit_logs', [
            'auditable_type' => \App\Models\ProjectTask::class,
            'auditable_id'   => $task->id,
            'user_id'        => $this->admin->id,
            'action'         => 'updated_task',
        ]);
    }

    public function test_only_admin_can_delete_scheduled_task_from_calendar(): void
    {
        $project = \App\Models\Project::create([
            'project_code' => 'PRJ-CAL-DEL',
            'title'        => 'Depot Camera Retrofit',
            'company_name' => 'Metro Rail',
            'site_address' => 'Platform 4',
            'status'       => 'active',
            'budget'       => 95000,
        ]);

        $task = \App\Models\ProjectTask::create([
            'project_id'   => $project->id,
            'phase_name'   => 'Installation',
            'title'        => 'Mount Overhead Dome',
            'assigned_to'  => $this->technician->id,
            'priority'     => 'medium',
            'status'       => 'pending',
            'due_date'     => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'order_column' => 1,
        ]);

        $this->actingAs($this->staff)->delete(route('calendar.tasks.destroy', $task))->assertForbidden();
        $this->actingAs($this->technician)->delete(route('calendar.tasks.destroy', $task))->assertForbidden();
        $this->actingAs($this->customer)->delete(route('calendar.tasks.destroy', $task))->assertForbidden();

        $this->assertDatabaseHas('project_tasks', ['id' => $task->id]);

        $this->actingAs($this->admin)
            ->delete(route('calendar.tasks.destroy', $task), ['redirect_tab' => 'overall_tasks'])
            ->assertRedirect(route('calendar.index', ['tab' => 'overall_tasks']))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('project_tasks', ['id' => $task->id]);
        $this->assertDatabaseHas('project_audit_logs', [
            'auditable_type' => \App\Models\ProjectTask::class,
            'auditable_id'   => $task->id,
            'user_id'        => $this->admin->id,
            'action'         => 'deleted_task',
        ]);
    }
}
