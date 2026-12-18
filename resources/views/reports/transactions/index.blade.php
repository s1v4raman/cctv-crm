<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white font-heading tracking-tight">
                    {{ $sectionTitle }} — Transaction Report
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Financial, party, GST, and inventory transaction reports with live filtering and CSV export.
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('reports.transactions.csv', request()->all()) }}"
                       class="btn-secondary text-xs inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span>Excel Report</span>
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn-secondary text-xs inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Print</span>
                </button>
            </div>
        </div>
    </x-slot>

    <style>
        .tx-page-wrap {
            padding: 14px 14px 24px;
            max-width: 100%;
        }
        .tx-shell {
            display: flex;
            flex-direction: column;
            gap: 14px;
            align-items: stretch;
        }
        @media (min-width: 1024px) {
            .tx-shell {
                flex-direction: row;
                align-items: flex-start;
                gap: 14px;
            }
        }
        .tx-report-picker {
            position: relative;
            width: 245px;
            flex-shrink: 0;
        }
        .tx-report-dropdown {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            width: 270px;
            max-height: 420px;
            overflow-y: auto;
            z-index: 60;
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 10px;
            box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14);
            padding: 6px 0 8px;
        }
        .tx-report-chevron {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            pointer-events: auto;
            z-index: 3;
            border-radius: 5px;
        }
        .tx-report-chevron svg {
            width: 14px;
            height: 14px;
            transition: transform 0.15s ease;
        }
        html:not(.dark) .tx-report-chevron {
            color: #000000 !important;
        }
        html.dark .tx-report-chevron {
            color: #ffffff !important;
        }
        .tx-search-rel {
            position: relative;
            width: 100%;
        }
        .tx-search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 14px;
            height: 14px;
            color: #94a3b8;
            pointer-events: none;
            z-index: 2;
        }
        .tx-search-input,
        input[type="text"].tx-search-input {
            width: 100% !important;
            height: 32px !important;
            padding: 0 10px 0 34px !important;
            font-size: 12px !important;
            border: 1px solid var(--card-border, #cbd5e1) !important;
            border-radius: 7px !important;
            background: var(--card-bg, #ffffff) !important;
            color: var(--text-main, #0f172a) !important;
            box-sizing: border-box !important;
            outline: none !important;
        }
        input[type="text"].tx-search-input:focus {
            border-color: #0284c7 !important;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15) !important;
        }
        html.dark input[type="text"].tx-search-input:not([class*="bg-transparent"]):not([class*="border-0"]),
        html[data-theme="dark"] input[type="text"].tx-search-input {
            border: 1px solid #ffffff !important;
            border-color: #ffffff !important;
            color: #ffffff !important;
        }
        html.dark input[type="text"].tx-search-input::placeholder,
        html[data-theme="dark"] input[type="text"].tx-search-input::placeholder {
            color: #ffffff !important;
            opacity: 1 !important;
        }
        html.dark .tx-search-icon,
        html[data-theme="dark"] .tx-search-icon {
            color: #ffffff !important;
        }
        html:not(.dark) input[type="text"].tx-search-input:not([class*="bg-transparent"]):not([class*="border-0"]),
        html[data-theme="light"] input[type="text"].tx-search-input {
            border: 1px solid #000000 !important;
            border-color: #000000 !important;
            color: #000000 !important;
        }
        html:not(.dark) input[type="text"].tx-search-input::placeholder,
        html[data-theme="light"] input[type="text"].tx-search-input::placeholder {
            color: #000000 !important;
            opacity: 1 !important;
        }
        html:not(.dark) .tx-search-icon,
        html[data-theme="light"] .tx-search-icon {
            color: #000000 !important;
        }
        .tx-subnav {
            padding: 4px 0 8px;
        }
        .tx-group-title {
            padding: 9px 12px 3px;
            font-size: 10.5px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 0.03em;
        }
        .tx-sublink {
            display: block;
            padding: 5.5px 12px;
            font-size: 12px;
            line-height: 1.3;
            color: var(--text-main, #334155);
            border-left: 3px solid transparent;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .tx-sublink:hover {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 7%, transparent);
        }
        html.dark a.tx-sublink {
            color: #ffffff !important;
        }
        html.dark a.tx-sublink:hover {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 16%, transparent) !important;
            color: #ffffff !important;
        }
        .tx-sublink.active {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 13%, transparent);
            color: var(--crm-accent-hover, var(--crm-accent, #2563eb));
            font-weight: 600;
            border-left-color: var(--crm-accent, #2563eb);
        }
        html.dark a.tx-sublink.active {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 22%, transparent) !important;
            color: #ffffff !important;
            border-left-color: color-mix(in srgb, var(--crm-accent, #2563eb) 75%, #ffffff) !important;
        }
        .tx-workspace {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .tx-filter-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 10px;
            padding: 8px 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .tx-filter-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .tx-select-wrap {
            width: 128px;
            flex: 0 0 128px;
        }
        .tx-select-wrap.tx-select-sm {
            width: 112px;
            flex: 0 0 112px;
        }
        select.tx-pill-select {
            height: 30px !important;
            min-height: 30px !important;
            padding: 0 24px 0 10px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            color: var(--text-main, #334155) !important;
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            width: 100% !important;
            outline: none !important;
        }
        html.dark .tx-pill-select,
        html.dark .tx-date-pill {
            background: #1e293b;
            border-color: #334155;
            color: #e2e8f0;
        }
        .tx-date-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 30px;
            padding: 0 10px;
            font-size: 12px;
            color: #475569;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            flex-shrink: 0;
        }
        .tx-date-pill input[type="date"] {
            border: 0 !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            height: 26px !important;
            width: 112px !important;
            font-size: 12px !important;
            color: var(--text-main, #0f172a);
            outline: none !important;
            box-shadow: none !important;
        }
        .tx-filter-btn {
            height: 30px !important;
            padding: 0 12px !important;
            font-size: 12px !important;
            line-height: 30px !important;
            border-radius: 6px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0;
        }
        /* Sale-specific Pill Filter Bar matching reference image */
        .tx-sale-pill-btn {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            height: 32px !important;
            padding: 0 12px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            color: #0f172a !important;
            background: #ffffff !important;
            border: 1px solid #94a3b8 !important;
            border-radius: 6px !important;
            cursor: pointer !important;
            white-space: nowrap !important;
            box-shadow: none !important;
            transition: background-color 0.15s ease, border-color 0.15s ease !important;
        }
        .tx-sale-pill-btn:hover {
            background: #f8fafc !important;
            border-color: #64748b !important;
        }
        .tx-sale-pill-btn.is-filtered,
        .tx-sale-pill-btn.is-open,
        .tx-sale-pill-btn:active {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 14%, transparent) !important;
            color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
            border-color: color-mix(in srgb, var(--crm-accent, #2563eb) 35%, transparent) !important;
            font-weight: 600 !important;
        }
        html:not(.dark) .tx-sale-pill-btn {
            background: #ffffff !important;
            color: #0f172a !important;
            border-color: #94a3b8 !important;
        }
        html:not(.dark) .tx-sale-pill-btn.is-filtered,
        html:not(.dark) .tx-sale-pill-btn.is-open,
        html:not(.dark) .tx-sale-pill-btn:active {
            color: #000000 !important;
            border-color: #000000 !important;
        }
        .tx-sale-pill-btn svg {
            display: inline-block !important;
            width: 14px !important;
            height: 14px !important;
            min-width: 14px !important;
            opacity: 1 !important;
            visibility: visible !important;
            flex-shrink: 0 !important;
        }
        html:not(.dark) .tx-sale-pill-btn svg {
            color: #000000 !important;
            stroke: #000000 !important;
        }
        html.dark .tx-sale-pill-btn svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }
        html.dark .tx-sale-pill-btn {
            background: #1e293b !important;
            border-color: #ffffff !important;
            color: #ffffff !important;
        }
        html.dark .tx-sale-pill-btn:hover {
            background: #334155 !important;
            border-color: #ffffff !important;
            color: #ffffff !important;
        }
        html.dark .tx-sale-pill-btn.is-filtered,
        html.dark .tx-sale-pill-btn.is-open,
        html.dark .tx-sale-pill-btn:active {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 24%, transparent) !important;
            color: #ffffff !important;
            border-color: #ffffff !important;
        }
        .tx-sale-popover {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            z-index: 50;
            min-width: 195px;
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
            padding: 6px;
        }
        a.tx-sale-pop-item {
            display: block !important;
            width: 100% !important;
            text-align: left !important;
            padding: 7px 11px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            color: #334155 !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            background: transparent !important;
            transition: background-color 0.12s ease, color 0.12s ease !important;
        }
        a.tx-sale-pop-item:hover {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 8%, transparent) !important;
            color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
        }
        a.tx-sale-pop-item.is-selected {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 14%, transparent) !important;
            color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
            font-weight: 600 !important;
        }
        html.dark .tx-sale-popover a.tx-sale-pop-item {
            color: #ffffff !important;
        }
        html.dark .tx-sale-popover a.tx-sale-pop-item:hover {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 18%, transparent) !important;
            color: #ffffff !important;
        }
        html.dark .tx-sale-popover a.tx-sale-pop-item.is-selected {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 26%, transparent) !important;
            color: #ffffff !important;
        }
        html.dark .tx-sale-popover label,
        html.dark .tx-sale-popover input[type="date"],
        html.dark .tx-filter-card a.tx-reset-link {
            color: #ffffff !important;
        }
        .tx-kpi-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 12px;
            padding: 12px 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .tx-kpi-card.tone-emerald { background: #ecfdf5; border-color: #a7f3d0; }
        .tx-kpi-card.tone-blue    { background: #eff6ff; border-color: #bfdbfe; }
        .tx-kpi-card.tone-amber   { background: #fffbeb; border-color: #fde68a; }
        .tx-kpi-card.tone-rose    { background: #fff1f2; border-color: #fecdd3; }
        html.dark .tx-kpi-card.tone-emerald { background: rgba(16, 185, 129, 0.14); border-color: rgba(16, 185, 129, 0.3); }
        html.dark .tx-kpi-card.tone-blue    { background: rgba(59, 130, 246, 0.14); border-color: rgba(59, 130, 246, 0.3); }
        html.dark .tx-kpi-card.tone-amber   { background: rgba(245, 158, 11, 0.14); border-color: rgba(245, 158, 11, 0.3); }
        html.dark .tx-kpi-card.tone-rose    { background: rgba(244, 63, 94, 0.14); border-color: rgba(244, 63, 94, 0.3); }
        html.dark .tx-kpi-label { color: #e2e8f0 !important; }
        html.dark .tx-kpi-value { color: #ffffff !important; }
        .tx-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        @media (min-width: 1024px) {
            .tx-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .tx-table th,
        .tx-table td {
            padding: 8px 10px;
            font-size: 12px;
            vertical-align: middle;
        }
        .tx-nowrap {
            white-space: nowrap;
        }
        table.tx-table th.tx-col-compact,
        table.tx-table td.tx-col-compact {
            width: 1% !important;
            min-width: 0 !important;
            white-space: nowrap !important;
        }
        .tx-action-icon {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            background: transparent;
            border: 0 !important;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
            text-decoration: none;
        }
        .tx-action-icon:hover {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 12%, transparent);
            color: var(--crm-accent-hover, var(--crm-accent, #2563eb));
        }
        html.dark .tx-action-icon {
            color: #e2e8f0;
        }
        html.dark .tx-action-icon:hover {
            background: color-mix(in srgb, var(--crm-accent, #2563eb) 22%, transparent);
            color: #ffffff;
        }
        .tx-action-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 4px);
            z-index: 60;
            min-width: 165px;
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 8px;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.14);
            padding: 5px;
            text-align: left;
        }
    </style>

    <div class="tx-page-wrap">
        <div class="tx-shell">

            {{-- Main Full-Width Report Workspace (Left Sub-Sidebar Card Removed) --}}
            <div class="tx-workspace">

                {{-- Unified Pill Filter Bar + Clickable Search Transactions Dropdown --}}
                <div class="tx-filter-card print:hidden">
                    @php
                        $defaultAllLabel = match ($section) {
                            'sale'     => 'All Sale Invoices',
                            'purchase' => 'All Purchase Bills',
                            default    => str_starts_with($sectionTitle, 'All ') ? $sectionTitle : 'All ' . $sectionTitle,
                        };
                        $periodFilterLabel = match (true) {
                            request('status') === 'paid' => 'Paid Only',
                            request('status') === 'unpaid' => 'Unpaid Only',
                            request('status') === 'overdue' => 'Overdue Only',
                            request('period') === 'this_month' => 'This Month',
                            request('period') === 'last_month' => 'Last Month',
                            request('period') === 'this_quarter' => 'This Quarter',
                            default => $defaultAllLabel,
                        };
                        $userRole = request('user_role', '');
                        $userRoleLabel = match ($userRole) {
                            'admin'    => 'Admin',
                            'employee' => 'Employee',
                            default    => 'All Users',
                        };
                        $firmKey = request('firm', '');
                        $firmLabel = match ($firmKey) {
                            'precision'    => 'Precision IT Systems',
                            'np_solutions' => 'NP Solutions',
                            'linpix'       => 'Linpix',
                            default        => 'All Firms',
                        };
                        $dateLabel = ($dateFrom || $dateTo)
                            ? trim(($dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : '') . ($dateFrom && $dateTo ? ' - ' : '') . ($dateTo ? \Carbon\Carbon::parse($dateTo)->format('d/m/Y') : ''))
                            : 'Pick a date';
                        $baseQuery = array_filter([
                            'section'   => $section,
                            'period'    => request('period'),
                            'status'    => request('status'),
                            'date_from' => request('date_from'),
                            'date_to'   => request('date_to'),
                            'firm'      => request('firm'),
                            'user_role' => request('user_role'),
                            'search'    => request('search'),
                        ]);
                    @endphp
                    <form id="txFilterForm"
                          method="GET"
                          action="{{ route('reports.transactions.index') }}"
                          x-data="{ openMenu: null, reportMenuOpen: false, navQuery: '' }"
                          @click.outside="openMenu = null; reportMenuOpen = false"
                          class="tx-filter-row">
                        <input type="hidden" name="section" value="{{ $section }}">
                        <input type="hidden" name="period" value="{{ request('period', 'this_year') }}">
                        <input type="hidden" name="status" value="{{ request('status', '') }}">
                        <input type="hidden" name="firm" value="{{ request('firm', '') }}">
                        <input type="hidden" name="user_role" value="{{ request('user_role', '') }}">

                        {{-- Clickable Search Transactions Report Selector Dropdown --}}
                        <div class="tx-report-picker">
                            <div class="tx-search-rel">
                                <svg class="tx-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text"
                                       x-model="navQuery"
                                       @focus="reportMenuOpen = true; openMenu = null"
                                       @click="reportMenuOpen = true; openMenu = null"
                                       @input="reportMenuOpen = true"
                                       @keydown.escape="reportMenuOpen = false"
                                       class="tx-search-input"
                                       style="padding-left: 32px !important; padding-right: 28px !important;"
                                       placeholder="Search Transactions ({{ $sectionTitle }})"
                                       aria-label="Search Transactions" />
                                <span role="button"
                                      tabindex="0"
                                      @click.stop="reportMenuOpen = !reportMenuOpen; openMenu = null"
                                      @keydown.enter.prevent="reportMenuOpen = !reportMenuOpen; openMenu = null"
                                      class="tx-report-chevron"
                                      aria-label="Toggle Transaction Reports List">
                                    <svg :class="reportMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </span>
                            </div>

                            <div x-show="reportMenuOpen" x-cloak class="tx-report-dropdown custom-sidebar-scroll" role="navigation" aria-label="Transaction Report Sections">
                                @foreach($sections as $groupName => $items)
                                    <div>
                                        <div class="tx-group-title">{{ $groupName }}</div>
                                        @foreach($items as $key => $label)
                                            @php $isActive = $section === $key; @endphp
                                            <a href="{{ route('reports.transactions.index', array_filter(['section' => $key, 'period' => request('period'), 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'firm' => request('firm'), 'user_id' => request('user_id')])) }}"
                                               x-show="!navQuery || '{{ strtolower($label) }}'.includes(navQuery.toLowerCase())"
                                               class="tx-sublink {{ $isActive ? 'active' : '' }}"
                                               @if($isActive) aria-current="page" @endif>
                                                {{ $label }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400 tx-nowrap mr-1">Filter by :</span>

                        {{-- 1. Period / Status Pill --}}
                        <div class="relative">
                            <button type="button"
                                    @click="openMenu = openMenu === 'sale' ? null : 'sale'"
                                    :class="{ 'is-open': openMenu === 'sale' }"
                                    class="tx-sale-pill-btn allow-brand-icon {{ $periodFilterLabel !== $defaultAllLabel ? 'is-filtered' : '' }}">
                                <span>{{ $periodFilterLabel }}</span>
                                <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="openMenu === 'sale'" x-cloak class="tx-sale-popover">
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['period' => 'this_year', 'status' => null])) }}"
                                   class="tx-sale-pop-item {{ $periodFilterLabel === $defaultAllLabel ? 'is-selected' : '' }}">{{ $defaultAllLabel }}</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['period' => 'this_month', 'status' => null])) }}"
                                   class="tx-sale-pop-item {{ $periodFilterLabel === 'This Month' ? 'is-selected' : '' }}">This Month</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['period' => 'last_month', 'status' => null])) }}"
                                   class="tx-sale-pop-item {{ $periodFilterLabel === 'Last Month' ? 'is-selected' : '' }}">Last Month</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['period' => 'this_quarter', 'status' => null])) }}"
                                   class="tx-sale-pop-item {{ $periodFilterLabel === 'This Quarter' ? 'is-selected' : '' }}">This Quarter</a>
                                @if(in_array($section, ['sale', 'purchase'], true))
                                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                    <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['status' => 'paid'])) }}"
                                       class="tx-sale-pop-item {{ $periodFilterLabel === 'Paid Only' ? 'is-selected' : '' }}">Paid Only</a>
                                    <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['status' => 'unpaid'])) }}"
                                       class="tx-sale-pop-item {{ $periodFilterLabel === 'Unpaid Only' ? 'is-selected' : '' }}">Unpaid Only</a>
                                    <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['status' => 'overdue'])) }}"
                                       class="tx-sale-pop-item {{ $periodFilterLabel === 'Overdue Only' ? 'is-selected' : '' }}">Overdue Only</a>
                                @endif
                            </div>
                        </div>

                        {{-- 2. Pick a date Pill --}}
                        <div class="relative">
                            <button type="button"
                                    @click="openMenu = openMenu === 'date' ? null : 'date'"
                                    :class="{ 'is-open': openMenu === 'date' }"
                                    class="tx-sale-pill-btn allow-brand-icon {{ ($dateFrom || $dateTo) ? 'is-filtered' : '' }}">
                                <svg class="w-3.5 h-3.5 shrink-0 text-black dark:text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                                    <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                                </svg>
                                <span>{{ $dateLabel }}</span>
                            </button>
                            <div x-show="openMenu === 'date'" x-cloak class="tx-sale-popover" style="min-width: 240px; padding: 10px;">
                                <div class="space-y-2">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">From Date</label>
                                        <input type="date" name="date_from" value="{{ request('date_from', $dateFrom) }}" class="w-full h-8 text-xs rounded border border-slate-300 px-2">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">To Date</label>
                                        <input type="date" name="date_to" value="{{ request('date_to', $dateTo) }}" class="w-full h-8 text-xs rounded border border-slate-300 px-2">
                                    </div>
                                    <div class="flex items-center justify-end gap-2 pt-1">
                                        <a href="{{ route('reports.transactions.index', array_diff_key($baseQuery, ['date_from' => 1, 'date_to' => 1])) }}" class="btn-secondary tx-filter-btn">Clear</a>
                                        <button type="submit" class="btn-primary tx-filter-btn">Apply</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Company / Firm Pill (All Firms -> Precision IT Systems, NP Solutions, Linpix) --}}
                        <div class="relative">
                            <button type="button"
                                    @click="openMenu = openMenu === 'firm' ? null : 'firm'"
                                    :class="{ 'is-open': openMenu === 'firm' }"
                                    class="tx-sale-pill-btn allow-brand-icon {{ $firmKey !== '' ? 'is-filtered' : '' }}">
                                <span>{{ $firmLabel }}</span>
                                <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="openMenu === 'firm'" x-cloak class="tx-sale-popover">
                                <a href="{{ route('reports.transactions.index', array_diff_key($baseQuery, ['firm' => 1])) }}"
                                   class="tx-sale-pop-item {{ $firmKey === '' ? 'is-selected' : '' }}">All Firms</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['firm' => 'precision'])) }}"
                                   class="tx-sale-pop-item {{ $firmKey === 'precision' ? 'is-selected' : '' }}">Precision IT Systems</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['firm' => 'np_solutions'])) }}"
                                   class="tx-sale-pop-item {{ $firmKey === 'np_solutions' ? 'is-selected' : '' }}">NP Solutions</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['firm' => 'linpix'])) }}"
                                   class="tx-sale-pop-item {{ $firmKey === 'linpix' ? 'is-selected' : '' }}">Linpix</a>
                            </div>
                        </div>

                        {{-- 4. All Users Pill (Admin & Employee only) --}}
                        <div class="relative">
                            <button type="button"
                                    @click="openMenu = openMenu === 'users' ? null : 'users'"
                                    :class="{ 'is-open': openMenu === 'users' }"
                                    class="tx-sale-pill-btn allow-brand-icon {{ $userRole !== '' ? 'is-filtered' : '' }}">
                                <span>{{ $userRoleLabel }}</span>
                                <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="openMenu === 'users'" x-cloak class="tx-sale-popover">
                                <a href="{{ route('reports.transactions.index', array_diff_key($baseQuery, ['user_role' => 1])) }}"
                                   class="tx-sale-pop-item {{ $userRole === '' ? 'is-selected' : '' }}">All Users</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['user_role' => 'admin'])) }}"
                                   class="tx-sale-pop-item {{ $userRole === 'admin' ? 'is-selected' : '' }}">Admin</a>
                                <a href="{{ route('reports.transactions.index', array_merge($baseQuery, ['user_role' => 'employee'])) }}"
                                   class="tx-sale-pop-item {{ $userRole === 'employee' ? 'is-selected' : '' }}">Employee</a>
                            </div>
                        </div>

                        @if(request()->anyFilled(['period', 'date_from', 'date_to', 'status', 'firm', 'user_role', 'user_id', 'search']))
                            <a href="{{ route('reports.transactions.index', ['section' => $section]) }}" class="tx-reset-link text-xs font-medium text-sky-600 hover:underline ml-1">Reset</a>
                        @endif
                    </form>
                </div>

                {{-- Summary KPI Cards --}}
                <div class="tx-kpi-grid">
                    @foreach($kpis as $kpi)
                        @php
                            $toneClass = match ($kpi['tone'] ?? 'slate') {
                                'emerald' => 'tone-emerald',
                                'blue'    => 'tone-blue',
                                'amber'   => 'tone-amber',
                                'rose'    => 'tone-rose',
                                default   => '',
                            };
                        @endphp
                        <div class="tx-kpi-card {{ $toneClass }}">
                            <div class="tx-kpi-label text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ $kpi['label'] }}</div>
                            <div class="tx-kpi-value text-lg font-bold text-slate-900 mt-0.5 tx-nowrap">{{ $kpi['value'] }}</div>
                        </div>
                    @endforeach
                </div>

                {{-- Report Data Table Card --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                Transactions — {{ $sectionTitle }}
                            </h3>
                            <span class="text-xs text-slate-400">({{ $rows->total() }})</span>
                        </div>

                        <div class="tx-search-rel print:hidden" style="width: 230px;">
                            <svg class="tx-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   form="txFilterForm"
                                   name="search"
                                   value="{{ request('search') }}"
                                   class="tx-search-input"
                                   style="padding-left: 32px !important;"
                                   placeholder="Search invoice or party..."
                                   aria-label="Search invoice or party" />
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="tx-table w-full text-left text-slate-700 dark:text-slate-300">
                            <thead class="bg-slate-50 dark:bg-slate-800/80 text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                                <tr>
                                    @foreach($columns as $col)
                                        @php $isCompactCol = in_array($col['key'], ['date', 'ref_no'], true); @endphp
                                        <th class="tx-nowrap {{ $isCompactCol ? 'tx-col-compact' : '' }} {{ ($col['align'] ?? 'left') === 'right' ? 'text-right' : (($col['align'] ?? 'left') === 'center' ? 'text-center' : '') }}">
                                            {{ $col['label'] }}
                                        </th>
                                    @endforeach
                                    <th class="tx-nowrap text-right print:hidden">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($rows as $row)
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        @foreach($columns as $col)
                                            @php
                                                $val = $row[$col['key']] ?? '—';
                                                $align = $col['align'] ?? 'left';
                                                $isCompactCol = in_array($col['key'], ['date', 'ref_no'], true);
                                                $isNowrap = in_array($col['key'], ['date', 'ref_no', 'due_date', 'amount', 'balance', 'total', 'settled', 'revenue', 'cost', 'profit', 'taxable', 'cgst', 'sgst', 'igst', 'tax_amount', 'total_sale', 'total_purch', 'debit', 'credit', 'qty', 'valuation', 'status', 'days'], true);
                                            @endphp
                                            <td class="{{ $isCompactCol ? 'tx-col-compact' : '' }} {{ $isNowrap ? 'tx-nowrap' : '' }} {{ $align === 'right' ? 'text-right font-medium tabular-nums' : ($align === 'center' ? 'text-center' : '') }}">
                                                @if($col['key'] === 'status')
                                                    @php
                                                        $badgeClass = match ($row['status_tone'] ?? 'slate') {
                                                            'emerald' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                                            'rose'    => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                                            'amber'   => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                                            'blue'    => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
                                                            default   => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                                        };
                                                    @endphp
                                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                                        {{ $val }}
                                                    </span>
                                                @elseif($col['key'] === 'ref_no' && !empty($row['url']))
                                                    <a href="{{ $row['url'] }}" class="font-semibold text-sky-600 dark:text-sky-400 hover:underline tx-nowrap">
                                                        {{ $val }}
                                                    </a>
                                                @else
                                                    {{ $val }}
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="tx-nowrap text-right print:hidden">
                                            @php
                                                $rowUrl = $row['url'] ?? null;
                                                $rowPdfUrl = $row['pdf_url'] ?? null;
                                                $rowRef = $row['ref_no'] ?? ($row['party_name'] ?? $sectionTitle);
                                                $shareUrl = $rowUrl ?: url()->full();
                                            @endphp
                                            <div class="inline-flex items-center justify-end gap-1 relative" x-data="{ actOpen: false, copied: false }" @click.outside="actOpen = false">
                                                {{-- Print Icon --}}
                                                <span role="button"
                                                      tabindex="0"
                                                      onclick="window.print()"
                                                      onkeydown="if(event.key==='Enter'){window.print();}"
                                                      title="Print"
                                                      aria-label="Print"
                                                      class="tx-action-icon">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/>
                                                        <rect x="6" y="14" width="12" height="8" rx="1"/>
                                                    </svg>
                                                </span>

                                                {{-- Share PDF File Icon --}}
                                                <span role="button"
                                                      tabindex="0"
                                                      title="Share PDF"
                                                      aria-label="Share PDF"
                                                      onclick="window.txSharePdf({{ json_encode($rowPdfUrl) }}, {{ json_encode($rowRef) }}, this)"
                                                      onkeydown="if(event.key==='Enter'){window.txSharePdf({{ json_encode($rowPdfUrl) }}, {{ json_encode($rowRef) }}, this);}"
                                                      class="tx-action-icon">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v7a2 2 0 002 2h12a2 2 0 002-2v-7M16 6l-4-4-4 4M12 2v13"/>
                                                    </svg>
                                                </span>

                                                {{-- Three Dots More Actions Icon --}}
                                                <span role="button"
                                                      tabindex="0"
                                                      title="More Actions"
                                                      aria-label="More Actions"
                                                      @click.stop="actOpen = !actOpen"
                                                      @keydown.enter.prevent="actOpen = !actOpen"
                                                      class="tx-action-icon">
                                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="5" r="1.75"/>
                                                        <circle cx="12" cy="12" r="1.75"/>
                                                        <circle cx="12" cy="19" r="1.75"/>
                                                    </svg>
                                                </span>

                                                <span x-show="copied" x-cloak class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 mr-1">Copied</span>

                                                {{-- More Actions Dropdown --}}
                                                <div x-show="actOpen" x-cloak class="tx-action-menu">
                                                    @if($rowUrl)
                                                        <a href="{{ $rowUrl }}" class="tx-sale-pop-item">View Details</a>
                                                    @endif
                                                    @if($rowPdfUrl)
                                                        <a href="{{ $rowPdfUrl }}" target="_blank" class="tx-sale-pop-item">Download PDF</a>
                                                    @endif
                                                    <a href="#"
                                                       @click.prevent="if (navigator.clipboard) { navigator.clipboard.writeText('{{ addslashes($rowRef) }}'); copied = true; setTimeout(() => copied = false, 1500); } actOpen = false;"
                                                       class="tx-sale-pop-item">Copy Reference</a>
                                                    <a href="#"
                                                       @click.prevent="actOpen = false; window.print();"
                                                       class="tx-sale-pop-item">Print Page</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($columns) + 1 }}" class="px-4 py-10 text-center text-sm text-slate-400">
                                            No records found for {{ $sectionTitle }} with the current filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($rows->hasPages())
                        <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                            {{ $rows->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        window.txSharePdf = async function (pdfUrl, refName, triggerEl) {
            if (!pdfUrl) {
                window.print();
                return;
            }
            const safeName = String(refName || 'Transaction_Report').replace(/[^a-zA-Z0-9_-]+/g, '_') + '.pdf';
            if (triggerEl) triggerEl.style.opacity = '0.5';
            try {
                const res = await fetch(pdfUrl, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('PDF fetch failed');
                const blob = await res.blob();
                const pdfBlob = new Blob([blob], { type: 'application/pdf' });
                const file = new File([pdfBlob], safeName, { type: 'application/pdf' });

                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({ files: [file], title: refName || 'Transaction PDF' });
                } else {
                    const blobUrl = URL.createObjectURL(pdfBlob);
                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = safeName;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 4000);
                }
            } catch (e) {
                if (e && e.name !== 'AbortError') {
                    window.open(pdfUrl, '_blank');
                }
            } finally {
                if (triggerEl) triggerEl.style.opacity = '1';
            }
        };
    </script>
</x-app-layout>
