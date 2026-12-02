<?php

namespace Tests\Feature;

use App\Models\EmployeeAttendance;
use App\Models\EmployeeSalary;
use App\Models\Payroll;
use App\Models\User;
use App\Models\Worker;
use App\Services\HeaderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeSalaryStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_salary_page_allows_decimals_auto_splits_monthly_cost_and_saves_optional_kyc(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tech = User::factory()->create(['role' => 'technician', 'name' => 'Karthik', 'email' => 'karthik@example.com']);

        // 1. Page renders decimal step="0.01" and new payment/contact fields
        $indexRes = $this->actingAs($admin)->get(route('finance.salaries.index'));
        $indexRes->assertOk()
            ->assertSee('step="0.01"', false)
            ->assertSee('Mobile Number')
            ->assertSee('Email ID')
            ->assertSee('Aadhaar Number')
            ->assertSee('PAN Number')
            ->assertSee('Bank Branch');

        // 2. Save decimal monthly salary with optional email & aadhaar omitted
        $res1 = $this->actingAs($admin)->post(route('finance.salaries.update', $tech), [
            'base_salary_monthly' => 35250.75,
            'travel_allowance' => 500.50,
            'deductions' => 100.25,
            'payment_method' => 'bank_transfer',
            'mobile_number' => '9876543210',
            'bank_name' => 'HDFC Bank',
            'bank_account_number' => '50200012345678',
            'bank_ifsc' => 'hdfc0000136',
            'email' => '',
            'aadhaar_number' => '',
        ]);
        $res1->assertRedirect();

        $salary = EmployeeSalary::where('user_id', $tech->id)->firstOrFail();
        $this->assertEquals(35250.75, (float) $salary->base_salary_monthly);
        $this->assertEquals(round(35250.75 / 26, 2), (float) $salary->daily_rate);
        $this->assertEquals(round($salary->daily_rate * 6, 2), (float) $salary->weekly_rate);
        $this->assertEquals('9876543210', $salary->mobile_number);
        $this->assertEquals('50200012345678', $salary->bank_account_number);
        $this->assertEquals('HDFC0000136', $salary->bank_ifsc);
        $this->assertNull($salary->email);
        $this->assertNull($salary->aadhaar_number);

        // 3. Update with optional email, aadhaar, pan, and branch
        $res2 = $this->actingAs($admin)->post(route('finance.salaries.update', $tech), [
            'base_salary_monthly' => 28500,
            'payment_method' => 'upi',
            'upi_id' => 'karthik@okhdfcbank',
            'mobile_number' => '9876543210',
            'email' => 'karthik.pay@example.com',
            'aadhaar_number' => '1234 5678 9012',
            'pan_number' => 'abcde1234f',
            'bank_branch' => 'Guindy',
        ]);
        $res2->assertRedirect();

        $salary->refresh();
        $this->assertEquals('karthik.pay@example.com', $salary->email);
        $this->assertEquals('123456789012', $salary->aadhaar_number);
        $this->assertEquals('ABCDE1234F', $salary->pan_number);
        $this->assertEquals('Guindy', $salary->bank_branch);
    }

    public function test_salary_page_supports_view_edit_delete_and_add_employee_bio_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tech = User::factory()->create(['role' => 'technician', 'name' => 'Suresh', 'email' => 'suresh@example.com']);

        $this->actingAs($admin)->get(route('finance.salaries.index'))
            ->assertOk()
            ->assertSee('Add Employee Bio Data')
            ->assertSee('View')
            ->assertSee('Edit');

        $bioRes = $this->actingAs($admin)->post(route('finance.salaries.bio-data'), [
            'user_id' => $tech->id,
            'employee_name' => 'Suresh Kumar',
            'mobile_number' => '9876501234',
            'email' => 'suresh.bio@gmail.com',
            'aadhaar_number' => '1111 2222 3333',
            'pan_number' => 'ABCDE1234F',
            'bank_name' => 'SBI',
            'bank_account_number' => '12345678901',
            'bank_ifsc' => 'sbin0001234',
            'bank_branch' => 'Chennai',
            'payment_method' => 'bank_transfer',
        ]);
        $bioRes->assertRedirect();

        $this->actingAs($admin)->get(route('finance.salaries.index'))
            ->assertOk()
            ->assertSee('Delete');

        $tech->refresh();
        $this->assertEquals('Suresh Kumar', $tech->name);
        $salary = EmployeeSalary::where('user_id', $tech->id)->firstOrFail();
        $this->assertEquals('9876501234', $salary->mobile_number);
        $this->assertEquals('111122223333', $salary->aadhaar_number);
        $this->assertEquals('12345678901', $salary->bank_account_number);
        $this->assertEquals('SBIN0001234', $salary->bank_ifsc);

        $delRes = $this->actingAs($admin)->delete(route('finance.salaries.destroy', $tech));
        $delRes->assertRedirect();
        $this->assertDatabaseMissing('employee_salaries', ['user_id' => $tech->id]);
    }

    public function test_admin_and_technician_can_one_click_clock_in_without_site_or_work_output_buttons(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Boss']);
        $tech = User::factory()->create(['role' => 'technician', 'name' => 'Tech Arun']);

        $this->actingAs($tech)->get(route('technician.dashboard'))
            ->assertOk()
            ->assertSee('Clock In')
            ->assertSee(route('attendance.clock-in'), false)
            ->assertDontSee('Add Site Location')
            ->assertDontSee('Log Worker Attendance')
            ->assertDontSee('Crew Attendance')
            ->assertDontSee('Punch Crew')
            ->assertDontSee('Punch Attendance');

        $this->actingAs($tech)->post(route('attendance.clock-in'))->assertRedirect();
        $this->actingAs($admin)->post(route('attendance.clock-in'))->assertRedirect();

        $attendanceTable = (new EmployeeAttendance())->getTable();
        $this->assertDatabaseHas($attendanceTable, [
            'user_id' => $tech->id,
            'approval_status' => 'approved',
            'status' => 'present',
        ]);
        $this->assertDatabaseHas($attendanceTable, [
            'user_id' => $admin->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($admin)->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Tech Arun')
            ->assertSee('Admin Boss');
    }

    public function test_staff_can_submit_employee_and_worker_bio_data_for_admin_approval_with_notifications_and_technician_is_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Boss']);
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Meena']);
        $tech = User::factory()->create(['role' => 'technician', 'name' => 'Tech Ravi']);

        // Technician cannot access Staff Bio Data or Salaries
        $this->actingAs($tech)->get(route('staff.bio-data.index'))->assertForbidden();
        $this->actingAs($tech)->post(route('staff.bio-data.employee.store'), ['employee_name' => 'X'])->assertForbidden();
        $this->actingAs($tech)->post(route('staff.bio-data.worker.store'), ['name' => 'Y'])->assertForbidden();
        $this->actingAs($tech)->get(route('finance.salaries.index'))->assertForbidden();

        // Staff cannot access Salary Cost pages or set salaries
        $this->actingAs($staff)->get(route('finance.salaries.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('finance.salaries.update', $tech), ['base_salary_monthly' => 25000])->assertForbidden();

        // Staff can open Staff Bio Data page (no salary cost fields)
        $this->actingAs($staff)->get(route('staff.bio-data.index'))
            ->assertOk()
            ->assertSee('Add Employee Bio Data')
            ->assertSee('Add Daily Worker Bio Data')
            ->assertDontSee('Base Monthly Salary');

        // 1. Staff submits new Employee Bio Data with all 16 ordered fields
        $this->actingAs($staff)->post(route('staff.bio-data.employee.store'), [
            'employee_name'       => 'Prakash New',
            'role'                => 'technician',
            'employee_code'       => 'EMP-101',
            'designation'         => 'Senior Technician',
            'dob'                 => '1995-05-14',
            'gender'              => 'Male',
            'marital_status'      => 'Married',
            'religion'            => 'Hindu',
            'blood_group'         => 'O+',
            'aadhaar_number'      => '2222 3333 4444',
            'pan_number'          => 'ABCDE5678G',
            'bank_name'           => 'ICICI',
            'bank_account_number' => '998877665544',
            'bank_ifsc'           => 'icic0000123',
            'address'             => '12 Anna Nagar, Chennai',
            'email'               => 'prakash@gmail.com',
            'mobile_number'       => '9876543211',
        ])->assertRedirect();

        $newEmp = User::where('name', 'Prakash New')->firstOrFail();
        $empSal = EmployeeSalary::where('user_id', $newEmp->id)->firstOrFail();
        $this->assertEquals('pending', $empSal->bio_approval_status);
        $this->assertEquals($staff->id, $empSal->submitted_by);
        $this->assertEquals('EMP-101', $empSal->employee_code);
        $this->assertEquals('Senior Technician', $empSal->designation);
        $this->assertEquals('1995-05-14', $empSal->dob?->format('Y-m-d'));
        $this->assertEquals('Male', $empSal->gender);
        $this->assertEquals('Married', $empSal->marital_status);
        $this->assertEquals('Hindu', $empSal->religion);
        $this->assertEquals('O+', $empSal->blood_group);
        $this->assertEquals('12 Anna Nagar, Chennai', $empSal->address);

        // 2. Staff submits new Daily Worker Bio Data with all 16 ordered fields
        $this->actingAs($staff)->post(route('staff.bio-data.worker.store'), [
            'name'                => 'Murugan Worker',
            'employee_code'       => 'WRK-201',
            'designation'         => 'Cable Helper',
            'dob'                 => '1992-08-20',
            'gender'              => 'Male',
            'marital_status'      => 'Single',
            'religion'            => 'Hindu',
            'blood_group'         => 'B+',
            'aadhaar_number'      => '5555 6666 7777',
            'pan_number'          => 'XYZAB1234C',
            'bank_name'           => 'IOB',
            'bank_account_number' => '445566778899',
            'bank_ifsc'           => 'ioba0000456',
            'address'             => 'Madurai',
            'email'               => 'murugan@gmail.com',
            'phone'               => '9123456789',
        ])->assertRedirect();

        $worker = Worker::where('name', 'Murugan Worker')->firstOrFail();
        $this->assertEquals('pending', $worker->registration_status);
        $this->assertEquals($staff->id, $worker->created_by);
        $this->assertEquals('WRK-201', $worker->employee_code);
        $this->assertEquals('Cable Helper', $worker->designation);
        $this->assertEquals('1992-08-20', $worker->dob?->format('Y-m-d'));
        $this->assertEquals('B+', $worker->blood_group);

        // Admin receives bell notifications for both submissions
        $adminNotifs = HeaderNotificationService::getNotificationsForUser($admin);
        $titles = collect($adminNotifs['items'])->pluck('title')->implode(' | ');
        $this->assertStringContainsString('Prakash New', $titles);
        $this->assertStringContainsString('Murugan Worker', $titles);

        // Admin accepts Employee Bio Data and sets salary
        $this->actingAs($admin)->patch(route('finance.salaries.approve-bio', $newEmp))->assertRedirect();
        $empSal->refresh();
        $this->assertEquals('approved', $empSal->bio_approval_status);

        $this->actingAs($admin)->post(route('finance.salaries.update', $newEmp), [
            'base_salary_monthly' => 24000,
            'payment_method'      => 'bank_transfer',
        ])->assertRedirect();
        $empSal->refresh();
        $this->assertEquals(24000.00, (float) $empSal->base_salary_monthly);

        // Admin rejects Worker Bio Data with reason
        $this->actingAs($admin)->delete(route('workers.reject', $worker), [
            'rejection_reason' => 'Invalid Aadhaar photo',
        ])->assertRedirect();
        $worker->refresh();
        $this->assertEquals('rejected', $worker->registration_status);
        $this->assertEquals('Invalid Aadhaar photo', $worker->rejection_reason);

        // Staff receives decision notifications in bell
        $staffNotifs = HeaderNotificationService::getNotificationsForUser($staff);
        $staffTitles = collect($staffNotifs['items'])->pluck('title')->implode(' | ');
        $this->assertStringContainsString('Prakash New', $staffTitles);
        $this->assertStringContainsString('Murugan Worker', $staffTitles);
    }

    public function test_payroll_supports_view_edit_delete_and_payslip_download_pdf_has_contrast(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $emp = User::factory()->create(['role' => 'staff', 'name' => 'Sivaraman']);

        $payroll = Payroll::create([
            'payroll_number' => 'PAY-202612-999',
            'user_id'        => $emp->id,
            'period_type'    => 'monthly',
            'period_start'   => now()->startOfMonth()->toDateString(),
            'period_end'     => now()->endOfMonth()->toDateString(),
            'working_days'   => 26,
            'present_days'   => 24,
            'basic_pay'      => 24000,
            'overtime_pay'   => 500,
            'allowances'     => 1000,
            'deductions'     => 200,
            'net_salary'     => 25300,
            'status'         => 'draft',
            'created_by'     => $admin->id,
        ]);

        // List page shows View, Edit, Delete
        $this->actingAs($admin)->get(route('finance.payroll.index', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('View')
            ->assertSee('Edit')
            ->assertSee('Delete');

        // Payslip show page renders Download PDF with explicit high-contrast styling
        $this->actingAs($admin)->get(route('finance.payroll.show', $payroll))
            ->assertOk()
            ->assertSee('Download PDF')
            ->assertSee('background-color: #1e293b !important; color: #ffffff !important;', false);

        // Edit payroll recalculates net_salary
        $this->actingAs($admin)->put(route('finance.payroll.update', $payroll), [
            'basic_pay'    => 25000,
            'overtime_pay' => 1000,
            'allowances'   => 500,
            'deductions'   => 300,
            'present_days' => 25,
            'notes'        => 'Adjusted overtime',
        ])->assertRedirect();

        $payroll->refresh();
        $this->assertEquals(26200.00, (float) $payroll->net_salary);
        $this->assertEquals('Adjusted overtime', $payroll->notes);

        // Delete payroll removes record
        $this->actingAs($admin)->delete(route('finance.payroll.destroy', $payroll))->assertRedirect();
        $this->assertDatabaseMissing('payrolls', ['id' => $payroll->id]);
    }

    public function test_bio_data_enforces_format_rules_and_rejects_duplicates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);

        // 1. Format rules rejected for Employee Bio Data
        $this->actingAs($staff)->post(route('staff.bio-data.employee.store'), [
            'employee_name'  => 'Valid Name',
            'aadhaar_number' => '12345',
            'pan_number'     => 'INVALID',
            'email'          => 'user@yahoo.com',
            'mobile_number'  => '98765',
        ])->assertSessionHasErrors(['aadhaar_number', 'pan_number', 'email', 'mobile_number']);

        // 2. Format rules rejected for Worker Bio Data
        $this->actingAs($staff)->post(route('staff.bio-data.worker.store'), [
            'name'           => 'Valid Worker',
            'aadhaar_number' => '12345678901',
            'pan_number'     => '12345ABCDE',
            'email'          => 'worker@outlook.com',
            'phone'          => '987654321',
        ])->assertSessionHasErrors(['aadhaar_number', 'pan_number', 'email', 'phone']);

        // 3. Create valid Employee Bio Data
        $this->actingAs($staff)->post(route('staff.bio-data.employee.store'), [
            'employee_name'       => 'Karthik Raj',
            'employee_code'       => 'EMP-500',
            'aadhaar_number'      => '847484484738',
            'pan_number'          => 'VKKOO6654K',
            'bank_name'           => 'HDFC',
            'bank_account_number' => '501000998877',
            'bank_ifsc'           => 'HDFC0001122',
            'email'               => 'karthikraj@gmail.com',
            'mobile_number'       => '6888866543',
        ])->assertSessionHasNoErrors()->assertRedirect();

        // 4. Duplicate values rejected when adding a Worker with any repeated unique field
        $this->actingAs($staff)->post(route('staff.bio-data.worker.store'), [
            'name'                => 'karthik raj',
            'employee_code'       => 'emp-500',
            'aadhaar_number'      => '847484484738',
            'pan_number'          => 'vkkoo6654k',
            'bank_account_number' => '501000998877',
            'bank_ifsc'           => 'hdfc0001122',
            'email'               => 'KARTHIKRAJ@GMAIL.COM',
            'phone'               => '6888866543',
        ])->assertSessionHasErrors([
            'name',
            'employee_code',
            'aadhaar_number',
            'pan_number',
            'bank_account_number',
            'bank_ifsc',
            'email',
            'phone',
        ]);

        // 5. Existing worker dropdown is rendered and updating an existing worker via worker_id succeeds
        $existingWorker = Worker::create([
            'name'                => 'Babu Worker',
            'phone'               => '9988776655',
            'registration_status' => 'approved',
            'is_active'           => true,
        ]);

        $this->actingAs($staff)->get(route('staff.bio-data.index'))
            ->assertOk()
            ->assertSee('Existing Worker (or leave blank for new)')
            ->assertSee('Babu Worker (9988776655)');

        $this->actingAs($staff)->post(route('staff.bio-data.worker.store'), [
            'worker_id'      => $existingWorker->id,
            'name'           => 'Babu Worker',
            'employee_code'  => 'WRK-900',
            'aadhaar_number' => '998877665544',
            'pan_number'     => 'ABCDE9988K',
            'email'          => 'babuworker@gmail.com',
            'phone'          => '9988776655',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $existingWorker->refresh();
        $this->assertEquals('WRK-900', $existingWorker->employee_code);
        $this->assertEquals('998877665544', $existingWorker->aadhaar_number);
    }
}
