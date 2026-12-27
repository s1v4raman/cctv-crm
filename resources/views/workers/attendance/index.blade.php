<x-app-layout>
    @php
        $currSearch = request('search', '');
        $currProject = request('project_id');
        $attendances = $attendances ?? collect();
        $pendingApprovalsCount = $pendingApprovalsCount ?? \App\Models\ProjectWorkerAttendance::where('approval_status', 'pending')->count();
        $summaryCounts = $summaryCounts ?? [
            'present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'on_leave' => 0, 'not_marked' => 0
        ];
        $selectedDate = $selectedDate ?? now('Asia/Kolkata');
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Attendance Report') }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $activeWorkers->count() }} {{ Str::plural('worker', $activeWorkers->count()) }} {{ __('on the roster') }}
                </p>
            </div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <button type="button"
                        @click="$dispatch('open-attendance-report-modal', { period: '{{ $viewMode === 'month' ? 'monthly' : 'weekly' }}' })"
                        class="btn-secondary inline-flex items-center gap-2 cursor-pointer">
                    <span>{{ __('Report') }}</span>
                </button>
                <button type="button" onclick="openAttendanceModal()" class="btn-primary inline-flex items-center gap-2 cursor-pointer">
                    <span>{{ __('Add entry') }}</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-5 sm:py-7">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            @if (session('status'))
                <div class="rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 flex items-center justify-between">
                    <span>{{ session('status') }}</span>
                    <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-4 py-3 text-sm text-rose-800 dark:text-rose-300 flex items-center justify-between">
                    <span>{{ session('error') }}</span>
                    <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
                </div>
            @endif

            {{-- Worker Sub-Navigation --}}
            <x-worker-subnav />

            {{-- 4 Mode Tabs + Filters Bar --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
                <div class="inline-flex p-1 rounded-lg bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 gap-1 flex-wrap">
                    <a href="{{ route('workers.attendance.index', array_merge(request()->query(), ['view' => 'day', 'page' => null])) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold transition {{ $viewMode === 'day' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                        {{ __('Day') }}
                    </a>
                    <a href="{{ route('workers.attendance.index', array_merge(request()->query(), ['view' => 'week', 'page' => null])) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold transition {{ $viewMode === 'week' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                        {{ __('Week') }}
                    </a>
                    <a href="{{ route('workers.attendance.index', array_merge(request()->query(), ['view' => 'month', 'page' => null])) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold transition {{ $viewMode === 'month' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                        {{ __('Month') }}
                    </a>
                    <a href="{{ route('workers.attendance.index', ['view' => 'approvals']) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold transition inline-flex items-center gap-1.5 {{ $viewMode === 'approvals' ? 'bg-white dark:bg-slate-800 text-amber-600 dark:text-amber-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                        <span>{{ __('Site Approvals') }}</span>
                        @if($pendingApprovalsCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">{{ $pendingApprovalsCount }}</span>
                        @endif
                    </a>
                </div>

                @if($viewMode !== 'approvals')
                <form method="GET" action="{{ route('workers.attendance.index') }}" class="flex items-center gap-2 flex-wrap">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    @if($viewMode === 'day')
                        <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
                    @elseif($viewMode === 'week' && isset($weekStart))
                        <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                    @elseif($viewMode === 'month' && isset($monthStart))
                        <input type="hidden" name="month" value="{{ $monthStart->format('Y-m') }}">
                    @endif

                    <select name="project_id" onchange="this.form.submit()" aria-label="Filter by Project / Site"
                            class="h-9 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-3">
                        <option value="">{{ __('All Projects') }} ({{ $activeProjects->count() }})</option>
                        @foreach($activeProjects as $proj)
                            <option value="{{ $proj->id }}" @selected((string) $currProject === (string) $proj->id)>{{ $proj->title }}</option>
                        @endforeach
                    </select>

                    <div class="relative">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                        <input type="text" name="search" value="{{ $currSearch }}" placeholder="{{ __('Search worker...') }}"
                               class="h-9 text-xs font-medium rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 pl-8 pr-3 w-44 sm:w-52">
                    </div>
                </form>
                @endif
            </div>

            @if($viewMode === 'day')
                {{-- 6-Column Unified Summary Strip --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                    <div class="grid grid-cols-2 sm:grid-cols-6 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 dark:divide-slate-800">
                        <div class="px-4 py-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Present') }}</p>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $summaryCounts['present'] }}</p>
                        </div>
                        <div class="px-4 py-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Late') }}</p>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $summaryCounts['late'] }}</p>
                        </div>
                        <div class="px-4 py-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Half day') }}</p>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $summaryCounts['half_day'] }}</p>
                        </div>
                        <div class="px-4 py-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Absent') }}</p>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $summaryCounts['absent'] }}</p>
                        </div>
                        <div class="px-4 py-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('On leave') }}</p>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $summaryCounts['on_leave'] }}</p>
                        </div>
                        <div class="px-4 py-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Not marked') }}</p>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $summaryCounts['not_marked'] }}</p>
                        </div>
                    </div>
                </div>

                {{-- Date Navigation & Bulk Quick Actions --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <form method="GET" action="{{ route('workers.attendance.index') }}" class="flex items-center gap-1.5">
                        <input type="hidden" name="view" value="day">
                        @if($currProject)<input type="hidden" name="project_id" value="{{ $currProject }}">@endif
                        @if($currSearch !== '')<input type="hidden" name="search" value="{{ $currSearch }}">@endif
                        <a href="{{ route('workers.attendance.index', array_merge(request()->query(), ['view' => 'day', 'date' => $selectedDate->copy()->subDay()->toDateString(), 'page' => null])) }}"
                           class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                        <input type="date" name="date" value="{{ $selectedDate->toDateString() }}" onchange="this.form.submit()" aria-label="Select Date"
                               class="h-9 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 px-3">
                        <a href="{{ route('workers.attendance.index', array_merge(request()->query(), ['view' => 'day', 'date' => $selectedDate->copy()->addDay()->toDateString(), 'page' => null])) }}"
                           class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </form>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if($pendingApprovalsCount > 0 && auth()->user()->isOffice())
                            <form method="POST" action="{{ route('attendance.workers.bulk-accept') }}" class="inline">
                                @csrf
                                <input type="hidden" name="date" value="all">
                                <button type="submit" class="btn-primary h-9 text-xs inline-flex items-center gap-1.5 cursor-pointer">
                                    <span>&#10003; {{ __('Accept All Pending') }} ({{ $pendingApprovalsCount }})</span>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('workers.attendance.batch-store') }}" class="inline">
                            @csrf
                            <input type="hidden" name="work_date" value="{{ $selectedDate->toDateString() }}">
                            <input type="hidden" name="status" value="present">
                            <button type="submit" class="btn-secondary h-9 text-xs cursor-pointer">{{ __('Mark unmarked present') }}</button>
                        </form>
                        <form method="POST" action="{{ route('workers.attendance.batch-store') }}" class="inline">
                            @csrf
                            <input type="hidden" name="work_date" value="{{ $selectedDate->toDateString() }}">
                            <input type="hidden" name="status" value="absent">
                            <button type="submit" class="btn-secondary h-9 text-xs cursor-pointer">{{ __('Mark unmarked absent') }}</button>
                        </form>
                    </div>
                </div>

                {{-- Daily Roster Card --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                            {{ __('Daily roster') }} <span class="text-slate-400 font-normal">&middot; {{ $selectedDate->format('l, d F Y') }}</span>
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                            {{ $roster->total() }} {{ Str::plural('worker', $roster->total()) }}
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4">{{ __('Worker') }}</th>
                                    <th class="py-3 px-4">{{ __('Project / Site') }}</th>
                                    <th class="py-3 px-4">{{ __('Location') }}</th>
                                    <th class="py-3 px-4">{{ __('Status') }}</th>
                                    <th class="py-3 px-4">{{ __('Time In') }}</th>
                                    <th class="py-3 px-4">{{ __('Time Out') }}</th>
                                    <th class="py-3 px-4">{{ __('Quick Mark') }}</th>
                                    <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($roster as $item)
                                    @php
                                        $att = $item->attendance;
                                        $w = $item->worker;
                                        $wStatus = $att ? ($att->status ?: ($att->attendance_type === 'half' ? 'half_day' : 'present')) : null;
                                        $badge = match($wStatus) {
                                            'present'  => ['bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300', 'Present'],
                                            'late'     => ['bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300', 'Late'],
                                            'half_day' => ['bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300', 'Half Day'],
                                            'absent'   => ['bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300', 'Absent'],
                                            'on_leave' => ['bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300', 'On Leave'],
                                            default    => ['bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400', 'Not marked'],
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-bold text-xs shrink-0">
                                                    {{ strtoupper(mb_substr($item->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <a href="{{ route('workers.show', $w) }}" class="font-semibold text-slate-900 dark:text-white hover:text-blue-600">
                                                        {{ $item->name }}
                                                    </a>
                                                    <div class="text-[11px] text-slate-400">{{ $w?->skills ?: ($w?->phone ?: 'Field Worker') }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-slate-700 dark:text-slate-300">
                                            {{ $item->project?->title ?? '—' }}
                                        </td>
                                        <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                            {{ $att?->location ?: ($item->project?->site?->name ?? '—') }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badge[0] }}">
                                                {{ $badge[1] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {{ $att?->check_in_at ? $att->check_in_at->format('h:i A') : '—' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {{ $att?->check_out_at ? $att->check_out_at->format('h:i A') : '—' }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="inline-flex items-center gap-1">
                                                @foreach(['present' => ['P', 'hover:bg-emerald-600 hover:text-white'], 'late' => ['L', 'hover:bg-amber-500 hover:text-white'], 'absent' => ['A', 'hover:bg-rose-600 hover:text-white']] as $st => $meta)
                                                    <form method="POST" action="{{ route('workers.attendance.quick-mark') }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="worker_id" value="{{ $item->worker_id }}">
                                                        <input type="hidden" name="work_date" value="{{ $selectedDate->toDateString() }}">
                                                        <input type="hidden" name="status" value="{{ $st }}">
                                                        <button type="submit" class="w-6 h-6 rounded border border-slate-200 dark:border-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-300 {{ $meta[1] }} transition cursor-pointer">{{ $meta[0] }}</button>
                                                    </form>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            @if($att)
                                                <form method="POST" action="{{ route('workers.attendance.destroy', $att) }}" class="inline" onsubmit="return confirm('Delete this attendance record?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">{{ __('Delete') }}</button>
                                                </form>
                                            @else
                                                <button type="button" onclick="openAttendanceModal()" class="text-xs font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">{{ __('Mark') }}</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-slate-500">{{ __('No workers found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($roster->hasPages())
                        <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                            {{ $roster->links() }}
                        </div>
                    @endif
                </div>

            @elseif($viewMode === 'week')
                {{-- Weekly Matrix View --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-wrap gap-2">
                        <div class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                            {{ __('Weekly roster') }} <span class="text-slate-400 font-normal">&middot; {{ $weekStart->format('d M') }} to {{ $weekEnd->format('d M Y') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('workers.attendance.index', ['view' => 'week', 'week' => $weekStart->copy()->subWeek()->toDateString()]) }}" class="btn-secondary h-8 px-2.5 text-xs">&larr; {{ __('Prev') }}</a>
                            <a href="{{ route('workers.attendance.index', ['view' => 'week', 'week' => $weekStart->copy()->addWeek()->toDateString()]) }}" class="btn-secondary h-8 px-2.5 text-xs">{{ __('Next') }} &rarr;</a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4">{{ __('Worker') }}</th>
                                    @foreach($weekDays as $wd)
                                        <th class="py-3 px-2 text-center">
                                            <div>{{ __($wd['day_name']) }}</div>
                                            <div class="text-[10px] font-normal">{{ substr($wd['date'], 8, 2) }}</div>
                                        </th>
                                    @endforeach
                                    <th class="py-3 px-4 text-center">{{ __('Shifts') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($matrixData as $row)
                                    @php $w = $row['worker']; @endphp
                                    <tr>
                                        <td class="py-2.5 px-4 font-semibold text-slate-900 dark:text-white">{{ $w?->name ?? 'Worker' }}</td>
                                        @foreach($weekDays as $wd)
                                            @php $att = $row['days'][$wd['date']] ?? null; @endphp
                                            <td class="py-2.5 px-2 text-center">
                                                @if($att)
                                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold {{ $att->status === 'absent' ? 'bg-rose-100 text-rose-700' : ($att->attendance_type === 'half' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                                        {{ $att->status === 'absent' ? 'A' : ($att->status === 'late' ? 'L' : ($att->attendance_type === 'half' ? 'H' : 'P')) }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">&ndash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="py-2.5 px-4 text-center font-bold">{{ $row['total_shifts'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="py-8 text-center text-slate-500">{{ __('No weekly records found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            @elseif($viewMode === 'month')
                {{-- Monthly Summary View --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-wrap gap-2">
                        <div class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                            {{ __('Monthly roster') }} <span class="text-slate-400 font-normal">&middot; {{ $monthStart->format('F Y') }}</span>
                        </div>
                        <form method="GET" action="{{ route('workers.attendance.index') }}" class="flex items-center gap-2">
                            <input type="hidden" name="view" value="month">
                            <input type="month" name="month" value="{{ $monthStart->format('Y-m') }}" onchange="this.form.submit()" class="h-8 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5">
                        </form>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4">{{ __('Worker') }}</th>
                                    <th class="py-3 px-4 text-center">{{ __('Full Days') }}</th>
                                    <th class="py-3 px-4 text-center">{{ __('Half Days') }}</th>
                                    <th class="py-3 px-4 text-center">{{ __('Total Shifts') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($workerSummary as $ws)
                                    <tr>
                                        <td class="py-2.5 px-4 font-semibold text-slate-900 dark:text-white">{{ $ws['worker']->name }}</td>
                                        <td class="py-2.5 px-4 text-center">{{ $ws['full_days'] }}</td>
                                        <td class="py-2.5 px-4 text-center">{{ $ws['half_days'] }}</td>
                                        <td class="py-2.5 px-4 text-center font-bold">{{ $ws['total_shifts'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-8 text-center text-slate-500">{{ __('No monthly records found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            @elseif($viewMode === 'approvals')
                {{-- Site Approvals Tab --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Pending Worker Attendance Approvals') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ $pendingApprovalsCount }} {{ __('awaiting approval') }}</p>
                        </div>
                        @if($pendingApprovalsCount > 0 && auth()->user()->isOffice())
                            <form method="POST" action="{{ route('attendance.workers.bulk-accept') }}">
                                @csrf
                                <input type="hidden" name="date" value="all">
                                <button type="submit" class="btn-primary h-8 text-xs cursor-pointer">&#10003; {{ __('Accept All') }}</button>
                            </form>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4">{{ __('Worker') }}</th>
                                    <th class="py-3 px-4">{{ __('Date') }}</th>
                                    <th class="py-3 px-4">{{ __('Project / Site') }}</th>
                                    <th class="py-3 px-4">{{ __('Time In / Out') }}</th>
                                    <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($pendingWorkerAttendances as $pAtt)
                                    <tr>
                                        <td class="py-3 px-4 font-semibold text-slate-900 dark:text-white">
                                            {{ $pAtt->worker?->name ?? 'Worker' }}
                                            <div class="text-[11px] text-slate-400 font-normal">Logged by {{ $pAtt->logger?->name ?? 'Technician' }}</div>
                                        </td>
                                        <td class="py-3 px-4">{{ $pAtt->workDay?->work_date ? \Carbon\Carbon::parse($pAtt->workDay->work_date)->format('d M Y') : '—' }}</td>
                                        <td class="py-3 px-4">{{ $pAtt->workDay?->project?->title ?? '—' }}</td>
                                        <td class="py-3 px-4 font-mono">
                                            {{ $pAtt->check_in_at ? $pAtt->check_in_at->format('h:i A') : '—' }} / {{ $pAtt->check_out_at ? $pAtt->check_out_at->format('h:i A') : '—' }}
                                        </td>
                                        <td class="py-3 px-4 text-right space-x-1.5">
                                            <form method="POST" action="{{ route('attendance.workers.accept', $pAtt->id) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer">Accept</button>
                                            </form>
                                            <form method="POST" action="{{ route('attendance.workers.reject', $pAtt->id) }}" class="inline" onsubmit="const r = prompt('Enter reason for rejecting this attendance:', 'Not approved'); if(!r) return false; this.rejection_reason.value = r; return true;">
                                                @csrf
                                                <input type="hidden" name="rejection_reason" value="">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-600 font-bold text-xs cursor-pointer">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-slate-500">{{ __('No pending worker attendance approvals.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-mark-attendance-modal :workers="$activeWorkers" :projects="$activeProjects" :selected-date="$viewMode === 'day' ? $selectedDate->toDateString() : now()->toDateString()" />

    <x-attendance-report-modal
        :export-url="route('workers.attendance.export')"
        title="Download Field Worker Attendance Report"
        week-param="week"
        :default-date="isset($weekStart) ? $weekStart->toDateString() : now('Asia/Kolkata')->toDateString()"
        :default-month="isset($monthStart) ? $monthStart->format('Y-m') : now('Asia/Kolkata')->format('Y-m')"
        :extra-params="['worker_id' => request('worker_id'), 'project_id' => request('project_id'), 'search' => request('search')]"
    />
</x-app-layout>
