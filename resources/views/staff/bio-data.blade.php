<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-xl text-slate-900 dark:text-white leading-tight">
                {{ __('Employee & Worker Bio Data') }}
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openStaffEmpBioModal()" class="btn-primary text-xs">
                    Add Employee Bio Data
                </button>
                <button type="button" onclick="openStaffWorkerBioModal()" class="btn-secondary text-xs">
                    Add Daily Worker Bio Data
                </button>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <x-employee-subnav />

        @if(session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Employee Bio Data Section (No Salary Costs) --}}
        <div class="crm-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Employee Bio Data Submissions</h3>
                    <p class="text-xs text-slate-500">Add or update employee personal, KYC, and bank details. Admin reviews and sets salary rates separately.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40">
                            <th class="py-3 px-3">Employee</th>
                            <th class="py-3 px-3">Role</th>
                            <th class="py-3 px-3">Mobile</th>
                            <th class="py-3 px-3">Aadhaar / PAN</th>
                            <th class="py-3 px-3">Bank / UPI</th>
                            <th class="py-3 px-3">Admin Status</th>
                            <th class="py-3 px-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($employees as $emp)
                            @php
                                $sal = $emp->salaryStructure;
                                $bioStatus = $sal?->bio_approval_status ?? 'approved';
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $emp->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $sal?->email ?: $emp->email }}</div>
                                </td>
                                <td class="py-3 px-3 capitalize text-slate-600 dark:text-slate-400">{{ $emp->role }}</td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">{{ $sal?->mobile_number ?: '—' }}</td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">
                                    <div>{{ $sal?->aadhaar_number ?: '—' }}</div>
                                    @if($sal?->pan_number)
                                        <div class="text-[10px] text-slate-400">PAN: {{ $sal->pan_number }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">
                                    @if($sal?->bank_account_number)
                                        <div>{{ $sal->bank_name ?: 'Bank' }} • {{ $sal->bank_account_number }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $sal->bank_ifsc }}</div>
                                    @elseif($sal?->upi_id)
                                        <div>UPI: {{ $sal->upi_id }}</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if(!$sal)
                                        <span class="text-slate-400">Not submitted</span>
                                    @elseif($bioStatus === 'pending')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Pending Review</span>
                                    @elseif($bioStatus === 'rejected')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">Rejected</span>
                                        @if($sal->rejection_reason)
                                            <div class="text-[10px] text-rose-600 mt-0.5">{{ $sal->rejection_reason }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Approved</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2.5">
                                        <button type="button" onclick="openStaffViewEmpBioModal({{ json_encode($emp) }}, {{ json_encode($sal) }})" class="text-slate-700 dark:text-slate-200 hover:underline font-semibold cursor-pointer">View</button>
                                        <button type="button" onclick="openStaffEmpBioModal({{ json_encode($emp) }}, {{ json_encode($sal) }})" class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold cursor-pointer">Edit Bio</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-slate-400">No employees found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Daily Worker Bio Data Section --}}
        <div class="crm-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Daily Worker Bio Data Submissions</h3>
                    <p class="text-xs text-slate-500">Submit daily worker KYC & bank bio data for Admin acceptance or rejection.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40">
                            <th class="py-3 px-3">Worker Name</th>
                            <th class="py-3 px-3">Mobile</th>
                            <th class="py-3 px-3">Aadhaar / PAN</th>
                            <th class="py-3 px-3">Bank / UPI</th>
                            <th class="py-3 px-3">Admin Status</th>
                            <th class="py-3 px-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($workers as $worker)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2.5">
                                        @if($worker->photo_url)
                                            <img src="{{ $worker->photo_url }}" alt="{{ $worker->name }}" class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                            <div class="hidden w-8 h-8 rounded-full text-white items-center justify-center font-bold text-xs shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                                                {{ strtoupper(mb_substr($worker->name, 0, 1)) }}
                                            </div>
                                        @else
                                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center font-bold text-xs shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                                                {{ strtoupper(mb_substr($worker->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900 dark:text-white truncate">{{ $worker->name }}</div>
                                            @if($worker->email)
                                                <div class="text-[10px] text-slate-400 truncate">{{ $worker->email }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">{{ $worker->phone ?: '—' }}</td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">
                                    <div>{{ $worker->aadhaar_number ?: '—' }}</div>
                                    @if($worker->pan_number)
                                        <div class="text-[10px] text-slate-400">PAN: {{ $worker->pan_number }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">
                                    @if($worker->bank_account_number)
                                        <div>{{ $worker->bank_name ?: 'Bank' }} • {{ $worker->bank_account_number }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $worker->bank_ifsc }}</div>
                                    @elseif($worker->upi_id)
                                        <div>UPI: {{ $worker->upi_id }}</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if($worker->registration_status === 'pending')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Pending Review</span>
                                    @elseif($worker->registration_status === 'rejected')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">Rejected</span>
                                        @if($worker->rejection_reason)
                                            <div class="text-[10px] text-rose-600 mt-0.5">{{ $worker->rejection_reason }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Approved</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2.5">
                                        <button type="button" onclick="openStaffViewWorkerBioModal({{ json_encode($worker) }})" class="text-slate-700 dark:text-slate-200 hover:underline font-semibold cursor-pointer">View</button>
                                        <button type="button" onclick="openStaffWorkerBioModal({{ json_encode($worker) }})" class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold cursor-pointer">Edit Bio</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">No daily workers submitted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Add/Edit Employee Bio Data Modal (No Salary Costs) --}}
    <div id="staffEmpBioModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
        <div class="crm-card bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="staffEmpBioTitle">Add Employee Bio Data</h3>
                    <p class="text-xs text-slate-500">Submitted for Admin approval (salary rates are set by Admin only).</p>
                </div>
                <x-close-button onclick="document.getElementById('staffEmpBioModal').classList.add('hidden')" />
            </div>
            <form method="POST" action="{{ route('staff.bio-data.employee.store') }}" onsubmit="return validateBioForm(this, 'mobile_number')" class="space-y-4">
                @csrf
                <input type="hidden" name="_bio_form" value="staff_emp">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Existing Employee (or leave blank for new)</label>
                        <select name="user_id" id="se_user_id" onchange="onStaffEmpSelectChange()" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Create New Employee --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }} ({{ ucfirst($emp->role) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Role (for New Employee)</label>
                        <select name="role" id="se_role" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="staff">Staff</option>
                            <option value="technician">Technician</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Name *</label>
                        <input type="text" name="employee_name" id="se_name" value="{{ old('_bio_form') === 'staff_emp' ? old('employee_name') : '' }}" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                        @if(old('_bio_form') === 'staff_emp') @error('employee_name') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Employee ID</label>
                        <input type="text" name="employee_code" id="se_emp_code" value="{{ old('_bio_form') === 'staff_emp' ? old('employee_code') : '' }}" placeholder="EMP-001" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        @if(old('_bio_form') === 'staff_emp') @error('employee_code') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Designation</label>
                        <input type="text" name="designation" id="se_designation" value="{{ old('_bio_form') === 'staff_emp' ? old('designation') : '' }}" placeholder="Technician / Staff" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">DOB</label>
                        <input type="date" name="dob" id="se_dob" value="{{ old('_bio_form') === 'staff_emp' ? old('dob') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Gender</label>
                        <select name="gender" id="se_gender" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Select --</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Marital Status</label>
                        <select name="marital_status" id="se_marital" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Select --</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Religion</label>
                        <input type="text" name="religion" id="se_religion" value="{{ old('_bio_form') === 'staff_emp' ? old('religion') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Blood Group</label>
                        <select name="blood_group" id="se_blood" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Select --</option>
                            <option value="A+">A+</option><option value="A-">A-</option>
                            <option value="B+">B+</option><option value="B-">B-</option>
                            <option value="O+">O+</option><option value="O-">O-</option>
                            <option value="AB+">AB+</option><option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Aadhaar No <span class="text-[10px] text-slate-400">(12 digits)</span></label>
                        <input type="text" name="aadhaar_number" id="se_aadhaar" maxlength="12" inputmode="numeric" value="{{ old('_bio_form') === 'staff_emp' ? old('aadhaar_number') : '' }}" placeholder="12-digit number" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_emp') @error('aadhaar_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">PAN No <span class="text-[10px] text-slate-400">(10 chars)</span></label>
                        <input type="text" name="pan_number" id="se_pan" maxlength="10" value="{{ old('_bio_form') === 'staff_emp' ? old('pan_number') : '' }}" placeholder="ABCDE1234F" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 uppercase font-mono">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_emp') @error('pan_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" id="se_bank_name" value="{{ old('_bio_form') === 'staff_emp' ? old('bank_name') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bank Account No</label>
                        <input type="text" name="bank_account_number" id="se_account_no" value="{{ old('_bio_form') === 'staff_emp' ? old('bank_account_number') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        @if(old('_bio_form') === 'staff_emp') @error('bank_account_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">IFSC Code</label>
                        <input type="text" name="bank_ifsc" id="se_ifsc" value="{{ old('_bio_form') === 'staff_emp' ? old('bank_ifsc') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 uppercase font-mono">
                        @if(old('_bio_form') === 'staff_emp') @error('bank_ifsc') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email ID <span class="text-[10px] text-slate-400">(@gmail.com)</span></label>
                        <input type="email" name="email" id="se_email" value="{{ old('_bio_form') === 'staff_emp' ? old('email') : '' }}" placeholder="name@gmail.com" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_emp') @error('email') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Mobile Number <span class="text-[10px] text-slate-400">(10 digits)</span></label>
                        <input type="text" name="mobile_number" id="se_mobile" maxlength="10" inputmode="numeric" value="{{ old('_bio_form') === 'staff_emp' ? old('mobile_number') : '' }}" placeholder="10-digit number" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_emp') @error('mobile_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Address</label>
                        <textarea name="address" id="se_address" rows="3" placeholder="Enter full residential / permanent address..." style="height: auto !important; min-height: 76px;" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 resize-y">{{ old('_bio_form') === 'staff_emp' ? old('address') : '' }}</textarea>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bank Branch</label>
                        <input type="text" name="bank_branch" id="se_branch" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">UPI ID</label>
                        <input type="text" name="upi_id" id="se_upi" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Notes</label>
                        <textarea name="notes" id="se_notes" rows="3" placeholder="Additional remarks, emergency contact, or verification notes..." style="height: auto !important; min-height: 76px;" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 resize-y"></textarea>
                    </div>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" onclick="document.getElementById('staffEmpBioModal').classList.add('hidden')" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Submit Employee Bio Data</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Add Daily Worker Bio Data Modal --}}
    <div id="staffWorkerBioModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
        <div class="crm-card bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="staffWorkerBioTitle">Add Daily Worker Bio Data</h3>
                    <p class="text-xs text-slate-500">Submitted for Admin acceptance or rejection.</p>
                </div>
                <x-close-button onclick="document.getElementById('staffWorkerBioModal').classList.add('hidden')" />
            </div>
            <form method="POST" action="{{ route('staff.bio-data.worker.store') }}" enctype="multipart/form-data" onsubmit="return validateBioForm(this, 'phone')" class="space-y-4">
                @csrf
                <input type="hidden" name="_bio_form" value="staff_worker">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Existing Worker (or leave blank for new)</label>
                    <select name="worker_id" id="sw_worker_id" onchange="onStaffWorkerSelectChange()" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                        <option value="">-- Create New Worker --</option>
                        @foreach($workers as $wOpt)
                            <option value="{{ $wOpt->id }}" @selected(old('_bio_form') === 'staff_worker' && (string) old('worker_id') === (string) $wOpt->id)>{{ $wOpt->name }}{{ $wOpt->phone ? ' (' . $wOpt->phone . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Name *</label>
                        <input type="text" name="name" id="sw_name" value="{{ old('_bio_form') === 'staff_worker' ? old('name') : '' }}" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                        @if(old('_bio_form') === 'staff_worker') @error('name') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Employee ID</label>
                        <input type="text" name="employee_code" id="sw_emp_code" value="{{ old('_bio_form') === 'staff_worker' ? old('employee_code') : '' }}" placeholder="WRK-001" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        @if(old('_bio_form') === 'staff_worker') @error('employee_code') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Designation</label>
                        <input type="text" name="designation" id="sw_designation" value="{{ old('_bio_form') === 'staff_worker' ? old('designation') : '' }}" placeholder="Daily Worker / Helper" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">DOB</label>
                        <input type="date" name="dob" id="sw_dob" value="{{ old('_bio_form') === 'staff_worker' ? old('dob') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Gender</label>
                        <select name="gender" id="sw_gender" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Select --</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Marital Status</label>
                        <select name="marital_status" id="sw_marital" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Select --</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Religion</label>
                        <input type="text" name="religion" id="sw_religion" value="{{ old('_bio_form') === 'staff_worker' ? old('religion') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Blood Group</label>
                        <select name="blood_group" id="sw_blood" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                            <option value="">-- Select --</option>
                            <option value="A+">A+</option><option value="A-">A-</option>
                            <option value="B+">B+</option><option value="B-">B-</option>
                            <option value="O+">O+</option><option value="O-">O-</option>
                            <option value="AB+">AB+</option><option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Aadhaar No <span class="text-[10px] text-slate-400">(12 digits)</span></label>
                        <input type="text" name="aadhaar_number" id="sw_aadhaar" maxlength="12" inputmode="numeric" value="{{ old('_bio_form') === 'staff_worker' ? old('aadhaar_number') : '' }}" placeholder="12-digit number" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_worker') @error('aadhaar_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">PAN No <span class="text-[10px] text-slate-400">(10 chars)</span></label>
                        <input type="text" name="pan_number" id="sw_pan" maxlength="10" value="{{ old('_bio_form') === 'staff_worker' ? old('pan_number') : '' }}" placeholder="ABCDE1234F" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 uppercase font-mono">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_worker') @error('pan_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" id="sw_bank_name" value="{{ old('_bio_form') === 'staff_worker' ? old('bank_name') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bank Account No</label>
                        <input type="text" name="bank_account_number" id="sw_account_no" value="{{ old('_bio_form') === 'staff_worker' ? old('bank_account_number') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        @if(old('_bio_form') === 'staff_worker') @error('bank_account_number') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">IFSC Code</label>
                        <input type="text" name="bank_ifsc" id="sw_ifsc" value="{{ old('_bio_form') === 'staff_worker' ? old('bank_ifsc') : '' }}" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 uppercase font-mono">
                        @if(old('_bio_form') === 'staff_worker') @error('bank_ifsc') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email ID <span class="text-[10px] text-slate-400">(@gmail.com)</span></label>
                        <input type="email" name="email" id="sw_email" value="{{ old('_bio_form') === 'staff_worker' ? old('email') : '' }}" placeholder="name@gmail.com" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_worker') @error('email') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Mobile Number <span class="text-[10px] text-slate-400">(10 digits)</span></label>
                        <input type="text" name="phone" id="sw_phone" maxlength="10" inputmode="numeric" value="{{ old('_bio_form') === 'staff_worker' ? old('phone') : '' }}" placeholder="10-digit number" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 font-mono">
                        <p class="js-bio-err text-[11px] text-rose-600 mt-1 font-medium hidden"></p>
                        @if(old('_bio_form') === 'staff_worker') @error('phone') <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror @endif
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Address</label>
                        <textarea name="address" id="sw_address" rows="3" placeholder="Enter full residential / permanent address..." style="height: auto !important; min-height: 76px;" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 resize-y">{{ old('_bio_form') === 'staff_worker' ? old('address') : '' }}</textarea>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bank Branch</label>
                        <input type="text" name="bank_branch" id="sw_branch" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">UPI ID</label>
                        <input type="text" name="upi_id" id="sw_upi" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Notes</label>
                        <textarea name="notes" id="sw_notes" rows="3" placeholder="Additional remarks, emergency contact, or verification notes..." style="height: auto !important; min-height: 76px;" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3 py-2 resize-y"></textarea>
                    </div>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" onclick="document.getElementById('staffWorkerBioModal').classList.add('hidden')" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Submit Worker Bio Data</button>
                </div>
            </form>
        </div>
    </div>

    {{-- View Full Bio Data & Admin Result Modal --}}
    <div id="staffViewBioModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
        <div class="crm-card bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="svTitle">Bio Data Details</h3>
                    <p class="text-xs text-slate-500" id="svSub"></p>
                </div>
                <x-close-button onclick="document.getElementById('staffViewBioModal').classList.add('hidden')" />
            </div>
            <div id="svBody" class="grid grid-cols-2 gap-3 text-xs"></div>
            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                <button type="button" onclick="document.getElementById('staffViewBioModal').classList.add('hidden')" class="btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <script>
        const staffEmployeesMap = @json($employees->keyBy('id'));
        const staffWorkersMap = @json($workers->keyBy('id'));

        function onStaffEmpSelectChange() {
            const id = document.getElementById('se_user_id').value;
            const emp = staffEmployeesMap[id] || null;
            const sal = emp ? (emp.salary_structure || null) : null;
            document.getElementById('se_name').value = emp ? (emp.name || '') : '';
            document.getElementById('se_emp_code').value = sal ? (sal.employee_code || '') : '';
            document.getElementById('se_designation').value = sal ? (sal.designation || '') : '';
            document.getElementById('se_dob').value = sal?.dob ? String(sal.dob).slice(0, 10) : '';
            document.getElementById('se_gender').value = sal ? (sal.gender || '') : '';
            document.getElementById('se_marital').value = sal ? (sal.marital_status || '') : '';
            document.getElementById('se_religion').value = sal ? (sal.religion || '') : '';
            document.getElementById('se_blood').value = sal ? (sal.blood_group || '') : '';
            document.getElementById('se_aadhaar').value = sal ? (sal.aadhaar_number || '') : '';
            document.getElementById('se_pan').value = sal ? (sal.pan_number || '') : '';
            document.getElementById('se_bank_name').value = sal ? (sal.bank_name || '') : '';
            document.getElementById('se_account_no').value = sal ? (sal.bank_account_number || '') : '';
            document.getElementById('se_ifsc').value = sal ? (sal.bank_ifsc || '') : '';
            document.getElementById('se_address').value = sal ? (sal.address || '') : '';
            document.getElementById('se_email').value = sal ? (sal.email || emp.email || '') : '';
            document.getElementById('se_mobile').value = sal ? (sal.mobile_number || '') : '';
            document.getElementById('se_branch').value = sal ? (sal.bank_branch || '') : '';
            document.getElementById('se_upi').value = sal ? (sal.upi_id || '') : '';
            document.getElementById('se_notes').value = sal ? (sal.notes || '') : '';
        }

        function openStaffEmpBioModal(emp = null, sal = null) {
            document.getElementById('se_user_id').value = emp ? emp.id : '';
            if (emp) {
                document.getElementById('staffEmpBioTitle').innerText = 'Edit Employee Bio Data — ' + emp.name;
                onStaffEmpSelectChange();
            } else {
                document.getElementById('staffEmpBioTitle').innerText = 'Add Employee Bio Data';
                onStaffEmpSelectChange();
            }
            document.getElementById('staffEmpBioModal').classList.remove('hidden');
        }

        function onStaffWorkerSelectChange() {
            const id = document.getElementById('sw_worker_id').value;
            const w = staffWorkersMap[id] || null;
            document.getElementById('sw_name').value = w ? (w.name || '') : '';
            document.getElementById('sw_emp_code').value = w ? (w.employee_code || '') : '';
            document.getElementById('sw_designation').value = w ? (w.designation || '') : '';
            document.getElementById('sw_dob').value = w?.dob ? String(w.dob).slice(0, 10) : '';
            document.getElementById('sw_gender').value = w ? (w.gender || '') : '';
            document.getElementById('sw_marital').value = w ? (w.marital_status || '') : '';
            document.getElementById('sw_religion').value = w ? (w.religion || '') : '';
            document.getElementById('sw_blood').value = w ? (w.blood_group || '') : '';
            document.getElementById('sw_aadhaar').value = w ? (w.aadhaar_number || '') : '';
            document.getElementById('sw_pan').value = w ? (w.pan_number || '') : '';
            document.getElementById('sw_bank_name').value = w ? (w.bank_name || '') : '';
            document.getElementById('sw_account_no').value = w ? (w.bank_account_number || '') : '';
            document.getElementById('sw_ifsc').value = w ? (w.bank_ifsc || '') : '';
            document.getElementById('sw_address').value = w ? (w.address || '') : '';
            document.getElementById('sw_email').value = w ? (w.email || '') : '';
            document.getElementById('sw_phone').value = w ? (w.phone || '') : '';
            document.getElementById('sw_branch').value = w ? (w.bank_branch || '') : '';
            document.getElementById('sw_upi').value = w ? (w.upi_id || '') : '';
            document.getElementById('sw_notes').value = w ? (w.notes || '') : '';
        }

        function openStaffWorkerBioModal(worker = null) {
            document.getElementById('sw_worker_id').value = worker ? worker.id : '';
            document.getElementById('staffWorkerBioTitle').innerText = worker
                ? ('Edit Worker Bio Data — ' + worker.name)
                : 'Add Daily Worker Bio Data';
            onStaffWorkerSelectChange();
            document.getElementById('staffWorkerBioModal').classList.remove('hidden');
        }

        function renderBioField(label, val, full = false) {
            return `<div class="${full ? 'col-span-2' : ''} p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/40"><div class="text-[10px] text-slate-400 uppercase">${label}</div><div class="font-semibold text-slate-900 dark:text-white mt-0.5 break-all">${val || '—'}</div></div>`;
        }

        function openStaffViewEmpBioModal(emp, sal) {
            document.getElementById('svTitle').innerText = emp.name + ' — Employee Bio Data';
            const status = sal ? (sal.bio_approval_status || 'approved').toUpperCase() : 'NOT SUBMITTED';
            document.getElementById('svSub').innerText = 'Role: ' + (emp.role || '').toUpperCase() + ' • Status: ' + status;
            document.getElementById('svBody').innerHTML =
                renderBioField('Name', emp.name) +
                renderBioField('Employee ID', sal?.employee_code) +
                renderBioField('Designation', sal?.designation || emp.role) +
                renderBioField('DOB', sal?.dob ? String(sal.dob).slice(0, 10) : '') +
                renderBioField('Gender', sal?.gender) +
                renderBioField('Marital Status', sal?.marital_status) +
                renderBioField('Religion', sal?.religion) +
                renderBioField('Blood Group', sal?.blood_group) +
                renderBioField('Aadhaar No', sal?.aadhaar_number) +
                renderBioField('PAN No', sal?.pan_number) +
                renderBioField('Bank Name', sal?.bank_name) +
                renderBioField('Bank Account No', sal?.bank_account_number) +
                renderBioField('IFSC Code', sal?.bank_ifsc) +
                renderBioField('Address', sal?.address) +
                renderBioField('Email ID', sal?.email || emp.email) +
                renderBioField('Mobile Number', sal?.mobile_number) +
                renderBioField('Bank Branch', sal?.bank_branch) +
                renderBioField('UPI ID', sal?.upi_id) +
                renderBioField('Admin Decision', status) +
                (sal?.rejection_reason ? renderBioField('Rejection Reason', sal.rejection_reason, true) : '') +
                renderBioField('Notes', sal?.notes, true);
            document.getElementById('staffViewBioModal').classList.remove('hidden');
        }

        function openStaffViewWorkerBioModal(worker) {
            document.getElementById('svTitle').innerText = worker.name + ' — Daily Worker Bio Data';
            const status = (worker.registration_status || 'approved').toUpperCase();
            document.getElementById('svSub').innerText = 'Status: ' + status;
            const photoHeader = worker.photo_url
                ? `<div class="col-span-2 flex items-center gap-3 p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/40"><img src="${worker.photo_url}" alt="${worker.name}" class="w-14 h-14 rounded-full object-cover border border-slate-200 dark:border-slate-700"><div class="text-xs"><div class="font-bold text-slate-900 dark:text-white">${worker.name}</div><div class="text-slate-500">${worker.phone || '—'}</div></div></div>`
                : '';
            document.getElementById('svBody').innerHTML =
                photoHeader +
                renderBioField('Name', worker.name) +
                renderBioField('Employee ID', worker.employee_code) +
                renderBioField('Designation', worker.designation) +
                renderBioField('DOB', worker.dob ? String(worker.dob).slice(0, 10) : '') +
                renderBioField('Gender', worker.gender) +
                renderBioField('Marital Status', worker.marital_status) +
                renderBioField('Religion', worker.religion) +
                renderBioField('Blood Group', worker.blood_group) +
                renderBioField('Aadhaar No', worker.aadhaar_number) +
                renderBioField('PAN No', worker.pan_number) +
                renderBioField('Bank Name', worker.bank_name) +
                renderBioField('Bank Account No', worker.bank_account_number) +
                renderBioField('IFSC Code', worker.bank_ifsc) +
                renderBioField('Address', worker.address) +
                renderBioField('Email ID', worker.email) +
                renderBioField('Mobile Number', worker.phone) +
                renderBioField('Bank Branch', worker.bank_branch) +
                renderBioField('UPI ID', worker.upi_id) +
                renderBioField('Admin Decision', status) +
                (worker.rejection_reason ? renderBioField('Rejection Reason', worker.rejection_reason, true) : '') +
                renderBioField('Notes', worker.notes, true);
            document.getElementById('staffViewBioModal').classList.remove('hidden');
        }

        function validateBioForm(form, mobileField) {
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

            const mobile = (form.querySelector(`[name="${mobileField}"]`)?.value || '').replace(/\D+/g, '');
            setErr(mobileField, mobile !== '' && !/^\d{10}$/.test(mobile) ? 'Mobile Number must be exactly 10 numeric digits.' : '');

            return valid;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const oldForm = @json(old('_bio_form'));
            if (oldForm === 'staff_emp') {
                document.getElementById('staffEmpBioModal').classList.remove('hidden');
            } else if (oldForm === 'staff_worker') {
                document.getElementById('staffWorkerBioModal').classList.remove('hidden');
            }
            const params = new URLSearchParams(window.location.search);
            const viewBioId = params.get('view_bio');
            const viewWorkerId = params.get('view_worker');
            const editWorkerId = params.get('edit_worker');
            const addWorkerBio = params.get('add_worker_bio');
            if (viewBioId && staffEmployeesMap[viewBioId]) {
                const emp = staffEmployeesMap[viewBioId];
                openStaffViewEmpBioModal(emp, emp.salary_structure || null);
            } else if (editWorkerId && staffWorkersMap[editWorkerId]) {
                openStaffWorkerBioModal(staffWorkersMap[editWorkerId]);
            } else if (addWorkerBio === '1') {
                openStaffWorkerBioModal(null);
            } else if (viewWorkerId && staffWorkersMap[viewWorkerId]) {
                openStaffViewWorkerBioModal(staffWorkersMap[viewWorkerId]);
            }
        });
    </script>
</x-app-layout>
