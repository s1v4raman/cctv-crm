<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[24px] font-semibold text-slate-900 dark:text-white leading-tight">{{ __('Calendar and Tasks') }}</h1>
                <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-0.5">
                    @if($canManageTasks)
                        {{ __('Dispatch schedule, site surveys, installation jobs, AMC visits, and team tasks') }}
                    @else
                        {{ __('Your scheduled dispatches, site visits, and assigned work tasks') }}
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @if($canManageTasks)
                    <button type="button" @click="window.dispatchEvent(new CustomEvent('open-create-task-modal'))"
                            class="crm-btn-primary cursor-pointer">
                        {{ __('Create Task') }}
                    </button>
                    <a href="{{ route('site-surveys.create') }}" class="crm-btn-secondary plain-link">
                        {{ __('Schedule Survey') }}
                    </a>
                @elseif(auth()->user()->isTechnician())
                    <a href="{{ route('technician.dashboard') }}" class="tech-hide-mobile-field-btn hidden lg:inline-flex crm-btn-secondary plain-link">
                        {{ __('Field Work Orders') }}
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    {{-- Safe JavaScript Data Initialization --}}
    <script>
        window.crmCalendarConfig = {
            initialMonth: '{{ $currentMonth->format("Y-m") }}',
            monthStartDate: '{{ $currentMonth->copy()->startOfMonth()->subDays(7)->format("Y-m-d") }}',
            monthEndDate: '{{ $currentMonth->copy()->endOfMonth()->addDays(7)->format("Y-m-d") }}',
            eventsUrl: '{{ route('calendar.events') }}',
            currentUserId: {{ (int) auth()->id() }},
            locale: '{{ app()->getLocale() }}',
            initialEvents: {!! json_encode($isWorker ? $myEvents : $overallEvents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
            overallEvents: {!! json_encode($overallEvents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
            myEvents: {!! json_encode($myEvents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
            technicians: {!! json_encode($assignees, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!},
            todayDate: '{{ now()->format("Y-m-d") }}',
            activeTab: '{{ $activeTab }}',
            isAdmin: {{ !empty($isAdmin) ? 'true' : 'false' }},
            isWorker: {{ $isWorker ? 'true' : 'false' }},
            canManageTasks: {{ $canManageTasks ? 'true' : 'false' }}
        };
    </script>

    <style>
        .crm-calendar-app,
        .crm-calendar-app * {
            font-family: 'Roboto', sans-serif;
        }
        .crm-calendar-app {
            font-size: 14px;
        }

        #main-content .crm-calendar-app input.crm-cal-input {
            background-color: var(--card-bg, #ffffff);
            color: var(--text-main);
            border: 1px solid var(--input-border, var(--card-border)) !important;
            height: 40px !important;
            min-height: 40px !important;
            max-height: none !important;
            box-sizing: border-box !important;
            font-size: 13px !important;
            line-height: 1.25rem !important;
            border-radius: 6px !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        @media (min-width: 640px) {
            #main-content .crm-calendar-app input.crm-cal-input {
                height: 38px !important;
                min-height: 38px !important;
            }
        }
        #main-content .crm-calendar-app input.crm-cal-search-input {
            padding-left: 2.35rem !important;
            padding-right: 2rem !important;
        }
        .crm-cal-select {
            background-color: var(--card-bg, #ffffff);
            color: var(--text-main);
            border: 1px solid var(--input-border, var(--card-border)) !important;
            width: 100% !important;
            max-width: 100% !important;
            height: 40px !important;
            min-height: 40px !important;
            font-size: 13px !important;
            border-radius: 6px !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        @media (min-width: 640px) {
            .crm-cal-select {
                height: 38px !important;
                min-height: 38px !important;
            }
        }
        .crm-cal-input:focus,
        .crm-cal-select:focus {
            border-color: var(--crm-accent, #2563eb) !important;
            outline: 2px solid var(--crm-accent, #2563eb) !important;
            outline-offset: -1px !important;
            box-shadow: none !important;
        }
        html.dark .crm-cal-input,
        html.dark .crm-cal-select {
            background-color: #0b132b !important;
            color: #f8fafc !important;
            border-color: var(--input-border, #334155) !important;
        }
        html.dark .crm-cal-select option {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }

        /* Calendar & Dispatch Tabs */
        .crm-tab-container {
            padding-bottom: 12px;
            border-bottom: 1px solid var(--card-border, #e2e8f0);
        }
        html.dark .crm-tab-container {
            border-bottom: 1px solid var(--card-border, #1e293b);
        }
        .crm-plain-tab {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--card-bg, #ffffff) !important;
            border: 1px solid var(--card-border, #e2e8f0) !important;
            border-radius: 8px !important;
            padding: 8px 14px !important;
            font-size: 13px !important;
            line-height: 1.25 !important;
            font-weight: 600;
            color: var(--text-secondary, #475569);
            cursor: pointer;
            white-space: nowrap;
            outline: none !important;
            box-shadow: none;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
            -webkit-appearance: none;
            appearance: none;
            -webkit-tap-highlight-color: transparent;
        }
        .crm-plain-tab:hover {
            background-color: var(--row-hover, #f8fafc) !important;
            color: var(--text-main, #0f172a);
        }
        html.dark .crm-plain-tab {
            background-color: #131c2e !important;
            border-color: #334155 !important;
            color: #cbd5e1;
        }
        html.dark .crm-plain-tab:hover {
            background-color: #1e293b !important;
            color: #f8fafc;
        }
        .crm-plain-tab.active,
        html.dark .crm-plain-tab.active {
            background-color: var(--crm-accent-soft, rgba(37, 99, 235, 0.12)) !important;
            border: 1px solid var(--crm-accent, #2563eb) !important;
            color: var(--link-color, var(--crm-accent, #2563eb)) !important;
            font-weight: 700 !important;
        }
        .crm-plain-tab:focus-visible {
            outline: 2px solid var(--crm-accent, #2563eb) !important;
            outline-offset: 2px !important;
        }
        .crm-tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            background-color: var(--surface-muted, #f1f5f9);
            color: var(--text-muted, #64748b);
        }
        html.dark .crm-tab-count {
            background-color: #1e293b;
            color: #94a3b8;
        }
        .crm-plain-tab.active .crm-tab-count {
            background-color: var(--crm-accent, #2563eb);
            color: #ffffff;
        }

        /* Calendar Cell Selection Ring */
        .crm-cal-cell-selected {
            box-shadow: inset 0 0 0 2px var(--crm-accent, #2563eb);
        }
    </style>

    <div class="space-y-4 crm-calendar-app" x-data="calendarHubApp(window.crmCalendarConfig)" @open-create-task-modal.window="openCreateTaskModal = true">

        {{-- Flash Notification Alerts --}}
        @if (session('status'))
            <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
                <x-close-button size="sm" tone="inherit" label="Dismiss message" @click="$el.parentElement.remove()" />
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div class="p-3.5 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-semibold space-y-1">
                @if(session('error'))
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @foreach ($errors->all() as $err)
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ $err }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════
             CALENDAR & DISPATCH PILL TABS (All Users: Office, Tech, Worker)
             Workers must NOT see Overall tabs (server-side gated)
             ══════════════════════════════════════════════════════════════ --}}
        <div class="crm-tab-container">
            <div class="flex items-center flex-nowrap overflow-x-auto no-scrollbar gap-2 py-0.5" role="tablist" aria-label="{{ __('Calendar and Tasks views') }}">
                @if(!$isWorker)
                    <button type="button"
                            @click="switchTab('overall_calendar')"
                            class="crm-plain-tab shrink-0"
                            :class="activeTab === 'overall_calendar' ? 'active' : ''"
                            role="tab"
                            :aria-selected="(activeTab === 'overall_calendar').toString()">
                        <span>{{ __('Overall Calendar') }}</span>
                        <span class="crm-tab-count" x-text="overallEvents.length">{{ count($overallEvents) }}</span>
                    </button>
                @endif

                <button type="button"
                        @click="switchTab('my_calendar')"
                        class="crm-plain-tab shrink-0"
                        :class="activeTab === 'my_calendar' ? 'active' : ''"
                        role="tab"
                        :aria-selected="(activeTab === 'my_calendar').toString()">
                    <span>{{ __('My Calendar') }}</span>
                    <span class="crm-tab-count" x-text="myEvents.length">{{ count($myEvents) }}</span>
                </button>

                @if(!$isWorker)
                    <button type="button"
                            @click="switchTab('overall_tasks')"
                            class="crm-plain-tab shrink-0"
                            :class="activeTab === 'overall_tasks' ? 'active' : ''"
                            role="tab"
                            :aria-selected="(activeTab === 'overall_tasks').toString()">
                        <span>{{ __('Overall Tasks') }}</span>
                        <span class="crm-tab-count">{{ $overallTasksCount }}</span>
                    </button>
                @endif

                <button type="button"
                        @click="switchTab('my_tasks')"
                        class="crm-plain-tab shrink-0"
                        :class="activeTab === 'my_tasks' ? 'active' : ''"
                        role="tab"
                        :aria-selected="(activeTab === 'my_tasks').toString()">
                    <span>{{ __('My Tasks') }}</span>
                    <span class="crm-tab-count">{{ $myTasksCount }}</span>
                </button>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════
             TAB 1 & TAB 2: CALENDAR VIEWS (Overall Calendar & My Calendar)
             ══════════════════════════════════════════════════════════════ --}}
        <div x-show="activeTab === 'overall_calendar' || activeTab === 'my_calendar'" class="space-y-4">

            {{-- KPI Summary Cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="stat-card bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[var(--text-muted)] block" x-text="activeTab === 'my_calendar' ? {{ Js::from(__('My Scheduled Items')) }} : {{ Js::from(__('Scheduled Operations')) }}">{{ __('Scheduled Operations') }}</span>
                        <span class="text-[11px] font-medium text-[var(--text-muted)] truncate" x-text="monthTitle"></span>
                    </div>
                    <div class="text-[24px] font-semibold tabular-nums text-[var(--text-main)] mt-1" x-text="events.length">
                        {{ $stats['total'] }}
                    </div>
                </div>

                <div role="button" tabindex="0"
                     @click="goToToday()"
                     @keydown.enter.prevent="goToToday()"
                     @keydown.space.prevent="goToToday()"
                     class="stat-card text-left bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] hover:border-slate-400 dark:hover:border-slate-600 p-4 cursor-pointer transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[var(--text-muted)] block">{{ __('Scheduled Today') }}</span>
                        <span class="text-[11px] font-semibold" style="color: var(--link-color);">{{ __('Focus today') }}</span>
                    </div>
                    <div class="text-[24px] font-semibold tabular-nums text-[var(--text-main)] mt-1" x-text="todayEvents.length">
                        {{ $stats['today'] }}
                    </div>
                </div>

                <div role="button" tabindex="0"
                     @click="switchTab('my_tasks')"
                     @keydown.enter.prevent="switchTab('my_tasks')"
                     @keydown.space.prevent="switchTab('my_tasks')"
                     class="stat-card text-left bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] hover:border-slate-400 dark:hover:border-slate-600 p-4 cursor-pointer transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[var(--text-muted)] block">{{ __('My Assigned Tasks') }}</span>
                        <span class="text-[11px] font-semibold" style="color: var(--link-color);">{{ __('View tasks') }} &rarr;</span>
                    </div>
                    <div class="text-[24px] font-semibold tabular-nums text-[var(--text-main)] mt-1">
                        {{ $stats['my_tasks_total'] }}
                    </div>
                </div>

                <div role="button" tabindex="0"
                     @click="switchTab('my_tasks')"
                     @keydown.enter.prevent="switchTab('my_tasks')"
                     @keydown.space.prevent="switchTab('my_tasks')"
                     class="stat-card text-left bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] hover:border-slate-400 dark:hover:border-slate-600 p-4 cursor-pointer transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[var(--text-muted)] block">{{ __('Pending Actions') }}</span>
                        @if($stats['my_overdue'] > 0)
                            <span class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 tabular-nums">{{ $stats['my_overdue'] }} {{ __('overdue') }}</span>
                        @else
                            <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">{{ __('On track') }}</span>
                        @endif
                    </div>
                    <div class="text-[24px] font-semibold tabular-nums text-[var(--text-main)] mt-1">
                        {{ $stats['my_pending'] }}
                    </div>
                </div>
            </div>

            {{-- Unified Calendar Filter & View Toolbar --}}
            <div class="crm-cal-toolbar bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-3 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
                <div class="grid grid-cols-2 lg:flex lg:flex-wrap lg:items-center gap-2 flex-1 min-w-0">
                    {{-- Search Input --}}
                    <div class="relative col-span-2 lg:w-44 xl:w-48 2xl:w-64 shrink-0">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><line x1="21" x2="16.65" y1="21" y2="16.65"/>
                        </svg>
                        <input aria-label="{{ __('Filter events') }}" type="text" x-model="searchQuery" placeholder="{{ __('Filter events...') }}"
                               class="crm-cal-input crm-cal-search-input pl-10 w-full text-xs">
                        <template x-if="searchQuery !== ''">
                            <button type="button" @click="searchQuery = ''"
                                    aria-label="{{ __('Clear search') }}"
                                    class="btn-icon absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </template>
                    </div>

                    {{-- Event Type Filter (Hidden for workers who only have tasks) --}}
                    @if(!$isWorker)
                        <div class="col-span-1 lg:w-[132px] xl:w-[140px] 2xl:w-[155px] shrink-0">
                            <select aria-label="{{ __('Type') }}" x-model="filterCategory" class="crm-cal-select w-full cursor-pointer">
                                <option value="all">{{ __('All Types') }}</option>
                                <option value="task">{{ __('Project Tasks') }}</option>
                                <option value="survey">{{ __('Site Surveys') }}</option>
                                <option value="job">{{ __('Installation Jobs') }}</option>
                                <option value="amc">{{ __('AMC Visits') }}</option>
                                <option value="ticket">{{ __('Service Tickets') }}</option>
                            </select>
                        </div>
                    @endif

                    {{-- Status Filter --}}
                    <div class="{{ $isWorker ? 'col-span-2' : 'col-span-1' }} lg:w-[132px] xl:w-[140px] 2xl:w-[150px] shrink-0">
                        <select aria-label="{{ __('Status') }}" x-model="filterStatus" class="crm-cal-select w-full cursor-pointer">
                            <option value="all">{{ __('All Statuses') }}</option>
                            <option value="pending">{{ __('Pending') }}</option>
                            <option value="in_progress">{{ __('In Progress') }}</option>
                            <option value="completed">{{ __('Completed') }}</option>
                            <option value="rejected">{{ __('Rejected') }}</option>
                        </select>
                    </div>

                    @if(!$isWorker)
                        {{-- Assignee Filter (Overall Calendar only) --}}
                        <div x-show="activeTab === 'overall_calendar'" class="col-span-2 lg:w-[155px] xl:w-[168px] 2xl:w-[185px] shrink-0">
                            <select aria-label="{{ __('Assignee') }}" x-model="filterTech" class="crm-cal-select w-full cursor-pointer">
                                <option value="all">{{ __('All Assignees') }}</option>
                                @foreach($assignees as $tech)
                                    <option value="{{ $tech->id }}">{{ $tech->name }} ({{ ucfirst($tech->role) }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Reset Button --}}
                    <template x-if="hasActiveCalendarFilters()">
                        <button type="button"
                                @click="resetCalendarFilters()"
                                class="col-span-2 lg:w-auto h-[40px] sm:h-[38px] px-3 text-xs rounded-[6px] border border-[var(--button-border)] bg-[var(--surface-subtle)] hover:bg-[var(--tool-hover)] text-[var(--text-main)] transition shrink-0 inline-flex items-center justify-center font-semibold cursor-pointer">
                            {{ __('Reset') }}
                        </button>
                    </template>
                </div>

                {{-- View Switcher (Month / Week / Agenda) --}}
                <div class="tech-segmented-tabs grid grid-cols-3 lg:inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/80 rounded-[6px] border border-[var(--card-border)] shrink-0">
                    <button type="button" @click="setView('month')"
                            :class="currentView === 'month' ? 'tech-segmented-active bg-white dark:bg-slate-700 text-slate-900 dark:text-white font-semibold border border-slate-200/80 dark:border-slate-600' : 'text-slate-600 dark:text-slate-400 font-medium border border-transparent hover:text-slate-900 dark:hover:text-slate-200'"
                            class="h-[30px] px-3 text-xs rounded-[4px] transition cursor-pointer flex items-center justify-center">
                        {{ __('Month') }}
                    </button>
                    <button type="button" @click="setView('week')"
                            :class="currentView === 'week' ? 'tech-segmented-active bg-white dark:bg-slate-700 text-slate-900 dark:text-white font-semibold border border-slate-200/80 dark:border-slate-600' : 'text-slate-600 dark:text-slate-400 font-medium border border-transparent hover:text-slate-900 dark:hover:text-slate-200'"
                            class="h-[30px] px-3 text-xs rounded-[4px] transition cursor-pointer flex items-center justify-center">
                        {{ __('Week') }}
                    </button>
                    <button type="button" @click="setView('agenda')"
                            :class="currentView === 'agenda' ? 'tech-segmented-active bg-white dark:bg-slate-700 text-slate-900 dark:text-white font-semibold border border-slate-200/80 dark:border-slate-600' : 'text-slate-600 dark:text-slate-400 font-medium border border-transparent hover:text-slate-900 dark:hover:text-slate-200'"
                            class="h-[30px] px-3 text-xs rounded-[4px] transition cursor-pointer flex items-center justify-center">
                        {{ __('Agenda') }}
                    </button>
                </div>
            </div>

            {{-- Main Split View: Calendar Canvas (8 cols) + Selected Day Schedule Panel (4 cols) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

                {{-- Main Calendar Column (8 cols on lg) --}}
                <div class="lg:col-span-8 space-y-3">
                    {{-- Navigation Bar + Legend --}}
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 px-0.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" @click="prevPeriod()" class="btn-day-nav btn-icon" title="{{ __('Previous') }}" aria-label="{{ __('Previous') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button type="button" @click="goToToday()" class="h-[34px] px-3 rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] hover:bg-[var(--row-hover)] text-[var(--text-main)] text-xs font-semibold transition cursor-pointer">
                                    {{ __('Today') }}
                                </button>
                                <button type="button" @click="nextPeriod()" class="btn-day-nav btn-icon" title="{{ __('Next') }}" aria-label="{{ __('Next') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>

                            <h2 class="text-base font-bold text-[var(--text-main)] ml-1" x-text="currentView === 'week' ? weekRangeText : monthTitle"></h2>

                            <span class="text-[11px] font-medium text-[var(--text-muted)] tabular-nums" x-text="'(' + filteredEventsList.length + ')'"></span>

                            <span x-show="isLoadingEvents" x-cloak class="inline-flex items-center gap-1.5 text-[11px] text-[var(--text-muted)]">
                                <span class="w-3 h-3 rounded-full border-2 border-current border-t-transparent animate-spin"></span>
                                <span>{{ __('Loading...') }}</span>
                            </span>
                        </div>

                        @if(!$isWorker)
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <template x-for="legend in legendTypes" :key="legend.key">
                                    <button type="button"
                                            @click="toggleCategoryQuickFilter(legend.key)"
                                            class="inline-flex items-center gap-1.5 px-2 py-1 rounded-[4px] border text-[11px] font-medium transition cursor-pointer"
                                            :class="filterCategory === legend.key
                                                ? 'border-slate-400 dark:border-slate-500 bg-slate-100 dark:bg-slate-800 text-[var(--text-main)] font-semibold'
                                                : 'border-[var(--card-border)] bg-[var(--card-bg)] text-[var(--text-muted)] hover:text-[var(--text-main)]'">
                                        <span class="w-2 h-2 rounded-full shrink-0" :class="legend.dotClass"></span>
                                        <span x-text="legend.label"></span>
                                    </button>
                                </template>
                            </div>
                        @endif
                    </div>

                    {{-- 1. Month View Grid --}}
                    <div x-show="currentView === 'month'" class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] overflow-hidden">
                        <div class="grid grid-cols-7 border-b border-[var(--card-border)] bg-[var(--surface-subtle)] text-center">
                            <template x-for="day in {{ Js::from([__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')]) }}" :key="day">
                                <div class="py-2 text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider" x-text="day"></div>
                            </template>
                        </div>

                        <div class="grid grid-cols-7 divide-x divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="(cell, index) in calendarDays" :key="cell.date">
                                <div @click="selectDay(cell.date)"
                                     class="min-h-[58px] sm:min-h-[96px] p-1 sm:p-1.5 flex flex-col justify-between transition-colors relative cursor-pointer"
                                     :class="{
                                         'bg-amber-50/70 dark:bg-amber-950/25': cell.isToday,
                                         'bg-[var(--card-bg)] hover:bg-[var(--row-hover)]': cell.isCurrentMonth && !cell.isToday,
                                         'bg-slate-50/70 dark:bg-slate-900/50 text-slate-400 dark:text-slate-600': !cell.isCurrentMonth && !cell.isToday,
                                         'crm-cal-cell-selected': cell.date === selectedDate
                                     }">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="inline-flex items-center justify-center text-xs font-bold leading-none tabular-nums"
                                              :class="cell.isToday
                                                  ? 'w-5 h-5 rounded-full text-white'
                                                  : (cell.isCurrentMonth ? 'text-[var(--text-main)]' : 'text-slate-400 dark:text-slate-600')"
                                              :style="cell.isToday ? 'background-color: var(--crm-accent, #2563eb);' : ''"
                                              x-text="cell.dayNumber">
                                        </span>
                                        <template x-if="getDayEvents(cell.date).length > 2">
                                            <button type="button"
                                                    @click.stop="selectDay(cell.date, true)"
                                                    class="hidden sm:inline text-[11px] font-semibold hover:underline cursor-pointer tabular-nums"
                                                    style="color: var(--link-color);"
                                                    x-text="'+' + (getDayEvents(cell.date).length - 2)">
                                            </button>
                                        </template>
                                    </div>

                                    {{-- Mobile compact dots (< 640px) --}}
                                    <div class="flex sm:hidden items-center justify-center gap-1 mt-1.5 min-h-[10px]" x-show="getDayEvents(cell.date).length > 0">
                                        <template x-for="(event, dIdx) in getDayEvents(cell.date).slice(0, 3)" :key="'dot-' + dIdx">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="getEventDotColor(event)"></span>
                                        </template>
                                        <span x-show="getDayEvents(cell.date).length > 3" class="text-[10px] font-bold text-[var(--text-muted)] leading-none">+</span>
                                    </div>

                                    {{-- Desktop/Tablet event pills (>= 640px) --}}
                                    <div class="hidden sm:block space-y-1 mt-1.5 overflow-hidden">
                                        <template x-for="(event, eIndex) in getDayEvents(cell.date).slice(0, 2)" :key="event.id">
                                            <div @click.stop="openDrawer(event)"
                                                 class="px-1.5 py-0.5 text-[11px] font-medium truncate cursor-pointer transition block border-l-2 rounded-r-[3px] leading-snug hover:opacity-90"
                                                 :class="getEventChipClasses(event)"
                                                 :title="event.title + (event.tech ? ' — ' + event.tech : '')">
                                                <span class="truncate block" :class="event.status === 'completed' ? 'line-through opacity-75' : ''" x-text="event.title"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- 2. Week View (7-Day Column Grid on Desktop + Stacked Day Cards on Mobile) --}}
                    <div x-show="currentView === 'week'" x-cloak class="space-y-3">
                        {{-- Desktop / Tablet 7-Column Week Board --}}
                        <div class="hidden md:grid md:grid-cols-7 bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] overflow-hidden divide-x divide-slate-200 dark:divide-slate-800">
                            <template x-for="day in activeWeekDays" :key="'wk-desk-' + day.date">
                                <div @click="selectDay(day.date)"
                                     class="min-h-[340px] flex flex-col cursor-pointer transition-colors"
                                     :class="day.date === selectedDate ? 'bg-slate-50/80 dark:bg-slate-800/30' : 'bg-[var(--card-bg)]'">
                                    {{-- Day Header --}}
                                    <div class="px-2 py-2.5 border-b border-[var(--card-border)] text-center"
                                         :class="day.isToday ? 'bg-amber-50/80 dark:bg-amber-950/30' : 'bg-[var(--surface-subtle)]'">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--text-muted)]" x-text="day.dayName"></div>
                                        <div class="mt-1 flex items-center justify-center gap-1">
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold tabular-nums"
                                                  :class="day.isToday ? 'text-white' : 'text-[var(--text-main)]'"
                                                  :style="day.isToday ? 'background-color: var(--crm-accent, #2563eb);' : ''"
                                                  x-text="day.dayNumber"></span>
                                        </div>
                                        <div class="text-[10px] font-medium text-[var(--text-muted)] mt-0.5 tabular-nums"
                                             x-text="getDayEvents(day.date).length + ' ' + (getDayEvents(day.date).length === 1 ? {{ Js::from(__('item')) }} : {{ Js::from(__('items')) }})"></div>
                                    </div>

                                    {{-- Day Events Stack --}}
                                    <div class="p-1.5 space-y-1.5 flex-1">
                                        <template x-for="event in getDayEvents(day.date)" :key="'wk-ev-' + event.id">
                                            <div @click.stop="openDrawer(event)"
                                                 class="p-2 rounded-[4px] border border-[var(--card-border)] border-l-2 bg-[var(--surface-subtle)] hover:bg-[var(--row-hover)] transition cursor-pointer space-y-1"
                                                 :class="getEventBorderAccent(event)">
                                                <div class="flex items-center justify-between gap-1 text-[10px]">
                                                    <span class="font-semibold text-[var(--text-muted)] truncate" x-text="event.time"></span>
                                                    <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="getEventDotColor(event)"></span>
                                                </div>
                                                <div class="text-[11px] font-bold text-[var(--text-main)] line-clamp-2 leading-snug" x-text="event.title"></div>
                                                <div class="text-[10px] text-[var(--text-muted)] truncate" x-show="!isWorker && event.tech" x-text="event.tech"></div>
                                            </div>
                                        </template>
                                        <template x-if="getDayEvents(day.date).length === 0">
                                            <div class="h-full min-h-[140px] flex items-center justify-center text-[11px] text-slate-400 dark:text-slate-600 text-center px-1">
                                                —
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Mobile Stacked Week List --}}
                        <div class="md:hidden space-y-2.5">
                            <template x-for="day in activeWeekDays" :key="'wk-mob-' + day.date">
                                <div class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] overflow-hidden">
                                    <div @click="selectDay(day.date)"
                                         class="px-3.5 py-2.5 flex items-center justify-between border-b border-[var(--card-border)] cursor-pointer"
                                         :class="day.isToday ? 'bg-amber-50/70 dark:bg-amber-950/25' : 'bg-[var(--surface-subtle)]'">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-[var(--text-main)]" x-text="day.dayName + ', ' + day.formattedDate"></span>
                                            <span x-show="day.isToday" class="px-1.5 py-0.5 rounded text-[10px] font-bold text-white" style="background-color: var(--crm-accent, #2563eb);">{{ __('Today') }}</span>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[var(--text-muted)] tabular-nums" x-text="getDayEvents(day.date).length"></span>
                                    </div>
                                    <div class="divide-y divide-slate-100 dark:divide-slate-800" x-show="getDayEvents(day.date).length > 0">
                                        <template x-for="event in getDayEvents(day.date)" :key="'wk-m-ev-' + event.id">
                                            <div @click="openDrawer(event)" class="p-3 hover:bg-[var(--row-hover)] transition cursor-pointer flex items-start justify-between gap-2.5">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2 text-[11px]">
                                                        <span class="w-2 h-2 rounded-full shrink-0" :class="getEventDotColor(event)"></span>
                                                        <span class="font-semibold text-[var(--text-muted)]" x-text="event.time"></span>
                                                        <span class="text-[var(--text-muted)]">&bull;</span>
                                                        <span class="font-medium text-[var(--text-muted)] truncate" x-text="event.badge"></span>
                                                    </div>
                                                    <div class="text-xs font-bold text-[var(--text-main)] mt-1" x-text="event.title"></div>
                                                    <div class="text-[11px] text-[var(--text-muted)] mt-0.5 truncate" x-show="!isWorker && event.tech" x-text="event.tech"></div>
                                                </div>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-[4px] border uppercase shrink-0" :class="getStatusBadgeClasses(event.status)" x-text="formatStatus(event.status)"></span>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="px-3.5 py-2.5 text-[11px] text-[var(--text-muted)]" x-show="getDayEvents(day.date).length === 0">
                                        {{ __('No scheduled items') }}
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- 3. Agenda View --}}
                    <div x-show="currentView === 'agenda'" x-cloak class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-4 space-y-4">
                        <template x-if="groupedAgendaEvents.length === 0">
                            <div class="py-12 text-center space-y-2.5">
                                <p class="text-sm font-semibold text-[var(--text-main)]">{{ __('No scheduled operations match the current filter.') }}</p>
                                <p class="text-xs text-[var(--text-muted)]">{{ __('Try switching the month or clearing active filters.') }}</p>
                                <button type="button" x-show="hasActiveCalendarFilters()" @click="resetCalendarFilters()" class="crm-btn-secondary mt-1">
                                    {{ __('Reset Filters') }}
                                </button>
                            </div>
                        </template>

                        <template x-for="group in groupedAgendaEvents" :key="group.date">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between pb-1.5 border-b border-[var(--card-border)]">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-[var(--text-main)]" x-text="group.label"></span>
                                        <span x-show="group.isToday" class="px-2 py-0.5 rounded text-[10px] font-bold text-white" style="background-color: var(--crm-accent, #2563eb);">{{ __('Today') }}</span>
                                    </div>
                                    <span class="text-[11px] font-semibold text-[var(--text-muted)] tabular-nums" x-text="group.items.length + ' ' + (group.items.length === 1 ? {{ Js::from(__('item')) }} : {{ Js::from(__('items')) }})"></span>
                                </div>

                                <div class="space-y-2">
                                    <template x-for="event in group.items" :key="'ag-' + event.id">
                                        <div @click="openDrawer(event)"
                                             class="p-3 rounded-[6px] border border-[var(--card-border)] border-l-4 hover:bg-[var(--row-hover)] bg-[var(--surface-subtle)] transition cursor-pointer flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5"
                                             :class="getEventBorderAccent(event)">
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                                    <span class="px-1.5 py-0.5 rounded-[4px] border font-semibold" :class="getEventChipClasses(event)" x-text="event.badge"></span>
                                                    <span class="font-semibold text-[var(--text-muted)]" x-text="event.time"></span>
                                                    <template x-if="!isWorker && event.tech">
                                                        <span class="text-[var(--text-muted)]">&bull; <span class="font-medium text-[var(--text-main)]" x-text="event.tech"></span></span>
                                                    </template>
                                                </div>
                                                <div class="text-xs sm:text-sm font-bold text-[var(--text-main)]" x-text="event.title"></div>
                                                <div class="text-[11px] text-[var(--text-muted)] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                    <span x-show="!isWorker && event.customer" x-text="event.customer"></span>
                                                    <span x-show="!isWorker && event.customer && event.address">&bull;</span>
                                                    <span x-show="event.address" class="truncate max-w-md" x-text="event.address"></span>
                                                </div>
                                            </div>
                                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-[4px] border uppercase self-start sm:self-center shrink-0" :class="getStatusBadgeClasses(event.status)" x-text="formatStatus(event.status)"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Right Column: Selected Day Schedule Panel (4 cols on lg) --}}
                <div id="crm-day-schedule-panel" class="lg:col-span-4 space-y-3">
                    <div class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-4">
                        <div class="flex items-start justify-between gap-2 pb-3 border-b border-[var(--card-border)]">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-[var(--text-main)]" x-text="selectedDate === todayDate ? {{ Js::from(__("Today's Schedule")) }} : {{ Js::from(__('Day Schedule')) }}"></h3>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums bg-[var(--surface-muted)] text-[var(--text-main)]" x-text="selectedDayEvents.length"></span>
                                </div>
                                <p class="text-[11px] text-[var(--text-muted)] mt-0.5" x-text="selectedDateLabel"></p>
                            </div>
                            <template x-if="selectedDate !== todayDate">
                                <button type="button"
                                        @click="goToToday()"
                                        class="btn-icon text-xs font-semibold hover:underline shrink-0 cursor-pointer"
                                        style="color: var(--link-color);">
                                    {{ __('Back to Today') }}
                                </button>
                            </template>
                        </div>

                        <div class="mt-3 space-y-2.5 max-h-[540px] overflow-y-auto pr-0.5">
                            <template x-if="selectedDayEvents.length === 0">
                                <div class="py-10 text-center space-y-1.5">
                                    <p class="text-xs font-semibold text-[var(--text-main)]" x-text="selectedDate === todayDate ? {{ Js::from(__('No items scheduled for today.')) }} : {{ Js::from(__('No items scheduled for this date.')) }}"></p>
                                    <p class="text-[11px] text-[var(--text-muted)]">{{ __('Select another date on the calendar to inspect its dispatch items.') }}</p>
                                </div>
                            </template>

                            <template x-for="event in selectedDayEvents" :key="'day-' + event.id">
                                <div @click="openDrawer(event)"
                                     class="crm-day-event-card p-3 rounded-[6px] border border-[var(--card-border)] border-l-4 hover:bg-[var(--row-hover)] transition cursor-pointer bg-[var(--surface-subtle)] space-y-1.5"
                                     :class="getEventBorderAccent(event)">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-semibold text-[var(--text-muted)]" x-text="event.time"></span>
                                        <span class="font-bold uppercase tracking-wider text-[10px] px-2 py-0.5 rounded-[4px] border" :class="getStatusBadgeClasses(event.status)" x-text="formatStatus(event.status)"></span>
                                    </div>
                                    <div class="text-xs font-bold text-[var(--text-main)] leading-snug" x-text="event.title"></div>
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-[var(--text-muted)]">
                                        <span class="px-1.5 py-0.5 rounded-[4px] border text-[10px] font-semibold" :class="getEventChipClasses(event)" x-text="event.badge"></span>
                                        <span x-show="!isWorker && event.tech" class="font-medium text-[var(--text-main)]" x-text="event.tech"></span>
                                    </div>
                                    <div class="text-[11px] text-[var(--text-muted)] flex items-start gap-1.5 pt-0.5" x-show="event.address">
                                        <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                        <span class="truncate" x-text="event.address"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════
             TAB 3 & TAB 4: TASKS HUB (Overall Tasks & My Tasks)
             Grouped by Date: Overdue, Today, Tomorrow, This week, Later
             With filters for search, status, category, assignee, from & to date
             ══════════════════════════════════════════════════════════════ --}}
        <div x-show="activeTab === 'overall_tasks' || activeTab === 'my_tasks'" x-cloak class="space-y-4">

            <div>
                <h2 class="text-base font-bold text-[var(--text-main)]" x-text="activeTab === 'overall_tasks' ? {{ Js::from(__('Company Tasks Workflow')) }} : {{ Js::from(__('My Assigned Tasks')) }}"></h2>
                <p class="text-xs text-[var(--text-muted)]" x-text="activeTab === 'overall_tasks' ? {{ Js::from(__('Grouped by scheduled date with full operations filtering')) }} : {{ Js::from(__('Tasks assigned directly to you — accept or reject work items')) }}"></p>
            </div>

            {{-- Tasks Filter Bar --}}
            <div class="crm-cal-toolbar bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] p-4">
                <form method="GET" action="{{ route('calendar.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <input type="hidden" name="tab" :value="activeTab">

                    {{-- Search filter --}}
                    <div :class="activeTab === 'overall_tasks' ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-5'">
                        <label class="block text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">{{ __('Search') }}</label>
                        <div class="relative">
                            <input aria-label="{{ __('Search') }}" type="text" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Task, scope, or location...') }}"
                                   class="crm-cal-input crm-cal-search-input pl-10 w-full text-xs">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" x2="16.65" y1="21" y2="16.65"/></svg>
                        </div>
                    </div>

                    {{-- Status filter --}}
                    <div class="lg:col-span-3">
                        <label class="block text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">{{ __('Status') }}</label>
                        <select aria-label="{{ __('Status') }}" name="status" class="crm-cal-select w-full">
                            <option value="">{{ __('All Statuses') }}</option>
                            @foreach($statuses as $k => $label)
                                <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Category / Phase filter --}}
                    <div :class="activeTab === 'overall_tasks' ? 'lg:col-span-2' : 'lg:col-span-4'">
                        <label class="block text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">{{ __('Category') }}</label>
                        <select aria-label="{{ __('Category') }}" name="category" class="crm-cal-select w-full">
                            <option value="">{{ __('All Categories') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ $filters['category'] === $cat ? 'selected' : '' }}>{{ __($cat) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Assignee filter (hidden in My Tasks) --}}
                    @if(!$isWorker)
                        <div x-show="activeTab === 'overall_tasks'" class="lg:col-span-3">
                            <label class="block text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">{{ __('Assignee') }}</label>
                            <select aria-label="{{ __('Assignee') }}" name="assignee" class="crm-cal-select w-full">
                                <option value="">{{ __('All Team Members') }}</option>
                                @foreach($assignees as $assignee)
                                    <option value="{{ $assignee->id }}" {{ $filters['assignee'] == $assignee->id ? 'selected' : '' }}>
                                        {{ $assignee->name }} ({{ ucfirst($assignee->role) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- From Date --}}
                    <div class="lg:col-span-3">
                        <label class="block text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">{{ __('From Date') }}</label>
                        <input aria-label="{{ __('From Date') }}" type="date" name="from_date" value="{{ $filters['from_date'] }}" class="crm-cal-input w-full text-xs">
                    </div>

                    {{-- To Date --}}
                    <div class="lg:col-span-3">
                        <label class="block text-[11px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">{{ __('To Date') }}</label>
                        <input aria-label="{{ __('To Date') }}" type="date" name="to_date" value="{{ $filters['to_date'] }}" class="crm-cal-input w-full text-xs">
                    </div>

                    {{-- Action Buttons --}}
                    <div class="sm:col-span-2 lg:col-span-6 flex items-center lg:justify-end gap-2">
                        <button type="submit" class="crm-btn-primary h-[40px] sm:h-[38px] cursor-pointer">
                            {{ __('Filter') }}
                        </button>
                        <a :href="'{{ route('calendar.index') }}?tab=' + activeTab" class="crm-btn-secondary h-[40px] sm:h-[38px] plain-link">
                            {{ __('Reset') }}
                        </a>
                    </div>
                </form>
            </div>

            {{-- Task Groups Renderer (Overall Tasks & My Tasks) --}}
            @if(!$isWorker)
                <div x-show="activeTab === 'overall_tasks'">
                    @include('calendar.partials.task-group-list', [
                        'groupList'      => $overallTasksGrouped,
                        'tabName'        => 'overall_tasks',
                        'canManageTasks' => $canManageTasks,
                        'isAdmin'        => !empty($isAdmin),
                        'isWorker'       => false,
                        'hasTaskFilters' => collect($filters)->filter()->isNotEmpty(),
                    ])
                </div>
            @endif

            <div x-show="activeTab === 'my_tasks'">
                @include('calendar.partials.task-group-list', [
                    'groupList'      => $myTasksGrouped,
                    'tabName'        => 'my_tasks',
                    'canManageTasks' => $canManageTasks,
                    'isAdmin'        => !empty($isAdmin),
                    'isWorker'       => $isWorker,
                    'hasTaskFilters' => collect($filters)->filter()->isNotEmpty(),
                ])
            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════
             MODALS: REJECT TASK (REASON REQUIRED)
             ══════════════════════════════════════════════════════════════ --}}
        <div x-show="rejectModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="rejectModalOpen = false"
                 class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] shadow-2xl w-full max-w-md overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--card-border)] flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">{{ __('Reject Task & Return to Admin') }}</h3>
                    <x-close-button @click="rejectModalOpen = false" />
                </div>

                <form :action="'/calendar/tasks/' + (activeRejectTask ? activeRejectTask.id : '') + '/reject'" method="POST" class="p-6 space-y-4">
                    @csrf

                    <div>
                        <div class="text-xs font-semibold text-[var(--text-muted)] mb-1">{{ __('Task Title') }}</div>
                        <div class="text-sm font-bold text-[var(--text-main)]" x-text="activeRejectTask ? activeRejectTask.title : ''"></div>
                    </div>

                    <div>
                        <label for="rejection_reason" class="block text-xs font-bold text-[var(--text-main)] mb-1.5">
                            {{ __('Reason for Rejection') }} <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="rejection_reason"
                                  name="rejection_reason"
                                  rows="3"
                                  required
                                  minlength="3"
                                  placeholder="{{ __('Provide clear reason (e.g. Schedule conflict with another installation, tool missing, medical leave)...') }}"
                                  class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-3 focus:outline-none focus:border-rose-500"></textarea>
                        <p class="text-[11px] text-[var(--text-muted)] mt-1">{{ __('This reason will be logged and the task will be sent back to the administrator for reassignment.') }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" @click="rejectModalOpen = false" class="crm-btn-secondary cursor-pointer">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="btn-md px-4 py-2 rounded-[6px] bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                            {{ __('Confirm Rejection & Return') }}
                        </button>
                    </div>
                </form>

            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════
             MODALS: ADMIN REASSIGN TASK
             ══════════════════════════════════════════════════════════════ --}}
        @if($canManageTasks)
            <div x-show="reassignModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="reassignModalOpen = false"
                     class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] shadow-2xl w-full max-w-md overflow-hidden">

                    <div class="px-6 py-4 border-b border-[var(--card-border)] flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[var(--text-main)]">{{ __('Assign / Reassign Task') }}</h3>
                        <x-close-button @click="reassignModalOpen = false" />
                    </div>

                    <form :action="'/calendar/tasks/' + (activeReassignTask ? activeReassignTask.id : '') + '/assign'" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <div class="text-xs font-semibold text-[var(--text-muted)] mb-0.5">{{ __('Task') }}</div>
                            <div class="text-sm font-bold text-[var(--text-main)]" x-text="activeReassignTask ? activeReassignTask.title : ''"></div>
                        </div>

                        <template x-if="activeReassignTask && activeReassignTask.rejection_reason">
                            <div class="p-3 rounded-[6px] bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-200">
                                <span class="font-bold">{{ __('Previous Rejection Reason:') }}</span>
                                <p class="mt-0.5 italic" x-text="activeReassignTask.rejection_reason"></p>
                            </div>
                        </template>

                        <div>
                            <label for="assignee_select" class="block text-xs font-bold text-[var(--text-main)] mb-1">
                                {{ __('Assignee (Technician, Employee, Worker)') }}
                            </label>
                            <select id="assignee_select" name="assigned_to" required
                                    class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                <option value="">-- Choose Assignee --</option>
                                @foreach($assignees as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ ucfirst($u->role) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="shift_select" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Shift') }}</label>
                            <select id="shift_select" name="shift"
                                    class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                @foreach($shifts as $k => $label)
                                    <option value="{{ $k }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="loc_input" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Location') }}</label>
                            <input id="loc_input" type="text" name="location" :value="activeReassignTask ? activeReassignTask.location : ''" placeholder="Site location / work floor..."
                                   class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button type="button" @click="reassignModalOpen = false" class="crm-btn-secondary cursor-pointer">
                                {{ __('Cancel') }}
                            </button>
                            <button type="submit" class="crm-btn-primary cursor-pointer">
                                {{ __('Save Assignment') }}
                            </button>
                        </div>
                    </form>

                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════
                 MODALS: ADMIN CREATE TASK
                 ══════════════════════════════════════════════════════════════ --}}
            <div x-show="openCreateTaskModal"
                 x-cloak
                 class="fixed inset-0 z-50 overflow-y-auto flex items-start sm:items-center justify-center p-4 sm:p-6 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="openCreateTaskModal = false"
                     class="bg-[var(--card-bg)] rounded-xl border border-[var(--card-border)] shadow-2xl w-full max-w-2xl overflow-visible my-auto">

                    <div class="px-6 py-4 border-b border-[var(--card-border)] flex items-center justify-between bg-[var(--card-bg)] rounded-t-xl">
                        <h3 class="text-base font-bold text-[var(--text-main)]">{{ __('Create Company Task') }}</h3>
                        <x-close-button @click="openCreateTaskModal = false" />
                    </div>

                    <form action="{{ route('calendar.tasks.store') }}" method="POST" class="p-6 sm:p-7 space-y-5" x-data="formSteps">
                        @csrf
                        <x-form-stepper :steps="['Task', 'Schedule', 'Who & where']" />

                        <div data-step x-show="step === 1" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">
                                    {{ __('Project') }} <span class="text-rose-500">*</span>
                                </label>
                                <select aria-label="Project" name="project_id" required class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                    <option value="">-- Choose Associated Project --</option>
                                    @foreach($projects as $p)
                                        <option value="{{ $p->id }}">{{ $p->title }} ({{ $p->company_name ?? 'Client' }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">
                                        {{ __('Work Title') }} <span class="text-rose-500">*</span>
                                    </label>
                                    <input aria-label="Work Title" type="text" name="title" required placeholder="e.g. Cat6 Cabling & Conduit Routing on 2nd Floor"
                                           class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Category / Phase') }}</label>
                                    <input aria-label="Category / Phase" type="text" name="phase_name" placeholder="e.g. Cabling, Installation, NVR Setup, Testing..."
                                           class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Work Description / Instructions') }}</label>
                                <textarea aria-label="Work Description / Instructions" name="description" rows="3" placeholder="Specific technical guidelines, tools required, or scope details..."
                                          class="w-full text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2.5"></textarea>
                            </div>
                        </div>

                        <div data-step x-show="step === 2" x-cloak class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Start Date') }}</label>
                                    <input aria-label="Start Date" type="date" name="start_date" value="{{ now()->format('Y-m-d') }}"
                                           class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Due Date') }}</label>
                                    <input aria-label="Due Date" type="date" name="due_date" value="{{ now()->format('Y-m-d') }}"
                                           class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Priority') }}</label>
                                    <select aria-label="Priority" name="priority" class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Status') }}</label>
                                    <select aria-label="Status" name="status" class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                        <option value="pending" selected>Pending</option>
                                        <option value="in_progress">In Progress</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Estimated Hours') }}</label>
                                    <input aria-label="Estimated Hours" type="number" step="0.5" name="estimated_hours" value="4.0"
                                           class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                </div>
                            </div>
                        </div>

                        <div data-step x-show="step === 3" x-cloak class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Assignee') }}</label>
                                    <select aria-label="Assignee" name="assigned_to" class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                        <option value="">-- Unassigned --</option>
                                        @foreach($assignees as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ ucfirst($u->role) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Shift') }}</label>
                                    <select aria-label="Shift" name="shift" class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                                        @foreach($shifts as $k => $label)
                                            <option value="{{ $k }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[var(--text-main)] mb-1.5">{{ __('Location / Site Address') }}</label>
                                <input aria-label="Location / Site Address" type="text" name="location" placeholder="e.g. Server Room, Ground Floor, Main Block"
                                       class="w-full min-h-[42px] text-sm rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] px-3 py-2">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[var(--card-border)]">
                            <button type="button" @click="openCreateTaskModal = false" class="crm-btn-secondary cursor-pointer">
                                {{ __('Cancel') }}
                            </button>
                            <x-form-step-buttons />
                            <template x-if="isLast()">
                                <button type="submit" class="crm-btn-primary cursor-pointer">
                                    {{ __('Create & Dispatch Task') }}
                                </button>
                            </template>
                        </div>
                    </form>

                </div>
            </div>
        @endif

        @if(!empty($isAdmin))
            {{-- ══════════════════════════════════════════════════════════════
                 ADMIN ONLY: VIEW SCHEDULED TASK MODAL
                 ══════════════════════════════════════════════════════════════ --}}
            <div x-show="viewTaskModalOpen"
                 x-cloak
                 @keydown.window.escape="closeViewTaskModal()"
                 class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="closeViewTaskModal()"
                     class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] shadow-2xl w-full max-w-2xl max-h-[85vh] sm:max-h-[90vh] overflow-y-auto">

                    <div class="px-6 py-4 border-b border-[var(--card-border)] flex items-center justify-between sticky top-0 bg-[var(--card-bg)] z-10">
                        <h3 class="text-sm font-bold text-[var(--text-main)]">{{ __('Task Details') }}</h3>
                        <x-close-button @click="closeViewTaskModal()" />
                    </div>

                    <div class="p-6 space-y-5" x-show="activeViewTask">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-[4px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-[var(--text-main)] text-[11px] font-bold"
                                      x-text="activeViewTask && activeViewTask.phase_name ? activeViewTask.phase_name : @js(__('General'))"></span>
                                <span class="px-2 py-0.5 rounded-[4px] border border-[var(--card-border)] bg-[var(--card-bg)] text-[var(--text-muted)] text-[11px] font-bold uppercase"
                                      x-text="activeViewTask && activeViewTask.priority ? formatStatus(activeViewTask.priority) : ''"></span>
                                <span class="px-2 py-0.5 rounded-[4px] border text-[11px] font-bold uppercase"
                                      :class="activeViewTask ? getStatusBadgeClasses(activeViewTask.status) : ''"
                                      x-text="activeViewTask ? formatStatus(activeViewTask.status) : ''"></span>
                                <template x-if="activeViewTask && activeViewTask.shift">
                                    <span class="px-2 py-0.5 rounded-[4px] border border-amber-200 dark:border-amber-800/70 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 text-[11px] font-semibold"
                                          x-text="activeViewTask.shift"></span>
                                </template>
                            </div>

                            <h4 class="text-base font-bold text-[var(--text-main)] leading-snug"
                                x-text="activeViewTask ? activeViewTask.title : ''"></h4>
                            <div class="text-xs text-[var(--text-muted)] flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold text-[var(--text-main)]"
                                      x-text="activeViewTask ? activeViewTask.project_name : ''"></span>
                                <template x-if="activeViewTask && activeViewTask.customer_name">
                                    <span>&bull; <span x-text="activeViewTask.customer_name"></span></span>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] space-y-1">
                                <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Schedule Window') }}</div>
                                <div class="text-[var(--text-main)] font-medium tabular-nums">
                                    <span>{{ __('Start') }}: </span>
                                    <span x-text="activeViewTask && activeViewTask.start_date ? activeViewTask.start_date : @js(__('Not set'))"></span>
                                </div>
                                <div class="text-[var(--text-main)] font-medium tabular-nums">
                                    <span>{{ __('Due') }}: </span>
                                    <span x-text="activeViewTask && activeViewTask.due_date ? activeViewTask.due_date : @js(__('No date'))"></span>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] space-y-1">
                                <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Assignment & Hours') }}</div>
                                <div class="text-[var(--text-main)] font-semibold"
                                     x-text="activeViewTask && activeViewTask.assigned_user ? activeViewTask.assigned_user.name : @js(__('Unassigned'))"></div>
                                <div class="text-[var(--text-muted)] tabular-nums">
                                    <span>{{ __('Est.') }}: </span>
                                    <span x-text="activeViewTask && activeViewTask.estimated_hours !== null && activeViewTask.estimated_hours !== '' ? Number(activeViewTask.estimated_hours).toFixed(2) + ' hrs' : '—'"></span>
                                    <template x-if="activeViewTask && activeViewTask.accepted_at">
                                        <span> &bull; {{ __('Accepted') }}: <span x-text="activeViewTask.accepted_at"></span></span>
                                    </template>
                                    <template x-if="activeViewTask && activeViewTask.completed_at">
                                        <span> &bull; {{ __('Completed') }}: <span x-text="activeViewTask.completed_at"></span></span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-xs space-y-1">
                            <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Location / Site Address') }}</div>
                            <div class="text-[var(--text-main)] font-medium"
                                 x-text="activeViewTask && activeViewTask.location ? activeViewTask.location : @js(__('Site Location'))"></div>
                        </div>

                        <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-xs space-y-1.5">
                            <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Work Description / Instructions') }}</div>
                            <p class="text-[var(--text-main)] whitespace-pre-line leading-relaxed"
                               x-text="activeViewTask && activeViewTask.description ? activeViewTask.description : @js(__('No description provided.'))"></p>
                        </div>

                        <div x-show="activeViewTask && activeViewTask.rejection_reason"
                             x-cloak
                             class="p-3.5 rounded-[6px] border border-rose-200 dark:border-rose-800/70 bg-rose-50/70 dark:bg-rose-950/30 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                            <div class="font-bold uppercase text-[11px]">
                                {{ __('Rejected Reason') }}
                                <template x-if="activeViewTask && activeViewTask.rejected_user">
                                    <span>({{ __('By') }} <span x-text="activeViewTask.rejected_user.name"></span>)</span>
                                </template>
                            </div>
                            <p class="whitespace-pre-line" x-text="activeViewTask ? activeViewTask.rejection_reason : ''"></p>
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-[var(--card-border)] bg-[var(--surface-subtle)] flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <form :action="'/calendar/tasks/' + (activeViewTask ? activeViewTask.id : '')"
                                  method="POST"
                                  data-confirm="{{ __('Delete this scheduled task permanently?') }}"
                                  class="inline-flex">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="redirect_tab" :value="activeTab">
                                <input type="hidden" name="redirect_month" :value="currentMonth">
                                <button type="submit" class="btn-submit crm-btn-danger">
                                    <span>{{ __('Delete') }}</span>
                                </button>
                            </form>

                            <template x-if="activeViewTask && activeViewTask.project_id">
                                <a :href="'/projects/' + activeViewTask.project_id + '?tab=tasks'"
                                   class="crm-btn-secondary plain-link">
                                    <span>{{ __('Open Project') }}</span>
                                </a>
                            </template>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="closeViewTaskModal()" class="crm-btn-secondary cursor-pointer">
                                {{ __('Close') }}
                            </button>
                            <button type="button" @click="editFromViewModal()" class="crm-btn-primary cursor-pointer">
                                {{ __('Edit Task') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════
                 ADMIN ONLY: EDIT SCHEDULED TASK MODAL
                 ══════════════════════════════════════════════════════════════ --}}
            <div x-show="editTaskModalOpen"
                 x-cloak
                 @keydown.window.escape="closeEditTaskModal()"
                 class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="closeEditTaskModal()"
                     class="bg-[var(--card-bg)] rounded-lg border border-[var(--card-border)] shadow-2xl w-full max-w-lg max-h-[85vh] sm:max-h-[90vh] overflow-y-auto">

                    <div class="px-6 py-4 border-b border-[var(--card-border)] flex items-center justify-between sticky top-0 bg-[var(--card-bg)] z-10">
                        <h3 class="text-sm font-bold text-[var(--text-main)]">{{ __('Edit Scheduled Task') }}</h3>
                        <x-close-button @click="closeEditTaskModal()" />
                    </div>

                    <form :action="'/calendar/tasks/' + (activeEditTask ? activeEditTask.id : '')"
                          method="POST"
                          class="p-6 space-y-4"
                          x-data="formSteps"
                          @reset-edit-form-steps.window="step = 1">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="redirect_tab" :value="activeTab">
                        <input type="hidden" name="redirect_month" :value="currentMonth">

                        <x-form-stepper :steps="['Task', 'Schedule', 'Who & where']" />

                        <div data-step x-show="step === 1" class="space-y-4">
                            <div>
                                <label for="edit_task_project_id" class="block text-xs font-bold text-[var(--text-main)] mb-1">
                                    {{ __('Project') }} <span class="text-rose-500">*</span>
                                </label>
                                <select id="edit_task_project_id" aria-label="Project" name="project_id" required
                                        class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                    <option value="">-- Choose Associated Project --</option>
                                    @foreach($projects as $p)
                                        <option value="{{ $p->id }}">{{ $p->title }} ({{ $p->company_name ?? 'Client' }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="edit_task_title" class="block text-xs font-bold text-[var(--text-main)] mb-1">
                                    {{ __('Work Title') }} <span class="text-rose-500">*</span>
                                </label>
                                <input id="edit_task_title" aria-label="Work Title" type="text" name="title" required
                                       placeholder="e.g. Cat6 Cabling & Conduit Routing on 2nd Floor"
                                       class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                            </div>

                            <div>
                                <label for="edit_task_phase_name" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Category / Phase') }}</label>
                                <input id="edit_task_phase_name" aria-label="Category / Phase" type="text" name="phase_name"
                                       placeholder="e.g. Cabling, Installation, NVR Setup, Testing..."
                                       class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                            </div>

                            <div>
                                <label for="edit_task_description" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Work Description / Instructions') }}</label>
                                <textarea id="edit_task_description" aria-label="Work Description / Instructions" name="description" rows="2"
                                          placeholder="Specific technical guidelines, tools required, or scope details..."
                                          class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5"></textarea>
                            </div>
                        </div>

                        <div data-step x-show="step === 2" x-cloak class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_task_start_date" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Start Date') }}</label>
                                    <input id="edit_task_start_date" aria-label="Start Date" type="date" name="start_date"
                                           class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                </div>
                                <div>
                                    <label for="edit_task_due_date" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Due Date') }}</label>
                                    <input id="edit_task_due_date" aria-label="Due Date" type="date" name="due_date"
                                           class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_task_priority" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Priority') }}</label>
                                    <select id="edit_task_priority" aria-label="Priority" name="priority" required
                                            class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                        <option value="low">{{ __('Low') }}</option>
                                        <option value="medium">{{ __('Medium') }}</option>
                                        <option value="high">{{ __('High') }}</option>
                                        <option value="urgent">{{ __('Urgent') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="edit_task_status" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Status') }}</label>
                                    <select id="edit_task_status" aria-label="Status" name="status" required
                                            class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                        @foreach($statuses as $k => $label)
                                            <option value="{{ $k }}">{{ __($label) }}</option>
                                        @endforeach
                                        @if(!array_key_exists('rejected', $statuses))
                                            <option value="rejected">{{ __('Rejected') }}</option>
                                        @endif
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="edit_task_estimated_hours" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Estimated Hours') }}</label>
                                <input id="edit_task_estimated_hours" aria-label="Estimated Hours" type="number" step="0.5" min="0" max="999" name="estimated_hours"
                                       class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                            </div>
                        </div>

                        <div data-step x-show="step === 3" x-cloak class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_task_assigned_to" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Assignee') }}</label>
                                    <select id="edit_task_assigned_to" aria-label="Assignee" name="assigned_to"
                                            class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                        <option value="">-- Unassigned --</option>
                                        @foreach($assignees as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ ucfirst($u->role) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="edit_task_shift" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Shift') }}</label>
                                    <select id="edit_task_shift" aria-label="Shift" name="shift"
                                            class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                                        @foreach($shifts as $k => $label)
                                            <option value="{{ $k }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="edit_task_location" class="block text-xs font-bold text-[var(--text-main)] mb-1">{{ __('Location / Site Address') }}</label>
                                <input id="edit_task_location" aria-label="Location / Site Address" type="text" name="location"
                                       placeholder="e.g. Server Room, Ground Floor, Main Block"
                                       class="w-full text-xs rounded-[6px] border border-[var(--input-border)] bg-[var(--card-bg)] dark:bg-[#0b132b] text-[var(--text-main)] p-2.5">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[var(--card-border)]">
                            <button type="button" @click="closeEditTaskModal()" class="crm-btn-secondary cursor-pointer">
                                {{ __('Cancel') }}
                            </button>
                            <x-form-step-buttons />
                            <template x-if="isLast()">
                                <button type="submit" class="crm-btn-primary cursor-pointer">
                                    {{ __('Save Changes') }}
                                </button>
                            </template>
                        </div>
                    </form>

                </div>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════
             EVENT DETAILS SLIDE-OVER DRAWER
             ══════════════════════════════════════════════════════════════ --}}
        <div x-show="drawerOpen"
             x-cloak
             class="fixed inset-0 z-50 flex justify-end bg-slate-900/45 backdrop-blur-2xs"
             @keydown.window.escape="closeDrawer()">

            <div @click.away="closeDrawer()"
                 class="w-full max-w-md bg-[var(--card-bg)] h-full shadow-2xl border-l border-[var(--card-border)] flex flex-col justify-between">

                <div class="px-5 py-4 border-b border-[var(--card-border)] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded-[4px] border text-[11px] font-bold uppercase tracking-wider truncate"
                              :class="selectedEvent ? getEventChipClasses(selectedEvent) : ''"
                              x-text="selectedEvent ? selectedEvent.badge : ''"></span>
                        <span class="px-2 py-0.5 rounded-[4px] border text-[10px] font-bold uppercase"
                              :class="selectedEvent ? getStatusBadgeClasses(selectedEvent.status) : ''"
                              x-text="selectedEvent ? formatStatus(selectedEvent.status) : ''"></span>
                    </div>
                    <x-close-button @click="closeDrawer()" />
                </div>

                <div class="p-5 space-y-4 overflow-y-auto flex-1" x-show="selectedEvent">
                    <div>
                        <h4 class="text-base font-bold text-[var(--text-main)] leading-snug" x-text="selectedEvent ? selectedEvent.title : ''"></h4>
                        <div class="text-xs text-[var(--text-muted)] mt-1.5 flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-[var(--text-main)] tabular-nums" x-text="selectedEvent ? selectedEvent.date : ''"></span>
                            <span>&bull;</span>
                            <span x-text="selectedEvent ? selectedEvent.time : ''"></span>
                            <template x-if="selectedEvent && selectedEvent.hours">
                                <span>&bull; <span class="tabular-nums font-medium" x-text="selectedEvent.hours + ' hrs'"></span></span>
                            </template>
                        </div>
                    </div>

                    {{-- Assigned Technician / Team Member (Hidden for workers if redacted) --}}
                    <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-xs flex items-center justify-between gap-3"
                         x-show="selectedEvent && selectedEvent.tech && !isWorker">
                        <div>
                            <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Assigned To') }}</div>
                            <div class="font-semibold text-[var(--text-main)] text-sm mt-0.5" x-text="selectedEvent ? selectedEvent.tech : ''"></div>
                        </div>
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs text-white shrink-0"
                             style="background-color: var(--crm-accent, #2563eb);"
                             x-text="selectedEvent && selectedEvent.tech ? selectedEvent.tech.charAt(0).toUpperCase() : ''">
                        </div>
                    </div>

                    {{-- Customer details (HIDDEN for workers) --}}
                    <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-xs space-y-1.5"
                         x-show="selectedEvent && selectedEvent.customer && selectedEvent.customer !== '—' && !isWorker">
                        <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Client Information') }}</div>
                        <div class="font-bold text-[var(--text-main)] text-sm" x-text="selectedEvent ? selectedEvent.customer : ''"></div>
                        <div class="text-[var(--text-muted)] tabular-nums" x-show="selectedEvent && selectedEvent.phone && selectedEvent.phone !== '—'" x-text="selectedEvent ? selectedEvent.phone : ''"></div>
                    </div>

                    {{-- Location / Site Address --}}
                    <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-xs space-y-1.5" x-show="selectedEvent && selectedEvent.address && selectedEvent.address !== '—'">
                        <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Site Location') }}</div>
                        <div class="text-[var(--text-main)] font-medium leading-relaxed" x-text="selectedEvent ? selectedEvent.address : ''"></div>
                    </div>

                    {{-- Notes / Work Scope --}}
                    <div class="p-3.5 rounded-[6px] border border-[var(--card-border)] bg-[var(--surface-subtle)] text-xs space-y-1.5" x-show="selectedEvent && selectedEvent.notes">
                        <div class="font-bold text-[var(--text-muted)] uppercase text-[11px]">{{ __('Work Scope & Notes') }}</div>
                        <p class="text-[var(--text-main)] whitespace-pre-line leading-relaxed" x-text="selectedEvent ? selectedEvent.notes : ''"></p>
                    </div>
                </div>

                <div class="p-4 border-t border-[var(--card-border)] bg-[var(--surface-subtle)] flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="closeDrawer()" class="crm-btn-secondary cursor-pointer">
                            {{ __('Close') }}
                        </button>
                        @if(!empty($isAdmin))
                            <template x-if="selectedEvent && selectedEvent.type === 'task' && selectedEvent.task">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button"
                                            @click="const t = selectedEvent.task; closeDrawer(); openViewTaskModal(t);"
                                            class="crm-btn-secondary cursor-pointer">
                                        {{ __('View') }}
                                    </button>
                                    <button type="button"
                                            @click="const t = selectedEvent.task; closeDrawer(); openEditTaskModal(t);"
                                            class="crm-btn-secondary cursor-pointer">
                                        {{ __('Edit') }}
                                    </button>
                                    <form :action="'/calendar/tasks/' + selectedEvent.task.id"
                                          method="POST"
                                          data-confirm="{{ __('Delete this scheduled task permanently?') }}"
                                          class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_tab" :value="activeTab">
                                        <input type="hidden" name="redirect_month" :value="currentMonth">
                                        <button type="submit" class="btn-submit crm-btn-danger">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                </div>
                            </template>
                        @endif
                    </div>
                    <template x-if="selectedEvent && selectedEvent.url">
                        <a :href="selectedEvent.url" class="crm-btn-primary plain-link">
                            <span>{{ __('Open Details') }}</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </template>
                </div>

            </div>
        </div>

    </div>

    {{-- Alpine.js Application Logic --}}
    <script>
        function calendarHubApp(config) {
            return {
                activeTab: config ? config.activeTab : 'overall_calendar',
                isAdmin: config ? Boolean(config.isAdmin) : false,
                isWorker: config ? config.isWorker : false,
                canManageTasks: config ? config.canManageTasks : false,
                currentUserId: config ? config.currentUserId : null,
                eventsUrl: config ? config.eventsUrl : '/calendar/events',
                locale: config ? config.locale : 'en',

                currentMonth: config ? config.initialMonth : '{{ now()->format("Y-m") }}',
                todayDate: config ? config.todayDate : '{{ now()->format("Y-m-d") }}',
                currentDate: config ? config.todayDate : '{{ now()->format("Y-m-d") }}',
                selectedDate: config ? config.todayDate : '{{ now()->format("Y-m-d") }}',

                overallEvents: (config && config.overallEvents) ? config.overallEvents : [],
                myEvents: (config && config.myEvents) ? config.myEvents : [],
                events: (config && config.initialEvents) ? config.initialEvents : [],
                technicians: (config && config.technicians) ? config.technicians : [],
                loadedMonths: {},
                isLoadingEvents: false,

                currentView: 'month',
                filterCategory: 'all',
                filterTech: 'all',
                filterStatus: 'all',
                searchQuery: '',

                monthTitle: '',
                calendarDays: [],
                activeWeekDays: [],
                filteredEventsList: [],
                todayEvents: [],
                selectedDayEvents: [],
                groupedAgendaEvents: [],

                eventStyles: {
                    task:   { dot: 'bg-blue-600',    accent: 'border-l-blue-600',    chip: 'border-l-blue-600 bg-blue-50 dark:bg-blue-950/60 text-blue-900 dark:text-blue-200 border-blue-200/70 dark:border-blue-800/70' },
                    survey: { dot: 'bg-amber-500',   accent: 'border-l-amber-500',   chip: 'border-l-amber-500 bg-amber-50 dark:bg-amber-950/60 text-amber-900 dark:text-amber-200 border-amber-200/70 dark:border-amber-800/70' },
                    job:    { dot: 'bg-emerald-500', accent: 'border-l-emerald-500', chip: 'border-l-emerald-500 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-900 dark:text-emerald-200 border-emerald-200/70 dark:border-emerald-800/70' },
                    amc:    { dot: 'bg-slate-600',   accent: 'border-l-slate-600',   chip: 'border-l-slate-600 bg-slate-100 dark:bg-slate-800/80 text-slate-800 dark:text-slate-200 border-slate-300/80 dark:border-slate-700' },
                    ticket: { dot: 'bg-rose-500',    accent: 'border-l-rose-600',    chip: 'border-l-rose-600 bg-rose-50 dark:bg-rose-950/60 text-rose-900 dark:text-rose-200 border-rose-200/70 dark:border-rose-800/70' },
                    default:{ dot: 'bg-slate-400',   accent: 'border-l-slate-400',   chip: 'border-l-slate-400 bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border-slate-200 dark:border-slate-700' },
                },

                legendTypes: [
                    { key: 'task',   label: @js(__('Tasks')),   dotClass: 'bg-blue-600' },
                    { key: 'survey', label: @js(__('Surveys')), dotClass: 'bg-amber-500' },
                    { key: 'job',    label: @js(__('Jobs')),    dotClass: 'bg-emerald-500' },
                    { key: 'amc',    label: @js(__('AMC')),     dotClass: 'bg-slate-600' },
                    { key: 'ticket', label: @js(__('Tickets')), dotClass: 'bg-rose-500' },
                ],

                drawerOpen: false,
                selectedEvent: null,

                // Task Modals
                openCreateTaskModal: false,
                viewTaskModalOpen: false,
                activeViewTask: null,
                editTaskModalOpen: false,
                activeEditTask: null,
                reassignModalOpen: false,
                activeReassignTask: null,
                rejectModalOpen: false,
                activeRejectTask: null,

                init() {
                    if (this.currentMonth) {
                        this.loadedMonths[this.currentMonth] = true;
                    }
                    this.updateEventsForCurrentTab();
                    this.recalculateAll();
                    this.$watch('filterCategory', () => this.filterEvents());
                    this.$watch('filterTech', () => this.filterEvents());
                    this.$watch('filterStatus', () => this.filterEvents());
                    this.$watch('searchQuery', () => this.filterEvents());
                    this.$watch('selectedDate', () => this.updateSelectedDayEvents());
                },

                get selectedDateLabel() {
                    if (!this.selectedDate) return '';
                    const d = new Date(this.selectedDate + 'T00:00:00');
                    const lang = this.locale === 'ta' ? 'ta-IN' : 'en-US';
                    return d.toLocaleDateString(lang, { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
                },

                switchTab(tab) {
                    if (this.isWorker && (tab === 'overall_calendar' || tab === 'overall_tasks')) {
                        return;
                    }
                    this.activeTab = tab;
                    if (tab === 'my_calendar') {
                        this.filterTech = 'all';
                    }
                    this.updateEventsForCurrentTab();
                    this.recalculateAll();
                    this.syncToolbarSelects();

                    if (window.history.replaceState) {
                        const url = new URL(window.location);
                        url.searchParams.set('tab', tab);
                        window.history.replaceState({}, '', url);
                    }
                },

                setView(view) {
                    this.currentView = view;
                    if (view === 'week') {
                        const anchor = this.selectedDate || this.currentDate || this.todayDate;
                        if (anchor && anchor.slice(0, 7) === this.currentMonth) {
                            this.currentDate = anchor;
                        } else {
                            this.currentDate = this.currentMonth + '-01';
                        }
                        this.updateActiveWeekDays();
                    }
                },

                updateEventsForCurrentTab() {
                    if (this.activeTab === 'my_calendar' || this.activeTab === 'my_tasks' || this.isWorker) {
                        this.events = this.myEvents;
                    } else {
                        this.events = this.overallEvents;
                    }
                },

                recalculateAll() {
                    this.updateMonthTitle();
                    this.updateCalendarDays();
                    this.updateActiveWeekDays();
                    this.filterEvents();
                    this.todayEvents = this.events.filter(e => e.date === this.todayDate);
                    this.updateSelectedDayEvents();
                },

                updateMonthTitle() {
                    if (!this.currentMonth) return;
                    const parts = this.currentMonth.split('-');
                    const date = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
                    const lang = this.locale === 'ta' ? 'ta-IN' : 'en-US';
                    this.monthTitle = date.toLocaleDateString(lang, { month: 'long', year: 'numeric' });
                },

                updateCalendarDays() {
                    if (!this.currentMonth) return;
                    const parts = this.currentMonth.split('-');
                    const year = parseInt(parts[0], 10);
                    const month = parseInt(parts[1], 10) - 1;

                    const firstDayOfMonth = new Date(year, month, 1);
                    const startDayOffset = (firstDayOfMonth.getDay() + 6) % 7;
                    const daysInMonth = new Date(year, month + 1, 0).getDate();
                    const totalCells = (startDayOffset + daysInMonth) > 35 ? 42 : 35;

                    const days = [];
                    const startDate = new Date(year, month, 1 - startDayOffset);
                    const lang = this.locale === 'ta' ? 'ta-IN' : 'en-US';

                    for (let i = 0; i < totalCells; i++) {
                        const cellDate = new Date(startDate);
                        cellDate.setDate(startDate.getDate() + i);

                        const y = cellDate.getFullYear();
                        const m = String(cellDate.getMonth() + 1).padStart(2, '0');
                        const d = String(cellDate.getDate()).padStart(2, '0');
                        const dateStr = `${y}-${m}-${d}`;

                        days.push({
                            date: dateStr,
                            dayNumber: cellDate.getDate(),
                            isCurrentMonth: cellDate.getMonth() === month,
                            isToday: dateStr === this.todayDate,
                            dayName: cellDate.toLocaleDateString(lang, { weekday: 'short' }),
                        });
                    }

                    this.calendarDays = days;
                },

                updateActiveWeekDays() {
                    const anchorStr = this.currentDate || this.todayDate;
                    const baseDate = new Date(anchorStr + 'T00:00:00');
                    const dayOffset = (baseDate.getDay() + 6) % 7;
                    const monday = new Date(baseDate);
                    monday.setDate(baseDate.getDate() - dayOffset);
                    const lang = this.locale === 'ta' ? 'ta-IN' : 'en-US';

                    const days = [];
                    for (let i = 0; i < 7; i++) {
                        const d = new Date(monday);
                        d.setDate(monday.getDate() + i);

                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const dayNum = String(d.getDate()).padStart(2, '0');
                        const dateStr = `${y}-${m}-${dayNum}`;

                        days.push({
                            date: dateStr,
                            dayNumber: d.getDate(),
                            dayName: d.toLocaleDateString(lang, { weekday: 'short' }),
                            formattedDate: d.toLocaleDateString(lang, { day: 'numeric', month: 'short' }),
                            isToday: dateStr === this.todayDate,
                        });
                    }
                    this.activeWeekDays = days;
                },

                get weekRangeText() {
                    if (!this.activeWeekDays || !this.activeWeekDays.length) return '';
                    return this.activeWeekDays[0].formattedDate + ' — ' + this.activeWeekDays[6].formattedDate;
                },

                filterEvents() {
                    this.filteredEventsList = this.events.filter(e => {
                        if (this.filterCategory && this.filterCategory !== 'all' && e.type !== this.filterCategory) {
                            return false;
                        }

                        if (this.activeTab === 'overall_calendar' && this.filterTech && this.filterTech !== 'all') {
                            if (String(e.tech_id) !== String(this.filterTech) && String(e.assigned_to) !== String(this.filterTech)) {
                                return false;
                            }
                        }

                        if (this.filterStatus && this.filterStatus !== 'all') {
                            if (this.filterStatus === 'pending' && !['pending', 'scheduled', 'assigned', 'open', 'new'].includes(e.status)) return false;
                            if (this.filterStatus === 'in_progress' && !['in_progress', 'working', 'dispatched'].includes(e.status)) return false;
                            if (this.filterStatus === 'completed' && !['completed', 'resolved', 'closed'].includes(e.status)) return false;
                            if (this.filterStatus === 'rejected' && e.status !== 'rejected') return false;
                        }

                        if (this.searchQuery.trim() !== '') {
                            const q = this.searchQuery.toLowerCase();
                            const match = (e.title && e.title.toLowerCase().includes(q)) ||
                                          (e.customer && e.customer.toLowerCase().includes(q)) ||
                                          (e.address && e.address.toLowerCase().includes(q)) ||
                                          (e.tech && e.tech.toLowerCase().includes(q)) ||
                                          (e.badge && e.badge.toLowerCase().includes(q));
                            if (!match) return false;
                        }

                        return true;
                    });

                    this.updateSelectedDayEvents();
                    this.buildAgendaGroups();
                },

                updateSelectedDayEvents() {
                    if (!this.selectedDate) {
                        this.selectedDayEvents = [];
                        return;
                    }
                    this.selectedDayEvents = (this.filteredEventsList || []).filter(e => e.date === this.selectedDate);
                },

                buildAgendaGroups() {
                    const groupsMap = {};
                    const lang = this.locale === 'ta' ? 'ta-IN' : 'en-US';
                    const sorted = [...(this.filteredEventsList || [])].sort((a, b) => (a.date || '').localeCompare(b.date || ''));

                    sorted.forEach(ev => {
                        if (!ev.date) return;
                        if (!groupsMap[ev.date]) {
                            const d = new Date(ev.date + 'T00:00:00');
                            groupsMap[ev.date] = {
                                date: ev.date,
                                isToday: ev.date === this.todayDate,
                                label: d.toLocaleDateString(lang, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }),
                                items: [],
                            };
                        }
                        groupsMap[ev.date].items.push(ev);
                    });

                    this.groupedAgendaEvents = Object.values(groupsMap);
                },

                hasActiveCalendarFilters() {
                    return this.searchQuery.trim() !== '' ||
                        (this.filterCategory && this.filterCategory !== 'all') ||
                        (this.filterTech && this.filterTech !== 'all') ||
                        (this.filterStatus && this.filterStatus !== 'all');
                },

                resetCalendarFilters() {
                    this.searchQuery = '';
                    this.filterCategory = 'all';
                    this.filterTech = 'all';
                    this.filterStatus = 'all';
                    this.syncToolbarSelects();
                },

                toggleCategoryQuickFilter(typeKey) {
                    this.filterCategory = this.filterCategory === typeKey ? 'all' : typeKey;
                    this.syncToolbarSelects();
                },

                syncToolbarSelects() {
                    this.$nextTick(() => {
                        document.querySelectorAll('.crm-cal-toolbar select').forEach(sel => {
                            sel.dispatchEvent(new Event('change'));
                        });
                    });
                },

                getDayEvents(dateStr) {
                    if (!this.filteredEventsList) return [];
                    return this.filteredEventsList.filter(e => e.date === dateStr);
                },

                getEventStyle(event) {
                    const key = event && event.type ? event.type : 'default';
                    return this.eventStyles[key] || this.eventStyles.default;
                },

                getEventChipClasses(event) {
                    return this.getEventStyle(event).chip;
                },

                getEventBorderAccent(event) {
                    return this.getEventStyle(event).accent;
                },

                getEventDotColor(event) {
                    return this.getEventStyle(event).dot;
                },

                getStatusBadgeClasses(status) {
                    if (['completed', 'resolved', 'closed'].includes(status)) {
                        return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800';
                    }
                    if (['in_progress', 'working', 'dispatched'].includes(status)) {
                        return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800';
                    }
                    if (status === 'rejected') {
                        return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800';
                    }
                    return 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
                },

                formatStatus(status) {
                    if (!status) return '';
                    return String(status)
                        .replace(/_/g, ' ')
                        .replace(/\b\w/g, (c) => c.toUpperCase());
                },

                async ensureMonthEventsLoaded(monthKey) {
                    if (!monthKey || this.loadedMonths[monthKey] || !this.eventsUrl) return;
                    const parts = monthKey.split('-');
                    const year = parseInt(parts[0], 10);
                    const month = parseInt(parts[1], 10) - 1;
                    const start = new Date(year, month, 1);
                    start.setDate(start.getDate() - 7);
                    const end = new Date(year, month + 1, 0);
                    end.setDate(end.getDate() + 7);
                    const fmt = (dt) => `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;

                    this.isLoadingEvents = true;
                    try {
                        const res = await fetch(`${this.eventsUrl}?start=${fmt(start)}&end=${fmt(end)}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (res.ok) {
                            const fetched = await res.json();
                            this.loadedMonths[monthKey] = true;
                            if (Array.isArray(fetched) && fetched.length > 0) {
                                const existingIds = new Set(this.overallEvents.map(e => e.id));
                                const newOnes = fetched.filter(e => !existingIds.has(e.id));
                                if (newOnes.length > 0) {
                                    if (this.isWorker) {
                                        const myIds = new Set(this.myEvents.map(e => e.id));
                                        this.myEvents = [...this.myEvents, ...newOnes.filter(e => !myIds.has(e.id))];
                                    } else {
                                        this.overallEvents = [...this.overallEvents, ...newOnes];
                                        const myIds = new Set(this.myEvents.map(e => e.id));
                                        const myNew = newOnes.filter(e =>
                                            !myIds.has(e.id) &&
                                            ((this.currentUserId && Number(e.assigned_to) === Number(this.currentUserId)) ||
                                             (this.currentUserId && Number(e.tech_id) === Number(this.currentUserId)))
                                        );
                                        if (myNew.length > 0) {
                                            this.myEvents = [...this.myEvents, ...myNew];
                                        }
                                    }
                                    this.updateEventsForCurrentTab();
                                    this.recalculateAll();
                                }
                            }
                        }
                    } catch (err) {
                        // Offline or transient network error; keep existing loaded events
                    } finally {
                        this.isLoadingEvents = false;
                    }
                },

                prevPeriod() {
                    if (this.currentView === 'week') {
                        const d = new Date((this.currentDate || this.todayDate) + 'T00:00:00');
                        d.setDate(d.getDate() - 7);
                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        this.currentDate = `${y}-${m}-${day}`;
                        this.selectedDate = this.currentDate;
                        this.currentMonth = `${y}-${m}`;
                        this.recalculateAll();
                        this.ensureMonthEventsLoaded(this.currentMonth);
                        return;
                    }
                    this.prevMonth();
                },

                nextPeriod() {
                    if (this.currentView === 'week') {
                        const d = new Date((this.currentDate || this.todayDate) + 'T00:00:00');
                        d.setDate(d.getDate() + 7);
                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        this.currentDate = `${y}-${m}-${day}`;
                        this.selectedDate = this.currentDate;
                        this.currentMonth = `${y}-${m}`;
                        this.recalculateAll();
                        this.ensureMonthEventsLoaded(this.currentMonth);
                        return;
                    }
                    this.nextMonth();
                },

                prevMonth() {
                    const parts = this.currentMonth.split('-');
                    let year = parseInt(parts[0], 10);
                    let month = parseInt(parts[1], 10) - 1;
                    if (month === 0) {
                        month = 12;
                        year--;
                    }
                    this.currentMonth = `${year}-${String(month).padStart(2, '0')}`;
                    this.recalculateAll();
                    this.ensureMonthEventsLoaded(this.currentMonth);
                },

                nextMonth() {
                    const parts = this.currentMonth.split('-');
                    let year = parseInt(parts[0], 10);
                    let month = parseInt(parts[1], 10) + 1;
                    if (month > 12) {
                        month = 1;
                        year++;
                    }
                    this.currentMonth = `${year}-${String(month).padStart(2, '0')}`;
                    this.recalculateAll();
                    this.ensureMonthEventsLoaded(this.currentMonth);
                },

                goToToday() {
                    const parts = this.todayDate.split('-');
                    this.currentMonth = `${parts[0]}-${parts[1]}`;
                    this.currentDate = this.todayDate;
                    this.selectedDate = this.todayDate;
                    this.recalculateAll();
                    this.ensureMonthEventsLoaded(this.currentMonth);
                },

                selectDay(dateStr, scrollToPanel = false) {
                    this.selectedDate = dateStr;
                    if (scrollToPanel && window.innerWidth < 1024) {
                        this.$nextTick(() => {
                            document.getElementById('crm-day-schedule-panel')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        });
                    }
                },

                openDrawer(event) {
                    this.selectedEvent = event;
                    this.drawerOpen = true;
                },

                closeDrawer() {
                    this.drawerOpen = false;
                },

                openDaySummary(day) {
                    this.selectDay(day.date, true);
                    const events = this.getDayEvents(day.date);
                    if (events.length === 1) {
                        this.openDrawer(events[0]);
                    }
                },

                openRejectModal(task) {
                    this.activeRejectTask = task;
                    this.rejectModalOpen = true;
                },

                @if(!empty($isAdmin))
                openViewTaskModal(task) {
                    if (!this.isAdmin || !task) return;
                    this.activeViewTask = task;
                    this.viewTaskModalOpen = true;
                },

                closeViewTaskModal() {
                    this.viewTaskModalOpen = false;
                },

                openEditTaskModal(task) {
                    if (!this.isAdmin || !task) return;
                    this.activeEditTask = task;
                    this.editTaskModalOpen = true;
                    window.dispatchEvent(new CustomEvent('reset-edit-form-steps'));
                    this.$nextTick(() => {
                        this.syncEditControl('edit_task_project_id', task.project_id ? String(task.project_id) : '');
                        this.syncEditControl('edit_task_title', task.title || '');
                        this.syncEditControl('edit_task_phase_name', task.phase_name || '');
                        this.syncEditControl('edit_task_description', task.description || '');
                        this.syncEditControl('edit_task_start_date', task.start_date || '');
                        this.syncEditControl('edit_task_due_date', task.due_date || '');
                        this.syncEditControl('edit_task_priority', task.priority || 'medium');
                        this.syncEditControl('edit_task_status', task.status || 'pending');
                        this.syncEditControl('edit_task_estimated_hours', task.estimated_hours !== null && task.estimated_hours !== undefined ? String(task.estimated_hours) : '');
                        this.syncEditControl('edit_task_assigned_to', task.assigned_to ? String(task.assigned_to) : '');
                        this.syncEditControl('edit_task_shift', task.shift_raw || task.shift || 'Day Shift');
                        this.syncEditControl('edit_task_location', task.location_raw || '');
                    });
                },

                closeEditTaskModal() {
                    this.editTaskModalOpen = false;
                },

                editFromViewModal() {
                    const task = this.activeViewTask;
                    this.viewTaskModalOpen = false;
                    this.openEditTaskModal(task);
                },

                syncEditControl(id, value) {
                    const el = document.getElementById(id);
                    if (!el) return;
                    el.value = value;
                    if (el.tagName === 'SELECT' && el.selectedIndex === -1 && el.options.length > 0) {
                        el.selectedIndex = 0;
                    }
                    el.dispatchEvent(new Event('change'));
                },
                @endif

                openReassignModal(task) {
                    this.activeReassignTask = task;
                    this.reassignModalOpen = true;
                    this.$nextTick(() => {
                        const assigneeEl = document.getElementById('assignee_select');
                        if (assigneeEl) {
                            assigneeEl.value = task && task.assigned_to ? String(task.assigned_to) : '';
                            assigneeEl.dispatchEvent(new Event('change'));
                        }
                        const shiftEl = document.getElementById('shift_select');
                        if (shiftEl && task && task.shift) {
                            shiftEl.value = task.shift;
                            shiftEl.dispatchEvent(new Event('change'));
                        }
                    });
                }
            };
        }
    </script>
</x-app-layout>
