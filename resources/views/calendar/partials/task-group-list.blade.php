@php
    $groupMeta = [
        'Overdue' => [
            'badge'  => 'bg-rose-100 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300 border-rose-300 dark:border-rose-800',
            'active' => 'bg-rose-100 text-rose-900 dark:bg-rose-950 dark:text-rose-200 border-rose-400 dark:border-rose-600 ring-2 ring-rose-500/30',
            'accent' => 'border-l-4 border-l-rose-500',
            'dot'    => 'bg-rose-500',
        ],
        'Today' => [
            'badge'  => 'bg-blue-100 text-blue-800 dark:bg-blue-950/70 dark:text-blue-300 border-blue-300 dark:border-blue-800',
            'active' => 'bg-blue-100 text-blue-900 dark:bg-blue-950 dark:text-blue-200 border-blue-400 dark:border-blue-600 ring-2 ring-blue-500/30',
            'accent' => 'border-l-4 border-l-blue-500',
            'dot'    => 'bg-blue-500',
        ],
        'Tomorrow' => [
            'badge'  => 'bg-purple-100 text-purple-800 dark:bg-purple-950/70 dark:text-purple-300 border-purple-300 dark:border-purple-800',
            'active' => 'bg-purple-100 text-purple-900 dark:bg-purple-950 dark:text-purple-200 border-purple-400 dark:border-purple-600 ring-2 ring-purple-500/30',
            'accent' => 'border-l-4 border-l-purple-500',
            'dot'    => 'bg-purple-500',
        ],
        'This week' => [
            'badge'  => 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300 border-sky-300 dark:border-sky-800',
            'active' => 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200 border-sky-400 dark:border-sky-600 ring-2 ring-sky-500/30',
            'accent' => 'border-l-4 border-l-sky-500',
            'dot'    => 'bg-sky-500',
        ],
        'Later' => [
            'badge'  => 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700',
            'active' => 'bg-slate-200 text-slate-900 dark:bg-slate-800 dark:text-white border-slate-400 dark:border-slate-500 ring-2 ring-slate-400/35',
            'accent' => 'border-l-4 border-l-slate-400',
            'dot'    => 'bg-slate-400',
        ],
    ];

    $orderedGroups = ['Overdue', 'Today', 'Tomorrow', 'This week', 'Later'];
    $totalBucketTasks = collect($orderedGroups)->sum(fn ($g) => ($groupList[$g] ?? collect())->count());
    $requestedBucket = \Illuminate\Support\Str::slug((string) request()->query('bucket', 'all'));
    $validBuckets = ['all', 'overdue', 'today', 'tomorrow', 'this-week', 'later'];
    $initialBucket = ($tabName === ($activeTab ?? $tabName) && in_array($requestedBucket, $validBuckets, true))
        ? $requestedBucket
        : 'all';
@endphp

