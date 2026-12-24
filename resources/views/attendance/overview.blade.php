<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-slate-900 dark:text-white">Attendance Overview</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $totalEmployees }} {{ Str::plural('employee', $totalEmployees) }} · {{ $totalWorkers }} {{ Str::plural('field worker', $totalWorkers) }} · {{ $combinedPresentCount }} present on {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <form method="GET" action="{{ route('attendance.overview') }}" class="flex items-center">
                    <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()"
                           aria-label="Filter Overview Date"
                           class="text-xs font-semibold rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-700 dark:text-slate-200">
                </form>

                {{-- Combined Overall Report Button --}}
                <button type="button"
                        @click="$dispatch('open-attendance-report-modal')"
                        class="btn-secondary inline-flex items-center gap-2 cursor-pointer">
                    <span>Report</span>
                </button>

                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            class="btn-primary inline-flex items-center gap-2 cursor-pointer">
                        <span>Add entry</span>
                        <svg class="w-4 h-4 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>
                    <div x-show="open"
                         x-transition.opacity.duration.150ms
                         @click.outside="open = false"
                         x-cloak
                         class="absolute right-0 mt-2 w-52 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-xl py-1.5 z-40">
                        <button type="button"
                                @click="open = false; openOverviewEmployeeModal()"
                                class="w-full text-left px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2.5 cursor-pointer">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                            </svg>
                            <span>Employee Attendance</span>
                        </button>
                        <button type="button"
                                @click="open = false; openOverviewWorkerModal()"
                                class="w-full text-left px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2.5 cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63"/>
                            </svg>
                            <span>Worker Attendance</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        @if(session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Top 3 Navigation Buttons: Overview, Employee, Field Worker --}}
        <x-section-nav
            :items="[
                ['label' => 'Overview', 'url' => route('attendance.overview'), 'active' => true],
                ['label' => 'Employee', 'url' => route('employee.hub'), 'active' => false],
                ['label' => 'Field Worker', 'url' => route('workers.overview'), 'active' => false],
            ]"
            label="Attendance"
        />

        {{-- Headline Figures (No Salary / Wage / Cost Data) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Employees</div>
                <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-1">{{ $totalEmployees }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $technicianCount }} {{ Str::plural('technician', $technicianCount) }} · {{ $staffCount }} staff · {{ $adminCount }} admin</div>
            </div>

            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Field Workers</div>
                <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-1">{{ $totalWorkers }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    {{ $workerPresentCount }} present · {{ $markUnmarkedAsAbsent ? $workerAbsentTotal . ' absent' : $workerUnmarkedCount . ' not marked' }}
                </div>
            </div>

            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Waiting for approval</div>
                <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-1">{{ $pendingTechCount + $pendingWorkerCount + $pendingLeavesCount }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    <a href="#pending-approvals" class="hover:underline">{{ $pendingTechCount + $pendingWorkerCount }} attendance {{ Str::plural('punch', $pendingTechCount + $pendingWorkerCount) }}</a> ·
                    <a href="{{ route('leaves.index') }}" class="hover:underline">{{ $pendingLeavesCount }} leave {{ Str::plural('request', $pendingLeavesCount) }}</a>
                </div>
            </div>
        </div>

        {{-- Today & Last 7 Days --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="p-5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="flex items-baseline justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Today</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::parse($selectedDate)->format('l, j F') }}</p>
                    </div>
                    <button type="button" onclick="openOverviewEmployeeModal()" class="text-xs action-link cursor-pointer">Mark attendance</button>
                </div>

                <dl class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                    @php
                        $todayRows = [
                            ['Present',  $combinedPresentCount, 'bg-emerald-500', 'Emp: ' . $empPresentCount . ' · Worker: ' . $workerPresentCount],
                            ['Late',     $lateCount,            'bg-amber-400',   null],
                            ['On leave', $leaveCount,           'bg-blue-400',    null],
                            ['Absent',   $absentCount,          'bg-rose-500',    'Emp: ' . $empAbsentTotal . ' · Worker: ' . $workerAbsentTotal],
                        ];
                        if (!$markUnmarkedAsAbsent && $combinedUnmarkedCount > 0) {
                            $todayRows[] = ['Not marked', $combinedUnmarkedCount, 'bg-slate-300 dark:bg-slate-600', 'Emp: ' . $empUnmarkedCount . ' · Worker: ' . $workerUnmarkedCount];
                        }
                    @endphp
                    @foreach($todayRows as [$label, $count, $dot, $sub])
                    <div class="flex items-center justify-between py-2">
                        <dt class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="w-2 h-2 rounded-full {{ $dot }}"></span>
                            <span>{{ $label }}</span>
                            @if($sub)
                                <span class="text-[11px] text-slate-400">({{ $sub }})</span>
                            @endif
                        </dt>
                        <dd class="font-medium text-slate-900 dark:text-white">{{ $count }}</dd>
                    </div>
                    @endforeach
                </dl>
            </div>

            <div class="lg:col-span-2 p-5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="flex items-baseline justify-between mb-4">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Last 7 days</h3>
                    <div class="flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Present</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-400"></span>Absent</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-blue-400"></span>On leave</span>
                    </div>
                </div>
                @if(collect($attendanceTrend)->sum(fn ($d) => $d['present'] + $d['absent'] + $d['on_leave']) === 0)
                    <p class="h-36 flex items-center justify-center text-sm text-slate-500 dark:text-slate-400">No attendance marked in the last 7 days.</p>
                @else
                <div class="flex items-end gap-2 h-36">
                    @php $base = max(1, $totalEmployees + $totalWorkers); @endphp
                    @foreach($attendanceTrend as $day)
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full flex flex-col-reverse gap-px rounded-t overflow-hidden" style="height:120px" title="{{ $day['date'] }}: {{ $day['present'] }} present, {{ $day['absent'] }} absent, {{ $day['on_leave'] }} on leave">
                            <div class="bg-emerald-500 w-full" style="height:{{ round($day['present'] / $base * 120) }}px"></div>
                            <div class="bg-rose-400 w-full" style="height:{{ round($day['absent'] / $base * 120) }}px"></div>
                            <div class="bg-blue-400 w-full" style="height:{{ round($day['on_leave'] / $base * 120) }}px"></div>
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $day['date'] }}</span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Single Combined Attendance Today Card (Employees + Field Workers) --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Attendance today</h3>
                    <p class="text-[11px] text-slate-400">{{ $totalEmployees + $totalWorkers }} people ({{ $totalEmployees }} employees · {{ $totalWorkers }} field workers) · attendance as of {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</p>
                </div>
                <button type="button" onclick="openOverviewEmployeeModal()" class="text-[11px] font-bold text-emerald-600 hover:underline cursor-pointer">Mark attendance</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <colgroup><col style="width: 36px;"></colgroup>
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="text-center text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap" style="width: 1%; padding: 10px 10px;">#</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Person</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Role / Type</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Project / Site</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Location</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Today</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">Time In</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">Time Out</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($combinedRoster as $i => $row)
                        @php
                            $statusStyles = match($row['status']) {
                                'present'  => ['bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-400', 'Present'],
                                'half_day' => ['bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-400', 'Half Day'],
                                'late'     => ['bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400', 'Late'],
                                'absent'   => ['bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-400', 'Absent'],
                                'on_leave', 'leave' => ['bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-400', 'On Leave'],
                                default    => ['bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400', 'Unmarked'],
                            };
                            $roleColor = match($row['role']) {
                                'admin'        => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300',
                                'staff'        => 'bg-teal-50 text-teal-700 dark:bg-teal-950/40 dark:text-teal-300',
                                'technician'   => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300',
                                'field_worker' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300',
                                default        => 'bg-slate-100 text-slate-600',
                            };
                            $roleLabel = $row['role'] === 'field_worker' ? 'Field Worker' : ucfirst($row['role']);
                            $avatarGrad = 'background: linear-gradient(135deg, #4f46e5, #2563eb);';
                        @endphp
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="text-center text-slate-400 font-mono text-[11px] whitespace-nowrap" style="width: 1%; padding: 11px 10px;">{{ $i + 1 }}</td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-white font-bold text-[11px] flex-shrink-0" style="{{ $avatarGrad }}">
                                        {{ strtoupper(mb_substr($row['name'], 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-white text-xs">{{ $row['name'] }}</div>
                                        <div class="text-slate-400 text-[11px]">{{ $row['subtitle'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase whitespace-nowrap {{ $roleColor }}">
                                    {{ $roleLabel }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-xs">
                                @if(!empty($row['project_title']))
                                    <span class="font-semibold {{ $row['is_assigned'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        [{{ $row['is_assigned'] ? 'Assigned' : 'Unassigned' }}]
                                    </span>
                                    <span class="text-slate-700 dark:text-slate-200">{{ $row['project_title'] }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 text-xs whitespace-nowrap">{{ $row['location'] }}</td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusStyles[0] }}">
                                    {{ $statusStyles[1] }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px] whitespace-nowrap">{{ $row['time_in'] }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px] whitespace-nowrap">{{ $row['time_out'] }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-3 py-6 text-center text-slate-400 text-xs">No employees or field workers found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pending Attendance Approvals (Accept / Reject for Admin & Employee) --}}
        @if($pendingEmpAttendances->isNotEmpty() || $pendingWorkerAttendances->isNotEmpty())
        <div id="pending-approvals" class="rounded-2xl bg-white dark:bg-slate-900 border border-amber-200/80 dark:border-amber-800/60 shadow-sm overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pending Attendance Approvals</h3>
                    <p class="text-[11px] text-slate-400">
                        {{ $pendingEmpAttendances->count() }} employee/technician · {{ $pendingWorkerAttendances->count() }} field worker awaiting approval
                    </p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="text-left px-4 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Person</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Type</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Date</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Project / Site</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Time In / Out</th>
                            <th class="text-right px-4 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($pendingEmpAttendances as $pEmpAtt)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">{{ $pEmpAtt->user?->name ?? 'Employee' }}</td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                                    {{ ucfirst($pEmpAtt->user?->role ?? 'Employee') }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px]">{{ $pEmpAtt->date ? \Carbon\Carbon::parse($pEmpAtt->date)->format('d M Y') : '—' }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $pEmpAtt->project?->title ?? ucfirst(str_replace('_', ' ', $pEmpAtt->location_type ?? 'Office')) }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px]">
                                {{ $pEmpAtt->clock_in ? \Carbon\Carbon::parse($pEmpAtt->clock_in)->format('h:i A') : '—' }} / {{ $pEmpAtt->clock_out ? \Carbon\Carbon::parse($pEmpAtt->clock_out)->format('h:i A') : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                @if(auth()->user()->isAdmin())
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('attendance.technicians.accept', $pEmpAtt->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 !text-white font-bold text-xs cursor-pointer" style="color: #ffffff !important;">Accept</button>
                                        </form>
                                        <form method="POST" action="{{ route('attendance.technicians.reject', $pEmpAtt->id) }}" class="inline" onsubmit="const r = prompt('Enter reason for rejecting this attendance:', 'Not approved'); if(!r) return false; this.rejection_reason.value = r; return true;">
                                            @csrf
                                            <input type="hidden" name="rejection_reason" value="">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 font-bold text-xs cursor-pointer">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Awaiting Admin Approval</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach

                        @foreach($pendingWorkerAttendances as $pWrkAtt)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $pWrkAtt->worker?->name ?? 'Worker' }}</div>
                                <div class="text-[11px] text-slate-400">Logged by {{ $pWrkAtt->logger?->name ?? 'Technician' }}</div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300">Field Worker</span>
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px]">{{ $pWrkAtt->workDay?->work_date ? \Carbon\Carbon::parse($pWrkAtt->workDay->work_date)->format('d M Y') : '—' }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $pWrkAtt->workDay?->project?->title ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px]">
                                {{ $pWrkAtt->check_in_at ? $pWrkAtt->check_in_at->format('h:i A') : '—' }} / {{ $pWrkAtt->check_out_at ? $pWrkAtt->check_out_at->format('h:i A') : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                @if(auth()->user()->isAdmin())
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('attendance.workers.accept', $pWrkAtt->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 !text-white font-bold text-xs cursor-pointer" style="color: #ffffff !important;">Accept</button>
                                        </form>
                                        <form method="POST" action="{{ route('attendance.workers.reject', $pWrkAtt->id) }}" class="inline" onsubmit="const r = prompt('Enter reason for rejecting this attendance:', 'Not approved'); if(!r) return false; this.rejection_reason.value = r; return true;">
                                            @csrf
                                            <input type="hidden" name="rejection_reason" value="">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 font-bold text-xs cursor-pointer">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Awaiting Admin Approval</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Recent Leave Requests --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between p-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Recent Leave Requests</h3>
                    <p class="text-[11px] text-slate-400">{{ $pendingLeavesCount }} pending approval</p>
                </div>
                <a href="{{ route('leaves.index') }}" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">View All &rarr;</a>
            </div>
            @if($recentLeaves->isEmpty())
                <div class="p-8 text-center text-xs text-slate-400">No pending leave requests.</div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($recentLeaves as $lv)
                    <div class="px-5 py-3 flex items-center justify-between gap-4 text-xs">
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">{{ $lv->user?->name ?? 'Employee' }}</span>
                            <span class="text-slate-400 ml-2">{{ $lv->leave_type ?? 'Leave' }}</span>
                        </div>
                        <span class="text-slate-500 dark:text-slate-400 font-mono text-[11px]">
                            {{ \Carbon\Carbon::parse($lv->start_date)->format('d M') }} – {{ \Carbon\Carbon::parse($lv->end_date)->format('d M Y') }}
                        </span>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Employee Attendance Entry Modal --}}
    <div id="overviewEmployeeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Record Employee Attendance</h3>
                <x-close-button onclick="document.getElementById('overviewEmployeeModal').classList.add('hidden')" />
            </div>

            <form method="POST" action="{{ route('attendance.store') }}" class="space-y-4 mt-4">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Employee *</label>
                    <select aria-label="Employee" name="user_id" id="ovEmpUserId" required onchange="refreshOverviewEmpProjects()" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ ucfirst($emp->role) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Date *</label>
                        <input aria-label="Date" type="date" name="date" id="ovEmpDate" value="{{ $selectedDate }}" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status *</label>
                        <select aria-label="Status" name="status" id="ovEmpStatus" required onchange="adjustOvEmpStatus(this.value)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                            <option value="present">Present (Full Day)</option>
                            <option value="late">Late Arrival</option>
                            <option value="half_day">Half Day</option>
                            <option value="absent">Absent</option>
                            <option value="on_leave">On Leave</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Time In</label>
                        <input type="hidden" name="clock_in" id="ovEmpClockIn" value="09:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time In" type="text" id="ovEmpInTime" value="09:00" maxlength="5" placeholder="09:00" inputmode="numeric"
                                   oninput="syncOvEmpTime('in')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="ovEmpInPeriod" onclick="toggleOvPeriod('ovEmpInPeriod'); syncOvEmpTime('in')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">AM</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Time Out</label>
                        <input type="hidden" name="clock_out" id="ovEmpClockOut" value="18:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time Out" type="text" id="ovEmpOutTime" value="06:00" maxlength="5" placeholder="06:00" inputmode="numeric"
                                   oninput="syncOvEmpTime('out')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="ovEmpOutPeriod" onclick="toggleOvPeriod('ovEmpOutPeriod'); syncOvEmpTime('out')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">PM</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Total Hours</label>
                        <input aria-label="Total Hours" type="number" step="0.25" name="total_hours" id="ovEmpTotalHours" value="8.0" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Overtime (Hrs)</label>
                        <input aria-label="Overtime (Hrs)" type="number" step="0.25" name="overtime_hours" id="ovEmpOvertimeHours" value="0" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Location</label>
                    <input aria-label="Location" type="text" name="location" id="ovEmpLocation" list="attendanceLocationOptions" placeholder="Enter location (e.g. Chennai, Madurai, Office)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    <datalist id="attendanceLocationOptions">
                        <option value="Chennai">
                        <option value="Madurai">
                        <option value="Coimbatore">
                        <option value="Trichy">
                        <option value="Office">
                        <option value="On-Site">
                    </datalist>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Project / Site</label>
                        <span id="ovEmpProjectSummary" class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"></span>
                    </div>
                    <select aria-label="Project / Site" name="project_id" id="ovEmpProjectId" data-no-search class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        <option value="">None / Office (No Project)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Remarks / Notes</label>
                    <input aria-label="Remarks / Notes" type="text" name="notes" id="ovEmpNotes" placeholder="Optional notes (e.g. Approved leave, Client site installation)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 sm:gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('overviewEmployeeModal').classList.add('hidden')" class="w-full sm:w-auto btn-md px-5 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="w-full sm:w-auto btn-md px-6 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-500/25">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Worker Attendance Entry Modal --}}
    <div id="overviewWorkerModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Record Worker Attendance</h3>
                <x-close-button onclick="document.getElementById('overviewWorkerModal').classList.add('hidden')" />
            </div>

            <form method="POST" action="{{ route('workers.attendance.store') }}" class="space-y-4 mt-4">
                @csrf
                <input type="hidden" name="attendance_type" value="full">
                <input type="hidden" name="return_back" value="1">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Worker *</label>
                    <select aria-label="Worker" name="worker_id" id="ovWorkerId" required onchange="refreshOverviewWorkerProjects()" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($workers as $worker)
                            <option value="{{ $worker->id }}">{{ $worker->name }}{{ $worker->phone ? ' (' . $worker->phone . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Date *</label>
                        <input aria-label="Date" type="date" name="work_date" id="ovWorkerDate" value="{{ $selectedDate }}" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status *</label>
                        <select aria-label="Status" name="status" id="ovWorkerStatus" required onchange="adjustOvWorkerStatus(this.value)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                            <option value="present">Present</option>
                            <option value="late">Late Arrival</option>
                            <option value="half_day">Half Day</option>
                            <option value="absent">Absent</option>
                            <option value="on_leave">On Leave</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Time In</label>
                        <input type="hidden" name="check_in_time" id="ovWorkerCheckIn" value="09:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time In" type="text" id="ovWorkerInTime" value="09:00" maxlength="5" placeholder="09:00" inputmode="numeric"
                                   oninput="syncOvWorkerTime('in')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="ovWorkerInPeriod" onclick="toggleOvPeriod('ovWorkerInPeriod'); syncOvWorkerTime('in')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">AM</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Time Out</label>
                        <input type="hidden" name="check_out_time" id="ovWorkerCheckOut" value="18:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time Out" type="text" id="ovWorkerOutTime" value="06:00" maxlength="5" placeholder="06:00" inputmode="numeric"
                                   oninput="syncOvWorkerTime('out')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="ovWorkerOutPeriod" onclick="toggleOvPeriod('ovWorkerOutPeriod'); syncOvWorkerTime('out')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">PM</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Total Hours</label>
                        <input aria-label="Total Hours" type="number" step="0.25" id="ovWorkerTotalHours" value="8.0" placeholder="e.g. 8.0" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Overtime (Hrs)</label>
                        <input aria-label="Overtime (Hrs)" type="number" step="0.25" id="ovWorkerOvertimeHours" value="0" placeholder="e.g. 1.5" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Location</label>
                    <input aria-label="Location" type="text" name="location" id="ovWorkerLocation" list="attendanceLocationOptions" placeholder="Enter location (e.g. Chennai, Madurai, Office)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Project / Site *</label>
                        <span id="ovWorkerProjectSummary" class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"></span>
                    </div>
                    <select aria-label="Project / Site" name="project_id" id="ovWorkerProjectId" data-no-search required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($projects as $proj)
                            <option value="{{ $proj->id }}">{{ $proj->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Remarks / Notes</label>
                    <input aria-label="Remarks / Notes" type="text" name="notes" id="ovWorkerNotes" placeholder="Optional notes (e.g. Approved leave, Client site installation)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 sm:gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('overviewWorkerModal').classList.add('hidden')" class="w-full sm:w-auto btn-md px-5 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="w-full sm:w-auto btn-md px-6 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-500/25">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        @php
            $ovProjectsPayload = $projects->map(function ($p) {
                $assignedIds = collect([
                    $p->lead_technician_id,
                    $p->assigned_to,
                ])->merge($p->tasks->pluck('assigned_to'))
                  ->filter()
                  ->map(fn ($id) => (int) $id)
                  ->unique()
                  ->values()
                  ->all();

                $siteLabel = $p->site?->name ?: ($p->customer_name ?: '');
                return [
                    'id' => (int) $p->id,
                    'label' => $p->title . ($siteLabel ? ' — ' . $siteLabel : ''),
                    'assigned_user_ids' => $assignedIds,
                ];
            })->values()->all();
        @endphp
        const OV_PROJECTS = @json($ovProjectsPayload);
        const OV_WORKER_PROJECT_MAP = @json($workerProjectMap ?? []);

        function ovTo24Hour(time12, period) {
            const match = (time12 || '').trim().match(/^(\d{1,2}):(\d{2})$/);
            if (!match) return '';
            let h = parseInt(match[1], 10);
            const m = parseInt(match[2], 10);
            if (h < 1 || h > 12 || m < 0 || m > 59) return '';
            if (period === 'PM' && h < 12) h += 12;
            if (period === 'AM' && h === 12) h = 0;
            return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        }

        function toggleOvPeriod(btnId) {
            const btn = document.getElementById(btnId);
            if (btn) btn.textContent = btn.textContent.trim() === 'AM' ? 'PM' : 'AM';
        }

        function syncOvEmpTime(which) {
            const timeEl = document.getElementById(which === 'in' ? 'ovEmpInTime' : 'ovEmpOutTime');
            const periodEl = document.getElementById(which === 'in' ? 'ovEmpInPeriod' : 'ovEmpOutPeriod');
            const hiddenEl = document.getElementById(which === 'in' ? 'ovEmpClockIn' : 'ovEmpClockOut');
            hiddenEl.value = ovTo24Hour(timeEl.value, periodEl.textContent.trim());

            const in24 = document.getElementById('ovEmpClockIn').value;
            const out24 = document.getElementById('ovEmpClockOut').value;
            if (in24 && out24) {
                const [ih, im] = in24.split(':').map(Number);
                const [oh, om] = out24.split(':').map(Number);
                let mins = (oh * 60 + om) - (ih * 60 + im);
                if (mins < 0) mins += 24 * 60;
                const hrs = Math.max(0, Math.round((mins / 60) * 100) / 100);
                document.getElementById('ovEmpTotalHours').value = hrs.toFixed(1);
                document.getElementById('ovEmpOvertimeHours').value = hrs > 8 ? (hrs - 8).toFixed(1) : '0';
            }
        }

        function syncOvWorkerTime(which) {
            const timeEl = document.getElementById(which === 'in' ? 'ovWorkerInTime' : 'ovWorkerOutTime');
            const periodEl = document.getElementById(which === 'in' ? 'ovWorkerInPeriod' : 'ovWorkerOutPeriod');
            const hiddenEl = document.getElementById(which === 'in' ? 'ovWorkerCheckIn' : 'ovWorkerCheckOut');
            hiddenEl.value = ovTo24Hour(timeEl.value, periodEl.textContent.trim());
        }

        function adjustOvEmpStatus(status) {
            if (status === 'present') {
                document.getElementById('ovEmpInTime').value = '09:00';
                document.getElementById('ovEmpInPeriod').textContent = 'AM';
                document.getElementById('ovEmpClockIn').value = '09:00';
                document.getElementById('ovEmpOutTime').value = '06:00';
                document.getElementById('ovEmpOutPeriod').textContent = 'PM';
                document.getElementById('ovEmpClockOut').value = '18:00';
                document.getElementById('ovEmpTotalHours').value = '8.0';
                document.getElementById('ovEmpOvertimeHours').value = '0';
            } else if (status === 'late') {
                document.getElementById('ovEmpInTime').value = '10:00';
                document.getElementById('ovEmpInPeriod').textContent = 'AM';
                document.getElementById('ovEmpClockIn').value = '10:00';
                document.getElementById('ovEmpOutTime').value = '06:00';
                document.getElementById('ovEmpOutPeriod').textContent = 'PM';
                document.getElementById('ovEmpClockOut').value = '18:00';
                document.getElementById('ovEmpTotalHours').value = '8.0';
                document.getElementById('ovEmpOvertimeHours').value = '0';
            } else if (status === 'half_day') {
                document.getElementById('ovEmpInTime').value = '09:00';
                document.getElementById('ovEmpInPeriod').textContent = 'AM';
                document.getElementById('ovEmpClockIn').value = '09:00';
                document.getElementById('ovEmpOutTime').value = '01:00';
                document.getElementById('ovEmpOutPeriod').textContent = 'PM';
                document.getElementById('ovEmpClockOut').value = '13:00';
                document.getElementById('ovEmpTotalHours').value = '4.0';
                document.getElementById('ovEmpOvertimeHours').value = '0';
            } else {
                document.getElementById('ovEmpInTime').value = '';
                document.getElementById('ovEmpClockIn').value = '';
                document.getElementById('ovEmpOutTime').value = '';
                document.getElementById('ovEmpClockOut').value = '';
                document.getElementById('ovEmpTotalHours').value = '0';
                document.getElementById('ovEmpOvertimeHours').value = '0';
            }
        }

        function refreshOverviewEmpProjects() {
            const userId = parseInt(document.getElementById('ovEmpUserId')?.value || '0', 10);
            const projSelect = document.getElementById('ovEmpProjectId');
            const summaryEl = document.getElementById('ovEmpProjectSummary');
            if (!projSelect) return;

            const assigned = [];
            const unassigned = [];
            OV_PROJECTS.forEach((p) => {
                if (userId > 0 && Array.isArray(p.assigned_user_ids) && p.assigned_user_ids.includes(userId)) {
                    assigned.push(p);
                } else {
                    unassigned.push(p);
                }
            });

            projSelect.innerHTML = '';
            const noneOpt = document.createElement('option');
            noneOpt.value = '';
            noneOpt.textContent = 'None / Office (No Project)';
            projSelect.appendChild(noneOpt);

            if (assigned.length > 0) {
                const grp = document.createElement('optgroup');
                grp.label = 'Assigned Projects (' + assigned.length + ')';
                assigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Assigned] ' + p.label;
                    grp.appendChild(opt);
                });
                projSelect.appendChild(grp);
            }
            if (unassigned.length > 0) {
                const grp = document.createElement('optgroup');
                grp.label = 'Unassigned Projects (' + unassigned.length + ')';
                unassigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Unassigned] ' + p.label;
                    grp.appendChild(opt);
                });
                projSelect.appendChild(grp);
            }
            if (summaryEl) summaryEl.textContent = 'Assigned: ' + assigned.length + ' · Unassigned: ' + unassigned.length;
        }

        function refreshOverviewWorkerProjects() {
            const workerId = String(document.getElementById('ovWorkerId')?.value || '');
            const workerAssignedIds = Array.isArray(OV_WORKER_PROJECT_MAP[workerId]) ? OV_WORKER_PROJECT_MAP[workerId] : [];
            const projSelect = document.getElementById('ovWorkerProjectId');
            const summaryEl = document.getElementById('ovWorkerProjectSummary');
            if (!projSelect) return;

            const assigned = [];
            const unassigned = [];
            OV_PROJECTS.forEach((p) => {
                if ((Array.isArray(p.assigned_user_ids) && p.assigned_user_ids.length > 0) || workerAssignedIds.includes(p.id)) {
                    assigned.push(p);
                } else {
                    unassigned.push(p);
                }
            });

            projSelect.innerHTML = '';
            if (assigned.length > 0) {
                const grp = document.createElement('optgroup');
                grp.label = 'Assigned Projects (' + assigned.length + ')';
                assigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Assigned] ' + p.label;
                    grp.appendChild(opt);
                });
                projSelect.appendChild(grp);
            }
            if (unassigned.length > 0) {
                const grp = document.createElement('optgroup');
                grp.label = 'Unassigned Projects (' + unassigned.length + ')';
                unassigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Unassigned] ' + p.label;
                    grp.appendChild(opt);
                });
                projSelect.appendChild(grp);
            }
            if (summaryEl) summaryEl.textContent = 'Assigned: ' + assigned.length + ' · Unassigned: ' + unassigned.length;
        }

        function openOverviewEmployeeModal() {
            document.getElementById('ovEmpDate').value = '{{ $selectedDate }}';
            document.getElementById('ovEmpStatus').value = 'present';
            adjustOvEmpStatus('present');
            document.getElementById('ovEmpLocation').value = '';
            refreshOverviewEmpProjects();
            document.getElementById('ovEmpNotes').value = '';
            document.getElementById('overviewEmployeeModal').classList.remove('hidden');
        }

        function adjustOvWorkerStatus(status) {
            const hrs = document.getElementById('ovWorkerTotalHours');
            const ot = document.getElementById('ovWorkerOvertimeHours');
            if (status === 'absent' || status === 'on_leave') {
                document.getElementById('ovWorkerInTime').value = '';
                document.getElementById('ovWorkerCheckIn').value = '';
                document.getElementById('ovWorkerOutTime').value = '';
                document.getElementById('ovWorkerCheckOut').value = '';
                if (hrs) hrs.value = '0';
                if (ot) ot.value = '0';
            } else if (status === 'half_day') {
                document.getElementById('ovWorkerInTime').value = '09:00';
                document.getElementById('ovWorkerInPeriod').textContent = 'AM';
                document.getElementById('ovWorkerCheckIn').value = '09:00';
                document.getElementById('ovWorkerOutTime').value = '01:00';
                document.getElementById('ovWorkerOutPeriod').textContent = 'PM';
                document.getElementById('ovWorkerCheckOut').value = '13:00';
                if (hrs) hrs.value = '4.0';
                if (ot) ot.value = '0';
            } else {
                const inVal = status === 'late' ? '10:00' : '09:00';
                document.getElementById('ovWorkerInTime').value = inVal;
                document.getElementById('ovWorkerInPeriod').textContent = 'AM';
                document.getElementById('ovWorkerCheckIn').value = inVal;
                document.getElementById('ovWorkerOutTime').value = '06:00';
                document.getElementById('ovWorkerOutPeriod').textContent = 'PM';
                document.getElementById('ovWorkerCheckOut').value = '18:00';
                if (hrs) hrs.value = '8.0';
                if (ot) ot.value = '0';
            }
        }

        function openOverviewWorkerModal() {
            document.getElementById('ovWorkerDate').value = '{{ $selectedDate }}';
            document.getElementById('ovWorkerStatus').value = 'present';
            document.getElementById('ovWorkerInTime').value = '09:00';
            document.getElementById('ovWorkerInPeriod').textContent = 'AM';
            document.getElementById('ovWorkerCheckIn').value = '09:00';
            document.getElementById('ovWorkerOutTime').value = '06:00';
            document.getElementById('ovWorkerOutPeriod').textContent = 'PM';
            document.getElementById('ovWorkerCheckOut').value = '18:00';
            document.getElementById('ovWorkerLocation').value = '';
            refreshOverviewWorkerProjects();
            document.getElementById('ovWorkerNotes').value = '';
            document.getElementById('overviewWorkerModal').classList.remove('hidden');
        }
    </script>

    <x-attendance-report-modal
        :export-url="route('attendance.overview.export')"
        title="Download Overall Attendance Report"
        week-param="week_date"
        :default-date="$selectedDate"
        :default-month="\Carbon\Carbon::parse($selectedDate)->format('Y-m')"
    />
</x-app-layout>
