<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                    Salaries
                </h2>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="openBioDataModal()" class="btn-primary">
                    Add Employee Bio Data
                </button>
                <a href="{{ route('finance.analytics') }}" class="btn-secondary">
                    Analytics
                </a>
                <a href="{{ route('finance.payroll.index') }}" class="btn-secondary">
                    Payroll
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 space-y-6">

        @if(session('status'))
            <div class="p-3 rounded border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 text-xs font-medium flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
            </div>
        @endif

        {{-- Employee Category Sub-Navigation --}}
        <x-employee-subnav active="salaries" />

        {{-- Financial Macro Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-2xl">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Monthly salaries</span>
                <span class="text-xl font-semibold text-slate-900 dark:text-white mt-1 block">{{ \App\Support\Inr::format($totalMonthlyPayroll) }}</span>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-4">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Salary set</span>
                <span class="text-xl font-semibold text-slate-900 dark:text-white mt-1 block">{{ $configuredCount }} of {{ $employees->total() }} people</span>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded p-4 flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="{{ route('finance.salaries.index') }}" class="flex flex-wrap items-center gap-3">
                <input aria-label="Search employee name" type="text" 
                       name="search" 
                       value="{{ $search }}" 
                       placeholder="Search employee name..." 
                       class="text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white w-56 sm:w-64 focus:outline-none" style="height: 38px;">

                <select aria-label="Role" name="role" onchange="this.form.submit()" class="text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                    <option value="">All Roles</option>
                    <option value="technician" @selected($roleFilter === 'technician')>Field Technicians</option>
                    <option value="staff" @selected($roleFilter === 'staff')>Staff / Engineers</option>
                    <option value="admin" @selected($roleFilter === 'admin')>Admins</option>
                </select>

                @if($search !== '' || $roleFilter)
                    <a href="{{ route('finance.salaries.index') }}" class="text-xs text-blue-600 hover:underline">
                        Clear Filters
                    </a>
                @endif
            </form>

            <span class="text-xs text-slate-500 dark:text-slate-400">
                Showing {{ $employees->count() }} of {{ $employees->total() }} employees
            </span>
        </div>

        {{-- Salary Master Table --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded p-4 space-y-3">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600 dark:text-slate-400">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300 text-[11px] font-bold">
                        <tr>
                            <th class="py-3 px-3">Employee</th>
                            <th class="py-3 px-3">Role</th>
                            <th class="py-3 px-3 text-right">Base Monthly</th>
                            <th class="py-3 px-3 text-right">Weekly Rate</th>
                            <th class="py-3 px-3 text-right">Daily Rate</th>
                            <th class="py-3 px-3 text-right">Allowances</th>
                            <th class="py-3 px-3 text-right">Deductions</th>
                            <th class="py-3 px-3">Payment Method</th>
                            <th class="py-3 px-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($employees as $emp)
                            @php
                                $sal = $emp->salaryStructure;
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $emp->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $emp->email }}</div>
                                    @if($sal && $sal->bio_approval_status === 'pending')
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Pending Bio Review</span>
                                    @elseif($sal && $sal->bio_approval_status === 'rejected')
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">Bio Rejected</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="text-slate-700 dark:text-slate-300">
                                        {{ ucfirst($emp->role) }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-slate-900 dark:text-white">
                                    @if($sal && $sal->base_salary_monthly > 0)
                                        &#8377;{{ number_format($sal->base_salary_monthly, 2) }}
                                    @else
                                        <span class="text-slate-500 dark:text-slate-400 font-normal">Not set</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right text-emerald-600 dark:text-emerald-400">
                                    @if($sal && $sal->weekly_rate > 0)
                                        &#8377;{{ number_format($sal->weekly_rate, 2) }}
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right text-slate-700 dark:text-slate-300">
                                    @if($sal && $sal->daily_rate > 0)
                                        &#8377;{{ number_format($sal->daily_rate, 2) }}
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="text-emerald-600 dark:text-emerald-400 font-semibold">
                                        @if($sal && $sal->total_allowances > 0)
                                            +&#8377;{{ number_format($sal->total_allowances, 2) }}
                                        @else
                                            <span class="text-slate-400">&#8377;0</span>
                                        @endif
                                    </div>
                                    @php $empApprovedTravel = $monthlyApprovedClaims[$emp->id] ?? 0; @endphp
                                    @if($empApprovedTravel > 0)
                                        <div class="text-[10px] text-purple-600 dark:text-purple-400 font-bold mt-0.5" title="Approved Site Travel & Work Allowances this month">
                                            +&#8377;{{ number_format($empApprovedTravel, 2) }} travel
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right text-rose-600 dark:text-rose-400">
                                    @if($sal && $sal->deductions > 0)
                                        -&#8377;{{ number_format($sal->deductions, 2) }}
                                    @else
                                        <span class="text-slate-400">&#8377;0</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 capitalize text-slate-600 dark:text-slate-400">
                                    {{ $sal ? str_replace('_', ' ', $sal->payment_method) : 'Bank Transfer' }}
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-2.5">
                                        <button type="button"
                                                onclick="openViewSalaryModal({{ json_encode($emp) }}, {{ json_encode($sal) }})"
                                                class="text-slate-700 dark:text-slate-200 hover:underline font-semibold cursor-pointer">
                                            View
                                        </button>
                                        <button type="button" 
                                                onclick="openSalaryModal({{ json_encode($emp) }}, {{ json_encode($sal) }})"
                                                class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold cursor-pointer">
                                            Edit
                                        </button>
                                        @if($sal)
                                            <form method="POST" action="{{ route('finance.salaries.destroy', $emp) }}" class="inline" onsubmit="return confirm('Delete salary and bio data record for {{ addslashes($emp->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-400">
                                    No internal staff records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($employees->hasPages())
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                    {{ $employees->links() }}
                </div>
            @endif
        </div>

    </div>

    {{-- Salary Structure Configuration Modal --}}
    <div id="salaryModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-slate-900 rounded border border-slate-200 dark:border-slate-800 max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="salaryModalTitle">Configure Salary Structure</h3>
                    <p class="text-xs text-slate-500" id="salaryModalSub">Set monthly base, daily and weekly wages</p>
                </div>
                <x-close-button onclick="document.getElementById('salaryModal').classList.add('hidden')" />
            </div>

            <form id="salaryForm" method="POST" action="" class="space-y-3 mt-4 text-xs" x-data="formSteps">
                @csrf
                <x-form-stepper :steps="['Pay rates', 'Payment details']" />

                <div data-step x-show="step === 1" class="space-y-3">
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Base Monthly Salary (&#8377;) *</label>
                        <input aria-label="Base Monthly Salary (&#8377;)" type="number" step="0.01" min="0" name="base_salary_monthly" id="fBaseMonthly" required placeholder="35000.00" oninput="recalcRates()" class="w-full text-xs font-bold rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                        <p class="text-[11px] text-slate-500 mt-1">Enter monthly pay cost &mdash; Daily (&divide;26), Weekly (&times;6), Hourly (&divide;8) &amp; Overtime rates auto-split below for analysis.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Daily Rate (&#8377;) <span class="text-[10px] text-slate-400">(Auto Split)</span></label>
                            <input aria-label="Daily Rate (&#8377;)" type="number" step="0.01" min="0" name="daily_rate" id="fDailyRate" placeholder="1346.15" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Weekly Rate (&#8377;) <span class="text-[10px] text-slate-400">(Auto Split)</span></label>
                            <input aria-label="Weekly Rate (&#8377;)" type="number" step="0.01" min="0" name="weekly_rate" id="fWeeklyRate" placeholder="8076.92" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Hourly Base (&#8377;)</label>
                            <input aria-label="Hourly Base (&#8377;)" type="number" step="0.01" min="0" name="hourly_rate" id="fHourlyRate" placeholder="168.27" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Overtime / Hr (&#8377;)</label>
                            <input aria-label="Overtime / Hr (&#8377;)" type="number" step="0.01" min="0" name="overtime_hourly_rate" id="fOvertimeHourlyRate" placeholder="210.00" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Travel / Site Allowance (&#8377;)</label>
                            <input aria-label="Travel / Site Allowance (&#8377;)" type="number" step="0.01" min="0" name="travel_allowance" id="fTravelAllowance" placeholder="0.00" oninput="updateNetAnalysis()" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Monthly Deductions (&#8377;)</label>
                            <input aria-label="Monthly Deductions (&#8377;)" type="number" step="0.01" min="0" name="deductions" id="fDeductions" placeholder="0.00" oninput="updateNetAnalysis()" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-3 py-2 flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Net Monthly Cost Analysis:</span>
                        <span id="fNetMonthlyPreview" class="font-mono font-bold text-emerald-700 dark:text-emerald-400">₹0.00</span>
                    </div>
                </div>

                <div data-step x-show="step === 2" x-cloak class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Mobile Number</label>
                            <input aria-label="Mobile Number" type="text" name="mobile_number" id="fMobileNumber" placeholder="9876543210" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Email ID <span class="text-[10px] text-slate-400">(Optional)</span></label>
                            <input aria-label="Email ID" type="email" name="email" id="fEmail" placeholder="employee@email.com" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Aadhaar Number <span class="text-[10px] text-slate-400">(Optional)</span></label>
                            <input aria-label="Aadhaar Number" type="text" name="aadhaar_number" id="fAadhaar" maxlength="20" placeholder="1234 5678 9012" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">PAN Number <span class="text-[10px] text-slate-400">(Optional)</span></label>
                            <input aria-label="PAN Number" type="text" name="pan_number" id="fPan" maxlength="20" placeholder="ABCDE1234F" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono uppercase" style="height: 38px;">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Payment Method</label>
                            <select aria-label="Payment Method" name="payment_method" id="fPaymentMethod" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                                <option value="bank_transfer">Bank Transfer (NEFT/IMPS)</option>
                                <option value="upi">UPI / GPay</option>
                                <option value="cash">Cash Voucher</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">UPI ID <span class="text-[10px] text-slate-400">(Optional)</span></label>
                            <input aria-label="UPI ID" type="text" name="upi_id" id="fUpiId" placeholder="mobile@upi" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Bank Name</label>
                            <input aria-label="Bank Name" type="text" name="bank_name" id="fBankName" placeholder="HDFC, SBI" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Account No.</label>
                            <input aria-label="Account No." type="text" name="bank_account_number" id="fBankAcc" placeholder="1234567890" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono" style="height: 38px;">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">IFSC Code</label>
                            <input aria-label="IFSC Code" type="text" name="bank_ifsc" id="fBankIfsc" placeholder="HDFC0001234" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none font-mono uppercase" style="height: 38px;">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Bank Branch <span class="text-[10px] text-slate-400">(Optional)</span></label>
                            <input aria-label="Bank Branch" type="text" name="bank_branch" id="fBankBranch" placeholder="Guindy Branch" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Notes <span class="text-[10px] text-slate-400">(Optional)</span></label>
                        <input aria-label="Notes" type="text" name="notes" id="fNotes" placeholder="Notes" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white focus:outline-none" style="height: 38px;">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" onclick="document.getElementById('salaryModal').classList.add('hidden')" class="btn-md px-4 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 rounded transition">Cancel</button>
                    <x-form-step-buttons />
                    <template x-if="isLast()">
                        <button type="submit" class="btn-md px-4 py-2 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded transition">Save Salary Structure</button>
                    </template>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openSalaryModal(emp, sal) {
            document.getElementById('salaryModalTitle').innerText = 'Salary Structure: ' + emp.name;
            document.getElementById('salaryModalSub').innerText = 'Role: ' + emp.role.toUpperCase() + ' • ' + emp.email;
            document.getElementById('salaryForm').action = '/finance/salaries/' + emp.id;

            if (sal) {
                document.getElementById('fBaseMonthly').value = sal.base_salary_monthly || '';
                document.getElementById('fDailyRate').value = sal.daily_rate || '';
                document.getElementById('fWeeklyRate').value = sal.weekly_rate || '';
                document.getElementById('fHourlyRate').value = sal.hourly_rate || '';
                document.getElementById('fOvertimeHourlyRate').value = sal.overtime_hourly_rate || '';
                document.getElementById('fTravelAllowance').value = sal.travel_allowance || '';
                document.getElementById('fDeductions').value = sal.deductions || '';
                document.getElementById('fMobileNumber').value = sal.mobile_number || emp.phone || '';
                document.getElementById('fEmail').value = sal.email || emp.email || '';
                document.getElementById('fAadhaar').value = sal.aadhaar_number || '';
                document.getElementById('fPan').value = sal.pan_number || '';
                document.getElementById('fPaymentMethod').value = sal.payment_method || 'bank_transfer';
                document.getElementById('fUpiId').value = sal.upi_id || '';
                document.getElementById('fBankName').value = sal.bank_name || '';
                document.getElementById('fBankAcc').value = sal.bank_account_number || '';
                document.getElementById('fBankIfsc').value = sal.bank_ifsc || '';
                document.getElementById('fBankBranch').value = sal.bank_branch || '';
                document.getElementById('fNotes').value = sal.notes || '';
            } else {
                document.getElementById('fBaseMonthly').value = '';
                document.getElementById('fDailyRate').value = '';
                document.getElementById('fWeeklyRate').value = '';
                document.getElementById('fHourlyRate').value = '';
                document.getElementById('fOvertimeHourlyRate').value = '';
                document.getElementById('fTravelAllowance').value = '';
                document.getElementById('fDeductions').value = '';
                document.getElementById('fMobileNumber').value = emp.phone || '';
                document.getElementById('fEmail').value = emp.email || '';
                document.getElementById('fAadhaar').value = '';
                document.getElementById('fPan').value = '';
                document.getElementById('fPaymentMethod').value = 'bank_transfer';
                document.getElementById('fUpiId').value = '';
                document.getElementById('fBankName').value = '';
                document.getElementById('fBankAcc').value = '';
                document.getElementById('fBankIfsc').value = '';
                document.getElementById('fBankBranch').value = '';
                document.getElementById('fNotes').value = '';
            }

            updateNetAnalysis();
            document.getElementById('salaryModal').classList.remove('hidden');
        }

        function openViewSalaryModal(emp, sal) {
            document.getElementById('viewModalTitle').innerText = emp.name + ' — Salary & Bio Data';
            document.getElementById('viewModalSub').innerText = 'Role: ' + (emp.role || '').toUpperCase() + (emp.email ? ' • ' + emp.email : '');
            const fmt = (v) => v && Number(v) > 0 ? '₹' + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '—';
            document.getElementById('vBaseMonthly').innerText = fmt(sal?.base_salary_monthly);
            document.getElementById('vWeeklyRate').innerText = fmt(sal?.weekly_rate);
            document.getElementById('vDailyRate').innerText = fmt(sal?.daily_rate);
            document.getElementById('vHourlyRate').innerText = fmt(sal?.hourly_rate);
            document.getElementById('vOvertimeRate').innerText = fmt(sal?.overtime_hourly_rate);
            document.getElementById('vAllowances').innerText = fmt(sal?.travel_allowance);
            document.getElementById('vDeductions').innerText = fmt(sal?.deductions);
            document.getElementById('vBioName').innerText = emp.name || '—';
            document.getElementById('vEmpCode').innerText = sal?.employee_code || '—';
            document.getElementById('vDesignation').innerText = sal?.designation || (emp.role || '—');
            document.getElementById('vDob').innerText = sal?.dob ? String(sal.dob).slice(0, 10) : '—';
            document.getElementById('vGender').innerText = sal?.gender || '—';
            document.getElementById('vMarital').innerText = sal?.marital_status || '—';
            document.getElementById('vReligion').innerText = sal?.religion || '—';
            document.getElementById('vBlood').innerText = sal?.blood_group || '—';
            document.getElementById('vAadhaar').innerText = sal?.aadhaar_number || '—';
            document.getElementById('vPan').innerText = sal?.pan_number || '—';
            document.getElementById('vBankName').innerText = sal?.bank_name || '—';
            document.getElementById('vBankAcc').innerText = sal?.bank_account_number || '—';
            document.getElementById('vBankIfsc').innerText = sal?.bank_ifsc || '—';
            document.getElementById('vAddress').innerText = sal?.address || '—';
            document.getElementById('vEmail').innerText = sal?.email || emp.email || '—';
            document.getElementById('vMobile').innerText = sal?.mobile_number || emp.phone || '—';
            document.getElementById('vPaymentMethod').innerText = sal?.payment_method ? sal.payment_method.replace('_', ' ').toUpperCase() : '—';
            document.getElementById('vUpiId').innerText = sal?.upi_id || '—';
            document.getElementById('vBankBranch').innerText = sal?.bank_branch || '—';
            document.getElementById('vNotes').innerText = sal?.notes || '—';

            const bioStatus = sal?.bio_approval_status || 'approved';
            const approveForm = document.getElementById('vApproveBioForm');
            const rejectForm = document.getElementById('vRejectBioForm');
            const approvalBar = document.getElementById('vBioApprovalBar');
            const editSalaryBtn = document.getElementById('vOpenEditSalaryBtn');
            approveForm.action = `/finance/salaries/${emp.id}/approve-bio`;
            rejectForm.action = `/finance/salaries/${emp.id}/reject-bio`;
            if (bioStatus === 'pending') {
                approvalBar.classList.remove('hidden');
            } else {
                approvalBar.classList.add('hidden');
            }
            editSalaryBtn.onclick = () => {
                document.getElementById('viewSalaryModal').classList.add('hidden');
                openSalaryModal(emp, sal);
            };
            document.getElementById('viewSalaryModal').classList.remove('hidden');
        }

        function validateAdminBioForm(form) {
            let valid = true;
            const setErr = (name, msg) => {
                const input = form.querySelector(`[name="${name}"]`);
                if (!input) return;
                const errEl = input.parentElement.querySelector('.js-bio-err');
                if (msg) {
                    valid = false;
                    input.classList.add('border-rose-500');
                    if (errEl) { errEl.textContent = msg; errEl.classList.remove('hidden'); }
                } else {
                    input.classList.remove('border-rose-500');
                    if (errEl) { errEl.textContent = ''; errEl.classList.add('hidden'); }
                }
            };

            const aadhaar = (form.querySelector('[name="aadhaar_number"]')?.value || '').replace(/\s+/g, '');
            setErr('aadhaar_number', aadhaar !== '' && !/^\d{12}$/.test(aadhaar) ? 'Aadhaar No must be exactly 12 numeric digits.' : '');

            const pan = (form.querySelector('[name="pan_number"]')?.value || '').trim().toUpperCase();
            setErr('pan_number', pan !== '' && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(pan) ? 'PAN No must be 10 characters (e.g. ABCDE1234F).' : '');

            const email = (form.querySelector('[name="email"]')?.value || '').trim();
            setErr('email', email !== '' && !/^[A-Za-z0-9._%+-]+@gmail\.com$/i.test(email) ? 'Email ID must be a valid @gmail.com address.' : '');

            const mobile = (form.querySelector('[name="mobile_number"]')?.value || '').replace(/\D+/g, '');
            setErr('mobile_number', mobile !== '' && !/^\d{10}$/.test(mobile) ? 'Mobile Number must be exactly 10 numeric digits.' : '');

            return valid;
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (@json(old('_bio_form') === 'admin_emp')) {
                document.getElementById('bioDataModal').classList.remove('hidden');
            }
            const viewBioId = new URLSearchParams(window.location.search).get('view_bio');
            if (viewBioId && bioEmployeesMap[viewBioId]) {
                const entry = bioEmployeesMap[viewBioId];
                openViewSalaryModal(entry, entry.sal || null);
            }
        });

        const bioEmployeesMap = @js(($allInternal ?? collect())->mapWithKeys(fn ($u) => [
            $u->id => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'phone' => $u->phone,
                'email' => $u->email,
                'sal' => $u->salaryStructure,
            ]
        ]));

        function openBioDataModal(userId = null) {
            const sel = document.getElementById('bioUserId');
            if (userId && sel) {
                sel.value = String(userId);
            }
            onBioEmployeeChange();
            document.getElementById('bioDataModal').classList.remove('hidden');
        }

        function onBioEmployeeChange() {
            const sel = document.getElementById('bioUserId');
            const uid = sel ? sel.value : '';
            const emp = bioEmployeesMap[uid];
            const sal = emp?.sal || null;
            document.getElementById('bioName').value = emp?.name || '';
            document.getElementById('bioEmpCode').value = sal?.employee_code || '';
            document.getElementById('bioDesignation').value = sal?.designation || '';
            document.getElementById('bioDob').value = sal?.dob ? String(sal.dob).slice(0, 10) : '';
            document.getElementById('bioGender').value = sal?.gender || '';
            document.getElementById('bioMarital').value = sal?.marital_status || '';
            document.getElementById('bioReligion').value = sal?.religion || '';
            document.getElementById('bioBlood').value = sal?.blood_group || '';
            document.getElementById('bioAadhaar').value = sal?.aadhaar_number || '';
            document.getElementById('bioPan').value = sal?.pan_number || '';
            document.getElementById('bioBankName').value = sal?.bank_name || '';
            document.getElementById('bioBankAcc').value = sal?.bank_account_number || '';
            document.getElementById('bioBankIfsc').value = sal?.bank_ifsc || '';
            document.getElementById('bioAddress').value = sal?.address || '';
            document.getElementById('bioEmail').value = sal?.email || emp?.email || '';
            document.getElementById('bioMobile').value = sal?.mobile_number || emp?.phone || '';
            document.getElementById('bioPaymentMethod').value = sal?.payment_method || 'bank_transfer';
            document.getElementById('bioUpiId').value = sal?.upi_id || '';
            document.getElementById('bioBankBranch').value = sal?.bank_branch || '';
            document.getElementById('bioNotes').value = sal?.notes || '';
        }

        function updateNetAnalysis() {
            const monthly = parseFloat(document.getElementById('fBaseMonthly').value) || 0;
            const allow = parseFloat(document.getElementById('fTravelAllowance').value) || 0;
            const ded = parseFloat(document.getElementById('fDeductions').value) || 0;
            const net = Math.max(0, monthly + allow - ded);
            const previewEl = document.getElementById('fNetMonthlyPreview');
            if (previewEl) {
                previewEl.textContent = '₹' + net.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        }

        function recalcRates() {
            const monthly = parseFloat(document.getElementById('fBaseMonthly').value);
            if (!isNaN(monthly) && monthly > 0) {
                const daily = (monthly / 26).toFixed(2);
                const weekly = (daily * 6).toFixed(2);
                const hourly = (daily / 8).toFixed(2);
                const ot = (hourly * 1.25).toFixed(2);

                document.getElementById('fDailyRate').value = daily;
                document.getElementById('fWeeklyRate').value = weekly;
                document.getElementById('fHourlyRate').value = hourly;
                document.getElementById('fOvertimeHourlyRate').value = ot;
            } else {
                document.getElementById('fDailyRate').value = '';
                document.getElementById('fWeeklyRate').value = '';
                document.getElementById('fHourlyRate').value = '';
                document.getElementById('fOvertimeHourlyRate').value = '';
            }
            updateNetAnalysis();
        }
    </script>

    {{-- View Employee Salary & Bio Data Modal --}}
    <div id="viewSalaryModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="viewModalTitle">Employee Salary &amp; Bio Data</h3>
                    <p class="text-xs text-slate-500" id="viewModalSub"></p>
                </div>
                <x-close-button onclick="document.getElementById('viewSalaryModal').classList.add('hidden')" />
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60"><span class="text-slate-500 block">Base Monthly</span><strong id="vBaseMonthly" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60"><span class="text-slate-500 block">Weekly Rate</span><strong id="vWeeklyRate" class="font-mono text-emerald-700 dark:text-emerald-400"></strong></div>
                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60"><span class="text-slate-500 block">Daily Rate</span><strong id="vDailyRate" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60"><span class="text-slate-500 block">Hourly Base</span><strong id="vHourlyRate" class="font-mono"></strong></div>
                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60"><span class="text-slate-500 block">Overtime / Hr</span><strong id="vOvertimeRate" class="font-mono"></strong></div>
                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60"><span class="text-slate-500 block">Allowances / Ded</span><div><strong id="vAllowances" class="font-mono text-emerald-600"></strong> / <strong id="vDeductions" class="font-mono text-rose-600"></strong></div></div>
            </div>

            <div class="border-t border-slate-100 dark:border-slate-800 pt-3 grid grid-cols-2 gap-3 text-xs">
                <div><span class="text-slate-500 block">Name</span><strong id="vBioName" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Employee ID</span><strong id="vEmpCode" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Designation</span><strong id="vDesignation" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">DOB</span><strong id="vDob" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Gender</span><strong id="vGender" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Marital Status</span><strong id="vMarital" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Religion</span><strong id="vReligion" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Blood Group</span><strong id="vBlood" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Aadhaar No</span><strong id="vAadhaar" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">PAN No</span><strong id="vPan" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Bank Name</span><strong id="vBankName" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Bank Account No</span><strong id="vBankAcc" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">IFSC Code</span><strong id="vBankIfsc" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Address</span><strong id="vAddress" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Email ID</span><strong id="vEmail" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Mobile Number</span><strong id="vMobile" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Payment Method</span><strong id="vPaymentMethod" class="text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">UPI ID</span><strong id="vUpiId" class="font-mono text-slate-900 dark:text-white"></strong></div>
                <div><span class="text-slate-500 block">Bank Branch</span><strong id="vBankBranch" class="text-slate-900 dark:text-white"></strong></div>
            </div>
            <div class="text-xs"><span class="text-slate-500 block">Notes</span><span id="vNotes" class="text-slate-700 dark:text-slate-300"></span></div>

            <div id="vBioApprovalBar" class="hidden pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <form id="vApproveBioForm" method="POST" action="">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-primary text-xs">Accept Bio Data</button>
                </form>
                <form id="vRejectBioForm" method="POST" action="" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="rejection_reason" placeholder="Rejection reason (optional)" class="text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                    <button type="submit" class="btn-secondary text-xs text-rose-600">Reject</button>
                </form>
            </div>

            <div class="flex justify-between items-center pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" id="vOpenEditSalaryBtn" class="btn-primary text-xs">Add / Edit Salary</button>
                <button type="button" onclick="document.getElementById('viewSalaryModal').classList.add('hidden')" class="btn-secondary">Close</button>
            </div>
        </div>
    </div>

    {{-- Add Employee Bio Data Modal --}}
    <div id="bioDataModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Add Employee Bio Data</h3>
                    <p class="text-xs text-slate-500">Save employee name, mobile, optional email &amp; Aadhaar, and bank account details.</p>
                </div>
                <x-close-button onclick="document.getElementById('bioDataModal').classList.add('hidden')" />
            </div>

            <form method="POST" action="{{ route('finance.salaries.bio-data') }}" onsubmit="return validateAdminBioForm(this)" class="space-y-3 mt-4 text-xs">
                @csrf
                <input type="hidden" name="_bio_form" value="admin_emp">
                <div>
                    <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Select Employee *</label>
                    <select name="user_id" id="bioUserId" onchange="onBioEmployeeChange()" required class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                        @foreach(($allInternal ?? collect()) as $empOpt)
                            <option value="{{ $empOpt->id }}">{{ $empOpt->name }} ({{ ucfirst($empOpt->role) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Name *</label>
                        <input type="text" name="employee_name" id="bioName" value="{{ old('_bio_form') === 'admin_emp' ? old('employee_name') : '' }}" required class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                        @if(old('_bio_form') === 'admin_emp') @error('employee_name') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Employee ID</label>
                        <input type="text" name="employee_code" id="bioEmpCode" value="{{ old('_bio_form') === 'admin_emp' ? old('employee_code') : '' }}" placeholder="EMP-001" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white font-mono" style="height: 38px;">
                        @if(old('_bio_form') === 'admin_emp') @error('employee_code') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Designation</label>
                        <input type="text" name="designation" id="bioDesignation" placeholder="Technician / Staff" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">DOB</label>
                        <input type="date" name="dob" id="bioDob" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Gender</label>
                        <select name="gender" id="bioGender" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                            <option value="">-- Select --</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Marital Status</label>
                        <select name="marital_status" id="bioMarital" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                            <option value="">-- Select --</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Religion</label>
                        <input type="text" name="religion" id="bioReligion" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Blood Group</label>
                        <select name="blood_group" id="bioBlood" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                            <option value="">-- Select --</option>
                            <option value="A+">A+</option><option value="A-">A-</option>
                            <option value="B+">B+</option><option value="B-">B-</option>
                            <option value="O+">O+</option><option value="O-">O-</option>
                            <option value="AB+">AB+</option><option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Aadhaar No <span class="text-[10px] text-slate-400">(12 digits)</span></label>
                        <input type="text" name="aadhaar_number" id="bioAadhaar" maxlength="12" inputmode="numeric" value="{{ old('_bio_form') === 'admin_emp' ? old('aadhaar_number') : '' }}" placeholder="12-digit number" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white font-mono" style="height: 38px;">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'admin_emp') @error('aadhaar_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">PAN No <span class="text-[10px] text-slate-400">(10 chars)</span></label>
                        <input type="text" name="pan_number" id="bioPan" maxlength="10" value="{{ old('_bio_form') === 'admin_emp' ? old('pan_number') : '' }}" placeholder="ABCDE1234F" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white font-mono uppercase" style="height: 38px;">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'admin_emp') @error('pan_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" id="bioBankName" value="{{ old('_bio_form') === 'admin_emp' ? old('bank_name') : '' }}" placeholder="HDFC, SBI" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Bank Account No</label>
                        <input type="text" name="bank_account_number" id="bioBankAcc" value="{{ old('_bio_form') === 'admin_emp' ? old('bank_account_number') : '' }}" placeholder="1234567890" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white font-mono" style="height: 38px;">
                        @if(old('_bio_form') === 'admin_emp') @error('bank_account_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">IFSC Code</label>
                        <input type="text" name="bank_ifsc" id="bioBankIfsc" value="{{ old('_bio_form') === 'admin_emp' ? old('bank_ifsc') : '' }}" placeholder="HDFC0001234" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white font-mono uppercase" style="height: 38px;">
                        @if(old('_bio_form') === 'admin_emp') @error('bank_ifsc') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Address</label>
                        <input type="text" name="address" id="bioAddress" value="{{ old('_bio_form') === 'admin_emp' ? old('address') : '' }}" placeholder="Full address" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Email ID <span class="text-[10px] text-slate-400">(@gmail.com)</span></label>
                        <input type="email" name="email" id="bioEmail" value="{{ old('_bio_form') === 'admin_emp' ? old('email') : '' }}" placeholder="name@gmail.com" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'admin_emp') @error('email') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Mobile Number <span class="text-[10px] text-slate-400">(10 digits)</span></label>
                        <input type="text" name="mobile_number" id="bioMobile" maxlength="10" inputmode="numeric" value="{{ old('_bio_form') === 'admin_emp' ? old('mobile_number') : '' }}" placeholder="9876543210" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white font-mono" style="height: 38px;">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'admin_emp') @error('mobile_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Payment Method</label>
                        <select name="payment_method" id="bioPaymentMethod" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI / GPay</option>
                            <option value="cash">Cash Voucher</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Bank Branch</label>
                        <input type="text" name="bank_branch" id="bioBankBranch" placeholder="Branch" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">UPI ID</label>
                        <input type="text" name="upi_id" id="bioUpiId" placeholder="mobile@upi" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1">Notes <span class="text-[10px] text-slate-400">(Optional)</span></label>
                    <input type="text" name="notes" id="bioNotes" placeholder="Bio notes" class="w-full text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white" style="height: 38px;">
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" onclick="document.getElementById('bioDataModal').classList.add('hidden')" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save Bio Data</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