<div class="space-y-4" x-data="{ activeBucket: @js($initialBucket) }">
    {{-- Interactive Bucket Filter Strip --}}
    <div class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] px-3.5 py-2.5 flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--text-muted)] mr-1">{{ __('Schedule Breakdown') }}</span>

            <button type="button"
                    @click="activeBucket = 'all'"
                    :aria-pressed="(activeBucket === 'all').toString()"
                    :class="activeBucket === 'all'
                        ? 'bg-blue-50 text-blue-800 dark:bg-blue-950/70 dark:text-blue-200 border-blue-300 dark:border-blue-700 ring-1 ring-blue-500/25 font-bold'
                        : 'bg-[var(--surface-subtle)] text-[var(--text-muted)] border-[var(--card-border)] hover:text-[var(--text-main)] hover:border-slate-400 dark:hover:border-slate-500 font-medium'"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] border text-xs transition cursor-pointer">
                <span>{{ __('All') }}</span>
                <span class="font-bold tabular-nums">({{ $totalBucketTasks }})</span>
            </button>

            @foreach($orderedGroups as $groupName)
                @php
                    $count = ($groupList[$groupName] ?? collect())->count();
                    $meta = $groupMeta[$groupName];
                    $bucketSlug = \Illuminate\Support\Str::slug($groupName);
                    $idleClass = $count > 0
                        ? ($meta['badge'] . ' font-semibold opacity-90 hover:opacity-100')
                        : 'border-[var(--card-border)] bg-[var(--surface-subtle)] text-[var(--text-muted)] font-medium hover:text-[var(--text-main)] hover:border-slate-400 dark:hover:border-slate-500';
                @endphp
                <button type="button"
                        data-bucket-filter="{{ $bucketSlug }}"
                        @click="activeBucket = (activeBucket === '{{ $bucketSlug }}' ? 'all' : '{{ $bucketSlug }}')"
                        :aria-pressed="(activeBucket === '{{ $bucketSlug }}').toString()"
                        :class="activeBucket === '{{ $bucketSlug }}' ? @js($meta['active'] . ' font-bold') : @js($idleClass)"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] border text-xs transition cursor-pointer">
                    <span class="w-1.5 h-1.5 rounded-full {{ $count > 0 ? $meta['dot'] : 'bg-slate-300 dark:bg-slate-600' }}"></span>
                    <span>{{ __($groupName) }}</span>
                    <span class="font-bold tabular-nums">({{ $count }})</span>
                </button>
            @endforeach
        </div>

        <template x-if="activeBucket !== 'all'">
            <button type="button"
                    @click="activeBucket = 'all'"
                    class="text-xs font-semibold text-[var(--text-muted)] hover:text-[var(--text-main)] underline underline-offset-2 cursor-pointer transition">
                {{ __('Show all tasks') }}
            </button>
        </template>
    </div>

    @if($totalBucketTasks === 0)
        {{-- Single Composed Empty State --}}
        <div class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-8 text-center space-y-2.5">
            <div class="w-10 h-10 mx-auto rounded-lg bg-[var(--surface-muted)] border border-[var(--card-border)] flex items-center justify-center text-[var(--text-muted)]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-[var(--text-main)]">
                {{ !empty($hasTaskFilters) ? __('No tasks match your current filters') : __('No tasks scheduled here yet') }}
            </h3>
            <p class="text-xs text-[var(--text-muted)] max-w-md mx-auto">
                {{ !empty($hasTaskFilters) ? __('Try adjusting your search query, status, category, or date range.') : __('New tasks dispatched for installation sites, cabling, or service visits will appear grouped by due date.') }}
            </p>
            <div class="pt-1 flex items-center justify-center gap-2 flex-wrap">
                @if(!empty($hasTaskFilters))
                    <a href="{{ route('calendar.index', ['tab' => $tabName]) }}" class="crm-btn-secondary plain-link">
                        {{ __('Reset Filters') }}
                    </a>
                @endif
                @if($canManageTasks)
                    <button type="button" @click="openCreateTaskModal = true" class="crm-btn-primary cursor-pointer">
                        {{ __('Create Task') }}
                    </button>
                @endif
            </div>
        </div>
    @else
        @foreach($orderedGroups as $groupName)
            @php
                $groupTasks = $groupList[$groupName] ?? collect();
                $meta = $groupMeta[$groupName];
                $bucketSlug = \Illuminate\Support\Str::slug($groupName);
            @endphp

            @if($groupTasks->isNotEmpty())
                <div id="task-group-{{ $tabName }}-{{ $bucketSlug }}"
                     data-task-group-bucket="{{ $bucketSlug }}"
                     x-show="activeBucket === 'all' || activeBucket === '{{ $bucketSlug }}'"
                     class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] overflow-hidden">

                    {{-- Group Header --}}
                    <div class="px-5 py-3 bg-[var(--surface-subtle)] border-b border-[var(--card-border)] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $meta['dot'] }}"></span>
                            <h3 class="text-sm font-bold text-[var(--text-main)] tracking-tight">{{ __($groupName) }}</h3>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-[4px] border tabular-nums {{ $meta['badge'] }}">
                                {{ $groupTasks->count() }} {{ Str::plural('Task', $groupTasks->count()) }}
                            </span>
                        </div>
                    </div>

                    {{-- Group Tasks List --}}
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($groupTasks as $task)
                            <div class="p-4 sm:p-5 hover:bg-[var(--row-hover)] transition {{ $meta['accent'] }}">

                                {{-- Rejection Notice (if task was rejected) --}}
                                @if(!empty($task['rejection_reason']))
                                    <div class="mb-3.5 p-3 rounded-[6px] bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800/80 text-rose-800 dark:text-rose-200 text-xs">
                                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                                            <div class="flex items-start gap-2">
                                                <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                <div>
                                                    <div class="font-bold">
                                                        {{ __('Rejected by') }} {{ $task['rejected_user']['name'] ?? __('Assignee') }}
                                                        @if(!empty($task['rejected_at']))
                                                            <span class="font-normal text-rose-600 dark:text-rose-400">({{ $task['rejected_at'] }})</span>
                                                        @endif
                                                    </div>
                                                    <p class="mt-0.5 text-[11px] leading-relaxed italic">
                                                        &ldquo;{{ $task['rejection_reason'] }}&rdquo;
                                                    </p>
                                                    <p class="mt-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">
                                                        {{ __('Routed to Administrator for reassignment') }}
                                                    </p>
                                                </div>
                                            </div>

                                            @if($canManageTasks)
                                                <button type="button"
                                                        @click="openReassignModal({{ json_encode($task) }})"
                                                        class="btn-md px-3 py-1.5 rounded-[6px] bg-rose-600 text-white text-[11px] font-bold hover:bg-rose-700 transition shrink-0 cursor-pointer self-start">
                                                    {{ __('Reassign Task') }}
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">

                                    {{-- Left: Task Details --}}
                                    <div class="space-y-1.5 flex-1 min-w-0">

                                        {{-- Badges row --}}
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-[4px] border border-[var(--card-border)] bg-[var(--surface-muted)] text-[var(--text-main)]">
                                                {{ $task['phase_name'] ?: 'General' }}
                                            </span>

                                            {{-- Priority Badge --}}
                                            <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-[4px] border
                                                {{ $task['priority'] === 'urgent' ? 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-950 dark:text-rose-300 dark:border-rose-800' :
                                                   ($task['priority'] === 'high' ? 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950 dark:text-amber-300 dark:border-amber-800' :
                                                   ($task['priority'] === 'medium' ? 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-950 dark:text-blue-300 dark:border-blue-800' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700')) }}">
                                                {{ ucfirst($task['priority']) }}
                                            </span>

                                            {{-- Status Badge --}}
                                            <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-[4px] border
                                                {{ $task['status'] === 'completed' ? 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800' :
                                                   ($task['status'] === 'in_progress' ? 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-950 dark:text-blue-300 dark:border-blue-800' :
                                                   ($task['status'] === 'rejected' ? 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-950 dark:text-rose-300 dark:border-rose-800' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700')) }}">
                                                {{ str_replace('_', ' ', ucfirst($task['status'])) }}
                                            </span>

                                            {{-- Shift badge --}}
                                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-[4px] bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200/80 dark:border-amber-800/60 inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
                                                <span>{{ $task['shift'] }}</span>
                                            </span>

                                            {{-- Accepted indicator --}}
                                            @if(!empty($task['accepted_at']))
                                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-[4px] bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/80 dark:text-emerald-300 dark:border-emerald-800 inline-flex items-center gap-1">
                                                    <span>&check; {{ __('Accepted') }}</span>
                                                    <span class="font-normal tabular-nums">({{ $task['accepted_at'] }})</span>
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Title (Work) --}}
                                        <h4 class="text-sm sm:text-base font-bold text-[var(--text-main)]">
                                            {{ $task['title'] }}
                                        </h4>

                                        {{-- Description / Work Scope --}}
                                        @if(!empty($task['description']))
                                            <p class="text-xs text-[var(--text-secondary)] line-clamp-2 leading-relaxed">
                                                {{ $task['description'] }}
                                            </p>
                                        @endif

                                        {{-- Meta row --}}
                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[var(--text-muted)] pt-1">

                                            {{-- Project Name & Client (STRICTLY HIDDEN from Workers) --}}
                                            @if(empty($task['is_worker_view']) && !empty($task['project_name']))
                                                <div class="inline-flex items-center gap-1.5 font-medium text-[var(--text-main)]">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                                    <span>{{ $task['project_name'] }}</span>
                                                    @if(!empty($task['client']))
                                                        <span class="text-[var(--text-muted)]">({{ $task['client'] }})</span>
                                                    @endif
                                                </div>
                                            @endif

                                            {{-- Date --}}
                                            <div class="inline-flex items-center gap-1 tabular-nums">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                                <span>{{ __('Due') }}: {{ $task['due_date'] ?? ($task['start_date'] ?? __('No date')) }}</span>
                                            </div>

                                            {{-- Location --}}
                                            @if(!empty($task['location']))
                                                <div class="inline-flex items-center gap-1">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                    <span class="truncate max-w-[220px]">{{ $task['location'] }}</span>
                                                </div>
                                            @endif

                                            {{-- Hours --}}
                                            @if(!empty($task['estimated_hours']))
                                                <div class="inline-flex items-center gap-1 font-semibold text-[var(--text-main)] tabular-nums">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                                    <span>{{ $task['estimated_hours'] }} hrs</span>
                                                </div>
                                            @endif

                                            {{-- Assignee (Non-workers only) --}}
                                            @if(empty($task['is_worker_view']) && !empty($task['assigned_user']))
                                                <div class="inline-flex items-center gap-1.5 font-medium text-[var(--text-main)]">
                                                    <div class="w-5 h-5 rounded-full text-white font-bold flex items-center justify-center text-[10px]"
                                                         style="background-color: var(--crm-accent, #2563eb);">
                                                        {{ mb_substr($task['assigned_user']['name'], 0, 1) }}
                                                    </div>
                                                    <span>{{ $task['assigned_user']['name'] }}</span>
                                                </div>
                                            @endif
                                        </div>

                                    </div>

                                    {{-- Right Actions: Accept, Reject, Assign/Reassign, and Admin View/Edit/Delete --}}
                                    <div class="flex flex-wrap items-center gap-2 shrink-0 pt-2 lg:pt-0 lg:justify-end">

                                        {{-- Accept & Reject Buttons for Assignee (Technician, Employee, Worker) --}}
                                        @if((int)$task['assigned_to'] === (int)auth()->id())
                                            @if(empty($task['accepted_at']) && empty($task['rejected_at']) && $task['status'] !== 'completed')
                                                {{-- Accept Button --}}
                                                <form method="POST" action="{{ route('calendar.tasks.accept', $task['id']) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="btn-md btn-submit px-3.5 py-1.5 rounded-[6px] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition flex items-center gap-1 cursor-pointer">
                                                        <span>{{ __('Accept') }}</span>
                                                    </button>
                                                </form>

                                                {{-- Reject Button (Opens Modal requiring reason) --}}
                                                <button type="button"
                                                        @click="openRejectModal({{ json_encode($task, JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }})"
                                                        class="btn-md px-3 py-1.5 rounded-[6px] border border-rose-300 dark:border-rose-800/80 text-rose-700 dark:text-rose-300 bg-rose-50/60 dark:bg-rose-950/40 hover:bg-rose-100 text-xs font-bold transition flex items-center gap-1 cursor-pointer">
                                                    <span>{{ __('Reject') }}</span>
                                                </button>
                                            @endif
                                        @endif

                                        {{-- Admin / Office Assign / Reassign Button --}}
                                        @if($canManageTasks)
                                            <button type="button"
                                                    @click="openReassignModal({{ json_encode($task, JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }})"
                                                    class="crm-btn-secondary cursor-pointer">
                                                <span>{{ empty($task['assigned_to']) ? __('Assign') : __('Reassign') }}</span>
                                            </button>
                                        @endif

                                        {{-- Admin Only: View, Edit, Delete Scheduled Task --}}
                                        @if(!empty($isAdmin))
                                            <button type="button"
                                                    @click="openViewTaskModal({{ json_encode($task, JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }})"
                                                    class="crm-btn-secondary cursor-pointer"
                                                    title="{{ __('View scheduled task') }}">
                                                <span>{{ __('View') }}</span>
                                            </button>

                                            <button type="button"
                                                    @click="openEditTaskModal({{ json_encode($task, JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }})"
                                                    class="crm-btn-secondary cursor-pointer"
                                                    title="{{ __('Edit scheduled task') }}">
                                                <span>{{ __('Edit') }}</span>
                                            </button>

                                            <form method="POST"
                                                  action="{{ route('calendar.tasks.destroy', $task['id']) }}"
                                                  data-confirm="{{ __('Delete this scheduled task permanently?') }}"
                                                  class="inline-flex">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="redirect_tab" :value="activeTab">
                                                <input type="hidden" name="redirect_month" :value="currentMonth">
                                                <button type="submit"
                                                        class="btn-submit crm-btn-danger"
                                                        title="{{ __('Delete scheduled task') }}">
                                                    <span>{{ __('Delete') }}</span>
                                                </button>
                                            </form>
                                        @endif

                                    </div>

                                </div>
                            </div>
                        @endforeach
                    </div>

                </div>
            @else
                <div id="task-group-{{ $tabName }}-{{ $bucketSlug }}"
                     data-task-group-empty="{{ $bucketSlug }}"
                     x-show="activeBucket === '{{ $bucketSlug }}'"
                     x-cloak
                     class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-6 text-center space-y-2">
                    <div class="inline-flex items-center gap-2 text-xs font-bold text-[var(--text-main)]">
                        <span class="w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                        <span>{{ __($groupName) }}</span>
                    </div>
                    <p class="text-xs text-[var(--text-muted)]">
                        {{ __('No scheduled tasks in') }} {{ __($groupName) }}.
                    </p>
                    <div class="pt-1">
                        <button type="button" @click="activeBucket = 'all'" class="crm-btn-secondary cursor-pointer">
                            {{ __('Show all tasks') }}
                        </button>
                    </div>
                </div>
            @endif
        @endforeach
    @endif
</div>
