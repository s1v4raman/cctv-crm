<?php

namespace Tests\Feature;

use App\Models\EmployeeSalary;
use App\Models\User;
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
}
