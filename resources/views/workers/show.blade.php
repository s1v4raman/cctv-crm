<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('workers.index') }}" class="back-link">&larr; Back</a>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-1">
                <div class="flex items-center gap-3">
                    @if($worker->photo_url)
                        <img src="{{ $worker->photo_url }}" alt="{{ $worker->name }}" class="w-11 h-11 rounded-full object-cover shrink-0 ring-2 ring-slate-200 dark:ring-slate-700 shadow-xs" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                        <div class="hidden w-11 h-11 rounded-full text-white items-center justify-center font-bold text-base shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                            {{ strtoupper(mb_substr($worker->name, 0, 1)) }}
                        </div>
                    @else
                        <div class="w-11 h-11 rounded-full text-white flex items-center justify-center font-bold text-base shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                            {{ strtoupper(mb_substr($worker->name, 0, 1)) }}
                        </div>
                    @endif
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ $worker->name }}</h2>
                    <span class="text-sm font-bold {{ $worker->is_active ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $worker->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    @if(auth()->user()->isAdmin())
                    <a href="{{ route('wages.index') }}" class="btn-secondary">
                        Sunday Payday Console
                    </a>
                    @endif
                    @if(auth()->user()->isOffice())
                    <a href="{{ route('staff.bio-data.index', ['edit_worker' => $worker->id]) }}" class="btn-primary">
                        Add / Edit Bio Data
                    </a>
                    <a href="{{ route('workers.edit', $worker) }}" class="btn-secondary">
                        Edit Details
                    </a>
                    @endif
                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('workers.destroy', $worker) }}" data-confirm="Are you sure you want to delete worker {{ $worker->name }}?" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="danger-link p-0 bg-transparent border-0 cursor-pointer text-xs ml-2">Delete</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </x-slot>

    @php
        $isAdmin = auth()->user()->isAdmin();
    @endphp

    <div class="max-w-[1200px] mx-auto space-y-6">
        @if (session('status'))
            <div class="p-3 bg-white dark:bg-slate-900 border border-emerald-500 text-emerald-700 dark:text-emerald-300 rounded text-xs">
                {{ session('status') }}
            </div>
        @endif

        {{-- Stat Cards --}}
        <div class="grid grid-cols-2 {{ $isAdmin ? 'md:grid-cols-4' : 'md:grid-cols-2' }} gap-4">
            <div class="stat-card">
                <div class="stat-label">Days Logged</div>
                <div class="stat-value">{{ $totalDaysWorked }}</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Worker Status</div>
                <div class="stat-value {{ $worker->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                    {{ $worker->is_active ? __('Active') : __('Inactive') }}
                </div>
            </div>

            @if($isAdmin)
                <div class="stat-card">
                    <div class="stat-label">Total Lifetime Earned</div>
                    <div class="stat-value">&#8377;{{ number_format($totalEarned, 0) }}</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Outstanding Balance</div>
                    <div class="stat-value">&#8377;{{ number_format($runningBalance, 0) }}</div>
                </div>
            @endif
        </div>

        {{-- Section 1: Worker Profile & Full Bio Data Two-column table (5.5) --}}
        <div class="crm-section">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h3 class="mb-0 pb-0 border-0" style="border: none !important; margin-bottom: 0 !important; padding-bottom: 0 !important;">Worker Information &amp; Bio Data</h3>
                @if(auth()->user()->isOffice())
                    <a href="{{ route('staff.bio-data.index', ['edit_worker' => $worker->id]) }}" class="btn-secondary text-xs">
                        Add / Edit Bio Data
                    </a>
                @endif
            </div>
            <table class="crm-table">
                <tbody>
                    <tr>
                        <td class="w-1/3 text-slate-500 font-bold">Worker Name</td>
                        <td class="w-2/3 text-slate-900 dark:text-white">{{ $worker->name }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Employee ID</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $worker->employee_code ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Designation</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->designation ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Phone Number</td>
                        <td class="text-slate-900 dark:text-white">
                            @if($worker->phone)
                                <a href="tel:{{ $worker->phone }}" class="action-link">{{ $worker->phone }}</a>
                            @else
                                Not specified
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Email ID</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->email ?: 'Not specified' }}</td>
                    </tr>
                    @if($isAdmin)
                    <tr>
                        <td class="text-slate-500 font-bold">Daily Wage Rate</td>
                        <td class="text-slate-900 dark:text-white">&#8377;{{ number_format($worker->daily_rate, 2) }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="text-slate-500 font-bold">Skills</td>
                        <td class="text-slate-900 dark:text-white">
                            @if($worker->skills && is_array($worker->skills))
                                {{ implode(', ', array_map('ucfirst', $worker->skills)) }}
                            @else
                                General Assistant
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Date of Birth</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->dob ? $worker->dob->format('d M Y') : 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Gender</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->gender ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Marital Status</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->marital_status ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Religion</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->religion ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Blood Group</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->blood_group ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Aadhaar Number</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $worker->aadhaar_number ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">PAN Number</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $worker->pan_number ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Address</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->address ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Bank Name</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->bank_name ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Bank Account No</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $worker->bank_account_number ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">IFSC Code</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $worker->bank_ifsc ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Bank Branch</td>
                        <td class="text-slate-900 dark:text-white">{{ $worker->bank_branch ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">UPI ID</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $worker->upi_id ?: 'Not specified' }}</td>
                    </tr>
                    @if($worker->notes)
                        <tr>
                            <td class="text-slate-500 font-bold">Notes</td>
                            <td class="text-slate-900 dark:text-white whitespace-pre-line">{{ $worker->notes }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Section 2: Attendance & Work Shifts (5.3) --}}
        <div class="crm-section">
            <h3>Attendance & Work Shifts ({{ $attendances->total() }})</h3>
            <div class="overflow-x-auto">
                <table class="crm-table">
                    <thead>
                        <tr>
                            <th class="nowrap">Work Date</th>
                            <th class="nowrap">Project</th>
                            <th class="nowrap">Shift</th>
                            @if($isAdmin)
                                <th class="nowrap">Daily Rate</th>
                            @endif
                            <th class="nowrap">Cabling Metres</th>
                            @if($isAdmin)
                                <th>Extras</th>
                                <th>Total Amount</th>
                                <th class="nowrap">Status</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendances as $att)
                        <tr>
                            <td class="nowrap font-mono">
                                {{ $att->workDay->work_date->format('d M Y') }}
                            </td>
                            <td class="nowrap">
                                <a href="{{ route('projects.show', $att->workDay->project) }}" class="action-link">
                                    {{ $att->workDay->project->project_code }}
                                </a>
                            </td>
                            <td class="nowrap">
                                {{ $att->attendance_type === 'full_day' ? 'Full Day' : 'Half Day' }}
                            </td>
                            @if($isAdmin)
                                <td class="nowrap">&#8377;{{ number_format($att->daily_rate_snapshot, 2) }}</td>
                            @endif
                            <td class="nowrap">
                                @if($att->cabling_metres > 0)
                                    {{ $att->cabling_metres }} m @if($isAdmin)(+&#8377;{{ number_format($att->cabling_amount, 2) }})@endif
                                @else
                                    —
                                @endif
                            </td>
                            @if($isAdmin)
                                <td>
                                    @if($att->extra_amount > 0)
                                        +&#8377;{{ number_format($att->extra_amount, 2) }} ({{ $att->extra_description }})
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="font-bold text-slate-900 dark:text-white">&#8377;{{ number_format($att->total_amount, 2) }}</td>
                                <td class="nowrap">
                                    @if($att->is_paid)
                                        <span class="status-won">Paid</span>
                                    @else
                                        <span class="status-quoted">Unpaid</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 8 : 4 }}" class="text-center py-6 text-slate-500 text-sm">
                                No attendance shifts yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attendances->hasPages())
                <div class="mt-4">
                    {{ $attendances->links() }}
                </div>
            @endif
        </div>

        {{-- Section 3: Wage Settlements & Advances (Admin Only) --}}
        @if($isAdmin)
        <div class="crm-section">
            <h3>Wage Settlements & Advances ({{ $payments->total() }})</h3>
            <div class="overflow-x-auto">
                <table class="crm-table">
                    <thead>
                        <tr>
                            <th class="nowrap">Payment Date</th>
                            <th class="nowrap">Type</th>
                            <th class="nowrap">Payment Mode</th>
                            <th class="nowrap">Week Bounds</th>
                            <th>Settled By</th>
                            <th>Notes</th>
                            <th>Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $pmt)
                        <tr>
                            <td class="nowrap font-mono">
                                {{ $pmt->payment_date->format('d M Y') }}
                            </td>
                            <td class="nowrap font-bold text-slate-900 dark:text-white capitalize">
                                {{ $pmt->payment_type }}
                            </td>
                            <td class="nowrap uppercase">
                                {{ $pmt->payment_mode }}
                            </td>
                            <td class="nowrap">
                                {{ $pmt->week_start ? Carbon\Carbon::parse($pmt->week_start)->format('d M') . ' – ' . Carbon\Carbon::parse($pmt->week_end)->format('d M') : '—' }}
                            </td>
                            <td>
                                {{ $pmt->settledBy?->name ?? 'System' }}
                            </td>
                            <td>
                                {{ $pmt->reference_notes ?? '—' }}
                            </td>
                            <td class="font-bold text-slate-900 dark:text-white">
                                &#8377;{{ number_format($pmt->amount, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-500 text-sm">
                                No wage settlements yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($payments->hasPages())
                <div class="mt-4">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
        @endif
    </div>
</x-app-layout>
