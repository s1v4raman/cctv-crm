<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-5">
        {{-- Employee Module Navigation Tabs --}}
        <x-employee-subnav />

        {{-- Page Header + Previous/Next Day Navigator --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                    Employee Works
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isOffice)
                        View service-based work, daily work, installation work, site surveys, and software work across employees.
                    @else
                        View your service-based work, daily work, installation work, site surveys, and software work.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @php
                    $baseQuery = array_filter([
                        'work_type'   => $workType !== 'all' ? $workType : null,
                        'employee_id' => $isOffice ? $employeeId : null,
                        'search'      => $search !== '' ? $search : null,
                    ]);
                    $prevDate = \Carbon\Carbon::parse($selectedDate)->subDay()->toDateString();
                    $nextDate = \Carbon\Carbon::parse($selectedDate)->addDay()->toDateString();
                @endphp

                <x-day-navigator
                    :action="route('employee.works.index')"
                    :date="$selectedDate"
                    :prev-url="route('employee.works.index', array_merge($baseQuery, ['scope' => 'day', 'date' => $prevDate]))"
                    :next-url="route('employee.works.index', array_merge($baseQuery, ['scope' => 'day', 'date' => $nextDate]))"
                    :today-url="route('employee.works.index', array_merge($baseQuery, ['scope' => 'day', 'date' => now()->toDateString()]))"
                    :show-today="$scope === 'day' && $selectedDate !== now()->toDateString()"
                    :hidden-params="array_merge($baseQuery, ['scope' => 'day'])"
                />

                <div class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-0.5 gap-0.5">
                    <a href="{{ route('employee.works.index', array_merge($baseQuery, ['scope' => 'day', 'date' => $selectedDate])) }}"
                       class="px-2.5 py-1 rounded-md text-xs font-semibold plain-link {{ $scope === 'day' ? 'crm-pill-active' : 'text-slate-600 dark:text-slate-300' }}">
                        <span>Selected Day</span>
                    </a>
                    <a href="{{ route('employee.works.index', array_merge($baseQuery, ['scope' => 'all'])) }}"
                       class="px-2.5 py-1 rounded-md text-xs font-semibold plain-link {{ $scope === 'all' ? 'crm-pill-active' : 'text-slate-600 dark:text-slate-300' }}">
                        <span>All Dates</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- 5 Work Category KPI Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            @php
                $cards = [
                    ['key' => 'service',      'label' => 'Service-Based Work', 'count' => $counts['service'],      'accent' => 'text-blue-700 dark:text-blue-400'],
                    ['key' => 'daily',        'label' => 'Daily Work',         'count' => $counts['daily'],        'accent' => 'text-emerald-700 dark:text-emerald-400'],
                    ['key' => 'installation', 'label' => 'Installation Work',  'count' => $counts['installation'], 'accent' => 'text-amber-700 dark:text-amber-400'],
                    ['key' => 'survey',       'label' => 'Site Survey',        'count' => $counts['survey'],       'accent' => 'text-purple-700 dark:text-purple-400'],
                    ['key' => 'software',     'label' => 'Software Work',      'count' => $counts['software'],     'accent' => 'text-cyan-700 dark:text-cyan-400'],
                ];
            @endphp
            @foreach($cards as $card)
                <a href="{{ route('employee.works.index', array_merge($baseQuery, ['work_type' => $card['key'], 'scope' => $scope, 'date' => $scope === 'day' ? $selectedDate : null])) }}"
                   class="rounded-2xl border {{ $workType === $card['key'] ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-slate-200 dark:border-slate-800' }} bg-white dark:bg-slate-900 p-4 shadow-xs hover:border-emerald-500 transition plain-link">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</div>
                    <div class="mt-1.5 text-2xl font-mono font-bold {{ $card['accent'] }}">{{ $card['count'] }}</div>
                </a>
            @endforeach
        </div>

        {{-- Category Tabs & Filters --}}
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $tabs = [
                        'all'          => "All Works ({$counts['all']})",
                        'service'      => "Service-Based ({$counts['service']})",
                        'daily'        => "Daily Work ({$counts['daily']})",
                        'installation' => "Installation ({$counts['installation']})",
                        'survey'       => "Site Survey ({$counts['survey']})",
                        'software'     => "Software Work ({$counts['software']})",
                    ];
                @endphp
                <div class="inline-flex flex-wrap items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-1 gap-1">
                    @foreach($tabs as $tKey => $tLabel)
                        <a href="{{ route('employee.works.index', array_filter(['work_type' => $tKey, 'scope' => $scope, 'date' => $scope === 'day' ? $selectedDate : null, 'employee_id' => $isOffice ? $employeeId : null, 'search' => $search ?: null])) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition plain-link {{ $workType === $tKey ? 'crm-pill-active' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-800' }}">
                            <span>{{ $tLabel }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="GET" action="{{ route('employee.works.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="work_type" value="{{ $workType }}">
                <input type="hidden" name="scope" value="{{ $scope }}">
                @if($scope === 'day')
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                @endif

                <div class="{{ $isOffice ? 'sm:col-span-2' : 'sm:col-span-3' }}">
                    <label class="crm-label">Search Work / Ticket / Job / Project</label>
                    <input type="text" name="search" value="{{ $search }}" class="crm-input" placeholder="Search ticket, job, project, site, notes...">
                </div>

                @if($isOffice)
                    <div>
                        <label class="crm-label">Employee</label>
                        <select name="employee_id" class="crm-select">
                            <option value="">All Employees</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" @selected((string) $employeeId === (string) $emp->id)>
                                    {{ $emp->name }} ({{ ucfirst($emp->role) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    @if($search !== '' || ($isOffice && $employeeId) || $workType !== 'all')
                        <a href="{{ route('employee.works.index') }}" class="ld-outline plain-link">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- 1. Service-Based Work --}}
        @if($workType === 'all' || $workType === 'service')
            <div class="crm-section">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="mb-0">Service-Based Work ({{ $serviceWorks->count() }})</h3>
                    @if($isOffice)
                        <a href="{{ route('service-tickets.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">All Service Tickets &rarr;</a>
                    @endif
                </div>
                @if($serviceWorks->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Ticket No</th>
                                    <th>Title / Issue</th>
                                    <th>Customer</th>
                                    <th>Assigned To</th>
                                    <th>Scheduled Date</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($serviceWorks as $ticket)
                                    <tr>
                                        <td class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $ticket->ticket_no }}</td>
                                        <td>
                                            <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $ticket->title }}</div>
                                            @if($ticket->issue_type)<div class="text-[11px] text-slate-500">{{ ucfirst(str_replace('_', ' ', $ticket->issue_type)) }}</div>@endif
                                        </td>
                                        <td>{{ $ticket->lead?->customer_name ?? '—' }}</td>
                                        <td>{{ $ticket->assignedTechnician?->name ?? 'Unassigned' }}</td>
                                        <td>{{ $ticket->scheduled_date ? $ticket->scheduled_date->format('d M Y') : $ticket->created_at?->format('d M Y') }}</td>
                                        <td><span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 dark:bg-slate-800">{{ ucfirst($ticket->priority ?? 'normal') }}</span></td>
                                        <td><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span></td>
                                        <td class="text-right">
                                            <a href="{{ route('service-tickets.show', $ticket) }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-xs text-slate-500 py-3">No service-based work found for the selected filter.</p>
                @endif
            </div>
        @endif

        {{-- 2. Daily Work --}}
        @if($workType === 'all' || $workType === 'daily')
            <div class="crm-section">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="mb-0">Daily Work &amp; Field Logs ({{ $dailyWorks->count() + $dailyAttendances->count() }})</h3>
                </div>
                @if($dailyWorks->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl mb-4">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Work Date</th>
                                    <th>Project</th>
                                    <th>Logged By</th>
                                    <th>Cabling (m)</th>
                                    <th>Cameras Installed</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dailyWorks as $wd)
                                    <tr>
                                        <td class="font-mono font-semibold">{{ $wd->work_date ? $wd->work_date->format('d M Y') : '—' }}</td>
                                        <td class="font-semibold">
                                            @if($wd->project)
                                                <a href="{{ route('projects.show', $wd->project) }}" class="text-emerald-700 dark:text-emerald-400 hover:underline">{{ $wd->project->title }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $wd->logger?->name ?? 'System' }}</td>
                                        <td class="font-mono">{{ number_format((float) $wd->total_cabling_metres, 2) }}</td>
                                        <td class="font-mono font-bold">{{ (int) $wd->total_cameras_installed }}</td>
                                        <td class="text-xs text-slate-600 dark:text-slate-400">{{ $wd->notes ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($dailyAttendances->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Employee</th>
                                    <th>Status</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Daily Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dailyAttendances as $att)
                                    <tr>
                                        <td class="font-mono">{{ $att->date ? \Carbon\Carbon::parse($att->date)->format('d M Y') : '—' }}</td>
                                        <td class="font-semibold">{{ $att->user?->name ?? '—' }}</td>
                                        <td><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">{{ ucfirst(str_replace('_', ' ', $att->status)) }}</span></td>
                                        <td class="font-mono text-xs">{{ $att->check_in_at ? \Carbon\Carbon::parse($att->check_in_at)->format('h:i A') : '—' }}</td>
                                        <td class="font-mono text-xs">{{ $att->check_out_at ? \Carbon\Carbon::parse($att->check_out_at)->format('h:i A') : '—' }}</td>
                                        <td class="text-xs text-slate-600 dark:text-slate-400">{{ $att->notes ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif($dailyWorks->isEmpty())
                    <p class="text-xs text-slate-500 py-3">No daily work logs found for the selected filter.</p>
                @endif
            </div>
        @endif

        {{-- 3. Installation Work --}}
        @if($workType === 'all' || $workType === 'installation')
            <div class="crm-section">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="mb-0">Installation Work ({{ $installationWorks->count() }})</h3>
                    @if($isOffice)
                        <a href="{{ route('jobs.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">All Installation Jobs &rarr;</a>
                    @endif
                </div>
                @if($installationWorks->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Job No</th>
                                    <th>Customer / Site</th>
                                    <th>Assigned Technician</th>
                                    <th>Scheduled Date</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($installationWorks as $job)
                                    <tr>
                                        <td class="font-mono font-bold">{{ $job->job_no }}</td>
                                        <td>{{ $job->quotation?->lead?->customer_name ?? '—' }}</td>
                                        <td>{{ $job->assignedTechnician?->name ?? 'Unassigned' }}</td>
                                        <td>{{ $job->scheduled_date ? $job->scheduled_date->format('d M Y') : $job->created_at?->format('d M Y') }}</td>
                                        <td><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">{{ ucfirst(str_replace('_', ' ', $job->status)) }}</span></td>
                                        <td class="text-xs text-slate-600 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($job->installation_notes ?? '—', 60) }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('jobs.show', $job) }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-xs text-slate-500 py-3">No installation work found for the selected filter.</p>
                @endif
            </div>
        @endif

        {{-- 4. Site Survey --}}
        @if($workType === 'all' || $workType === 'survey')
            <div class="crm-section">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="mb-0">Site Survey Work ({{ $surveyWorks->count() }})</h3>
                </div>
                @if($surveyWorks->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Survey Date</th>
                                    <th>Customer / Lead</th>
                                    <th>Site Address</th>
                                    <th>Surveyed By</th>
                                    <th>Cameras Rec.</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($surveyWorks as $survey)
                                    <tr>
                                        <td class="font-mono">{{ $survey->survey_date ? $survey->survey_date->format('d M Y') : $survey->created_at?->format('d M Y') }}</td>
                                        <td class="font-semibold">{{ $survey->lead?->customer_name ?? '—' }}</td>
                                        <td class="text-xs text-slate-600 dark:text-slate-400">{{ $survey->site_address ?: '—' }}</td>
                                        <td>{{ $survey->surveyedBy?->name ?? '—' }}</td>
                                        <td class="font-mono font-bold">{{ $survey->camera_count_recommended ?? '—' }}</td>
                                        <td><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300">{{ ucfirst(str_replace('_', ' ', $survey->status ?? 'completed')) }}</span></td>
                                        <td class="text-right">
                                            <a href="{{ route('site-surveys.show', $survey) }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-xs text-slate-500 py-3">No site survey work found for the selected filter.</p>
                @endif
            </div>
        @endif

        {{-- 5. Software Work --}}
        @if($workType === 'all' || $workType === 'software')
            <div class="crm-section">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="mb-0">Software Work ({{ $softwareProjects->count() + $softwareTasks->count() }})</h3>
                    @if($isOffice)
                        <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">All Projects &rarr;</a>
                    @endif
                </div>

                @if($softwareProjects->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl mb-4">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Project Code</th>
                                    <th>Software Project Title</th>
                                    <th>Type</th>
                                    <th>Assigned To</th>
                                    <th>Target Date</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($softwareProjects as $proj)
                                    <tr>
                                        <td class="font-mono font-bold">{{ $proj->project_code ?? ('PRJ-' . $proj->id) }}</td>
                                        <td class="font-semibold">{{ $proj->title }}</td>
                                        <td><span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-cyan-100 text-cyan-800 dark:bg-cyan-950/60 dark:text-cyan-300">{{ $proj->project_type === 'hybrid' ? 'Hybrid (HW + SW)' : 'Software / Web' }}</span></td>
                                        <td>{{ $proj->assignedUser?->name ?? ($proj->leadTechnician?->name ?? ($proj->creator?->name ?? '—')) }}</td>
                                        <td>{{ $proj->target_end_date ? \Carbon\Carbon::parse($proj->target_end_date)->format('d M Y') : ($proj->start_date ? \Carbon\Carbon::parse($proj->start_date)->format('d M Y') : '—') }}</td>
                                        <td><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800">{{ ucfirst(str_replace('_', ' ', $proj->status ?? 'active')) }}</span></td>
                                        <td class="text-right">
                                            <a href="{{ route('projects.show', $proj) }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($softwareTasks->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th>Software Task</th>
                                    <th>Project</th>
                                    <th>Phase</th>
                                    <th>Assigned To</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($softwareTasks as $task)
                                    <tr>
                                        <td class="font-semibold">{{ $task->title }}</td>
                                        <td>{{ $task->project?->title ?? '—' }}</td>
                                        <td>{{ $task->phase_name ?: '—' }}</td>
                                        <td>{{ $task->assignedUser?->name ?? 'Unassigned' }}</td>
                                        <td>{{ $task->due_date ? $task->due_date->format('d M Y') : '—' }}</td>
                                        <td><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-cyan-100 text-cyan-800 dark:bg-cyan-950/60 dark:text-cyan-300">{{ ucfirst(str_replace('_', ' ', $task->status)) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif($softwareProjects->isEmpty())
                    <p class="text-xs text-slate-500 py-3">No software work found for the selected filter.</p>
                @endif
            </div>
        @endif

        {{-- Technician Work Done Photos (Visible to Admin & Employees) --}}
        @if(isset($taskPhotos) && ($workType === 'all' || $workType === 'daily' || $workType === 'installation'))
            <div class="crm-section">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="mb-0">Project Task Work Done Photos ({{ $taskPhotos->count() }})</h3>
                </div>
                @if($taskPhotos->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        @foreach($taskPhotos as $photo)
                            <div class="group rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                                <a href="{{ route('projects.tasks.photos.view', $photo) }}" target="_blank" rel="noopener" class="block aspect-video bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                    <img src="{{ route('projects.tasks.photos.view', $photo) }}" alt="{{ $photo->caption ?: $photo->file_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                                </a>
                                <div class="p-2.5 text-xs space-y-1">
                                    @if($photo->project)
                                        <a href="{{ route('projects.show', [$photo->project, 'tab' => 'tasks']) }}" class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline block truncate" title="{{ $photo->project->title }}">
                                            {{ $photo->project->title }}
                                        </a>
                                    @endif
                                    <div class="font-semibold text-slate-800 dark:text-slate-200 truncate" title="{{ $photo->task?->title }}">{{ $photo->task?->title ?? 'Task' }}</div>
                                    @if($photo->caption)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate" title="{{ $photo->caption }}">{{ $photo->caption }}</p>
                                    @endif
                                    <div class="flex items-center justify-between gap-1 text-[11px] text-slate-400">
                                        <span class="truncate">{{ $photo->uploader?->name ?? 'Technician' }}</span>
                                        <span class="shrink-0">{{ $photo->created_at?->format('d M') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500 py-3">No task work done photos uploaded for the selected filter.</p>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
