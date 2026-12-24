<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-[var(--text-main)]">Attendance Report</h1>
                <p class="text-sm text-[var(--text-muted)] mt-0.5">{{ $totalEmployees }} {{ Str::plural('person', $totalEmployees) }} on the roster</p>
            </div>
            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <button type="button"
                        @click="$dispatch('open-attendance-report-modal', { period: '{{ $tab === 'monthly' ? 'monthly' : 'weekly' }}' })"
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
                            @click="open = false; openCreateModal()"
                            class="w-full text-left px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2.5 cursor-pointer">
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                        </svg>
                        <span>Employee Attendance</span>
                    </button>
                    <button type="button"
                            @click="open = false; openWorkerCreateModal()"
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

    <style>
        .pg-wrap { background:#f8fafc; min-height:100vh; padding:1.5rem 0 3rem; }
        .dark .pg-wrap { background:#060913; }
        .pg-inner { max-width:1440px; margin:0 auto; padding:0 1.25rem; }
        .pg-card {
            background:#ffffff; border-radius:4px; border:1px solid #e2e8f0;
            box-shadow:none !important;
        }
        .dark .pg-card { background:#0f172a; border-color: var(--text-main); }
        .custom-scrollbar::-webkit-scrollbar { height: 7px; width: 7px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--card-border); }
    </style>

    <div class="pg-wrap">
        <div class="pg-inner space-y-6">

            {{-- Flash Messages --}}
            @if(session('status'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-bold flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ session('status') }}
                    </span>
                    <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-bold flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                        {{ session('error') }}
                    </span>
                    <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
                </div>
            @endif

            {{-- Employee Category Sub-Navigation --}}
            <x-employee-subnav active="attendance" />

            {{-- 3 Dedicated Modes / Tabs Switcher + Site Approvals --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                <div class="tech-segmented-tabs inline-flex p-1 rounded bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 gap-1 flex-wrap" style="border-radius: 4px;">
                    <a href="{{ route('attendance.index', ['tab' => 'daily', 'date' => $selectedDate, 'role' => $roleFilter, 'search' => $search]) }}"
                       class="px-3.5 py-1.5 rounded text-xs font-semibold transition {{ $tab === 'daily' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}" style="border-radius: 4px;">
                        Day
                    </a>
                    <a href="{{ route('attendance.index', ['tab' => 'weekly', 'week_date' => $weekInput, 'role' => $roleFilter, 'search' => $search]) }}"
                       class="px-3.5 py-1.5 rounded text-xs font-semibold transition {{ $tab === 'weekly' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}" style="border-radius: 4px;">
                        Week
                    </a>
                    <a href="{{ route('attendance.index', ['tab' => 'monthly', 'month' => $selectedMonth, 'role' => $roleFilter, 'search' => $search]) }}"
                       class="px-3.5 py-1.5 rounded text-xs font-semibold transition {{ $tab === 'monthly' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}" style="border-radius: 4px;">
                        Month
                    </a>
                    @if(auth()->user()->isOffice())
                    <a href="{{ route('attendance.index', ['tab' => 'approvals']) }}"
                       class="px-3.5 py-1.5 rounded text-xs font-semibold transition inline-flex items-center gap-1.5 {{ $tab === 'approvals' ? 'bg-white dark:bg-slate-800 text-amber-600 dark:text-amber-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}" style="border-radius: 4px;">
                        <span>{{ __('Site Approvals') }}</span>
                        @if(($pendingApprovalsCount ?? 0) > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-500 text-white animate-pulse">
                                {{ $pendingApprovalsCount }}
                            </span>
                        @endif
                    </a>
                    @endif
                </div>

                {{-- Global Filters (Role & Search) --}}
                <form method="GET" action="{{ route('attendance.index') }}" class="flex items-center gap-2 flex-wrap">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if($tab === 'daily')
                        <input type="hidden" name="date" value="{{ $selectedDate }}">
                    @elseif($tab === 'weekly')
                        <input type="hidden" name="week_date" value="{{ $weekInput }}">
                    @elseif($tab === 'monthly')
                        <input type="hidden" name="month" value="{{ $selectedMonth }}">
                    @endif

                    <select aria-label="Role" name="role" onchange="this.form.submit()" class="text-xs font-bold rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-slate-800 dark:text-slate-200">
                        <option value="">All Roles ({{ $totalEmployees }})</option>
                        <option value="technician" @selected($roleFilter === 'technician')>Technicians</option>
                        <option value="staff" @selected($roleFilter === 'staff')>Staff / Employees</option>
                        <option value="admin" @selected($roleFilter === 'admin')>Admins</option>
                    </select>

                    <div class="relative flex items-center">
                        <svg class="w-3.5 h-3.5 absolute left-2.5 pointer-events-none text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input aria-label="Search employee" type="text" name="search" value="{{ $search }}" placeholder="Search employee..."
                               style="padding-left: 2.25rem !important;"
                               class="text-xs rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 pr-3 py-1.5 text-slate-800 dark:text-slate-200 w-44 focus:w-56 transition-all">
                    </div>

                    @if($roleFilter || $search)
                        <a href="{{ route('attendance.index', ['tab' => $tab, 'date' => $selectedDate, 'week_date' => $weekInput, 'month' => $selectedMonth]) }}"
                           class="text-xs font-bold text-rose-500 hover:underline">Clear</a>
                    @endif
                </form>
            </div>

            {{-- ======================================================== --}}
            {{-- TAB 1: PER-DAY ATTENDANCE & ANALYSIS                     --}}
            {{-- ======================================================== --}}
            @if($tab === 'daily')

                {{-- The day in numbers --}}
                <dl class="grid grid-cols-3 sm:grid-cols-6 gap-px rounded border border-slate-200 dark:border-slate-800 bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    @foreach([
                        ['Present',    $presentCount],
                        ['Late',       $lateCount],
                        ['Half day',   $halfDayCount],
                        ['Absent',     $absentCount - $unmarkedCount],
                        ['On leave',   $leaveCount],
                        ['Not marked', $unmarkedCount],
                    ] as [$label, $value])
                        <div class="bg-white dark:bg-slate-900 px-3 py-2 sm:px-4 sm:py-3">
                            <dt class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                            <dd class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white mt-0.5">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- Day picker and marking everyone left over --}}
                <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                    <x-day-navigator
                        :action="route('attendance.index')"
                        :date="$selectedDate"
                        :prev-url="route('attendance.index', ['tab' => 'daily', 'date' => \Carbon\Carbon::parse($selectedDate)->subDay()->toDateString(), 'role' => $roleFilter, 'search' => $search])"
                        :next-url="route('attendance.index', ['tab' => 'daily', 'date' => \Carbon\Carbon::parse($selectedDate)->addDay()->toDateString(), 'role' => $roleFilter, 'search' => $search])"
                        :today-url="route('attendance.index', ['tab' => 'daily', 'role' => $roleFilter, 'search' => $search])"
                        :show-today="$selectedDate !== now()->toDateString()"
                        :hidden-params="['tab' => 'daily', 'role' => $roleFilter, 'search' => $search]"
                    />

                    @if($unmarkedCount > 0)
                    {{-- Compact Bulk Mark menu on mobile (< 768px) --}}
                    <div x-data="{ bulkOpen: false }" class="relative md:hidden" @click.outside="bulkOpen = false">
                        <button type="button" @click="bulkOpen = !bulkOpen" class="btn-secondary text-xs px-2.5 py-1.5 inline-flex items-center gap-1">
                            <span>Bulk Mark</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="bulkOpen" x-cloak class="absolute right-0 mt-1.5 w-48 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-lg py-1 z-30">
                            <form method="POST" action="{{ route('attendance.batch-store') }}" data-confirm="Mark the {{ $unmarkedCount }} unmarked {{ Str::plural('person', $unmarkedCount) }} present (full day, 8h) for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}?">
                                @csrf
                                <input type="hidden" name="mode" value="bulk_day">
                                <input type="hidden" name="date" value="{{ $selectedDate }}">
                                <input type="hidden" name="status" value="present">
                                <input type="hidden" name="target" value="unmarked">
                                <button type="submit" class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">Mark unmarked present</button>
                            </form>
                            <form method="POST" action="{{ route('attendance.batch-store') }}" data-confirm="Mark the {{ $unmarkedCount }} unmarked {{ Str::plural('person', $unmarkedCount) }} absent for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}?">
                                @csrf
                                <input type="hidden" name="mode" value="bulk_day">
                                <input type="hidden" name="date" value="{{ $selectedDate }}">
                                <input type="hidden" name="status" value="absent">
                                <input type="hidden" name="target" value="unmarked">
                                <button type="submit" class="w-full text-left px-3 py-2 text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">Mark unmarked absent</button>
                            </form>
                        </div>
                    </div>

                    {{-- Full buttons on Desktop & Tablet (>= 768px) --}}
                    <div class="hidden md:flex items-center gap-2 flex-wrap">
                        @if(auth()->user()->isOffice() && ($pendingApprovalsCount ?? 0) > 0)
                            <form method="POST" action="{{ route('attendance.technicians.bulk-accept') }}" onsubmit="return confirm('{{ __('Accept and approve all :count pending technician attendance records?', ['count' => $pendingTechAttendances->count()]) }}')">
                                @csrf
                                <input type="hidden" name="date" value="{{ $selectedDate }}">
                                <button type="submit" class="px-3 py-1.5 rounded text-xs font-bold bg-emerald-600 hover:bg-emerald-700 active:scale-95 !text-white flex items-center gap-1.5 shadow-xs transition cursor-pointer" style="color: #ffffff !important;">
                                    <svg class="w-3.5 h-3.5 !text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                    <span class="!text-white font-bold" style="color: #ffffff !important;">✓ {{ __('Accept All Pending (:count)', ['count' => $pendingApprovalsCount]) }}</span>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('attendance.batch-store') }}" data-confirm="Mark the {{ $unmarkedCount }} unmarked {{ Str::plural('person', $unmarkedCount) }} present (full day, 8h) for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}?">
                            @csrf
                            <input type="hidden" name="mode" value="bulk_day">
                            <input type="hidden" name="date" value="{{ $selectedDate }}">
                            <input type="hidden" name="status" value="present">
                            <input type="hidden" name="target" value="unmarked">
                            <button type="submit" class="btn-secondary">Mark unmarked present</button>
                        </form>
                        <form method="POST" action="{{ route('attendance.batch-store') }}" data-confirm="Mark the {{ $unmarkedCount }} unmarked {{ Str::plural('person', $unmarkedCount) }} absent for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}?">
                            @csrf
                            <input type="hidden" name="mode" value="bulk_day">
                            <input type="hidden" name="date" value="{{ $selectedDate }}">
                            <input type="hidden" name="status" value="absent">
                            <input type="hidden" name="target" value="unmarked">
                            <button type="submit" class="btn-secondary">Mark unmarked absent</button>
                        </form>
                    </div>
                    @endif
                </div>

                {{-- Daily Attendance Roster Table --}}
                <div class="pg-card overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Daily roster <span class="font-normal text-slate-500 dark:text-slate-400">· {{ \Carbon\Carbon::parse($selectedDate)->format('l, j F Y') }}</span></h3>
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $employees->count() }} {{ Str::plural('person', $employees->count()) }} · {{ round($dailyTotalHours, 1) }}h logged @if($dailyTotalOvertime > 0) · {{ round($dailyTotalOvertime, 1) }}h overtime @endif
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4">Employee</th>
                                    <th class="py-3 px-4">Role</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4">Time In</th>
                                    <th class="py-3 px-4">Time Out</th>
                                    <th class="py-3 px-4">Hours</th>
                                    <th class="py-3 px-4">Overtime</th>
                                    <th class="py-3 px-4">Location</th>
                                    <th class="py-3 px-4">Quick Mark</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($employees as $emp)
                                    @php
                                        $att = $attendances->get($emp->id);
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-3">
                                                @if($emp->avatar_url)
                                                    <img src="{{ $emp->avatar_url }}" alt="{{ $emp->name }}" class="w-8 h-8 rounded-xl object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                                @endif
                                                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white {{ $emp->avatar_url ? 'hidden' : 'flex' }} items-center justify-center font-bold text-xs shrink-0">
                                                    {{ strtoupper(mb_substr($emp->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <span class="font-bold text-slate-900 dark:text-white block">{{ $emp->name }}</span>
                                                    <span class="text-[11px] text-slate-400">{{ $emp->email }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold uppercase
                                                {{ $emp->role === 'admin' ? 'bg-purple-100 text-purple-700 dark:bg-purple-950 dark:text-purple-300' : '' }}
                                                {{ $emp->role === 'technician' ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300' : '' }}
                                                {{ $emp->role === 'staff' ? 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' : '' }}
                                            ">
                                                {{ ucfirst($emp->role) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($att)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $att->status_badge_class }}">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $att->status === 'present' ? 'bg-emerald-500' : ($att->status === 'late' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                                                    {{ $att->status_label }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                    Not Marked
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 font-mono font-semibold text-slate-700 dark:text-slate-300">
                                            {{ $att ? $att->formatted_clock_in : '—' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono font-semibold text-slate-700 dark:text-slate-300">
                                            {{ $att ? $att->formatted_clock_out : '—' }}
                                        </td>
                                        <td class="py-3 px-4 font-semibold">
                                            @if($att && $att->total_hours > 0)
                                                <span class="text-slate-900 dark:text-white font-mono">{{ $att->total_hours }} hrs</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 font-semibold">
                                            @if($att && $att->overtime_hours > 0)
                                                <span class="text-emerald-600 dark:text-emerald-400 font-mono font-bold">+{{ $att->overtime_hours }} hrs</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-slate-500 dark:text-slate-400 capitalize">
                                            {{ $att ? ($att->location ?: str_replace('_', ' ', $att->location_type)) : '—' }}
                                            @if($att && $att->project)
                                                @php
                                                    $isAssignedToEmp = (int) $att->project->lead_technician_id === (int) $emp->id
                                                        || (int) $att->project->assigned_to === (int) $emp->id
                                                        || $att->project->tasks->contains('assigned_to', $emp->id);
                                                @endphp
                                                <div class="text-[10px] font-semibold normal-case mt-0.5 {{ $isAssignedToEmp ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                                    [{{ $isAssignedToEmp ? 'Assigned' : 'Unassigned' }}] {{ $att->project->title }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4">
                                            {{-- Inline 1-Click Quick Mark Buttons --}}
                                            <div class="flex items-center gap-1">
                                                <form method="POST" action="{{ route('attendance.quick-mark') }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $emp->id }}">
                                                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                                                    <input type="hidden" name="status" value="present">
                                                    <button type="submit" title="Mark Present (8h)"
                                                            class="w-6 h-6 rounded-md text-[11px] font-bold flex items-center justify-center transition {{ ($att && $att->status === 'present') ? 'bg-emerald-600 text-white' : 'bg-slate-100 hover:bg-emerald-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 hover:text-emerald-700' }}">
                                                        P
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('attendance.quick-mark') }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $emp->id }}">
                                                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                                                    <input type="hidden" name="status" value="late">
                                                    <button type="submit" title="Mark Late Arrival (8h)"
                                                            class="w-6 h-6 rounded-md text-[11px] font-bold flex items-center justify-center transition {{ ($att && $att->status === 'late') ? 'bg-amber-500 text-white' : 'bg-slate-100 hover:bg-amber-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 hover:text-amber-700' }}">
                                                        L
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('attendance.quick-mark') }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $emp->id }}">
                                                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                                                    <input type="hidden" name="status" value="half_day">
                                                    <button type="submit" title="Mark Half Day (4h)"
                                                            class="w-6 h-6 rounded-md text-[11px] font-bold flex items-center justify-center transition {{ ($att && $att->status === 'half_day') ? 'bg-sky-600 text-white' : 'bg-slate-100 hover:bg-sky-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 hover:text-sky-700' }}">
                                                        H
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('attendance.quick-mark') }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $emp->id }}">
                                                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                                                    <input type="hidden" name="status" value="absent">
                                                    <button type="submit" title="Mark Absent (0h)"
                                                            class="w-6 h-6 rounded-md text-[11px] font-bold flex items-center justify-center transition {{ ($att && $att->status === 'absent') ? 'bg-rose-600 text-white' : 'bg-slate-100 hover:bg-rose-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 hover:text-rose-700' }}">
                                                        A
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('attendance.quick-mark') }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $emp->id }}">
                                                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                                                    <input type="hidden" name="status" value="on_leave">
                                                    <button type="submit" title="Mark On Leave"
                                                            class="w-6 h-6 rounded-md text-[11px] font-bold flex items-center justify-center transition {{ ($att && $att->status === 'on_leave') ? 'bg-purple-600 text-white' : 'bg-slate-100 hover:bg-purple-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 hover:text-purple-700' }}">
                                                        V
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <button type="button" 
                                                    onclick="openEditModal({{ json_encode($emp) }}, {{ json_encode($att) }}, '{{ $selectedDate }}')"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-900/40 hover:text-blue-600 text-slate-600 dark:text-slate-300 font-bold text-[11px] transition">
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="py-8 text-center text-slate-400">
                                            No internal employees found matching your filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            {{-- ======================================================== --}}
            {{-- TAB 2: WEEKLY ATTENDANCE & ANALYSIS                      --}}
            {{-- ======================================================== --}}
            @elseif($tab === 'weekly')

                {{-- The week in numbers --}}
                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-px rounded border border-slate-200 dark:border-slate-800 bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    @foreach([
                        ['Week', $weekStart->format('j M') . ' – ' . $weekEnd->format('j M Y'), 'week ' . $weekStart->weekOfYear],
                        ['Hours logged', round($weeklyTotalHours, 1) . 'h', $weeklyTotalOvertime > 0 ? round($weeklyTotalOvertime, 1) . 'h overtime' : 'no overtime'],
                        ['Average turnout', $weeklyAvgTurnout . '%', 'of the roster each day'],
                    ] as [$label, $value, $note])
                        <div class="bg-white dark:bg-slate-900 px-4 py-3">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                            <dd class="text-xl font-semibold text-slate-900 dark:text-white mt-0.5">{{ $value }}</dd>
                            <dd class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $note }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- Week picker --}}
                <form method="GET" action="{{ route('attendance.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="weekly">
                    <input type="hidden" name="role" value="{{ $roleFilter }}">
                    <input type="hidden" name="search" value="{{ $search }}">
                    <a href="{{ route('attendance.index', ['tab' => 'weekly', 'week_date' => $weekStart->copy()->subWeek()->toDateString(), 'role' => $roleFilter, 'search' => $search]) }}"
                       class="btn-day-nav btn-icon plain-link" title="Previous week" aria-label="Previous week">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <input aria-label="Any day in the week" type="date" name="week_date" value="{{ $weekInput }}" onchange="this.form.submit()"
                           style="width: auto !important;"
                           class="w-auto shrink-0 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-slate-800 dark:text-slate-200">
                    <a href="{{ route('attendance.index', ['tab' => 'weekly', 'week_date' => $weekStart->copy()->addWeek()->toDateString(), 'role' => $roleFilter, 'search' => $search]) }}"
                       class="btn-day-nav btn-icon plain-link" title="Next week" aria-label="Next week">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                    @unless($weekStart->isCurrentWeek())
                        <a href="{{ route('attendance.index', ['tab' => 'weekly', 'week_date' => now()->toDateString(), 'role' => $roleFilter, 'search' => $search]) }}" class="text-sm action-link ml-1">This week</a>
                    @endunless
                </form>

                {{-- Day-by-Day Turnout Analysis (Mon - Sun) --}}
                <div class="pg-card p-4">
                    <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-3">Hours this week</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-7 gap-2 text-center">
                        @foreach($weekDays as $wDay)
                            @php
                                $dTurnout = $weeklyDailyTurnout[$wDay['date']] ?? ['count' => 0, 'rate' => 0, 'hours' => 0];
                            @endphp
                            <div class="p-3 rounded-xl border {{ $wDay['is_today'] ? 'border-blue-500 bg-blue-50/40 dark:bg-blue-950/30' : ($wDay['is_sunday'] ? 'border-dashed border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/30' : 'border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900/50') }}">
                                <span class="text-[11px] font-bold {{ $wDay['is_sunday'] ? 'text-rose-500' : 'text-slate-700 dark:text-slate-300' }} block">
                                    {{ $wDay['day_name'] }}
                                </span>
                                <span class="text-[11px] text-slate-400 block">{{ $wDay['day_num'] }}</span>
                                <div class="my-2">
                                    <span class="text-lg font-black text-slate-900 dark:text-white block">{{ $dTurnout['count'] }} / {{ $totalEmployees }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block">{{ $dTurnout['rate'] }}% turnout</span>
                                </div>
                                <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                    {{ $dTurnout['hours'] }}h total
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Weekly Interactive Timesheet Matrix Table --}}
                <div class="pg-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">Timesheet for the week</h3>
                            <p class="text-[11px] text-slate-400">Click a cell to change that day</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> P=Present</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> L=Late</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> H=Half</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> A=Absent</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> V=Leave</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4 min-w-[200px]">Employee</th>
                                    @foreach($weekDays as $wDay)
                                        <th class="py-3 px-2 text-center min-w-[95px] {{ $wDay['is_today'] ? 'bg-blue-50/50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400' : '' }} {{ $wDay['is_sunday'] ? 'text-rose-500' : '' }}">
                                            <div>{{ $wDay['day_name'] }}</div>
                                            <div class="text-[11px] font-normal opacity-80">{{ $wDay['day_num'] }}</div>
                                        </th>
                                    @endforeach
                                    <th class="py-3 px-3 text-center min-w-[85px]">Worked</th>
                                    <th class="py-3 px-3 text-center min-w-[95px]">Total Hrs</th>
                                    <th class="py-3 px-3 text-center min-w-[85px]">Overtime</th>
                                    <th class="py-3 px-3 text-right min-w-[100px]">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($employees as $emp)
                                    @php
                                        $empStats = $weeklyEmployeeStats[$emp->id] ?? ['worked_days' => 0, 'total_hours' => 0, 'overtime_hours' => 0, 'leave_days' => 0];
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2.5">
                                                @if($emp->avatar_url)
                                                    <img src="{{ $emp->avatar_url }}" alt="{{ $emp->name }}" class="w-7 h-7 rounded-lg object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                                @endif
                                                <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-blue-600 to-indigo-600 text-white {{ $emp->avatar_url ? 'hidden' : 'flex' }} items-center justify-center font-bold text-xs shrink-0">
                                                    {{ strtoupper(mb_substr($emp->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <span class="font-bold text-slate-900 dark:text-white block">{{ $emp->name }}</span>
                                                    <span class="text-[11px] text-slate-400 uppercase font-semibold">{{ $emp->role }}</span>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- 7 Days Cells --}}
                                        @foreach($weekDays as $wDay)
                                            @php
                                                $dayRecord = $weeklyMatrix[$emp->id][$wDay['date']] ?? null;
                                            @endphp
                                            <td class="py-2.5 px-2 text-center {{ $wDay['is_today'] ? 'bg-blue-50/20 dark:bg-blue-950/20' : '' }}">
                                                @if($dayRecord)
                                                    <button type="button" 
                                                            onclick="openEditModal({{ json_encode($emp) }}, {{ json_encode($dayRecord) }}, '{{ $wDay['date'] }}')"
                                                            title="Click to edit {{ $wDay['day_full'] }} ({{ $dayRecord->status_label }})"
                                                            class="w-full py-1.5 px-1.5 rounded-lg border text-center transition flex flex-col items-center justify-center {{ $dayRecord->status_badge_class }} hover:shadow-xs">
                                                        <span class="font-bold text-[11px]">
                                                            @if($dayRecord->status === 'present') P
                                                            @elseif($dayRecord->status === 'late') L
                                                            @elseif($dayRecord->status === 'half_day') H
                                                            @elseif($dayRecord->status === 'absent') A
                                                            @elseif($dayRecord->status === 'on_leave') V
                                                            @else ? @endif
                                                        </span>
                                                        <span class="text-[11px] font-mono opacity-90">{{ $dayRecord->total_hours }}h</span>
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            onclick="openEditModal({{ json_encode($emp) }}, null, '{{ $wDay['date'] }}')"
                                                            title="Click to mark {{ $wDay['day_full'] }}"
                                                            class="w-full py-2 px-1 rounded-lg border border-dashed border-slate-200 dark:border-slate-800 hover:border-blue-400 hover:bg-blue-50/50 dark:hover:bg-blue-950/30 text-slate-300 dark:text-slate-600 hover:text-blue-600 text-center transition">
                                                        <span class="text-[11px] font-bold block">+</span>
                                                    </button>
                                                @endif
                                            </td>
                                        @endforeach

                                        {{-- Weekly Totals --}}
                                        <td class="py-3 px-3 text-center font-bold text-slate-800 dark:text-slate-200">
                                            {{ $empStats['worked_days'] }} d
                                        </td>
                                        <td class="py-3 px-3 text-center font-mono font-bold text-slate-900 dark:text-white">
                                            {{ round($empStats['total_hours'], 1) }}h
                                        </td>
                                        <td class="py-3 px-3 text-center font-mono font-bold">
                                            @if($empStats['overtime_hours'] > 0)
                                                <span class="text-emerald-600 dark:text-emerald-400">+{{ round($empStats['overtime_hours'], 1) }}h</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-right">
                                            <button type="button"
                                                    onclick="openQuickWeekFillModal({{ json_encode($emp) }}, '{{ $weekStart->toDateString() }}', '{{ $weekEnd->toDateString() }}')"
                                                    class="px-2 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 font-bold text-[11px] transition">
                                                Fill Week
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="py-8 text-center text-slate-400">
                                            No employees found for weekly timesheet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            {{-- ======================================================== --}}
            {{-- TAB 3: MONTHLY MATRIX & ANALYTICS                        --}}
            {{-- ======================================================== --}}
            @elseif($tab === 'monthly')

                {{-- The month in numbers --}}
                <dl class="grid grid-cols-2 sm:grid-cols-5 gap-px rounded border border-slate-200 dark:border-slate-800 bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    @foreach([
                        ['Working days', $workingDaysInMonth, \Carbon\Carbon::parse($selectedMonth . '-01')->format('F Y')],
                        ['Turnout', $companyMonthlyAttendanceRate . '%', 'of working days'],
                        ['Hours logged', round($monthlyTotalHours, 1) . 'h', $monthlyTotalOvertime > 0 ? round($monthlyTotalOvertime, 1) . 'h overtime' : 'no overtime'],
                        ['Late arrivals', $monthlyLatePunches, $punctualityRate . '% on time'],
                        ['Leave and absence', $monthlyLeaves + $monthlyAbsents, $monthlyLeaves . ' leave · ' . $monthlyAbsents . ' absent'],
                    ] as [$label, $value, $note])
                        <div class="bg-white dark:bg-slate-900 px-4 py-3">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                            <dd class="text-xl font-semibold text-slate-900 dark:text-white mt-0.5">{{ $value }}</dd>
                            <dd class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $note }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- Month picker --}}
                @php
                    $prevMonth = \Carbon\Carbon::parse($selectedMonth . '-01')->subMonth()->format('Y-m');
                    $nextMonth = \Carbon\Carbon::parse($selectedMonth . '-01')->addMonth()->format('Y-m');
                @endphp
                <form method="GET" action="{{ route('attendance.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="monthly">
                    <input type="hidden" name="role" value="{{ $roleFilter }}">
                    <input type="hidden" name="search" value="{{ $search }}">
                    <a href="{{ route('attendance.index', ['tab' => 'monthly', 'month' => $prevMonth, 'role' => $roleFilter, 'search' => $search]) }}"
                       class="btn-day-nav btn-icon plain-link" title="Previous month" aria-label="Previous month">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <input aria-label="Month" type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()"
                           style="width: auto !important;"
                           class="w-auto shrink-0 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-slate-800 dark:text-slate-200">
                    <a href="{{ route('attendance.index', ['tab' => 'monthly', 'month' => $nextMonth, 'role' => $roleFilter, 'search' => $search]) }}"
                       class="btn-day-nav btn-icon plain-link" title="Next month" aria-label="Next month">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                    @if($selectedMonth !== now()->format('Y-m'))
                        <a href="{{ route('attendance.index', ['tab' => 'monthly', 'month' => now()->format('Y-m'), 'role' => $roleFilter, 'search' => $search]) }}" class="text-sm action-link ml-1">This month</a>
                    @endif
                </form>

                {{-- Full Monthly Heatmap / Calendar Matrix (Days 1 to End of Month) --}}
                <div class="pg-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">Timesheet for the month</h3>
                            <p class="text-[11px] text-slate-400">Days 1 through {{ count($monthDays) }} for {{ \Carbon\Carbon::parse($selectedMonth . '-01')->format('F Y') }}. Click any square to record or update attendance.</p>
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Present</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Late</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span> Half</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span> Absent</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-purple-500"></span> Leave</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-3 min-w-[180px] sticky left-0 bg-slate-50 dark:bg-slate-900 z-10 shadow-xs">Employee</th>
                                    @foreach($monthDays as $mDay)
                                        <th class="py-2.5 px-1 text-center min-w-[32px] {{ $mDay['is_today'] ? 'bg-blue-100/60 dark:bg-blue-900/40 text-blue-600 dark:text-blue-300 font-black' : '' }} {{ $mDay['is_sunday'] ? 'text-rose-500' : '' }}">
                                            <span class="block text-[11px]">{{ $mDay['day_num'] }}</span>
                                            <span class="block text-[11px] font-normal opacity-70">{{ mb_substr($mDay['day_name'], 0, 1) }}</span>
                                        </th>
                                    @endforeach
                                    <th class="py-3 px-3 text-center min-w-[80px]">Days</th>
                                    <th class="py-3 px-3 text-center min-w-[80px]">Hours</th>
                                    <th class="py-3 px-3 text-center min-w-[80px]">Overtime</th>
                                    <th class="py-3 px-3 text-center min-w-[80px]">Turnout</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($employees as $emp)
                                    @php
                                        $mStats = $monthlyEmployeeStats[$emp->id] ?? [
                                            'present_days' => 0, 'late_days' => 0, 'half_days' => 0,
                                            'absent_days' => 0, 'leave_days' => 0, 'effective_days' => 0,
                                            'total_hours' => 0, 'overtime_hours' => 0, 'attendance_rate' => 0,
                                        ];
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-2.5 px-3 sticky left-0 bg-white dark:bg-[#0f172a] z-10 shadow-xs">
                                            <div class="flex items-center gap-2">
                                                @if($emp->avatar_url)
                                                    <img src="{{ $emp->avatar_url }}" alt="{{ $emp->name }}" class="w-6 h-6 rounded-md object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                                @endif
                                                <div class="w-6 h-6 rounded-md bg-gradient-to-tr from-blue-600 to-indigo-600 text-white {{ $emp->avatar_url ? 'hidden' : 'flex' }} items-center justify-center font-bold text-[11px] shrink-0">
                                                    {{ strtoupper(mb_substr($emp->name, 0, 1)) }}
                                                </div>
                                                <div class="truncate max-w-[120px]">
                                                    <span class="font-bold text-slate-900 dark:text-white block truncate">{{ $emp->name }}</span>
                                                    <span class="text-[11px] text-slate-400 uppercase font-semibold">{{ $emp->role }}</span>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- Days 1..31 Cells --}}
                                        @foreach($monthDays as $mDay)
                                            @php
                                                $rec = $monthlyMatrix[$emp->id][$mDay['date']] ?? null;
                                            @endphp
                                            <td class="py-2 px-0.5 text-center {{ $mDay['is_today'] ? 'bg-blue-50/30 dark:bg-blue-950/20' : '' }} {{ $mDay['is_sunday'] ? 'bg-slate-50/40 dark:bg-slate-900/30' : '' }}">
                                                @if($rec)
                                                    <button type="button"
                                                            onclick="openEditModal({{ json_encode($emp) }}, {{ json_encode($rec) }}, '{{ $mDay['date'] }}')"
                                                            title="{{ $mDay['date'] }}: {{ $rec->status_label }} ({{ $rec->total_hours }}h)"
                                                            class="w-6 h-6 mx-auto rounded text-[11px] font-bold flex items-center justify-center transition
                                                                {{ $rec->status === 'present' ? 'bg-emerald-500 hover:bg-emerald-600 text-white' : '' }}
                                                                {{ $rec->status === 'late' ? 'bg-amber-400 hover:bg-amber-500 text-slate-900 dark:text-slate-900 font-black' : '' }}
                                                                {{ $rec->status === 'half_day' ? 'bg-sky-500 hover:bg-sky-600 text-white' : '' }}
                                                                {{ $rec->status === 'absent' ? 'bg-rose-500 hover:bg-rose-600 text-white' : '' }}
                                                                {{ $rec->status === 'on_leave' ? 'bg-purple-500 hover:bg-purple-600 text-white' : '' }}
                                                            ">
                                                        @if($rec->status === 'present') P
                                                        @elseif($rec->status === 'late') L
                                                        @elseif($rec->status === 'half_day') H
                                                        @elseif($rec->status === 'absent') A
                                                        @elseif($rec->status === 'on_leave') V
                                                        @else ? @endif
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            onclick="openEditModal({{ json_encode($emp) }}, null, '{{ $mDay['date'] }}')"
                                                            title="Add attendance for {{ $mDay['date'] }}"
                                                            class="w-6 h-6 mx-auto rounded border border-transparent hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 text-slate-300 dark:text-slate-600 hover:text-blue-500 flex items-center justify-center text-[11px] transition">
                                                        ·
                                                    </button>
                                                @endif
                                            </td>
                                        @endforeach

                                        {{-- Monthly Totals --}}
                                        <td class="py-2.5 px-3 text-center font-bold text-slate-800 dark:text-slate-200">
                                            {{ $mStats['effective_days'] }} d
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-900 dark:text-white">
                                            {{ round($mStats['total_hours'], 1) }}h
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono font-bold">
                                            @if($mStats['overtime_hours'] > 0)
                                                <span class="text-emerald-600 dark:text-emerald-400">+{{ round($mStats['overtime_hours'], 1) }}h</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold 
                                                {{ $mStats['attendance_rate'] >= 85 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : ($mStats['attendance_rate'] >= 70 ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300') }}">
                                                {{ $mStats['attendance_rate'] }}%
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($monthDays) + 5 }}" class="py-8 text-center text-slate-400">
                                            No employees found for this monthly report.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Monthly Employee Analysis Cards --}}
                <div class="pg-card p-5">
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white mb-4">Employee Performance &amp; Attendance Breakdown</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($employees as $emp)
                            @php
                                $mStats = $monthlyEmployeeStats[$emp->id] ?? [
                                    'present_days' => 0, 'late_days' => 0, 'half_days' => 0,
                                    'absent_days' => 0, 'leave_days' => 0, 'effective_days' => 0,
                                    'total_hours' => 0, 'overtime_hours' => 0, 'attendance_rate' => 0,
                                ];
                            @endphp
                            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2.5">
                                        @if($emp->avatar_url)
                                            <img src="{{ $emp->avatar_url }}" alt="{{ $emp->name }}" class="w-8 h-8 rounded-lg object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                        @endif
                                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white font-bold text-xs {{ $emp->avatar_url ? 'hidden' : 'flex' }} items-center justify-center shrink-0">
                                            {{ strtoupper(mb_substr($emp->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-xs text-slate-900 dark:text-white block">{{ $emp->name }}</span>
                                            <span class="text-[11px] text-slate-400 capitalize">{{ $emp->role }}</span>
                                        </div>
                                    </div>
                                    <span class="text-xs font-black px-2 py-0.5 rounded-full {{ $mStats['attendance_rate'] >= 85 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' }}">
                                        {{ $mStats['attendance_rate'] }}% Turnout
                                    </span>
                                </div>

                                {{-- Progress bar --}}
                                <div class="w-full bg-slate-200 dark:bg-slate-700 h-1.5 rounded-full mt-3 overflow-hidden">
                                    <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $mStats['attendance_rate'] }}%"></div>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-2 mt-3 pt-3 border-t border-slate-200/60 dark:border-slate-800 text-center">
                                    <div>
                                        <span class="text-[11px] text-slate-400 block uppercase">Present</span>
                                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ $mStats['present_days'] }} d</span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-slate-400 block uppercase">Late</span>
                                        <span class="text-xs font-bold text-amber-600 dark:text-amber-400">{{ $mStats['late_days'] }} d</span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-slate-400 block uppercase">Total Hrs</span>
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 font-mono">{{ round($mStats['total_hours'], 1) }}h</span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-slate-400 block uppercase">Overtime</span>
                                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono">+{{ round($mStats['overtime_hours'], 1) }}h</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

            @elseif($tab === 'approvals')
                {{-- TAB 4: SITE ATTENDANCE APPROVALS & ANALYSIS (TECHNICIANS & WORKERS) --}}
                <div class="space-y-6">

                    {{-- Analysis Highlights Metric Cards --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                            <div class="flex items-center justify-between text-xs font-bold text-slate-500 uppercase tracking-wider">
                                <span>{{ __('Pending Review Total') }}</span>
                                <span class="w-2.5 h-2.5 rounded-full {{ ($pendingApprovalsCount ?? 0) > 0 ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                            </div>
                            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">
                                {{ $pendingApprovalsCount ?? 0 }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                {{ __('Site attendance punches awaiting office verification') }}
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                            <div class="flex items-center justify-between text-xs font-bold text-slate-500 uppercase tracking-wider">
                                <span>{{ __('Technician Site Check-Ins') }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                                    {{ $pendingTechAttendances->count() }}
                                </span>
                            </div>
                            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">
                                {{ $pendingTechAttendances->count() }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                {{ __('Technicians clocked in on assigned project sites') }}
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                            <div class="flex items-center justify-between text-xs font-bold text-slate-500 uppercase tracking-wider">
                                <span>{{ __('Worker Shifts Logged') }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                                    {{ $pendingWorkerAttendances->count() }}
                                </span>
                            </div>
                            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">
                                {{ $pendingWorkerAttendances->count() }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                {{ __('Daily crew shifts & work metrics recorded on site') }}
                            </div>
                        </div>
                    </div>

                    {{-- 1. TECHNICIAN SITE ATTENDANCE SUBMISSIONS --}}
                    <div class="pg-card overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between flex-wrap gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                    <span>{{ __('Technician On-Site Attendance') }} ({{ $pendingTechAttendances->count() }})</span>
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Review and accept or reject technician self-attendance punched on project sites') }}</p>
                            </div>
                            @if($pendingTechAttendances->isNotEmpty())
                                <form method="POST" action="{{ route('attendance.technicians.bulk-accept') }}" onsubmit="return confirm('{{ __('Accept all pending technician attendance records?') }}')">
                                    @csrf
                                    <button type="submit" class="btn-primary text-xs !bg-emerald-600 hover:!bg-emerald-700 !text-white flex items-center gap-1.5 shadow-xs" style="color: #ffffff !important;">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        <span class="!text-white font-bold" style="color: #ffffff !important;">{{ __('Accept All Technicians') }}</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if($pendingTechAttendances->isEmpty())
                            <div class="p-8 text-center">
                                <div class="w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('No Pending Technician Attendances') }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ __('All technician site attendance submissions have been verified and processed.') }}</p>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50/75 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                                            <th class="py-3 px-4">{{ __('Technician') }}</th>
                                            <th class="py-3 px-4">{{ __('Project Site') }}</th>
                                            <th class="py-3 px-4">{{ __('Date & Timing') }}</th>
                                            <th class="py-3 px-4">{{ __('Shift Hours') }}</th>
                                            <th class="py-3 px-4">{{ __('Site Notes') }}</th>
                                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                        @foreach($pendingTechAttendances as $techAtt)
                                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition">
                                                <td class="py-3 px-4">
                                                    <div class="flex items-center gap-2.5">
                                                        @if($techAtt->user?->avatar_url)
                                                            <img src="{{ $techAtt->user->avatar_url }}" alt="{{ $techAtt->user?->name }}" class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                                        @endif
                                                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white {{ $techAtt->user?->avatar_url ? 'hidden' : 'flex' }} items-center justify-center font-bold text-xs shrink-0">
                                                            {{ strtoupper(substr($techAtt->user?->name ?? 'T', 0, 2)) }}
                                                        </div>
                                                        <div>
                                                            <div class="font-bold text-slate-900 dark:text-white">{{ $techAtt->user?->name ?? __('Technician') }}</div>
                                                            <div class="text-[10px] text-slate-400">{{ $techAtt->user?->email }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    @if($techAtt->project)
                                                        <div class="font-bold text-slate-800 dark:text-slate-200">{{ $techAtt->project->title }}</div>
                                                        <div class="text-[10px] text-slate-400">{{ $techAtt->project->customer_name ?? __('Direct Site') }}</div>
                                                    @else
                                                        <span class="text-slate-400 italic">{{ __('General Site Work') }}</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4">
                                                    <div class="font-bold text-slate-800 dark:text-slate-200">{{ $techAtt->date ? \Carbon\Carbon::parse($techAtt->date)->format('d M Y') : '—' }}</div>
                                                    <div class="text-[11px] text-slate-500">
                                                        In: {{ $techAtt->clock_in ? \Carbon\Carbon::parse($techAtt->clock_in)->format('h:i A') : '—' }}
                                                        @if($techAtt->clock_out)
                                                            &bull; Out: {{ \Carbon\Carbon::parse($techAtt->clock_out)->format('h:i A') }}
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                        {{ $techAtt->total_hours > 0 ? $techAtt->total_hours . ' hrs' : __('Shift in Progress') }}
                                                    </span>
                                                </td>
                                                <td class="py-3 px-4 max-w-xs truncate text-slate-600 dark:text-slate-300 text-[11px]">
                                                    {{ $techAtt->notes ?: '—' }}
                                                </td>
                                                <td class="py-3 px-4 text-right">
                                                    @if(auth()->user()->isAdmin())
                                                    <div class="flex items-center justify-end gap-1.5">
                                                        {{-- Accept Form --}}
                                                        <form method="POST" action="{{ route('attendance.technicians.accept', $techAtt->id) }}">
                                                            @csrf
                                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 !text-white font-bold text-xs inline-flex items-center gap-1 shadow-2xs transition cursor-pointer" style="color: #ffffff !important;" title="{{ __('Accept and store in official attendance list') }}">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                                                <span class="!text-white font-bold" style="color: #ffffff !important;">{{ __('Accept') }}</span>
                                                            </button>
                                                        </form>

                                                        {{-- Reject Form --}}
                                                        <form method="POST" action="{{ route('attendance.technicians.reject', $techAtt->id) }}" onsubmit="const r = prompt('{{ __('Enter reason for rejecting this attendance:') }}', 'Not approved'); if(!r) return false; this.rejection_reason.value = r; return true;">
                                                            @csrf
                                                            <input type="hidden" name="rejection_reason" value="">
                                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 font-bold text-xs inline-flex items-center gap-1 transition cursor-pointer" title="{{ __('Reject this attendance') }}">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                                <span>{{ __('Reject') }}</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                    @else
                                                        <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">{{ __('Awaiting Admin Approval') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- 2. WORKER SITE ATTENDANCE SUBMISSIONS --}}
                    <div class="pg-card overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between flex-wrap gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                    <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                                    <span>{{ __('Worker On-Site Attendance') }} ({{ $pendingWorkerAttendances->count() }})</span>
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Review and accept or reject worker crew shifts and work output metrics logged by technicians on site') }}</p>
                            </div>
                            @if($pendingWorkerAttendances->isNotEmpty())
                                <form method="POST" action="{{ route('attendance.workers.bulk-accept') }}" onsubmit="return confirm('{{ __('Accept all pending worker attendance records?') }}')">
                                    @csrf
                                    <button type="submit" class="btn-primary text-xs !bg-emerald-600 hover:!bg-emerald-700 !text-white flex items-center gap-1.5 shadow-xs" style="color: #ffffff !important;">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        <span class="!text-white font-bold" style="color: #ffffff !important;">{{ __('Accept All Workers') }}</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if($pendingWorkerAttendances->isEmpty())
                            <div class="p-8 text-center">
                                <div class="w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('No Pending Worker Attendances') }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ __('All worker crew attendances submitted by technicians have been verified and processed.') }}</p>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50/75 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                                            <th class="py-3 px-4">{{ __('Worker') }}</th>
                                            <th class="py-3 px-4">{{ __('Project Site') }}</th>
                                            <th class="py-3 px-4">{{ __('Logged By') }}</th>
                                            <th class="py-3 px-4">{{ __('Shift & Date') }}</th>
                                            <th class="py-3 px-4">{{ __('Site Output (Today)') }}</th>
                                            <th class="py-3 px-4">{{ __('Notes') }}</th>
                                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                        @foreach($pendingWorkerAttendances as $wAtt)
                                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition">
                                                <td class="py-3 px-4">
                                                    <div class="flex items-center gap-2.5">
                                                        @if($wAtt->worker?->photo_url)
                                                            <img src="{{ $wAtt->worker->photo_url }}" alt="{{ $wAtt->worker?->name }}" class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                                                        @endif
                                                        <div class="w-8 h-8 rounded-full bg-purple-600 text-white {{ $wAtt->worker?->photo_url ? 'hidden' : 'flex' }} items-center justify-center font-bold text-xs shrink-0">
                                                            {{ strtoupper(substr($wAtt->worker?->name ?? 'W', 0, 2)) }}
                                                        </div>
                                                        <div>
                                                            <div class="font-bold text-slate-900 dark:text-white">{{ $wAtt->worker?->name ?? __('Worker') }}</div>
                                                            <div class="text-[10px] text-slate-400">{{ $wAtt->worker?->phone ?: '—' }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    <div class="font-bold text-slate-800 dark:text-slate-200">{{ $wAtt->workDay?->project?->title ?? __('Site') }}</div>
                                                    <div class="text-[10px] text-slate-400">{{ $wAtt->workDay?->project?->customer_name ?? '' }}</div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    <div class="font-bold text-blue-600 dark:text-blue-400">{{ $wAtt->logger?->name ?? __('Technician') }}</div>
                                                    <div class="text-[10px] text-slate-400">{{ $wAtt->created_at ? $wAtt->created_at->format('h:i A') : '' }}</div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    <div class="font-bold text-slate-800 dark:text-slate-200">
                                                        {{ $wAtt->workDay?->work_date ? \Carbon\Carbon::parse($wAtt->workDay->work_date)->format('d M Y') : '—' }}
                                                    </div>
                                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold {{ $wAtt->attendance_type === 'half' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' }}">
                                                        {{ $wAtt->attendance_type === 'half' ? __('Half Day (0.5x)') : __('Full Day (1.0x)') }}
                                                    </span>
                                                </td>
                                                <td class="py-3 px-4">
                                                    @php
                                                        $siteCabling = (float)($wAtt->workDay?->total_cabling_metres ?? 0);
                                                        $siteCameras = (int)($wAtt->workDay?->total_cameras_installed ?? 0);
                                                    @endphp
                                                    <div class="text-[11px] text-slate-700 dark:text-slate-300 space-y-0.5">
                                                        @if($siteCabling > 0 || $siteCameras > 0)
                                                            @if($siteCabling > 0)
                                                                <div><strong class="text-amber-600 dark:text-amber-400">{{ $siteCabling }}m</strong> {{ __('cable used today') }}</div>
                                                            @endif
                                                            @if($siteCameras > 0)
                                                                <div><strong class="text-emerald-600 dark:text-emerald-400">{{ $siteCameras }}</strong> {{ __('cameras mounted') }}</div>
                                                            @endif
                                                            <div class="text-[10px] text-slate-400">{{ __('Site total today') }}</div>
                                                        @else
                                                            <span class="text-slate-400 italic">{{ __('General Shift') }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4 max-w-xs truncate text-slate-600 dark:text-slate-300 text-[11px]">
                                                    {{ $wAtt->notes ?: '—' }}
                                                </td>
                                                <td class="py-3 px-4 text-right">
                                                    @if(auth()->user()->isAdmin())
                                                    <div class="flex items-center justify-end gap-1.5">
                                                        {{-- Accept Form --}}
                                                        <form method="POST" action="{{ route('attendance.workers.accept', $wAtt->id) }}">
                                                            @csrf
                                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 !text-white font-bold text-xs inline-flex items-center gap-1 shadow-2xs transition cursor-pointer" style="color: #ffffff !important;" title="{{ __('Accept and store in official project attendance list') }}">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                                                <span class="!text-white font-bold" style="color: #ffffff !important;">{{ __('Accept') }}</span>
                                                            </button>
                                                        </form>

                                                        {{-- Reject Form --}}
                                                        <form method="POST" action="{{ route('attendance.workers.reject', $wAtt->id) }}" onsubmit="const r = prompt('{{ __('Enter reason for rejecting this attendance:') }}', 'Not approved'); if(!r) return false; this.rejection_reason.value = r; return true;">
                                                            @csrf
                                                            <input type="hidden" name="rejection_reason" value="">
                                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 font-bold text-xs inline-flex items-center gap-1 transition cursor-pointer" title="{{ __('Reject this attendance') }}">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                                <span>{{ __('Reject') }}</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                    @else
                                                        <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">{{ __('Awaiting Admin Approval') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                </div>

            @endif

        </div>
    </div>

    {{-- Manual Attendance Entry / Edit Modal --}}
    <div id="manualAttendanceModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="modalTitle">Record Employee Attendance</h3>
                <x-close-button onclick="document.getElementById('manualAttendanceModal').classList.add('hidden')" />
            </div>

            <form method="POST" action="{{ route('attendance.store') }}" class="space-y-4 mt-4">
                @csrf
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Employee *</label>
                    <select aria-label="Employee" name="user_id" id="modalUserId" required onchange="refreshProjectOptionsForEmployee()" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" data-role="{{ $emp->role }}">{{ $emp->name }} ({{ ucfirst($emp->role) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Date *</label>
                        <input aria-label="Date" type="date" name="date" id="modalDate" value="{{ $selectedDate }}" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status *</label>
                        <select aria-label="Status" name="status" id="modalStatus" required onchange="adjustModalHoursByStatus(this.value)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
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
                        <input type="hidden" name="clock_in" id="modalClockIn" value="09:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time In" type="text" id="modalInTime" value="09:00" maxlength="5" placeholder="09:00" inputmode="numeric"
                                   oninput="syncEmployeeTime('in')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="modalInPeriod" onclick="togglePeriod('modalInPeriod'); syncEmployeeTime('in')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">AM</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Time Out</label>
                        <input type="hidden" name="clock_out" id="modalClockOut" value="18:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time Out" type="text" id="modalOutTime" value="06:00" maxlength="5" placeholder="06:00" inputmode="numeric"
                                   oninput="syncEmployeeTime('out')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="modalOutPeriod" onclick="togglePeriod('modalOutPeriod'); syncEmployeeTime('out')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">PM</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Total Hours</label>
                        <input aria-label="Total Hours" type="number" step="0.25" name="total_hours" id="modalTotalHours" placeholder="e.g. 8.0" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Overtime (Hrs)</label>
                        <input aria-label="Overtime (Hrs)" type="number" step="0.25" name="overtime_hours" id="modalOvertimeHours" placeholder="e.g. 1.5" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Location</label>
                    <input aria-label="Location" type="text" name="location" id="modalLocation" list="empAttendanceLocationOptions" placeholder="Enter location (e.g. Chennai, Madurai, Office)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    <datalist id="empAttendanceLocationOptions">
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
                        <span id="modalProjectSummary" class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"></span>
                    </div>
                    <select aria-label="Project / Site" name="project_id" id="modalProjectId" data-no-search class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        <option value="">None / Office (No Project)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Remarks / Notes</label>
                    <input aria-label="Remarks / Notes" type="text" name="notes" id="modalNotes" placeholder="Optional notes (e.g. Approved leave, Client site installation)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 sm:gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('manualAttendanceModal').classList.add('hidden')" class="w-full sm:w-auto btn-md px-5 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="w-full sm:w-auto btn-md px-6 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-500/25">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Worker Attendance Entry Modal --}}
    <div id="workerAttendanceModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Record Worker Attendance</h3>
                <x-close-button onclick="document.getElementById('workerAttendanceModal').classList.add('hidden')" />
            </div>

            <form method="POST" action="{{ route('workers.attendance.store') }}" class="space-y-4 mt-4">
                @csrf
                <input type="hidden" name="attendance_type" value="full">
                <input type="hidden" name="return_back" value="1">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Worker *</label>
                    <select aria-label="Worker" name="worker_id" id="workerModalWorkerId" required onchange="refreshProjectOptionsForWorker()" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($workers as $worker)
                            <option value="{{ $worker->id }}">{{ $worker->name }}{{ $worker->phone ? ' (' . $worker->phone . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Date *</label>
                        <input aria-label="Date" type="date" name="work_date" id="workerModalDate" value="{{ $selectedDate }}" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status *</label>
                        <select aria-label="Status" name="status" id="workerModalStatus" required onchange="adjustWorkerModalStatus(this.value)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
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
                        <input type="hidden" name="check_in_time" id="workerModalCheckIn" value="09:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time In" type="text" id="workerInTime" value="09:00" maxlength="5" placeholder="09:00" inputmode="numeric"
                                   oninput="syncWorkerTime('in')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="workerInPeriod" onclick="togglePeriod('workerInPeriod'); syncWorkerTime('in')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">AM</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Time Out</label>
                        <input type="hidden" name="check_out_time" id="workerModalCheckOut" value="18:00">
                        <div class="flex items-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500 overflow-hidden">
                            <input aria-label="Time Out" type="text" id="workerOutTime" value="06:00" maxlength="5" placeholder="06:00" inputmode="numeric"
                                   oninput="syncWorkerTime('out')"
                                   class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-xs font-semibold px-3 py-2 text-slate-800 dark:text-slate-200">
                            <button type="button" id="workerOutPeriod" onclick="togglePeriod('workerOutPeriod'); syncWorkerTime('out')"
                                    class="shrink-0 px-2.5 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200 border-l border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition cursor-pointer">PM</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Total Hours</label>
                        <input aria-label="Total Hours" type="number" step="0.25" id="workerModalTotalHours" value="8.0" placeholder="e.g. 8.0" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Overtime (Hrs)</label>
                        <input aria-label="Overtime (Hrs)" type="number" step="0.25" id="workerModalOvertimeHours" value="0" placeholder="e.g. 1.5" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Location</label>
                    <input aria-label="Location" type="text" name="location" id="workerModalLocation" list="empAttendanceLocationOptions" placeholder="Enter location (e.g. Chennai, Madurai, Office)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Project / Site *</label>
                        <span id="workerModalProjectSummary" class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"></span>
                    </div>
                    <select aria-label="Project / Site" name="project_id" id="workerModalProjectId" data-no-search required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($projects as $proj)
                            <option value="{{ $proj->id }}">{{ $proj->title }}{{ $proj->site?->name ? ' — ' . $proj->site->name : ($proj->customer_name ? ' — ' . $proj->customer_name : '') }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Remarks / Notes</label>
                    <input aria-label="Remarks / Notes" type="text" name="notes" id="workerModalNotes" placeholder="Optional notes (e.g. Approved leave, Client site installation)" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 sm:gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('workerAttendanceModal').classList.add('hidden')" class="w-full sm:w-auto btn-md px-5 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="w-full sm:w-auto btn-md px-6 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-500/25">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Bulk / Range Attendance Fill Modal --}}
    <div id="bulkAttendanceModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-lg w-full p-6 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Bulk / Range Attendance Fill</h3>
                <x-close-button onclick="document.getElementById('bulkAttendanceModal').classList.add('hidden')" />
            </div>

            <form method="POST" action="{{ route('attendance.batch-store') }}" class="space-y-4 mt-4">
                @csrf
                <input type="hidden" name="mode" value="bulk_range">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Select Employee *</label>
                    <select aria-label="Select Employee" name="user_id" id="bulkUserId" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ ucfirst($emp->role) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Start Date *</label>
                        <input aria-label="Start Date" type="date" name="start_date" id="bulkStartDate" value="{{ $selectedDate }}" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">End Date *</label>
                        <input aria-label="End Date" type="date" name="end_date" id="bulkEndDate" value="{{ $selectedDate }}" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status *</label>
                        <select aria-label="Status" name="status" required class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                            <option value="present">Present (Full Day)</option>
                            <option value="late">Late Arrival</option>
                            <option value="half_day">Half Day</option>
                            <option value="on_leave">Approved Leave</option>
                            <option value="absent">Absent</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Daily Hours</label>
                        <input aria-label="Daily Hours" type="number" step="0.25" name="daily_hours" value="8.0" placeholder="e.g. 8.0" class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="skip_sundays" value="1" checked class="rounded text-blue-600 focus:ring-blue-500">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Skip Sundays (Leave weekends untracked)</span>
                    </label>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 sm:gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('bulkAttendanceModal').classList.add('hidden')" class="w-full sm:w-auto btn-md px-5 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="w-full sm:w-auto btn-md px-6 py-2.5 min-h-[40px] sm:min-h-[44px] rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-500/25">Apply Range Fill</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function to12HourParts(hhmm) {
            if (!hhmm || typeof hhmm !== 'string' || !hhmm.includes(':')) {
                return { time: '', period: 'AM' };
            }
            const parts = hhmm.trim().split(':');
            let h = parseInt(parts[0], 10);
            const m = String(parseInt(parts[1] || '0', 10)).padStart(2, '0');
            if (isNaN(h)) return { time: '', period: 'AM' };
            const period = h >= 12 ? 'PM' : 'AM';
            h = h % 12;
            if (h === 0) h = 12;
            return { time: String(h).padStart(2, '0') + ':' + m, period };
        }

        function to24HourString(time12, period) {
            const cleaned = (time12 || '').trim();
            const match = cleaned.match(/^(\d{1,2}):(\d{2})$/);
            if (!match) return '';
            let h = parseInt(match[1], 10);
            const m = parseInt(match[2], 10);
            if (h < 1 || h > 12 || m < 0 || m > 59) return '';
            if (period === 'PM' && h < 12) h += 12;
            if (period === 'AM' && h === 12) h = 0;
            return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        }

        function togglePeriod(btnId) {
            const btn = document.getElementById(btnId);
            if (!btn) return;
            btn.textContent = btn.textContent.trim() === 'AM' ? 'PM' : 'AM';
        }

        function setEmployeeTimeInputs(inVal, outVal) {
            const inParts = to12HourParts(inVal);
            const outParts = to12HourParts(outVal);
            document.getElementById('modalClockIn').value = inVal || '';
            document.getElementById('modalInTime').value = inParts.time;
            document.getElementById('modalInPeriod').textContent = inParts.period;
            document.getElementById('modalClockOut').value = outVal || '';
            document.getElementById('modalOutTime').value = outParts.time;
            document.getElementById('modalOutPeriod').textContent = outParts.period;
        }

        function syncEmployeeTime(which) {
            const timeEl = document.getElementById(which === 'in' ? 'modalInTime' : 'modalOutTime');
            const periodEl = document.getElementById(which === 'in' ? 'modalInPeriod' : 'modalOutPeriod');
            const hiddenEl = document.getElementById(which === 'in' ? 'modalClockIn' : 'modalClockOut');
            hiddenEl.value = to24HourString(timeEl.value, periodEl.textContent.trim());

            const in24 = document.getElementById('modalClockIn').value;
            const out24 = document.getElementById('modalClockOut').value;
            if (in24 && out24) {
                const [ih, im] = in24.split(':').map(Number);
                const [oh, om] = out24.split(':').map(Number);
                let mins = (oh * 60 + om) - (ih * 60 + im);
                if (mins < 0) mins += 24 * 60;
                const hrs = Math.max(0, Math.round((mins / 60) * 100) / 100);
                document.getElementById('modalTotalHours').value = hrs.toFixed(1);
                document.getElementById('modalOvertimeHours').value = hrs > 8 ? (hrs - 8).toFixed(1) : '0';
            }
        }

        function syncWorkerTime(which) {
            const timeEl = document.getElementById(which === 'in' ? 'workerInTime' : 'workerOutTime');
            const periodEl = document.getElementById(which === 'in' ? 'workerInPeriod' : 'workerOutPeriod');
            const hiddenEl = document.getElementById(which === 'in' ? 'workerModalCheckIn' : 'workerModalCheckOut');
            hiddenEl.value = to24HourString(timeEl.value, periodEl.textContent.trim());
        }

        function openWorkerCreateModal() {
            document.getElementById('workerModalDate').value = '{{ $selectedDate }}';
            document.getElementById('workerInTime').value = '09:00';
            document.getElementById('workerInPeriod').textContent = 'AM';
            document.getElementById('workerModalCheckIn').value = '09:00';
            document.getElementById('workerOutTime').value = '06:00';
            document.getElementById('workerOutPeriod').textContent = 'PM';
            document.getElementById('workerModalCheckOut').value = '18:00';
            refreshProjectOptionsForWorker();
            document.getElementById('workerModalNotes').value = '';
            document.getElementById('workerAttendanceModal').classList.remove('hidden');
        }

        @php
            $projectsPayload = $projects->map(function ($p) {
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
        const ATTENDANCE_PROJECTS = @json($projectsPayload);
        const WORKER_PROJECT_MAP = @json($workerProjectMap ?? []);

        function refreshProjectOptionsForWorker(selectedProjectId = null) {
            const workerSelect = document.getElementById('workerModalWorkerId');
            const projSelect = document.getElementById('workerModalProjectId');
            const summaryEl = document.getElementById('workerModalProjectSummary');
            if (!workerSelect || !projSelect) return;

            const workerId = String(workerSelect.value || '');
            const workerAssignedIds = Array.isArray(WORKER_PROJECT_MAP[workerId]) ? WORKER_PROJECT_MAP[workerId] : [];
            const currentVal = selectedProjectId !== null ? String(selectedProjectId || '') : projSelect.value;

            const assigned = [];
            const unassigned = [];
            ATTENDANCE_PROJECTS.forEach((p) => {
                const hasTechOrWorker = (Array.isArray(p.assigned_user_ids) && p.assigned_user_ids.length > 0)
                    || workerAssignedIds.includes(p.id);
                if (hasTechOrWorker) {
                    assigned.push(p);
                } else {
                    unassigned.push(p);
                }
            });

            projSelect.innerHTML = '';
            if (assigned.length > 0) {
                const grpAssigned = document.createElement('optgroup');
                grpAssigned.label = 'Assigned Projects (' + assigned.length + ')';
                assigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Assigned] ' + p.label;
                    grpAssigned.appendChild(opt);
                });
                projSelect.appendChild(grpAssigned);
            }

            if (unassigned.length > 0) {
                const grpUnassigned = document.createElement('optgroup');
                grpUnassigned.label = 'Unassigned Projects (' + unassigned.length + ')';
                unassigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Unassigned] ' + p.label;
                    grpUnassigned.appendChild(opt);
                });
                projSelect.appendChild(grpUnassigned);
            }

            if (currentVal) {
                projSelect.value = currentVal;
            }
            if (summaryEl) {
                summaryEl.textContent = 'Assigned: ' + assigned.length + ' · Unassigned: ' + unassigned.length;
            }
        }

        function refreshProjectOptionsForEmployee(selectedProjectId = null) {
            const userSelect = document.getElementById('modalUserId');
            const projSelect = document.getElementById('modalProjectId');
            const summaryEl = document.getElementById('modalProjectSummary');
            if (!userSelect || !projSelect) return;

            const userId = parseInt(userSelect.value || '0', 10);
            const currentVal = selectedProjectId !== null ? String(selectedProjectId || '') : projSelect.value;

            const assigned = [];
            const unassigned = [];
            ATTENDANCE_PROJECTS.forEach((p) => {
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
                const grpAssigned = document.createElement('optgroup');
                grpAssigned.label = 'Assigned Projects (' + assigned.length + ')';
                assigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Assigned] ' + p.label;
                    grpAssigned.appendChild(opt);
                });
                projSelect.appendChild(grpAssigned);
            }

            if (unassigned.length > 0) {
                const grpUnassigned = document.createElement('optgroup');
                grpUnassigned.label = 'Unassigned Projects (' + unassigned.length + ')';
                unassigned.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = '[Unassigned] ' + p.label;
                    grpUnassigned.appendChild(opt);
                });
                projSelect.appendChild(grpUnassigned);
            }

            projSelect.value = currentVal;
            if (summaryEl) {
                summaryEl.textContent = 'Assigned: ' + assigned.length + ' · Unassigned: ' + unassigned.length;
            }
        }

        function openCreateModal() {
            document.getElementById('modalTitle').innerText = 'Record Employee Attendance';
            document.getElementById('modalDate').value = '{{ $selectedDate }}';
            document.getElementById('modalStatus').value = 'present';
            setEmployeeTimeInputs('09:00', '18:00');
            document.getElementById('modalTotalHours').value = '8.0';
            document.getElementById('modalOvertimeHours').value = '0';
            document.getElementById('modalLocation').value = '';
            refreshProjectOptionsForEmployee('');
            document.getElementById('modalNotes').value = '';
            document.getElementById('manualAttendanceModal').classList.remove('hidden');
        }

        function openEditModal(emp, att, date) {
            document.getElementById('modalUserId').value = emp.id;
            document.getElementById('modalDate').value = date;
            document.getElementById('modalTitle').innerText = 'Edit Attendance: ' + emp.name + ' (' + date + ')';

            if (att) {
                document.getElementById('modalStatus').value = att.status || 'present';
                setEmployeeTimeInputs(
                    att.clock_in ? att.clock_in.substring(0, 5) : '',
                    att.clock_out ? att.clock_out.substring(0, 5) : ''
                );
                document.getElementById('modalTotalHours').value = att.total_hours || '';
                document.getElementById('modalOvertimeHours').value = att.overtime_hours || '';
                document.getElementById('modalLocation').value = att.location || (att.location_type ? att.location_type.replace('_', ' ') : '');
                refreshProjectOptionsForEmployee(att.project_id || '');
                document.getElementById('modalNotes').value = att.notes || '';
            } else {
                document.getElementById('modalStatus').value = 'present';
                setEmployeeTimeInputs('09:00', '18:00');
                document.getElementById('modalTotalHours').value = '8.0';
                document.getElementById('modalOvertimeHours').value = '0';
                document.getElementById('modalLocation').value = '';
                refreshProjectOptionsForEmployee('');
                document.getElementById('modalNotes').value = '';
            }

            document.getElementById('manualAttendanceModal').classList.remove('hidden');
        }

        function openQuickWeekFillModal(emp, startDate, endDate) {
            document.getElementById('bulkUserId').value = emp.id;
            document.getElementById('bulkStartDate').value = startDate;
            document.getElementById('bulkEndDate').value = endDate;
            document.getElementById('bulkAttendanceModal').classList.remove('hidden');
        }

        function adjustModalHoursByStatus(status) {
            const hrsInput = document.getElementById('modalTotalHours');
            const otInput = document.getElementById('modalOvertimeHours');

            if (status === 'present') {
                setEmployeeTimeInputs('09:00', '18:00');
                hrsInput.value = '8.0';
                otInput.value = '0';
            } else if (status === 'late') {
                setEmployeeTimeInputs('10:00', '18:00');
                hrsInput.value = '8.0';
                otInput.value = '0';
            } else if (status === 'half_day') {
                setEmployeeTimeInputs('09:00', '13:00');
                hrsInput.value = '4.0';
                otInput.value = '0';
            } else if (status === 'absent' || status === 'on_leave') {
                setEmployeeTimeInputs('', '');
                hrsInput.value = '0';
                otInput.value = '0';
            }
        }

        function adjustWorkerModalStatus(status) {
            const hrs = document.getElementById('workerModalTotalHours');
            const ot = document.getElementById('workerModalOvertimeHours');
            if (status === 'absent' || status === 'on_leave') {
                document.getElementById('workerInTime').value = '';
                document.getElementById('workerModalCheckIn').value = '';
                document.getElementById('workerOutTime').value = '';
                document.getElementById('workerModalCheckOut').value = '';
                if (hrs) hrs.value = '0';
                if (ot) ot.value = '0';
            } else if (status === 'half_day') {
                document.getElementById('workerInTime').value = '09:00';
                document.getElementById('workerInPeriod').textContent = 'AM';
                document.getElementById('workerModalCheckIn').value = '09:00';
                document.getElementById('workerOutTime').value = '01:00';
                document.getElementById('workerOutPeriod').textContent = 'PM';
                document.getElementById('workerModalCheckOut').value = '13:00';
                if (hrs) hrs.value = '4.0';
                if (ot) ot.value = '0';
            } else {
                const inVal = status === 'late' ? '10:00' : '09:00';
                document.getElementById('workerInTime').value = inVal;
                document.getElementById('workerInPeriod').textContent = 'AM';
                document.getElementById('workerModalCheckIn').value = inVal;
                document.getElementById('workerOutTime').value = '06:00';
                document.getElementById('workerOutPeriod').textContent = 'PM';
                document.getElementById('workerModalCheckOut').value = '18:00';
                if (hrs) hrs.value = '8.0';
                if (ot) ot.value = '0';
            }
        }
    </script>

    <x-attendance-report-modal
        :export-url="route('attendance.export')"
        title="Download Employee Attendance Report"
        week-param="week_date"
        :default-date="$weekInput"
        :default-month="$selectedMonth"
        :extra-params="['role' => $roleFilter, 'search' => $search]"
    />
</x-app-layout>
