<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900 dark:text-white">{{ auth()->user()->isAdmin() ? __('Workers & Daily Wages') : __('Field Workers') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $activeCount }} {{ Str::plural('active worker', $activeCount) }} · {{ $presentCount }} present today</p>
            </div>
            @if(auth()->user()->isOffice())
                <a href="{{ route('workers.create') }}" class="btn-primary shrink-0">{{ __('Add Worker') }}</a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        <x-worker-subnav />

        {{-- Headline Figures --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Field Workers</div>
                <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-1">{{ $totalWorkers }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $activeCount }} active · {{ $inactiveCount }} inactive</div>
            </div>

            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Waiting for approval</div>
                <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-1">{{ $pendingSignupsCount + $pendingAttendancesCount }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    <a href="{{ route('workers.index') }}" class="hover:underline">{{ $pendingSignupsCount }} sign-up {{ Str::plural('request', $pendingSignupsCount) }}</a> ·
                    <a href="{{ route('workers.attendance.index') }}" class="hover:underline">{{ $pendingAttendancesCount }} site {{ Str::plural('punch', $pendingAttendancesCount) }}</a>
                </div>
            </div>

            @if($canSeePay)
            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Today's Wages</div>
                <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-1">{{ \App\Support\Inr::format($todayWagesTotal) }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $presentCount }} {{ Str::plural('worker', $presentCount) }} logged today</div>
            </div>

            <div class="p-4 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">Unpaid Wages</div>
                <div class="text-2xl font-semibold mt-1 {{ $unpaidWagesTotal > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ \App\Support\Inr::format($unpaidWagesTotal) }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    <a href="{{ route('wages.index') }}" class="hover:underline">Open Weekly Wages</a>
                </div>
            </div>
            @endif
        </div>

        {{-- Today and Last 7 Days --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="p-5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                <div class="flex items-baseline justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Today</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ now()->format('l, j F') }}</p>
                    </div>
                    <a href="{{ route('workers.attendance.index') }}" class="text-xs action-link">Mark attendance</a>
                </div>

                <dl class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                    @foreach([
                        ['Present',    $presentCount,  'bg-emerald-500'],
                        ['Full day',   $fullDayCount,  'bg-blue-500'],
                        ['Half day',   $halfDayCount,  'bg-amber-400'],
                        ['Not marked', $unmarkedCount, 'bg-slate-300 dark:bg-slate-600'],
                    ] as [$label, $count, $dot])
                    <div class="flex items-center justify-between py-2">
                        <dt class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><span class="w-2 h-2 rounded-full {{ $dot }}"></span>{{ $label }}</dt>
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
                    </div>
                </div>
                @if(collect($attendanceTrend)->sum('present') === 0)
                    <p class="h-36 flex items-center justify-center text-sm text-slate-500 dark:text-slate-400">No worker attendance marked in the last 7 days.</p>
                @else
                <div class="flex items-end gap-2 h-36">
                    @php $base = max(1, $activeCount); @endphp
                    @foreach($attendanceTrend as $day)
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full flex flex-col-reverse gap-px rounded-t overflow-hidden" style="height:120px" title="{{ $day['date'] }}: {{ $day['present'] }} present">
                            <div class="bg-emerald-500 w-full" style="height:{{ round($day['present'] / $base * 120) }}px"></div>
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $day['date'] }}</span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Field Workers Today Roster --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Field Workers today</h3>
                    <p class="text-[11px] text-slate-400">{{ $activeCount }} active workers · attendance as of {{ now()->format('d M Y') }}</p>
                </div>
                <a href="{{ route('workers.attendance.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Mark attendance</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <colgroup><col style="width: 36px;"></colgroup>
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="text-center text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap" style="width: 1%; padding: 10px 10px;">#</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Worker</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Skills</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Project / Site</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Today</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">Time In</th>
                            <th class="text-left px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">Time Out</th>
                            @if($canSeePay)
                            <th class="text-right px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">Daily Rate</th>
                            <th class="text-right px-3 py-2.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($workerRoster as $i => $wrk)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="text-center text-slate-400 font-mono text-[11px] whitespace-nowrap" style="width: 1%; padding: 11px 10px;">{{ $i + 1 }}</td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-white font-bold text-[11px] flex-shrink-0" style="background: linear-gradient(135deg, #4f46e5, #2563eb);">
                                        {{ strtoupper(mb_substr($wrk['name'], 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-white text-xs">{{ $wrk['name'] }}</div>
                                        <div class="text-slate-400 text-[11px]">{{ $wrk['phone'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 text-xs">{{ $wrk['skills'] }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 text-xs">{{ $wrk['site_label'] }}</td>
                            <td class="px-3 py-2.5">
                                @if($wrk['status'] === 'present')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-400">Present</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">Unmarked</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px] whitespace-nowrap">{{ $wrk['time_in'] }}</td>
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 font-mono text-[11px] whitespace-nowrap">{{ $wrk['time_out'] }}</td>
                            @if($canSeePay)
                            <td class="px-3 py-2.5 text-right font-mono text-xs font-bold text-slate-900 dark:text-white">
                                {{ $wrk['daily_rate'] > 0 ? '₹' . number_format($wrk['daily_rate'], 0) : '—' }}
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <a href="{{ route('workers.show', $wrk['id']) }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">View</a>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $canSeePay ? 9 : 7 }}" class="px-3 py-6 text-center text-slate-400 text-xs">No active field workers found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
