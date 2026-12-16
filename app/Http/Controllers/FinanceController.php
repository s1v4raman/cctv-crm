<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\EmployeeSalary;
use App\Models\ExpenseClaim;
use App\Models\NotificationLog;
use App\Models\Payroll;
use App\Models\User;
use App\Models\Worker;
use App\Services\BioDataValidationService;
use App\Services\HeaderNotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Employee Salary Master Configuration.
     */
    public function salaries(Request $request): View
    {
        $roleFilter = $request->input('role');
        $search = trim((string) $request->input('search', ''));

        $query = User::whereIn('role', ['admin', 'staff', 'technician'])
            ->with('salaryStructure')
            ->orderBy('name');

        if ($roleFilter && in_array($roleFilter, ['admin', 'staff', 'technician'])) {
            $query->where('role', $roleFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('email', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }

        $employees = $query->paginate(15)->withQueryString();

        // Macro financial KPIs
        $allInternal = User::whereIn('role', ['admin', 'staff', 'technician'])->with('salaryStructure')->get();
        $totalMonthlyPayroll = $allInternal->sum(fn($e) => (float) ($e->salaryStructure?->base_salary_monthly ?? 0));
        $totalWeeklyPayroll  = $allInternal->sum(fn($e) => (float) ($e->salaryStructure?->weekly_rate ?? ($e->salaryStructure?->base_salary_monthly ? $e->salaryStructure->base_salary_monthly / 4.33 : 0)));
        $totalDailyPayroll   = $allInternal->sum(fn($e) => (float) ($e->salaryStructure?->daily_rate ?? ($e->salaryStructure?->base_salary_monthly ? $e->salaryStructure->base_salary_monthly / 26 : 0)));
        $configuredCount     = $allInternal->filter(fn($e) => $e->salaryStructure && $e->salaryStructure->base_salary_monthly > 0)->count();
        $avgMonthlySalary    = $configuredCount > 0 ? round($totalMonthlyPayroll / $configuredCount, 2) : 0;

        // Current month's approved travel/work allowances per staff member
        $cMonthStart = now()->startOfMonth();
        $cMonthEnd   = now()->endOfMonth();
        $monthlyApprovedClaims = ExpenseClaim::whereIn('status', ['approved', 'paid'])
            ->whereBetween('expense_date', [$cMonthStart, $cMonthEnd])
            ->selectRaw('user_id, sum(amount) as total_amount')
            ->groupBy('user_id')
            ->pluck('total_amount', 'user_id');

        return view('finance.salaries', compact(
            'employees',
            'allInternal',
            'roleFilter',
            'search',
            'totalMonthlyPayroll',
            'totalWeeklyPayroll',
            'totalDailyPayroll',
            'configuredCount',
            'avgMonthlySalary',
            'monthlyApprovedClaims'
        ));
    }

    /**
     * Save or update employee salary structure.
     */
    public function updateSalary(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'base_salary_monthly'  => ['required', 'numeric', 'min:0'],
            'daily_rate'           => ['nullable', 'numeric', 'min:0'],
            'weekly_rate'          => ['nullable', 'numeric', 'min:0'],
            'hourly_rate'          => ['nullable', 'numeric', 'min:0'],
            'overtime_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'travel_allowance'     => ['nullable', 'numeric', 'min:0'],
            'special_allowance'    => ['nullable', 'numeric', 'min:0'],
            'deductions'           => ['nullable', 'numeric', 'min:0'],
            'payment_method'       => ['required', 'in:bank_transfer,upi,cash,cheque'],
            'bank_name'            => ['nullable', 'string', 'max:100'],
            'bank_account_number'  => ['nullable', 'string', 'max:50'],
            'bank_ifsc'            => ['nullable', 'string', 'max:30'],
            'bank_branch'          => ['nullable', 'string', 'max:120'],
            'upi_id'               => ['nullable', 'string', 'max:100'],
            'mobile_number'        => ['nullable', 'string', 'max:30'],
            'email'                => ['nullable', 'email', 'max:255'],
            'aadhaar_number'       => ['nullable', 'string', 'max:20'],
            'pan_number'           => ['nullable', 'string', 'max:20'],
            'notes'                => ['nullable', 'string', 'max:500'],
        ]);

        $salary = EmployeeSalary::firstOrNew(['user_id' => $user->id]);
        $salary->fill([
            'base_salary_monthly'  => round((float) $validated['base_salary_monthly'], 2),
            'daily_rate'           => round((float) ($validated['daily_rate'] ?? 0), 2),
            'weekly_rate'          => round((float) ($validated['weekly_rate'] ?? 0), 2),
            'hourly_rate'          => round((float) ($validated['hourly_rate'] ?? 0), 2),
            'overtime_hourly_rate' => round((float) ($validated['overtime_hourly_rate'] ?? 0), 2),
            'travel_allowance'     => round((float) ($validated['travel_allowance'] ?? 0), 2),
            'special_allowance'    => round((float) ($validated['special_allowance'] ?? 0), 2),
            'deductions'           => round((float) ($validated['deductions'] ?? 0), 2),
            'payment_method'       => $validated['payment_method'],
            'bank_name'            => $validated['bank_name'] ?? null,
            'bank_account_number'  => $validated['bank_account_number'] ?? null,
            'bank_ifsc'            => !empty($validated['bank_ifsc']) ? strtoupper(trim((string) $validated['bank_ifsc'])) : null,
            'bank_branch'          => $validated['bank_branch'] ?? null,
            'upi_id'               => $validated['upi_id'] ?? null,
            'mobile_number'        => $validated['mobile_number'] ?? null,
            'email'                => $validated['email'] ?? null,
            'aadhaar_number'       => !empty($validated['aadhaar_number']) ? preg_replace('/\s+/', '', (string) $validated['aadhaar_number']) : null,
            'pan_number'           => !empty($validated['pan_number']) ? strtoupper(trim((string) $validated['pan_number'])) : null,
            'notes'                => $validated['notes'] ?? null,
        ]);

        // Auto derive missing rates (daily = monthly/26, weekly = daily*6, etc.)
        $salary->autoDeriveRates();
        $salary->save();

        return back()->with('status', "âœ… Salary structure configured for {$user->name}. Daily: â‚¹{$salary->daily_rate}, Weekly: â‚¹{$salary->weekly_rate}.");
    }

    /**
     * Staff & Office Bio Data Hub (Employee Bio Data + Daily Worker Bio Data, no salary costs).
     */
    public function staffBioData(): View
    {
        abort_unless(Auth::user()->isOffice(), 403);

        $employees = User::whereIn('role', ['admin', 'staff', 'technician'])
            ->with(['salaryStructure.submittedBy', 'salaryStructure.approvedBy'])
            ->orderBy('name')
            ->get();

        $workers = Worker::with(['creator', 'approver'])
            ->latest()
            ->get();

        return view('staff.bio-data', compact('employees', 'workers'));
    }

    /**
     * Add or update Employee Bio Data (name, mobile, email, Aadhaar, PAN, bank account, UPI)
     * without overwriting existing salary rates. Staff submissions require Admin approval.
     */
    public function saveBioData(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->isOffice(), 403);

        $validated = $request->validate([
            'user_id'             => ['nullable', 'exists:users,id'],
            'employee_name'       => ['required_without:user_id', 'nullable', 'string', 'max:255'],
            'role'                => ['nullable', 'in:staff,technician'],
            'employee_code'       => ['nullable', 'string', 'max:50'],
            'designation'         => ['nullable', 'string', 'max:100'],
            'dob'                 => ['nullable', 'date'],
            'gender'              => ['nullable', 'string', 'max:20'],
            'marital_status'      => ['nullable', 'string', 'max:20'],
            'religion'            => ['nullable', 'string', 'max:60'],
            'blood_group'         => ['nullable', 'string', 'max:15'],
            'mobile_number'       => ['nullable', 'string', 'max:30'],
            'email'               => ['nullable', 'email', 'max:255'],
            'aadhaar_number'      => ['nullable', 'string', 'max:20'],
            'pan_number'          => ['nullable', 'string', 'max:20'],
            'payment_method'      => ['nullable', 'in:bank_transfer,upi,cash,cheque'],
            'bank_name'           => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_ifsc'           => ['nullable', 'string', 'max:30'],
            'bank_branch'         => ['nullable', 'string', 'max:120'],
            'address'             => ['nullable', 'string', 'max:500'],
            'upi_id'              => ['nullable', 'string', 'max:100'],
            'notes'               => ['nullable', 'string', 'max:500'],
        ]);

        $validated = BioDataValidationService::validateAndNormalize(
            $validated,
            'employee_name',
            'mobile_number',
            !empty($validated['user_id']) ? (int) $validated['user_id'] : null,
            null
        );

        if (!empty($validated['user_id'])) {
            $user = User::findOrFail($validated['user_id']);
            if (!empty($validated['employee_name'])) {
                $user->name = trim($validated['employee_name']);
            }
            if ($user->isDirty()) {
                $user->save();
            }
        } else {
            $name = trim((string) $validated['employee_name']);
            $email = !empty($validated['email']) ? trim((string) $validated['email']) : null;
            if (!$email || User::where('email', $email)->exists()) {
                $slug = Str::slug($name) ?: 'employee';
                $email = $slug . '.' . Str::lower(Str::random(5)) . '@staff.local';
            }
            $user = User::create([
                'name'              => $name,
                'email'             => $email,
                'password'          => Hash::make(Str::random(24)),
                'role'              => $validated['role'] ?? 'staff',
                'email_verified_at' => now(),
            ]);
        }

        $salary = EmployeeSalary::firstOrNew(['user_id' => $user->id]);
        if (!$salary->exists) {
            $salary->base_salary_monthly = 0;
            $salary->payment_method = $validated['payment_method'] ?? 'bank_transfer';
        } elseif (!empty($validated['payment_method'])) {
            $salary->payment_method = $validated['payment_method'];
        }

        $isAdmin = Auth::user()->isAdmin();
        $salary->fill([
            'employee_code'       => $validated['employee_code'] ?? $salary->employee_code,
            'designation'         => $validated['designation'] ?? $salary->designation,
            'dob'                 => $validated['dob'] ?? $salary->dob,
            'gender'              => $validated['gender'] ?? $salary->gender,
            'marital_status'      => $validated['marital_status'] ?? $salary->marital_status,
            'religion'            => $validated['religion'] ?? $salary->religion,
            'blood_group'         => $validated['blood_group'] ?? $salary->blood_group,
            'mobile_number'       => $validated['mobile_number'] ?? $salary->mobile_number,
            'email'               => $validated['email'] ?? $salary->email,
            'aadhaar_number'      => !empty($validated['aadhaar_number']) ? preg_replace('/\s+/', '', (string) $validated['aadhaar_number']) : $salary->aadhaar_number,
            'pan_number'          => !empty($validated['pan_number']) ? strtoupper(trim((string) $validated['pan_number'])) : $salary->pan_number,
            'bank_name'           => $validated['bank_name'] ?? $salary->bank_name,
            'bank_account_number' => $validated['bank_account_number'] ?? $salary->bank_account_number,
            'bank_ifsc'           => !empty($validated['bank_ifsc']) ? strtoupper(trim((string) $validated['bank_ifsc'])) : $salary->bank_ifsc,
            'bank_branch'         => $validated['bank_branch'] ?? $salary->bank_branch,
            'address'             => $validated['address'] ?? $salary->address,
            'upi_id'              => $validated['upi_id'] ?? $salary->upi_id,
            'notes'               => $validated['notes'] ?? $salary->notes,
            'bio_approval_status' => $isAdmin ? 'approved' : 'pending',
            'submitted_by'        => $isAdmin ? ($salary->submitted_by ?? Auth::id()) : Auth::id(),
            'approved_by'         => $isAdmin ? Auth::id() : null,
            'approved_at'         => $isAdmin ? now() : null,
            'rejection_reason'    => null,
        ]);
        $salary->save();

        if (!$isAdmin) {
            HeaderNotificationService::notifyBioDataSubmitted('employee', $user->id, $user->name, Auth::user());
            return back()->with('status', "Employee bio data for {$user->name} submitted for Admin review.");
        }

        return back()->with('status', "Employee bio data saved for {$user->name}.");
    }

    /**
     * Admin accepts a staff-submitted Employee Bio Data record.
     */
    public function approveBioData(User $user): RedirectResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $salary = EmployeeSalary::firstOrCreate(
            ['user_id' => $user->id],
            ['base_salary_monthly' => 0, 'payment_method' => 'bank_transfer']
        );

        $salary->update([
            'bio_approval_status' => 'approved',
            'approved_by'         => Auth::id(),
            'approved_at'         => now(),
            'rejection_reason'    => null,
        ]);

        if ($salary->submittedBy) {
            HeaderNotificationService::notifyBioDataDecision(
                'employee',
                $user->id,
                $user->name,
                'approved',
                $salary->submittedBy,
                Auth::user()
            );
        }

        return back()->with('status', "Employee bio data for {$user->name} approved. You can now set their salary.");
    }

    /**
     * Admin rejects a staff-submitted Employee Bio Data record.
     */
    public function rejectBioData(Request $request, User $user): RedirectResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $salary = EmployeeSalary::firstOrCreate(
            ['user_id' => $user->id],
            ['base_salary_monthly' => 0, 'payment_method' => 'bank_transfer']
        );

        $salary->update([
            'bio_approval_status' => 'rejected',
            'approved_by'         => Auth::id(),
            'approved_at'         => now(),
            'rejection_reason'    => $validated['rejection_reason'] ?? null,
        ]);

        if ($salary->submittedBy) {
            HeaderNotificationService::notifyBioDataDecision(
                'employee',
                $user->id,
                $user->name,
                'rejected',
                $salary->submittedBy,
                Auth::user(),
                $salary->rejection_reason
            );
        }

        return back()->with('status', "Employee bio data for {$user->name} was rejected.");
    }

    /**
     * Delete/clear an employee's salary & bio record.
     */
    public function destroySalary(User $user): RedirectResponse
    {
        $salary = EmployeeSalary::where('user_id', $user->id)->first();
        if ($salary) {
            $salary->delete();
        }

        return back()->with('status', "Salary & bio record removed for {$user->name}.");
    }

    /**
     * Payroll Listing & Disbursal Hub.
     */
    public function payrollIndex(Request $request): View
    {
        $selectedMonth = $request->input('month', now()->format('Y-m'));
        $statusFilter  = $request->input('status');
        $employeeId    = $request->input('user_id');

        $query = Payroll::with(['user', 'creator'])->latest();

        if ($selectedMonth) {
            $monthStart = Carbon::parse($selectedMonth . '-01')->startOfMonth()->toDateString();
            $monthEnd   = Carbon::parse($selectedMonth . '-01')->endOfMonth()->toDateString();
            $query->whereBetween('period_start', [$monthStart, $monthEnd]);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        if ($employeeId) {
            $query->where('user_id', $employeeId);
        }

        $payrolls = $query->paginate(20)->withQueryString();

        // Metrics for the selected period
        $periodStart = Carbon::parse($selectedMonth . '-01')->startOfMonth()->toDateString();
        $periodEnd   = Carbon::parse($selectedMonth . '-01')->endOfMonth()->toDateString();
        $monthPayrolls = Payroll::whereBetween('period_start', [$periodStart, $periodEnd])->get();

        $totalNetPayroll     = $monthPayrolls->sum('net_salary');
        $totalPaidPayroll    = $monthPayrolls->where('status', 'paid')->sum('net_salary');
        $totalPendingPayroll = $monthPayrolls->where('status', '!=', 'paid')->sum('net_salary');
        $totalOvertimePaid   = $monthPayrolls->sum('overtime_pay');
        $totalAllowancesPaid = $monthPayrolls->sum('allowances');

        $internalUsers = User::whereIn('role', ['admin', 'staff', 'technician'])->orderBy('name')->get();

        return view('finance.payroll', compact(
            'payrolls',
            'selectedMonth',
            'statusFilter',
            'employeeId',
            'totalNetPayroll',
            'totalPaidPayroll',
            'totalPendingPayroll',
            'totalOvertimePaid',
            'totalAllowancesPaid',
            'internalUsers'
        ));
    }

    /**
     * Attendance-Synced Payroll Generator.
     */
    public function generatePayroll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_type'  => ['required', 'in:monthly,weekly,daily'],
            'period_start' => ['required', 'date'],
            'period_end'   => ['required', 'date', 'after_or_equal:period_start'],
            'user_id'      => ['nullable', 'exists:users,id'],
        ]);

        $periodStart = Carbon::parse($validated['period_start'])->toDateString();
        $periodEnd   = Carbon::parse($validated['period_end'])->toDateString();
        $periodType  = $validated['period_type'];

        $employeeQuery = User::whereIn('role', ['admin', 'staff', 'technician'])->with('salaryStructure');
        if (!empty($validated['user_id'])) {
            $employeeQuery->where('id', $validated['user_id']);
        }
        $employees = $employeeQuery->get();

        $generatedCount = 0;

        foreach ($employees as $emp) {
            $salary = $emp->salaryStructure;
            if (!$salary || $salary->base_salary_monthly <= 0) {
                continue; // Skip employees without configured salary
            }

            // Sync with actual EmployeeAttendance records for this date range
            $attendances = EmployeeAttendance::where('user_id', $emp->id)
                ->whereBetween('date', [$periodStart, $periodEnd])
                ->get();

            $presentDays = (float) $attendances->whereIn('status', ['present', 'late'])->count();
            $halfDays    = (int) $attendances->where('status', 'half_day')->count();
            $leaveDays   = (float) $attendances->where('status', 'on_leave')->count();
            $absentDays  = (float) $attendances->where('status', 'absent')->count();
            $overtimeHrs = (float) $attendances->sum('overtime_hours');

            // Effective payable days
            $payableDays = $presentDays + ($halfDays * 0.5) + $leaveDays;

            $totalWorkingDays = max(1, Carbon::parse($periodStart)->diffInDays(Carbon::parse($periodEnd)) + 1);

            // Compute pay components
            if ($periodType === 'weekly') {
                $dailyRate = $salary->daily_rate > 0 ? (float) $salary->daily_rate : round((float) $salary->base_salary_monthly / 26, 2);
                $basicPay = round($payableDays * $dailyRate, 2);
                $allowances = round($salary->total_allowances / 4.33, 2);
                $deductions = round((float) $salary->deductions / 4.33, 2);
            } elseif ($periodType === 'daily') {
                $dailyRate = $salary->daily_rate > 0 ? (float) $salary->daily_rate : round((float) $salary->base_salary_monthly / 26, 2);
                $basicPay = round($payableDays * $dailyRate, 2);
                $allowances = round($salary->total_allowances / 26, 2);
                $deductions = round((float) $salary->deductions / 26, 2);
            } else {
                // Monthly default: 26 standard working days basis
                $standardDays = 26;
                $dailyRate = $salary->daily_rate > 0 ? (float) $salary->daily_rate : round((float) $salary->base_salary_monthly / $standardDays, 2);
                
                // If attendance was logged, pay based on attendance, otherwise full monthly base
                if ($attendances->count() > 0) {
                    $basicPay = min((float) $salary->base_salary_monthly, round($payableDays * $dailyRate, 2));
                } else {
                    $basicPay = (float) $salary->base_salary_monthly;
                    $payableDays = 26;
                }

                $allowances = (float) $salary->total_allowances;
                $deductions = (float) $salary->deductions;
            }

            // Dynamically aggregate approved Travel & Work Expense Claims for this employee within the payroll period
            $approvedClaims = ExpenseClaim::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->where(function ($q) {
                    $q->whereNull('payment_method')
                      ->orWhere('payment_method', 'payroll_addition');
                })
                ->whereBetween('expense_date', [$periodStart, $periodEnd])
                ->get();

            $siteTravelAllowances = (float) $approvedClaims->sum('amount');
            $allowances = round($allowances + $siteTravelAllowances, 2);

            $overtimeRate = $salary->overtime_hourly_rate > 0 ? (float) $salary->overtime_hourly_rate : (float) $salary->hourly_rate * 1.25;
            $overtimePay  = round($overtimeHrs * $overtimeRate, 2);
            $netSalary    = max(0, round($basicPay + $overtimePay + $allowances - $deductions, 2));

            // Upsert Payroll record
            $existing = Payroll::where('user_id', $emp->id)
                ->where('period_type', $periodType)
                ->whereDate('period_start', $periodStart)
                ->whereDate('period_end', $periodEnd)
                ->first();

            if ($existing) {
                $existing->update([
                    'working_days'   => $totalWorkingDays,
                    'present_days'   => $presentDays,
                    'half_days'      => $halfDays,
                    'leave_days'     => $leaveDays,
                    'absent_days'    => $absentDays,
                    'overtime_hours' => $overtimeHrs,
                    'basic_pay'      => $basicPay,
                    'overtime_pay'   => $overtimePay,
                    'allowances'     => $allowances,
                    'deductions'     => $deductions,
                    'net_salary'     => $netSalary,
                    'created_by'     => auth()->id(),
                ]);
            } else {
                Payroll::create([
                    'payroll_number' => Payroll::generatePayrollNumber($periodStart),
                    'user_id'        => $emp->id,
                    'period_type'    => $periodType,
                    'period_start'   => $periodStart,
                    'period_end'     => $periodEnd,
                    'working_days'   => $totalWorkingDays,
                    'present_days'   => $presentDays,
                    'half_days'      => $halfDays,
                    'leave_days'     => $leaveDays,
                    'absent_days'    => $absentDays,
                    'overtime_hours' => $overtimeHrs,
                    'basic_pay'      => $basicPay,
                    'overtime_pay'   => $overtimePay,
                    'allowances'     => $allowances,
                    'deductions'     => $deductions,
                    'net_salary'     => $netSalary,
                    'status'         => 'draft',
                    'created_by'     => auth()->id(),
                ]);
            }

            // Mark aggregated claims as designated for monthly payroll addition
            foreach ($approvedClaims as $cl) {
                $cl->update([
                    'payment_method' => 'payroll_addition',
                ]);
            }

            $generatedCount++;
        }

        return back()->with('status', "ðŸŽ‰ Successfully processed {$generatedCount} payroll slip(s) for the period ({$periodStart} to {$periodEnd}).");
    }

    /**
     * Show official printable salary slip.
     */
    public function showPayroll(Payroll $payroll): View
    {
        $payroll->load(['user.salaryStructure', 'creator']);
        return view('finance.payslip', compact('payroll'));
    }

    /**
     * Update payroll slip earnings, deductions, attendance days, or notes.
     */
    public function updatePayroll(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'basic_pay'      => ['required', 'numeric', 'min:0'],
            'overtime_pay'   => ['nullable', 'numeric', 'min:0'],
            'allowances'     => ['nullable', 'numeric', 'min:0'],
            'deductions'     => ['nullable', 'numeric', 'min:0'],
            'present_days'   => ['nullable', 'numeric', 'min:0'],
            'absent_days'    => ['nullable', 'numeric', 'min:0'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0'],
            'notes'          => ['nullable', 'string', 'max:255'],
        ]);

        $basic = (float) $validated['basic_pay'];
        $ot = (float) ($validated['overtime_pay'] ?? 0);
        $allowances = (float) ($validated['allowances'] ?? 0);
        $deductions = (float) ($validated['deductions'] ?? 0);
        $net = max(0, round($basic + $ot + $allowances - $deductions, 2));

        $payroll->update([
            'basic_pay'      => $basic,
            'overtime_pay'   => $ot,
            'allowances'     => $allowances,
            'deductions'     => $deductions,
            'net_salary'     => $net,
            'present_days'   => $validated['present_days'] ?? $payroll->present_days,
            'absent_days'    => $validated['absent_days'] ?? $payroll->absent_days,
            'overtime_hours' => $validated['overtime_hours'] ?? $payroll->overtime_hours,
            'notes'          => $validated['notes'] ?? $payroll->notes,
        ]);

        return back()->with('status', "Payroll slip {$payroll->payroll_number} updated.");
    }

    /**
     * Delete a payroll slip record.
     */
    public function destroyPayroll(Payroll $payroll): RedirectResponse
    {
        $number = $payroll->payroll_number;
        $payroll->delete();

        return back()->with('status', "Payroll slip {$number} deleted.");
    }

    /**
     * Update payroll status (Approve or Mark as Paid).
     */
    public function updatePayrollStatus(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'status'            => ['required', 'in:draft,approved,paid'],
            'payment_date'      => ['nullable', 'date'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes'             => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $payroll->status;

        $payroll->update([
            'status'            => $validated['status'],
            'payment_date'      => $validated['status'] === 'paid' ? ($validated['payment_date'] ?? now()->toDateString()) : null,
            'payment_reference' => $validated['payment_reference'] ?? $payroll->payment_reference,
            'notes'             => $validated['notes'] ?? $payroll->notes,
        ]);

        if ($validated['status'] === 'paid' && $oldStatus !== 'paid') {
            try {
                $payroll->load(['user.salaryStructure']);
                if ($payroll->user) {
                    $alertService = app(\App\Services\AlertNotificationService::class);
                    $paymentMethod = $payroll->user->salaryStructure?->payment_method ?? 'Bank Transfer';
                    $alertService->sendAlert('salary_disbursed', $payroll->user, [
                        'employee_name'     => $payroll->user->name,
                        'payroll_number'    => $payroll->payroll_number,
                        'period_month'      => Carbon::parse($payroll->period_start)->format('F Y'),
                        'net_salary'        => 'â‚¹' . number_format((float) $payroll->net_salary, 2),
                        'payment_method'    => ucfirst(str_replace('_', ' ', $paymentMethod)),
                        'payment_reference' => $payroll->payment_reference ?: 'Direct Credit',
                    ], $payroll);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Salary disbursal alert failed: " . $e->getMessage());
            }
        }

        return back()->with('status', "âœ… Payroll slip #{$payroll->payroll_number} marked as " . ucfirst($payroll->status) . ".");
    }

    /**
     * Download Official Salary Payslip PDF.
     */
    public function downloadPayslipPdf(Payroll $payroll)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Only administrators can download Payslip PDFs.');
        $payroll->load(['user.salaryStructure', 'creator']);
        $pdf = Pdf::loadView('finance.payslip_pdf', compact('payroll'));
        $filename = "Payslip_{$payroll->payroll_number}_{$payroll->user?->name}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Stream Official Salary Payslip PDF in browser.
     */
    public function streamPayslipPdf(Payroll $payroll)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Only administrators can view Payslip PDFs.');
        $payroll->load(['user.salaryStructure', 'creator']);
        $pdf = Pdf::loadView('finance.payslip_pdf', compact('payroll'));
        $filename = "Payslip_{$payroll->payroll_number}.pdf";

        return $pdf->stream($filename);
    }

    /**
     * Dispatch Salary Payslip via WhatsApp.
     */
    public function sendWhatsApp(Request $request, Payroll $payroll)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Only administrators can share Payslips.');
        $payroll->load(['user.salaryStructure', 'user.lead']);

        $customPhone = $request->input('phone');
        $customMsg   = $request->input('custom_message');
        $includeMessage = $request->boolean('include_message', false);

        $phone = $payroll->getEmployeePhone($customPhone);
        $message = $includeMessage
            ? ($customMsg ?: $payroll->getWhatsAppFormattedMessage())
            : ($customMsg ?: $payroll->getShortWhatsAppCaption());

        // Audit notification log
        try {
            NotificationLog::create([
                'channel'         => 'whatsapp',
                'event_type'      => 'payslip_sent',
                'recipient_type'  => 'employee',
                'recipient_name'  => $payroll->user?->name ?? 'Employee',
                'recipient_phone' => $phone,
                'recipient_email' => $payroll->user?->email,
                'subject'         => "Salary Payslip #{$payroll->payroll_number} ({$payroll->formatted_period})",
                'message_body'    => $message,
                'action_url'      => route('finance.payroll.pdf', $payroll),
                'status'          => 'sent',
                'reference_type'  => get_class($payroll),
                'reference_id'    => $payroll->id,
                'sent_at'         => now(),
                'created_by'      => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Payslip WhatsApp NotificationLog failed: " . $e->getMessage());
        }

        $whatsappUrl = $payroll->getWhatsAppUrl($customPhone, $customMsg, $includeMessage);
        $webUrl      = $payroll->getWhatsAppWebUrl($customPhone, $customMsg, $includeMessage);
        $appUrl      = $payroll->getWhatsAppAppUrl($customPhone, $customMsg, $includeMessage);
        $pdfUrl      = route('finance.payroll.pdf', $payroll);
        $filename    = 'Payslip_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $payroll->payroll_number) . '.pdf';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'       => true,
                'whatsapp_url'  => $whatsappUrl,
                'web_url'       => $webUrl,
                'app_url'       => $appUrl,
                'pdf_url'       => $pdfUrl,
                'filename'      => $filename,
                'phone'         => $phone,
                'employee_name' => $payroll->user?->name ?? 'Employee',
                'message'       => $message,
            ]);
        }

        return redirect()->away($whatsappUrl);
    }

    /**
     * Executive Finance & Salary Analysis Dashboard (Monthly, Weekly, and Per-Day).
     */
    public function analytics(Request $request): View
    {
        // Granularity toggle: 'monthly', 'weekly', 'daily'
        $viewMode = $request->input('mode', 'monthly');
        if (!in_array($viewMode, ['monthly', 'weekly', 'daily'])) {
            $viewMode = 'monthly';
        }

        $internalStaff = User::whereIn('role', ['admin', 'staff', 'technician'])
            ->with('salaryStructure')
            ->orderBy('name')
            ->get();

        // 1. Per-Day Cost Aggregates
        $totalDailyCost = $internalStaff->sum(function ($u) {
            $s = $u->salaryStructure;
            if (!$s) return 0;
            return (float) ($s->daily_rate > 0 ? $s->daily_rate : ($s->base_salary_monthly / 26));
        });

        // 2. Weekly Cost Aggregates
        $totalWeeklyCost = $internalStaff->sum(function ($u) {
            $s = $u->salaryStructure;
            if (!$s) return 0;
            return (float) ($s->weekly_rate > 0 ? $s->weekly_rate : ($s->base_salary_monthly / 4.33));
        });

        // 3. Monthly Cost Aggregates
        $totalMonthlyCost = $internalStaff->sum(fn($u) => (float) ($u->salaryStructure?->base_salary_monthly ?? 0));

        // Role-wise breakdown
        $roleBreakdown = [
            'admin' => [
                'count'        => $internalStaff->where('role', 'admin')->count(),
                'monthly_cost' => $internalStaff->where('role', 'admin')->sum(fn($u) => (float) ($u->salaryStructure?->base_salary_monthly ?? 0)),
                'weekly_cost'  => $internalStaff->where('role', 'admin')->sum(fn($u) => (float) ($u->salaryStructure?->weekly_rate ?? ($u->salaryStructure?->base_salary_monthly ? $u->salaryStructure->base_salary_monthly / 4.33 : 0))),
                'daily_cost'   => $internalStaff->where('role', 'admin')->sum(fn($u) => (float) ($u->salaryStructure?->daily_rate ?? ($u->salaryStructure?->base_salary_monthly ? $u->salaryStructure->base_salary_monthly / 26 : 0))),
            ],
            'staff' => [
                'count'        => $internalStaff->where('role', 'staff')->count(),
                'monthly_cost' => $internalStaff->where('role', 'staff')->sum(fn($u) => (float) ($u->salaryStructure?->base_salary_monthly ?? 0)),
                'weekly_cost'  => $internalStaff->where('role', 'staff')->sum(fn($u) => (float) ($u->salaryStructure?->weekly_rate ?? ($u->salaryStructure?->base_salary_monthly ? $u->salaryStructure->base_salary_monthly / 4.33 : 0))),
                'daily_cost'   => $internalStaff->where('role', 'staff')->sum(fn($u) => (float) ($u->salaryStructure?->daily_rate ?? ($u->salaryStructure?->base_salary_monthly ? $u->salaryStructure->base_salary_monthly / 26 : 0))),
            ],
            'technician' => [
                'count'        => $internalStaff->where('role', 'technician')->count(),
                'monthly_cost' => $internalStaff->where('role', 'technician')->sum(fn($u) => (float) ($u->salaryStructure?->base_salary_monthly ?? 0)),
                'weekly_cost'  => $internalStaff->where('role', 'technician')->sum(fn($u) => (float) ($u->salaryStructure?->weekly_rate ?? ($u->salaryStructure?->base_salary_monthly ? $u->salaryStructure->base_salary_monthly / 4.33 : 0))),
                'daily_cost'   => $internalStaff->where('role', 'technician')->sum(fn($u) => (float) ($u->salaryStructure?->daily_rate ?? ($u->salaryStructure?->base_salary_monthly ? $u->salaryStructure->base_salary_monthly / 26 : 0))),
            ],
        ];

        // Last 6 months payroll historical trend
        $monthlyTrendLabels = [];
        $monthlyTrendValues = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthObj = now()->subMonths($i);
            $monthLabel = $monthObj->format('M Y');
            $start = $monthObj->copy()->startOfMonth()->toDateString();
            $end   = $monthObj->copy()->endOfMonth()->toDateString();

            $actualPaid = Payroll::whereBetween('period_start', [$start, $end])->sum('net_salary');
            // If no payroll was generated yet, fallback to base monthly cost as baseline
            $displayValue = $actualPaid > 0 ? $actualPaid : $totalMonthlyCost;

            $monthlyTrendLabels[] = $monthLabel;
            $monthlyTrendValues[] = round($displayValue, 2);
        }

        // Current month attendance efficiency
        $currentMonthStart = now()->startOfMonth()->toDateString();
        $currentMonthEnd   = now()->endOfMonth()->toDateString();
        $attendanceDaysThisMonth = EmployeeAttendance::whereBetween('date', [$currentMonthStart, $currentMonthEnd])
            ->whereIn('status', ['present', 'late'])
            ->count();

        return view('finance.analytics', compact(
            'viewMode',
            'internalStaff',
            'totalDailyCost',
            'totalWeeklyCost',
            'totalMonthlyCost',
            'roleBreakdown',
            'monthlyTrendLabels',
            'monthlyTrendValues',
            'attendanceDaysThisMonth'
        ));
    }
}
