<x-app-layout>
    @php
        $isTechnician = auth()->user()?->isTechnician();
        $isAdmin = auth()->user()?->isAdmin();
        $docType = old('doc_type', $docType ?? 'quotation');
        $createTitle = match ($docType) {
            'challan' => 'Create Delivery Challan',
            'invoice' => 'Create Tax Invoice',
            default   => 'Create Quotation',
        };
        $dateFieldLabel = match ($docType) {
            'challan' => 'Challan Date',
            'invoice' => 'Invoice Date',
            default   => 'Quotation Date',
        };
        $selectedLeadId = old('lead_id', $lead?->id);
        $backUrl = $isTechnician
            ? route('technician.dashboard')
            : ($lead ? route('leads.show', $lead) : route('quotations.index', ['doc_type' => $docType]));
    @endphp

    <x-slot name="header">
        <div>
            <a href="{{ $backUrl }}" class="back-link">&larr; Back</a>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white mt-1">
                {{ $isTechnician ? __('Prepare On-Site Quotation Scope') : __($createTitle) }}
            </h2>
        </div>
    </x-slot>

    <style>
        .qc-wrap {
            max-width: 1280px;
            margin: 0 auto;
            padding: 24px 20px 40px;
        }
        .qc-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 12px;
            padding: 20px 24px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        @media (max-width: 1023px) {
            .qc-wrap {
                padding: 12px 10px 40px;
            }
            .qc-card {
                padding: 14px 12px;
            }
            table.qc-table td > .qc-cell-input,
            table.qc-table td > .qc-cell-select,
            table.qc-table td > div:not(.item-admin-price-hint):not(.item-supplier-hint) {
                width: 100% !important;
                max-width: 100% !important;
            }
            table.qc-table td > select.qc-cell-select {
                background-color: #F8FAFC !important;
                border-color: #CBD5E1 !important;
                color: #0F172A !important;
            }
            html.dark table.qc-table td > select.qc-cell-select {
                background-color: #242933 !important;
                border-color: #3B4252 !important;
                color: #F1F5F9 !important;
            }
        }
        .qc-customer-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .qc-customer-field {
            flex: 1 1 360px;
            max-width: 560px;
            min-width: 0;
        }
        .qc-meta-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }
        .qc-meta-grid.is-tech {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        @media (max-width: 768px) {
            .qc-meta-grid, .qc-meta-grid.is-tech {
                grid-template-columns: 1fr;
            }
        }
        .qc-input,
        .qc-select {
            width: 100% !important;
            max-width: 100% !important;
            height: 38px !important;
            padding: 0 12px !important;
            border: 1px solid var(--input-border, #cbd5e1) !important;
            border-radius: 8px !important;
            background-color: var(--card-bg, #ffffff) !important;
            color: var(--text-main, #0f172a) !important;
            font-size: 13px !important;
            line-height: 1.4 !important;
            box-sizing: border-box !important;
        }
        .qc-input:focus,
        .qc-select:focus {
            outline: none !important;
            border-color: var(--crm-accent, #2563eb) !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15) !important;
        }
        .qc-btn-outline {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            height: 36px !important;
            padding: 0 14px !important;
            border-radius: 8px !important;
            border: 1px solid var(--input-border, #cbd5e1) !important;
            background: var(--card-bg, #ffffff) !important;
            color: var(--text-main, #1e293b) !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            cursor: pointer !important;
            white-space: nowrap !important;
        }
        .qc-btn-outline:hover {
            background: var(--row-hover, #f8fafc) !important;
        }
        .qc-table-wrap {
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 10px;
            overflow-x: auto;
        }
        table.qc-table {
            width: 100%;
            min-width: 960px;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.qc-table thead th {
            background: var(--surface-subtle, #f8fafc);
            border-bottom: 1px solid var(--card-border, #e2e8f0);
            padding: 10px 10px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted, #64748b);
            text-align: left;
            white-space: nowrap;
        }
        table.qc-table tbody td {
            padding: 10px 8px;
            border-bottom: 1px solid var(--table-border, #eceef1);
            vertical-align: top;
            font-size: 13px;
        }
        table.qc-table tbody tr:last-child td {
            border-bottom: 0;
        }
        table.qc-table .qc-cell-input,
        table.qc-table .qc-cell-select {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            height: 34px !important;
            padding: 0 8px !important;
            border: 1px solid var(--input-border, #D1D5DB) !important;
            border-radius: 6px !important;
            background-color: var(--input-bg, #FFFFFF) !important;
            color: var(--input-text, #111827) !important;
            font-size: 12.5px !important;
            box-sizing: border-box !important;
        }
        table.qc-table .qc-cell-select {
            padding-right: 22px !important;
        }
        table.qc-table input[type=number].qc-cell-input::-webkit-inner-spin-button,
        table.qc-table input[type=number].qc-cell-input::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        table.qc-table input[type=number].qc-cell-input {
            -moz-appearance: textfield;
        }
        .qc-bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            gap: 24px;
            align-items: start;
            margin-top: 20px;
        }
        @media (max-width: 900px) {
            .qc-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
        .qc-summary-box {
            background: var(--surface-subtle, #f8fafc);
            border: 1px solid var(--card-border, #e2e8f0);
            border-radius: 12px;
            padding: 18px 20px;
        }
        .qc-summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            color: var(--text-muted, #475569);
            margin-bottom: 10px;
        }
        .qc-summary-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-top: 1px solid var(--card-border, #e2e8f0);
            padding-top: 12px;
            margin-top: 12px;
            font-size: 15px;
            font-weight: 800;
            color: var(--text-main, #0f172a);
        }
        .qc-footer-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px;
        }
    </style>

    <div class="qc-wrap">
        <form method="POST"
              id="quotation-create-form"
              action="{{ $lead ? route('quotations.store', $lead) : '' }}"
              data-store-url-template="{{ url('/leads/__LEAD_ID__/quote') }}"
              style="display: flex; flex-direction: column; gap: 16px;">
            @csrf
            <input type="hidden" name="pdf_format" id="create-pdf-format" value="{{ old('pdf_format', '1') }}">
            <input type="hidden" name="pricing_mode" id="create-pricing-mode" value="{{ old('pricing_mode', 'itemized') }}">
            <input type="hidden" name="doc_type" value="{{ $docType }}">
            <input type="hidden" name="merge_dc_ids" value="{{ old('merge_dc_ids', request('merge_dc_ids')) }}">

            @if ($errors->any())
                <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-rose-700 dark:text-rose-300">
                    <p class="font-bold text-xs">Please correct the highlighted quotation fields.</p>
                    <ul class="mt-2 list-disc pl-5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $selectedLeadObj = ($leads ?? collect())->firstWhere('id', $selectedLeadId);
                $initialCustomerLabel = $selectedLeadObj
                    ? $selectedLeadObj->customer_name . ($selectedLeadObj->phone ? ' (' . $selectedLeadObj->phone . ')' : '')
                    : '';
                $activeFmt = old('pdf_format', '1');
                $activePricing = old('pricing_mode', 'itemized');
                $fmtNames = ['1' => 'Format 1 (Precision)', '2' => 'Format 2 (NP Solutions)', '3' => 'Format 3 (Linepix)'];
                $pricingNames = ['itemized' => 'With Product Cost & Total', 'total_only' => 'Total Cost Only'];
                $identifierLabel = match ($docType) {
                    'challan' => 'Challan Identifier',
                    'invoice' => 'Invoice Identifier',
                    default   => 'Quotation Identifier',
                };
                $previewBtnLabel = match ($docType) {
                    'challan' => 'Preview Delivery Challan',
                    'invoice' => 'Preview Tax Invoice',
                    default   => 'Preview Quotation',
                };
                $nextFmtMap = $nextFormatNumbers ?? ['1' => 'PITS/QUOT/26-27/01', '2' => 'NP/QUOT/26-27/01', '3' => 'LP/QUOT/26-27/01'];
            @endphp

            {{-- 1. Top Unified Control Card (Customer + Layout + Pricing Mode + Preview + Download PDF) --}}
            <div class="qc-card" style="padding: 10px 14px;"
                 x-data="{ openCtrl: null }"
                 @click.outside="openCtrl = null"
                 @keydown.escape.window="openCtrl = null">
                <div class="flex flex-col lg:flex-row lg:flex-wrap xl:flex-nowrap items-stretch lg:items-center justify-between gap-3 lg:gap-2.5">
                    {{-- Left: Select Customer Searchable Input --}}
                    <div class="relative w-full lg:w-[190px] xl:w-[225px] shrink-0" id="customer-dropdown-wrap">
                        <select id="customer-lead-select" name="lead_id" data-searchable="false" required class="hidden">
                            <option value="">Select customer</option>
                            @foreach(($leads ?? collect()) as $l)
                                <option value="{{ $l->id }}"
                                        data-name="{{ $l->customer_name }}"
                                        data-phone="{{ $l->phone ?? '' }}"
                                        data-gstin="{{ $l->gstin ?? '' }}"
                                        data-address="{{ $l->site_address ?? '' }}"
                                        @selected((string) $selectedLeadId === (string) $l->id)>
                                    {{ $l->customer_name }}@if($l->phone) ({{ $l->phone }})@endif
                                </option>
                            @endforeach
                        </select>

                        <div style="position: relative;">
                            <input type="text"
                                   id="customer-search-input"
                                   autocomplete="off"
                                   value="{{ $initialCustomerLabel }}"
                                   placeholder="Select customer"
                                   class="qc-input"
                                   style="height: 34px !important; padding-right: 30px !important; {{ $selectedLeadObj ? 'font-weight: 600;' : '' }}">
                            <button type="button"
                                    id="customer-dropdown-toggle"
                                    tabindex="-1"
                                    aria-label="Toggle customer list"
                                    style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: 0; padding: 4px; cursor: pointer;">
                                <svg id="customer-dropdown-chevron" style="width: 14px; height: 14px;" class="text-slate-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>

                        <div id="customer-dropdown-panel"
                             class="hidden absolute left-0 right-0 z-50 mt-1.5 min-w-[280px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden">
                            <a href="{{ route('leads.create', ['for_quote' => 1]) }}"
                               class="block px-4 py-2.5 text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50/90 dark:bg-slate-800 hover:bg-blue-100/80 dark:hover:bg-slate-700 border-b border-slate-200 dark:border-slate-700 transition">
                                + Add New Customer
                            </a>

                            <div id="customer-dropdown-list" class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach(($leads ?? collect()) as $l)
                                    @php $isCur = (string) $selectedLeadId === (string) $l->id; @endphp
                                    <button type="button"
                                            data-id="{{ $l->id }}"
                                            data-label="{{ $l->customer_name }}@if($l->phone) ({{ $l->phone }})@endif"
                                            data-search="{{ strtolower($l->customer_name . ' ' . ($l->phone ?? '')) }}"
                                            class="customer-option-btn w-full px-4 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-between gap-2 cursor-pointer {{ $isCur ? 'bg-blue-50/60 dark:bg-slate-800/70' : '' }}"
                                            style="justify-content: space-between !important; text-align: left !important;">
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $l->customer_name }}</div>
                                            @if($l->phone)
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $l->phone }}</div>
                                            @endif
                                        </div>
                                        <svg class="customer-check w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 {{ $isCur ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="hidden lg:block h-5 w-px bg-slate-200 dark:bg-slate-700 shrink-0"></div>

                    {{-- Right: Layout + Pricing Mode + Preview + Download PDF --}}
                    <div class="flex flex-wrap lg:flex-nowrap items-center gap-2.5 w-full lg:w-auto lg:shrink-0">
                        {{-- Layout Dropdown --}}
                        <div class="relative flex items-center justify-between sm:justify-start gap-1.5 w-full sm:w-auto shrink-0">
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                                <svg style="width: 14px; height: 14px;" class="text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Layout:</span>
                            </span>
                            <button type="button"
                                    @click="openCtrl = (openCtrl === 'layout' ? null : 'layout')"
                                    aria-haspopup="listbox"
                                    :aria-expanded="openCtrl === 'layout' ? 'true' : 'false'"
                                    class="crm-dropdown-btn h-8 px-3 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-center transition cursor-pointer whitespace-nowrap">
                                <span id="create-layout-label">{{ $fmtNames[$activeFmt] ?? 'Format 1 (Precision)' }}</span>
                            </button>
                            <div x-show="openCtrl === 'layout'" x-cloak
                                 class="absolute left-0 top-full mt-1.5 z-50 min-w-[205px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($fmtNames as $fKey => $fLabel)
                                    <button type="button"
                                            id="create-tab-fmt-{{ $fKey }}"
                                            onclick="setCreateLayoutFormat('{{ $fKey }}')"
                                            @click="openCtrl = null"
                                            class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $activeFmt == $fKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                            style="justify-content: space-between !important; text-align: left !important;">
                                        <span>{{ $fLabel }}</span>
                                        <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $activeFmt == $fKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="hidden lg:block h-5 w-px bg-slate-200 dark:bg-slate-700 shrink-0"></div>

                        {{-- Pricing Mode Dropdown --}}
                        <div class="relative flex items-center justify-between sm:justify-start gap-1.5 w-full sm:w-auto shrink-0">
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                                <svg style="width: 14px; height: 14px;" class="text-[#4d8802] dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Pricing Mode:</span>
                            </span>
                            <button type="button"
                                    @click="openCtrl = (openCtrl === 'pricing' ? null : 'pricing')"
                                    aria-haspopup="listbox"
                                    :aria-expanded="openCtrl === 'pricing' ? 'true' : 'false'"
                                    class="crm-dropdown-btn h-8 px-3 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-center transition cursor-pointer whitespace-nowrap">
                                <span id="create-pricing-label">{{ $pricingNames[$activePricing] ?? 'With Product Cost & Total' }}</span>
                            </button>
                            <div x-show="openCtrl === 'pricing'" x-cloak
                                 class="absolute left-0 top-full mt-1.5 z-50 min-w-[215px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($pricingNames as $pKey => $pLabel)
                                    <button type="button"
                                            id="create-tab-pricing-{{ $pKey }}"
                                            onclick="setCreatePricingMode('{{ $pKey }}')"
                                            @click="openCtrl = null"
                                            class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $activePricing === $pKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                            style="justify-content: space-between !important; text-align: left !important;">
                                        <span>{{ $pLabel }}</span>
                                        <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $activePricing === $pKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="hidden lg:block h-5 w-px bg-slate-200 dark:bg-slate-700 shrink-0"></div>

                        {{-- Preview & Download PDF Buttons --}}
                        <div class="flex items-center gap-2 w-full sm:w-auto shrink-0">
                            <button type="button"
                                    onclick="saveAndOpenCreatePreview()"
                                    class="flex-1 sm:flex-initial inline-flex items-center justify-center h-8 px-3.5 rounded-lg text-xs font-bold bg-[#4d8802] hover:bg-[#3f7002] text-white shadow-xs transition cursor-pointer whitespace-nowrap shrink-0">
                                <span>{{ $previewBtnLabel }}</span>
                            </button>

                            <button type="button"
                                    onclick="window.print()"
                                    class="flex-1 sm:flex-initial inline-flex items-center justify-center h-8 px-3.5 rounded-lg text-xs font-bold bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-600 shadow-2xs transition cursor-pointer whitespace-nowrap shrink-0">
                                <span>Download PDF</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 1B. Specifications & Overview Card --}}
            <div id="overview-card" class="qc-card" style="padding: 18px 22px;">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Specifications &amp; Overview</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse crm-kv-table">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr>
                                <td class="py-2.5 pr-4 w-56 text-slate-500 dark:text-slate-400 font-medium">{{ $identifierLabel }}</td>
                                <td id="overview-identifier" class="py-2.5 font-bold text-slate-900 dark:text-white font-mono">{{ $nextFmtMap[$activeFmt] ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 w-56 text-slate-500 dark:text-slate-400 font-medium">Date Issued</td>
                                <td id="overview-date-issued" class="py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ now()->format('d M Y') }}</td>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 w-56 text-slate-500 dark:text-slate-400 font-medium">Valid Until</td>
                                <td id="overview-valid-until" class="py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ now()->addDays(15)->format('d M Y') }}</td>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 w-56 text-slate-500 dark:text-slate-400 font-medium">Customer</td>
                                <td id="overview-customer-name" class="py-2.5 font-semibold text-blue-600 dark:text-blue-400">{{ $selectedLeadObj->customer_name ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 w-56 text-slate-500 dark:text-slate-400 font-medium">Customer GSTIN</td>
                                <td id="overview-customer-gstin" class="py-2.5 font-mono font-medium text-slate-900 dark:text-slate-100">{{ $selectedLeadObj?->gstin ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 w-56 text-slate-500 dark:text-slate-400 font-medium">Installation Facility Address</td>
                                <td id="overview-customer-address" class="py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ $selectedLeadObj?->site_address ?: '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Quotation Metadata Card --}}
            <div class="qc-card">
                <div class="qc-meta-grid {{ $isTechnician ? 'is-tech' : '' }}">
                    <div>
                        <label for="quotation_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ $dateFieldLabel }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="date"
                               id="quotation_date"
                               name="quotation_date"
                               value="{{ old('quotation_date', now()->format('Y-m-d')) }}"
                               required
                               class="qc-input">
                        @error('quotation_date')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="valid_until" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Valid Until
                        </label>
                        <input type="date"
                               id="valid_until"
                               name="valid_until"
                               value="{{ old('valid_until', now()->addDays(15)->format('Y-m-d')) }}"
                               class="qc-input">
                        @error('valid_until')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    @if(!$isTechnician)
                        <div>
                            <label for="tax_percent" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                GST / Tax (%)
                            </label>
                            <input type="number"
                                   id="tax_percent"
                                   name="tax_percent"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="{{ old('tax_percent', 18) }}"
                                   class="qc-input font-mono">
                            @error('tax_percent')
                                <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <input type="hidden" id="tax_percent" name="tax_percent" value="18">
                    @endif
                </div>
            </div>

            {{-- 3. Line Items, Terms & Summary Card --}}
            <div class="qc-card">
                <div style="margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white" style="margin: 0;">
                            Line Items (<span id="line-items-count">1</span>)
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                            Customer Mode: With Product Cost
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400" style="margin-bottom: 0;">
                        Search catalogue products or enter a custom specification.
                    </p>
                </div>

                <div class="qc-table-wrap">
                    <table class="qc-table crm-line-cards-table">
                        <colgroup>
                            <col class="crm-col-index" style="width: 50px;">
                            <col style="width: 22%;">
                            <col style="width: 16%;">
                            <col class="crm-col-hsn" style="width: 118px;">
                            <col style="width: 72px;">
                            <col style="width: 82px;">
                            <col style="width: 108px;">
                            <col style="width: 90px;">
                            <col style="width: 112px;">
                            <col style="width: 68px;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="crm-col-index">#</th>
                                <th>Item / Product</th>
                                <th>Description</th>
                                <th class="crm-col-hsn">HSN/SAC Code</th>
                                <th style="text-align: center;">Qty</th>
                                <th>Unit</th>
                                <th style="text-align: right;">Unit Price (₹)</th>
                                <th style="text-align: right;">GST (%)</th>
                                <th style="text-align: right;">Amount</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>

                        <tbody id="items-body">
                            @php
                                $items = old('items', !empty($prefillMergedItems) ? $prefillMergedItems : [[
                                    'item_name' => '',
                                    'description' => '',
                                    'quantity' => 1,
                                    'unit' => 'Nos',
                                    'unit_price' => 0,
                                    'tax_percent' => 18,
                                ]]);
                            @endphp

                            @foreach ($items as $index => $item)
                                @php
                                    $rowTax = (float) ($item['tax_percent'] ?? old('tax_percent', 18));
                                    $gstOptions = [0, 5, 12, 18, 28];
                                @endphp
                                <tr class="item-row">
                                    <td class="crm-col-index crm-lc-index" style="padding-top: 16px; font-weight: 600; color: var(--text-muted, #64748b);">
                                        <span class="crm-line-card-badge row-num">{{ $index + 1 }}</span>
                                        <span class="crm-line-card-title">Line item</span>
                                    </td>

                                    <td class="crm-lc-item" style="position: relative;">
                                        <label for="qc-item-name-{{ $index }}" class="crm-line-card-label">Item / Product</label>
                                        <input type="hidden" class="product-id" name="items[{{ $index }}][product_id]" value="{{ $item['product_id'] ?? '' }}">
                                        <div class="relative">
                                            <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            <input id="qc-item-name-{{ $index }}"
                                                   aria-label="Item / Product"
                                                   type="text"
                                                   name="items[{{ $index }}][item_name]"
                                                   value="{{ $item['item_name'] ?? '' }}"
                                                   required
                                                   autocomplete="off"
                                                   placeholder="Search camera, NVR, cable..."
                                                   class="item-name crm-item-search-input qc-cell-input font-semibold">
                                        </div>
                                        <div class="item-supplier-hint mt-1.5 text-xs"></div>
                                    </td>

                                    <td class="crm-lc-desc">
                                        <label for="qc-item-desc-{{ $index }}" class="crm-line-card-label">Description (optional)</label>
                                        <input id="qc-item-desc-{{ $index }}"
                                               aria-label="Description (optional)"
                                               type="text"
                                               name="items[{{ $index }}][description]"
                                               value="{{ $item['description'] ?? '' }}"
                                               placeholder="Optional specification"
                                               class="item-description qc-cell-input">
                                    </td>

                                    <td class="crm-col-hsn crm-lc-hsn">
                                        <label for="qc-item-hsn-{{ $index }}" class="crm-line-card-label">HSN/SAC Code</label>
                                        <input id="qc-item-hsn-{{ $index }}"
                                               aria-label="HSN/SAC Code"
                                               type="text"
                                               name="items[{{ $index }}][hsn_code]"
                                               value="{{ $item['hsn_code'] ?? '' }}"
                                               maxlength="8"
                                               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)"
                                               placeholder="85258900"
                                               class="item-hsn crm-hsn-input qc-cell-input font-mono">
                                    </td>

                                    <td class="crm-lc-qty">
                                        <label for="qc-item-qty-{{ $index }}" class="crm-line-card-label">Qty</label>
                                        <input id="qc-item-qty-{{ $index }}"
                                               aria-label="Qty"
                                               type="number"
                                               name="items[{{ $index }}][quantity]"
                                               value="{{ max(1, (int) round((float) ($item['quantity'] ?? 1))) }}"
                                               min="1"
                                               step="1"
                                               inputmode="numeric"
                                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                               required
                                               class="quantity qc-cell-input font-mono"
                                               style="text-align: center;">
                                    </td>

                                    <td class="crm-lc-unit">
                                        <label for="qc-item-unit-{{ $index }}" class="crm-line-card-label">Unit</label>
                                        <select id="qc-item-unit-{{ $index }}"
                                                aria-label="Unit"
                                                name="items[{{ $index }}][unit]"
                                                data-searchable="false"
                                                class="item-unit qc-cell-select">
                                            <option value="Nos" @selected(($item['unit'] ?? 'Nos') === 'Nos')>Nos</option>
                                            <option value="Mtr" @selected(($item['unit'] ?? '') === 'Mtr')>Mtr</option>
                                            <option value="Box" @selected(($item['unit'] ?? '') === 'Box')>Box</option>
                                            <option value="Set" @selected(($item['unit'] ?? '') === 'Set')>Set</option>
                                            <option value="Job" @selected(($item['unit'] ?? '') === 'Job')>Job</option>
                                        </select>
                                    </td>

                                    <td class="crm-lc-price">
                                        <label for="qc-item-price-{{ $index }}" class="crm-line-card-label">Price (₹)</label>
                                        <input id="qc-item-price-{{ $index }}"
                                               aria-label="Price (₹)"
                                               type="number"
                                               name="items[{{ $index }}][unit_price]"
                                               value="{{ $item['unit_price'] ?? 0 }}"
                                               min="0"
                                               step="0.01"
                                               required
                                               autocomplete="off"
                                               class="unit-price qc-cell-input font-mono"
                                               style="text-align: right;">
                                        @error("items.$index.unit_price")
                                            <p class="mt-1 text-[11px] font-bold text-rose-500 leading-tight">{{ $message }}</p>
                                        @enderror
                                        <div class="item-admin-price-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right"></div>
                                    </td>

                                    <td class="crm-lc-gst">
                                        <label for="qc-item-gst-{{ $index }}" class="crm-line-card-label">GST %</label>
                                        <select id="qc-item-gst-{{ $index }}"
                                                aria-label="GST %"
                                                name="items[{{ $index }}][tax_percent]"
                                                data-searchable="false"
                                                class="item-tax-percent qc-cell-select font-mono">
                                            @if(!in_array((int) $rowTax, $gstOptions, true) || fmod($rowTax, 1.0) !== 0.0)
                                                <option value="{{ $rowTax }}" selected>{{ $rowTax }}%</option>
                                            @endif
                                            @foreach($gstOptions as $gstOpt)
                                                <option value="{{ $gstOpt }}" @selected(abs($rowTax - $gstOpt) < 0.001)>{{ $gstOpt }}%</option>
                                            @endforeach
                                        </select>
                                        <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap">₹0.00</div>
                                    </td>

                                    <td class="line-total crm-lc-total" style="text-align: right; padding-top: 15px; font-family: ui-monospace, monospace; font-weight: 700; font-size: 12.5px;">
                                        <span class="crm-line-card-base-hint">Base ₹0.00 + {{ $rowTax }}% GST</span>
                                        <span class="crm-lc-subtotal-val">₹0.00</span>
                                    </td>

                                    <td class="crm-lc-action" style="text-align: right; padding-top: 11px;">
                                        <button type="button"
                                                class="remove-row crm-remove-icon-btn"
                                                title="Remove line item"
                                                aria-label="Remove line item">
                                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="max-lg:hidden">
                            <tr class="bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-900 dark:text-slate-100">
                                <td></td>
                                <td colspan="3" style="padding: 10px 8px;">Total</td>
                                <td id="tfoot-total-qty" style="text-align: center; font-family: ui-monospace, monospace; padding: 10px 8px;">1</td>
                                <td></td>
                                <td></td>
                                <td style="text-align: right; padding: 10px 8px;">
                                    <span id="tfoot-total-tax" class="font-mono font-extrabold">₹0.00</span>
                                </td>
                                <td style="text-align: right; padding: 10px 8px;">
                                    <span id="tfoot-total-base" class="font-mono font-extrabold text-blue-600 dark:text-amber-400">₹0.00</span>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Add Row Button Positioned Below Table on Left --}}
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 14px;">
                    <button type="button" id="add-row" class="qc-btn-outline" style="font-weight: 700 !important;">
                        Add Row
                    </button>
                </div>

                {{-- Lower 2-Column Grid: Terms & Conditions (Left) + Summary Box (Right) --}}
                <div class="qc-bottom-grid">
                    <div>
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/50 p-3.5 text-xs space-y-1 mb-4">
                            <div class="font-bold text-slate-700 dark:text-slate-300 text-xs">Amount in Words</div>
                            <div id="amount-in-words-display" class="font-semibold text-slate-900 dark:text-white text-sm">Zero Rupees only</div>
                        </div>

                        <label for="notes" class="block text-sm font-bold text-slate-900 dark:text-white mb-2">
                            Terms &amp; Conditions
                        </label>
                        <div class="mb-2.5">
                            <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Title</span>
                            <select id="terms-preset" class="qc-select">
                                <option value="estimate">Estimate Quotation</option>
                                <option value="installation">CCTV Installation Standard</option>
                                <option value="amc">Annual Maintenance (AMC)</option>
                            </select>
                        </div>
                        <textarea id="notes"
                                  name="notes"
                                  rows="4"
                                  placeholder="1. Taxes: As mentioned above&#10;2. Delivery: 15 Days after receiving Advance Payment / PO"
                                  class="block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs p-3 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 leading-relaxed">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="qc-summary-box">
                        <div class="qc-summary-row">
                            <span>Subtotal</span>
                            <span id="subtotal-display" class="font-mono font-bold text-slate-900 dark:text-slate-100">₹0.00</span>
                        </div>

                        <div class="qc-summary-row">
                            <label for="discount" style="margin: 0;">Discount (₹)</label>
                            <input type="number"
                                   id="discount"
                                   name="discount"
                                   min="0"
                                   step="0.01"
                                   value="{{ old('discount', 0) }}"
                                   @if($isTechnician) readonly title="{{ __('Admin Pricing Rule: Discounts can only be applied by office Admin') }}" @endif
                                   class="qc-input font-mono"
                                   style="width: 112px !important; height: 32px !important; text-align: right; {{ $isTechnician ? 'opacity: 0.7; cursor: not-allowed;' : '' }}">
                        </div>
                        @if($isTechnician)
                            <p class="text-[10px] text-slate-500 dark:text-slate-400 text-right italic mb-2">
                                {{ __('Admin Pricing Rule: Discounts can only be applied by office Admin.') }}
                            </p>
                        @endif

                        <div class="qc-summary-row" style="margin-bottom: 6px;">
                            <span id="cgst-label">CGST@9%</span>
                            <span id="cgst-display" class="font-mono font-bold text-slate-900 dark:text-slate-100">₹0.00</span>
                        </div>

                        <div class="qc-summary-row" style="margin-bottom: 0;">
                            <span id="sgst-label">SGST@9%</span>
                            <span id="sgst-display" class="font-mono font-bold text-slate-900 dark:text-slate-100">₹0.00</span>
                        </div>

                        <div class="qc-summary-total">
                            <span>Grand Total</span>
                            <span id="grand-total-display" class="text-blue-600 dark:text-amber-400 font-mono text-lg font-black">₹0.00</span>
                        </div>

                        @if($isTechnician)
                            <div class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 p-3 mt-3">
                                <p class="text-[11px] font-semibold text-amber-900 dark:text-amber-300 leading-snug">
                                    <strong>Admin Price Protection Rule Active:</strong> Product rates are scheduled from the Admin catalog. You cannot reduce unit prices below Admin scheduled rates.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 4. Bottom Action Bar --}}
            <div class="qc-footer-actions">
                <a href="{{ $backUrl }}" class="qc-btn-outline" style="height: 38px !important; padding: 0 20px !important;">
                    {{ __('Cancel') }}
                </a>

                @if($isTechnician)
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-sm transition cursor-pointer"
                            style="height: 38px; background-color: #059669 !important; color: #ffffff !important;">
                        <span class="text-white font-bold" style="color: #ffffff !important;">{{ __('Submit for Admin Approval') }}</span>
                    </button>
                @else
                    <button type="submit" name="action" value="save"
                            class="btn-primary text-sm font-bold px-6 rounded-lg shadow-sm cursor-pointer transition"
                            style="height: 38px; background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                        <span>{{ __('Save') }}</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    <template id="item-row-template">
        <tr class="item-row">
            <td class="crm-col-index crm-lc-index" style="padding-top: 16px; font-weight: 600; color: var(--text-muted, #64748b);">
                <span class="crm-line-card-badge row-num">1</span>
                <span class="crm-line-card-title">Line item</span>
            </td>

            <td class="crm-lc-item" style="position: relative;">
                <label for="qc-item-name-__INDEX__" class="crm-line-card-label">Item / Product</label>
                <input type="hidden" class="product-id" name="items[__INDEX__][product_id]" value="">
                <div class="relative">
                    <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input id="qc-item-name-__INDEX__"
                           aria-label="Item / Product"
                           type="text"
                           name="items[__INDEX__][item_name]"
                           required
                           autocomplete="off"
                           placeholder="Search camera, NVR, cable..."
                           class="item-name crm-item-search-input qc-cell-input font-semibold">
                </div>
                <div class="item-supplier-hint mt-1.5 text-xs"></div>
            </td>

            <td class="crm-lc-desc">
                <label for="qc-item-desc-__INDEX__" class="crm-line-card-label">Description (optional)</label>
                <input id="qc-item-desc-__INDEX__"
                       aria-label="Description (optional)"
                       type="text"
                       name="items[__INDEX__][description]"
                       placeholder="Optional specification"
                       class="item-description qc-cell-input">
            </td>

            <td class="crm-col-hsn crm-lc-hsn">
                <label for="qc-item-hsn-__INDEX__" class="crm-line-card-label">HSN/SAC Code</label>
                <input id="qc-item-hsn-__INDEX__"
                       aria-label="HSN/SAC Code"
                       type="text"
                       name="items[__INDEX__][hsn_code]"
                       value=""
                       maxlength="8"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)"
                       placeholder="85258900"
                       class="item-hsn crm-hsn-input qc-cell-input font-mono">
            </td>

            <td class="crm-lc-qty">
                <label for="qc-item-qty-__INDEX__" class="crm-line-card-label">Qty</label>
                <input id="qc-item-qty-__INDEX__"
                       aria-label="Qty"
                       type="number"
                       name="items[__INDEX__][quantity]"
                       value="1"
                       min="1"
                       step="1"
                       inputmode="numeric"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                       required
                       class="quantity qc-cell-input font-mono"
                       style="text-align: center;">
            </td>

            <td class="crm-lc-unit">
                <label for="qc-item-unit-__INDEX__" class="crm-line-card-label">Unit</label>
                <select id="qc-item-unit-__INDEX__"
                        aria-label="Unit"
                        name="items[__INDEX__][unit]"
                        data-searchable="false"
                        class="item-unit qc-cell-select">
                    <option value="Nos">Nos</option>
                    <option value="Mtr">Mtr</option>
                    <option value="Box">Box</option>
                    <option value="Set">Set</option>
                    <option value="Job">Job</option>
                </select>
            </td>

            <td class="crm-lc-price">
                <label for="qc-item-price-__INDEX__" class="crm-line-card-label">Price (₹)</label>
                <input id="qc-item-price-__INDEX__"
                       aria-label="Price (₹)"
                       type="number"
                       name="items[__INDEX__][unit_price]"
                       value="0"
                       min="0"
                       step="0.01"
                       required
                       autocomplete="off"
                       class="unit-price qc-cell-input font-mono"
                       style="text-align: right;">
                <div class="item-admin-price-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right"></div>
            </td>

            <td class="crm-lc-gst">
                <label for="qc-item-gst-__INDEX__" class="crm-line-card-label">GST %</label>
                <select id="qc-item-gst-__INDEX__"
                        aria-label="GST %"
                        name="items[__INDEX__][tax_percent]"
                        data-searchable="false"
                        class="item-tax-percent qc-cell-select font-mono">
                    <option value="0">0%</option>
                    <option value="5">5%</option>
                    <option value="12">12%</option>
                    <option value="18" selected>18%</option>
                    <option value="28">28%</option>
                </select>
                <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap">₹0.00</div>
            </td>

            <td class="line-total crm-lc-total" style="text-align: right; padding-top: 15px; font-family: ui-monospace, monospace; font-weight: 700; font-size: 12.5px;">
                <span class="crm-line-card-base-hint">Base ₹0.00 + 18% GST</span>
                <span class="crm-lc-subtotal-val">₹0.00</span>
            </td>

            <td class="crm-lc-action" style="text-align: right; padding-top: 11px;">
                <button type="button"
                        class="remove-row crm-remove-icon-btn"
                        title="Remove line item"
                        aria-label="Remove line item">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </td>
        </tr>
    </template>

    {{-- Floating Portal for Quotation Product Autocomplete Search --}}
    <div id="quotation-product-dropdown"
         class="fixed z-[99999] hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-2xl divide-y divide-slate-100 dark:divide-slate-800">
    </div>

    <script>
        const isTechnician = {{ $isTechnician ? 'true' : 'false' }};
        const activeSuppliers = @js($suppliers ?? []);
        const quotationForm = document.getElementById('quotation-create-form');
        const customerSelect = document.getElementById('customer-lead-select');
        const customerMetaHint = document.getElementById('customer-meta-hint');
        const itemsBody = document.getElementById('items-body');
        const template = document.getElementById('item-row-template').innerHTML;
        const addRowButton = document.getElementById('add-row');
        const taxPercentInput = document.getElementById('tax_percent');
        const discountInput = document.getElementById('discount');
        const lineItemsCountEl = document.getElementById('line-items-count');

        let nextItemIndex = document.querySelectorAll('.item-row').length;
        let searchTimer = null;
        let searchController = null;

        const nextFormatNumbers = @js($nextFormatNumbers ?? ['1' => 'PITS/QUOT/26-27/01', '2' => 'NP/QUOT/26-27/01', '3' => 'LP/QUOT/26-27/01']);

        function formatDisplayDate(val) {
            if (!val) return '—';
            const dt = new Date(val + 'T00:00:00');
            if (isNaN(dt.getTime())) return val;
            return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Asia/Kolkata' });
        }

        function setCreateLayoutFormat(fmt) {
            const hiddenFmt = document.getElementById('create-pdf-format');
            if (hiddenFmt) hiddenFmt.value = fmt;
            const fmtLabels = { '1': 'Format 1 (Precision)', '2': 'Format 2 (NP Solutions)', '3': 'Format 3 (Linepix)' };
            const labelEl = document.getElementById('create-layout-label');
            if (labelEl) labelEl.textContent = fmtLabels[fmt] || `Format ${fmt}`;
            const idEl = document.getElementById('overview-identifier');
            if (idEl && nextFormatNumbers[fmt]) idEl.textContent = nextFormatNumbers[fmt];
            ['1', '2', '3'].forEach(f => {
                const tab = document.getElementById(`create-tab-fmt-${f}`);
                if (!tab) return;
                const dot = tab.querySelector('.tab-indicator');
                if (f === fmt) {
                    tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                    if (dot) dot.classList.remove('hidden');
                } else {
                    tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                    if (dot) dot.classList.add('hidden');
                }
            });
        }

        function setCreatePricingMode(mode) {
            const hiddenMode = document.getElementById('create-pricing-mode');
            if (hiddenMode) hiddenMode.value = mode;
            const pricingLabels = { 'itemized': 'With Product Cost & Total', 'total_only': 'Total Cost Only' };
            const labelEl = document.getElementById('create-pricing-label');
            if (labelEl) labelEl.textContent = pricingLabels[mode] || mode;
            ['itemized', 'total_only'].forEach(m => {
                const tab = document.getElementById(`create-tab-pricing-${m}`);
                if (!tab) return;
                const dot = tab.querySelector('.tab-indicator');
                if (m === mode) {
                    tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                    if (dot) dot.classList.remove('hidden');
                } else {
                    tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                    if (dot) dot.classList.add('hidden');
                }
            });
        }

        function saveAndOpenCreatePreview() {
            if (quotationForm) {
                quotationForm.requestSubmit();
            }
        }

        function updateFormCustomerTarget() {
            if (!customerSelect || !quotationForm) return;
            const leadId = customerSelect.value;
            const urlTemplate = quotationForm.dataset.storeUrlTemplate || '';
            quotationForm.action = leadId ? urlTemplate.replace('__LEAD_ID__', leadId) : '';

            const opt = leadId ? customerSelect.options[customerSelect.selectedIndex] : null;
            const nameEl = document.getElementById('overview-customer-name');
            const gstinEl = document.getElementById('overview-customer-gstin');
            const addrEl = document.getElementById('overview-customer-address');
            const dateEl = document.getElementById('overview-date-issued');
            const validEl = document.getElementById('overview-valid-until');
            if (nameEl) nameEl.textContent = opt?.dataset?.name || '—';
            if (gstinEl) gstinEl.textContent = opt?.dataset?.gstin || '—';
            if (addrEl) addrEl.textContent = opt?.dataset?.address || '—';
            if (dateEl) dateEl.textContent = formatDisplayDate(document.getElementById('quotation_date')?.value);
            if (validEl) validEl.textContent = formatDisplayDate(document.getElementById('valid_until')?.value);
        }

        document.getElementById('quotation_date')?.addEventListener('change', (e) => {
            const dateEl = document.getElementById('overview-date-issued');
            if (dateEl) dateEl.textContent = formatDisplayDate(e.target.value);
        });
        document.getElementById('valid_until')?.addEventListener('change', (e) => {
            const validEl = document.getElementById('overview-valid-until');
            if (validEl) validEl.textContent = formatDisplayDate(e.target.value);
        });

        function renumberRows() {
            const rows = document.querySelectorAll('.item-row');
            rows.forEach((row, idx) => {
                const numEl = row.querySelector('.row-num');
                if (numEl) numEl.textContent = idx + 1;
            });
            if (lineItemsCountEl) {
                lineItemsCountEl.textContent = rows.length;
            }
        }

        function detectCategory(itemName, category) {
            const cat = (category || '').toLowerCase().trim();
            const name = (itemName || '').toLowerCase().trim();

            if (['camera', 'recorder', 'cctv', 'nvr', 'dvr', 'cctv cameras & recorders'].includes(cat) ||
                /\b(camera|nvr|dvr|dome|bullet|ptz|cctv|channel|4mp|2mp|8mp|hikvision|dahua|cp plus|uniview)\b/i.test(name)) {
                return 'CCTV Cameras & Recorders';
            }
            if (['storage', 'hdd', 'hard_disk', 'hard drives & storage'].includes(cat) ||
                /\b(hdd|hard\s*disk|purple|skyhawk|surveillance\s*hdd|\dtb|\d\s*tb|western digital|seagate)\b/i.test(name)) {
                return 'Hard Drives & Storage';
            }
            if (['networking', 'switch', 'router', 'networking (poe switches, routers, patch panels)'].includes(cat) ||
                /\b(poe|switch|router|patch\s*panel|rj45|gigabit|sfp|d-link|tp-link|cisco)\b/i.test(name)) {
                return 'Networking (PoE Switches, Routers, Patch Panels)';
            }
            if (['cable', 'cables', 'conduit', 'wire', 'cables & conduits'].includes(cat) ||
                /\b(cable|cat6|cat5|lan\s*cable|wire|conduit|casing|pvc\s*pipe|patch\s*cord)\b/i.test(name)) {
                return 'Cables & Conduits';
            }
            if (['power', 'smps', 'ups', 'battery', 'rack', 'power supplies, batteries & racks'].includes(cat) ||
                /\b(smps|power\s*supply|ups|battery|rack|4u|6u|9u|12v|adapter)\b/i.test(name)) {
                return 'Power Supplies, Batteries & Racks';
            }
            return null;
        }

        function getSuggestedSuppliers(itemName, category) {
            const cat = detectCategory(itemName, category);
            if (!cat || !Array.isArray(activeSuppliers)) return [];
            return activeSuppliers.filter(s => {
                if (!s.categories) return false;
                if (Array.isArray(s.categories)) return s.categories.includes(cat);
                return String(s.categories).includes(cat);
            });
        }

        function updateRowSupplierHint(row, product = null) {
            const hintEl = row.querySelector('.item-supplier-hint');
            if (!hintEl) return;
            const itemName = row.querySelector('.item-name')?.value || '';
            const cat = detectCategory(itemName, product?.category);
            if (!cat) {
                hintEl.innerHTML = '';
                return;
            }
            const suppliers = getSuggestedSuppliers(itemName, product?.category);
            let html = `<div class="flex flex-wrap items-center gap-1.5 text-xs">`;
            html += `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">${escapeHtml(cat)}</span>`;
            if (suppliers.length > 0) {
                suppliers.slice(0, 2).forEach(s => {
                    const phone = s.phone ? ` (${escapeHtml(s.phone)})` : '';
                    html += `<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">${escapeHtml(s.name)}${phone}</span>`;
                });
            }
            html += `</div>`;
            hintEl.innerHTML = html;
        }

        function amountInWords(num) {
            const val = Math.max(0, Math.round((parseFloat(num) || 0) * 100) / 100);
            const whole = Math.floor(val);
            const paise = Math.round((val - whole) * 100);
            const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
            const twoDigits = (n) => n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
            const toWords = (n) => {
                if (n === 0) return 'Zero';
                let res = '';
                const crore = Math.floor(n / 10000000); n %= 10000000;
                const lakh = Math.floor(n / 100000); n %= 100000;
                const thousand = Math.floor(n / 1000); n %= 1000;
                const hundred = Math.floor(n / 100); n %= 100;
                if (crore) res += toWords(crore) + ' Crore ';
                if (lakh) res += twoDigits(lakh) + ' Lakh ';
                if (thousand) res += twoDigits(thousand) + ' Thousand ';
                if (hundred) res += ones[hundred] + ' Hundred ';
                if (n) res += twoDigits(n);
                return res.trim();
            };
            let out = toWords(whole) + ' Rupees';
            if (paise > 0) out += ' and ' + toWords(paise) + ' Paise';
            return out + ' only';
        }

        function money(value) {
            return new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(value);
        }

        function calculateTotals() {
            let subtotal = 0;
            let totalQty = 0;
            let rawTaxTotal = 0;
            const rowsData = [];

            document.querySelectorAll('.item-row').forEach((row) => {
                const quantity = parseFloat(row.querySelector('.quantity')?.value) || 0;
                const unitPrice = parseFloat(row.querySelector('.unit-price')?.value) || 0;
                const itemTaxInput = row.querySelector('.item-tax-percent');
                const itemTaxPercent = itemTaxInput && itemTaxInput.value !== ''
                    ? (parseFloat(itemTaxInput.value) || 0)
                    : (parseFloat(taxPercentInput?.value) || 18);
                const lineBase = quantity * unitPrice;
                const lineGst = lineBase * (itemTaxPercent / 100);

                const gstHintEl = row.querySelector('.item-gst-amount-hint');
                if (gstHintEl) {
                    gstHintEl.textContent = money(lineGst);
                }
                const lineTotalEl = row.querySelector('.line-total');
                if (lineTotalEl) {
                    lineTotalEl.innerHTML = `<span class="crm-line-card-base-hint">Base ${money(lineBase)} + ${itemTaxPercent}% GST</span><span class="crm-lc-subtotal-val">${money(lineBase)}</span>`;
                }
                totalQty += quantity;
                subtotal += lineBase;
                rawTaxTotal += lineGst;
                rowsData.push({ lineBase, itemTaxPercent });
            });

            const tfootQty = document.getElementById('tfoot-total-qty');
            if (tfootQty) tfootQty.textContent = String(totalQty);
            const tfootTax = document.getElementById('tfoot-total-tax');
            if (tfootTax) tfootTax.textContent = money(rawTaxTotal);
            const tfootBase = document.getElementById('tfoot-total-base');
            if (tfootBase) tfootBase.textContent = money(subtotal);

            const discount = parseFloat(discountInput?.value) || 0;
            const taxableAmount = Math.max(subtotal - discount, 0);
            const discountRatio = subtotal > 0 ? (taxableAmount / subtotal) : 1;

            let taxAmount = 0;
            rowsData.forEach(({ lineBase, itemTaxPercent }) => {
                taxAmount += (lineBase * discountRatio) * (itemTaxPercent / 100);
            });
            const cgstAmount = Math.round((taxAmount / 2) * 100) / 100;
            const sgstAmount = Math.round((taxAmount - cgstAmount) * 100) / 100;
            const grandTotal = Math.floor(Math.max(0, taxableAmount + taxAmount) + 0.5);

            const uniqueRates = [...new Set(rowsData.map(r => r.itemTaxPercent))];
            const halfRateLabel = uniqueRates.length === 1
                ? `@${Number.isInteger(uniqueRates[0] / 2) ? (uniqueRates[0] / 2) : (uniqueRates[0] / 2).toFixed(2).replace(/\.?0+$/, '')}%`
                : '';

            const subDisplay = document.getElementById('subtotal-display');
            if (subDisplay) subDisplay.textContent = money(subtotal);
            const cgstLabelEl = document.getElementById('cgst-label');
            if (cgstLabelEl) cgstLabelEl.textContent = `CGST${halfRateLabel}`;
            const sgstLabelEl = document.getElementById('sgst-label');
            if (sgstLabelEl) sgstLabelEl.textContent = `SGST${halfRateLabel}`;
            const cgstDisplay = document.getElementById('cgst-display');
            if (cgstDisplay) cgstDisplay.textContent = money(cgstAmount);
            const sgstDisplay = document.getElementById('sgst-display');
            if (sgstDisplay) sgstDisplay.textContent = money(sgstAmount);
            const gtDisplay = document.getElementById('grand-total-display');
            if (gtDisplay) gtDisplay.textContent = money(grandTotal);
            const wordsDisplay = document.getElementById('amount-in-words-display');
            if (wordsDisplay) wordsDisplay.textContent = amountInWords(grandTotal);
        }

        function updateRowAdminPriceHint(row, adminPrice) {
            const hintEl = row.querySelector('.item-admin-price-hint');
            if (!hintEl) return;
            const price = parseFloat(adminPrice) || 0;
            if (price > 0 && isTechnician) {
                hintEl.innerHTML = `<span class="inline-flex items-center gap-1 font-semibold text-amber-700 dark:text-amber-400">Admin Min: <strong>${money(price)}</strong></span>`;
            } else if (price > 0) {
                hintEl.innerHTML = `<span>Base: ${money(price)}</span>`;
            } else {
                hintEl.innerHTML = '';
            }
        }

        function validateRowUnitPrice(row) {
            const unitPriceInput = row.querySelector('.unit-price');
            const hintEl = row.querySelector('.item-admin-price-hint');
            if (!unitPriceInput) return true;

            const adminPrice = parseFloat(unitPriceInput.dataset.adminPrice) || 0;
            const enteredPrice = parseFloat(unitPriceInput.value) || 0;

            if (isTechnician && adminPrice > 0 && enteredPrice < (adminPrice - 0.001)) {
                unitPriceInput.classList.add('border-rose-500', 'bg-rose-50/60', 'text-rose-700');
                if (hintEl) {
                    hintEl.innerHTML = `<span class="text-rose-600 dark:text-rose-400 font-bold">Min price is ${money(adminPrice)}</span>`;
                }
                return false;
            } else {
                unitPriceInput.classList.remove('border-rose-500', 'bg-rose-50/60', 'text-rose-700');
                if (hintEl && adminPrice > 0) {
                    updateRowAdminPriceHint(row, adminPrice);
                }
                return true;
            }
        }

        const productDropdown = document.getElementById('quotation-product-dropdown');
        let activeRow = null;
        let quickAddTargetRow = null;
        let activeInput = null;
        let highlightedIndex = -1;
        let currentProducts = [];
        let lowStockOnly = false;

        function hideAllProductResults() {
            if (productDropdown) {
                productDropdown.innerHTML = '';
                productDropdown.classList.add('hidden');
            }
            activeRow = null;
            activeInput = null;
            highlightedIndex = -1;
            currentProducts = [];
        }

        function positionDropdown(input) {
            if (!input || !productDropdown) return;
            const rect = input.getBoundingClientRect();
            const availableWidth = Math.max(0, window.innerWidth - 32);
            const targetWidth = Math.min(Math.max(rect.width, 380), availableWidth);
            const spaceBelow = window.innerHeight - rect.bottom;
            const dropdownHeight = Math.min(productDropdown.scrollHeight || 260, 280);

            if (spaceBelow < dropdownHeight + 10 && rect.top > dropdownHeight + 10) {
                productDropdown.style.top = `${Math.max(10, rect.top - dropdownHeight - 6)}px`;
            } else {
                productDropdown.style.top = `${rect.bottom + 6}px`;
            }

            let left = rect.left;
            if (left + targetWidth > window.innerWidth - 16) {
                left = window.innerWidth - targetWidth - 16;
            }
            productDropdown.style.left = `${Math.max(16, left)}px`;
            productDropdown.style.width = `${targetWidth}px`;
        }

        function updateHighlight() {
            if (!productDropdown) return;
            const buttons = productDropdown.querySelectorAll('.product-item-btn');
            buttons.forEach((btn, idx) => {
                if (idx === highlightedIndex) {
                    btn.classList.add('bg-blue-50/90', 'dark:bg-slate-800', 'border-l-blue-600', 'dark:border-l-blue-400');
                    btn.classList.remove('border-l-transparent');
                    btn.scrollIntoView({ block: 'nearest' });
                } else {
                    btn.classList.remove('bg-blue-50/90', 'dark:bg-slate-800', 'border-l-blue-600', 'dark:border-l-blue-400');
                    btn.classList.add('border-l-transparent');
                }
            });
        }

        function escapeHtml(value) {
            const element = document.createElement('div');
            element.textContent = value || '';
            return element.innerHTML;
        }

        function selectProduct(row, product) {
            if (!row || !product) return;
            row.querySelector('.product-id').value = product.id;
            row.querySelector('.item-name').value = product.name;
            row.querySelector('.item-description').value = product.description || '';
            const hsnInput = row.querySelector('.item-hsn');
            if (hsnInput && product.hsn_code) {
                hsnInput.value = String(product.hsn_code).replace(/[^0-9]/g, '').slice(0, 8);
            }
            row.querySelector('.item-unit').value = product.unit;

            const unitPriceInput = row.querySelector('.unit-price');
            const minPrice = parseFloat(product.unit_price) || 0;
            if (unitPriceInput) {
                unitPriceInput.value = minPrice;
                unitPriceInput.dataset.adminPrice = minPrice;
                if (isTechnician && minPrice > 0) {
                    unitPriceInput.min = minPrice;
                }
            }

            hideAllProductResults();
            updateRowSupplierHint(row, product);
            updateRowAdminPriceHint(row, minPrice);
            validateRowUnitPrice(row);
            calculateTotals();

            const quantityInput = row.querySelector('.quantity');
            if (quantityInput) {
                quantityInput.focus();
                quantityInput.select();
            }
        }

        function prependAddCatalogOption(row, searchText = '') {
            if (!productDropdown) return;
            const headerBar = document.createElement('div');
            headerBar.className = 'sticky top-0 z-10 w-full px-4 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2';

            const addBtn = document.createElement('button');
            addBtn.type = 'button';
            addBtn.className = 'text-left text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1.5 cursor-pointer transition';
            addBtn.innerHTML = `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg><span>+ Add Product to Catalog</span>`;
            const openCatalogModal = (event) => {
                event.preventDefault();
                event.stopPropagation();
                quickAddTargetRow = row;
                hideAllProductResults();
                if (typeof window.openQuickAddProductModal === 'function') {
                    window.openQuickAddProductModal({ name: searchText });
                } else {
                    window.dispatchEvent(new CustomEvent('open-quick-add-product', { detail: { name: searchText } }));
                }
            };
            addBtn.addEventListener('mousedown', openCatalogModal);
            addBtn.addEventListener('click', openCatalogModal);

            const lowBtn = document.createElement('button');
            lowBtn.type = 'button';
            lowBtn.className = lowStockOnly
                ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-600 text-white border border-amber-700 cursor-pointer transition shrink-0'
                : 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-amber-950/50 cursor-pointer transition shrink-0';
            lowBtn.textContent = 'Low Stock';
            lowBtn.addEventListener('mousedown', (event) => {
                event.preventDefault();
                event.stopPropagation();
                lowStockOnly = !lowStockOnly;
                showProductResults(row, activeInput ? activeInput.value : searchText);
            });

            headerBar.appendChild(addBtn);
            headerBar.appendChild(lowBtn);
            productDropdown.prepend(headerBar);
        }

        async function showProductResults(row, searchValue) {
            activeRow = row;
            activeInput = row.querySelector('.item-name');
            const searchText = (searchValue || '').trim();

            if (searchText.length < 1 && !lowStockOnly) {
                hideAllProductResults();
                return;
            }

            if (searchController) searchController.abort();
            searchController = new AbortController();

            try {
                const response = await fetch(
                    `{{ route('products.search') }}?q=${encodeURIComponent(searchText)}${lowStockOnly ? '&low_stock=1' : ''}`,
                    { headers: { Accept: 'application/json' }, signal: searchController.signal }
                );
                if (!response.ok) throw new Error('Product search failed.');

                const products = await response.json();
                currentProducts = products;
                highlightedIndex = -1;

                if (products.length === 0) {
                    productDropdown.innerHTML = `
                        <div class="px-4 py-3.5 text-xs text-slate-500 dark:text-slate-400 text-center font-medium">
                            No catalogue product found for "<span class="text-slate-800 dark:text-slate-200 font-bold">${escapeHtml(searchText)}</span>". Enter custom specification manually.
                        </div>
                    `;
                    prependAddCatalogOption(row, searchText);
                    positionDropdown(activeInput);
                    productDropdown.classList.remove('hidden');
                    return;
                }

                productDropdown.innerHTML = '';
                prependAddCatalogOption(row, searchText);
                products.forEach((product, idx) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.index = idx;
                    button.className = 'product-item-btn w-full px-4 py-3 text-left transition-colors flex items-start justify-between gap-3 cursor-pointer bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/80 border-l-4 border-l-transparent group';

                    const stockQty = Number(product.net_stock ?? product.stock_quantity ?? 0);
                    const stockUnit = product.unit ? ` ${escapeHtml(product.unit)}` : '';
                    const stockCls = stockQty > 5
                        ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border-emerald-200/80 dark:border-emerald-800/50'
                        : (stockQty > 0
                            ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-800/50'
                            : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border-rose-200/80 dark:border-rose-800/50');
                    const stockText = `Stock: ${stockQty}${stockUnit}`;

                    button.innerHTML = `
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-xs text-slate-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                ${escapeHtml(product.name)}
                            </div>
                            ${product.description ? `<div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">${escapeHtml(product.description)}</div>` : ''}
                        </div>
                        <div class="shrink-0 text-right flex flex-col items-end gap-1">
                            ${product.unit_price ? `
                            <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200/80 dark:border-emerald-800/50">
                                ${money(product.unit_price)}
                            </span>
                            ` : ''}
                            <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-semibold border ${stockCls}">
                                ${stockText}
                            </span>
                        </div>
                    `;

                    button.addEventListener('mousedown', (event) => {
                        event.preventDefault();
                        selectProduct(row, product);
                    });

                    productDropdown.appendChild(button);
                });

                positionDropdown(activeInput);
                productDropdown.classList.remove('hidden');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    productDropdown.innerHTML = `<div class="px-4 py-3 text-xs text-rose-500 text-center">Unable to search catalogue products.</div>`;
                    positionDropdown(activeInput);
                    productDropdown.classList.remove('hidden');
                }
            }
        }

        function bindRowEvents(row) {
            const itemNameInput = row.querySelector('.item-name');
            const productIdInput = row.querySelector('.product-id');
            const quantityInput = row.querySelector('.quantity');
            const unitPriceInput = row.querySelector('.unit-price');
            const removeButton = row.querySelector('.remove-row');

            itemNameInput.addEventListener('input', () => {
                productIdInput.value = '';
                updateRowSupplierHint(row);
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => showProductResults(row, itemNameInput.value), 200);
            });

            itemNameInput.addEventListener('focus', () => {
                if (itemNameInput.value.trim() !== '') showProductResults(row, itemNameInput.value);
            });

            itemNameInput.addEventListener('blur', () => {
                if (!productIdInput.value && currentProducts && currentProducts.length > 0) {
                    const typedText = itemNameInput.value.trim().toLowerCase();
                    const exactMatch = currentProducts.find(p => p.name.trim().toLowerCase() === typedText)
                        || (currentProducts.length === 1 && currentProducts[0].name.toLowerCase().includes(typedText) ? currentProducts[0] : null);
                    if (exactMatch) selectProduct(row, exactMatch);
                }
                setTimeout(() => hideAllProductResults(), 200);
            });

            itemNameInput.addEventListener('keydown', (e) => {
                if (!productDropdown || productDropdown.classList.contains('hidden') || currentProducts.length === 0) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightedIndex = (highlightedIndex + 1) % currentProducts.length;
                    updateHighlight();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightedIndex = (highlightedIndex - 1 + currentProducts.length) % currentProducts.length;
                    updateHighlight();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const targetIdx = highlightedIndex >= 0 ? highlightedIndex : 0;
                    if (targetIdx >= 0 && targetIdx < currentProducts.length) selectProduct(row, currentProducts[targetIdx]);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    hideAllProductResults();
                }
            });

            quantityInput.addEventListener('input', calculateTotals);
            row.querySelector('.item-tax-percent')?.addEventListener('input', calculateTotals);
            unitPriceInput.addEventListener('input', () => {
                validateRowUnitPrice(row);
                calculateTotals();
            });
            unitPriceInput.addEventListener('change', () => {
                validateRowUnitPrice(row);
                calculateTotals();
            });

            removeButton.addEventListener('click', () => {
                const rows = document.querySelectorAll('.item-row');
                if (rows.length === 1) {
                    if (typeof crmAlert === 'function') crmAlert('A quotation must contain at least one item.');
                    else alert('A quotation must contain at least one item.');
                    return;
                }
                hideAllProductResults();
                row.remove();
                renumberRows();
                calculateTotals();
            });
        }

        window.addEventListener('scroll', () => {
            if (activeInput && productDropdown && !productDropdown.classList.contains('hidden')) positionDropdown(activeInput);
        }, true);

        window.addEventListener('resize', () => {
            if (activeInput && productDropdown && !productDropdown.classList.contains('hidden')) positionDropdown(activeInput);
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('#quotation-product-dropdown') && !event.target.closest('.item-name')) {
                hideAllProductResults();
            }
        });

        function addNewItemRow() {
            const index = nextItemIndex++;
            itemsBody.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', index));
            const row = itemsBody.lastElementChild;
            const rowTaxInput = row.querySelector('.item-tax-percent');
            if (rowTaxInput && taxPercentInput && taxPercentInput.value !== '') {
                rowTaxInput.value = taxPercentInput.value;
            }
            bindRowEvents(row);
            renumberRows();
            return row;
        }

        addRowButton.addEventListener('click', () => {
            const row = addNewItemRow();
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            row.querySelector('.item-name').focus();
            calculateTotals();
        });

        document.querySelectorAll('.item-row').forEach((row) => {
            bindRowEvents(row);
            updateRowSupplierHint(row);
            const unitPriceInput = row.querySelector('.unit-price');
            if (unitPriceInput && parseFloat(unitPriceInput.value) > 0) {
                unitPriceInput.dataset.adminPrice = unitPriceInput.value;
                updateRowAdminPriceHint(row, unitPriceInput.value);
            }
        });

        const termsPreset = document.getElementById('terms-preset');
        const notesEl = document.getElementById('notes');
        if (termsPreset && notesEl) {
            const presets = {
                estimate: "1. Taxes: As mentioned above.\n2. Delivery: 15 Days after receiving Advance Payment / PO.\n3. Validity: Prices valid for 15 days from quotation date.",
                installation: "1. 2-Year standard OEM warranty on cameras & NVR.\n2. 50% advance with PO, 40% on material delivery, 10% after commissioning.\n3. Civil/electrical earthing & internet connectivity by client.",
                amc: "1. Comprehensive/Non-comprehensive AMC covers quarterly preventive maintenance.\n2. Breakdown support within 24 working hours.\n3. Physical/lightning/surge damage excluded from standard warranty."
            };
            termsPreset.addEventListener('change', () => {
                if (presets[termsPreset.value]) notesEl.value = presets[termsPreset.value];
            });
        }

        const customerSearchInput = document.getElementById('customer-search-input');
        const customerDropdownToggle = document.getElementById('customer-dropdown-toggle');
        const customerDropdownPanel = document.getElementById('customer-dropdown-panel');
        const customerDropdownChevron = document.getElementById('customer-dropdown-chevron');
        const customerOptionBtns = document.querySelectorAll('.customer-option-btn');

        function filterCustomerOptions(query = '') {
            const tokens = query.trim().toLowerCase().split(/\s+/).filter(Boolean);
            customerOptionBtns.forEach((btn) => {
                const hay = (btn.dataset.search || '').toLowerCase();
                const matches = tokens.length === 0 || tokens.every((t) => hay.includes(t));
                btn.classList.toggle('hidden', !matches);
            });
        }

        function openCustomerDropdown(showAll = false) {
            if (!customerDropdownPanel) return;
            customerDropdownPanel.classList.remove('hidden');
            customerDropdownChevron?.classList.add('rotate-180');
            filterCustomerOptions(showAll ? '' : (customerSearchInput?.value || ''));
        }

        function closeCustomerDropdown() {
            if (!customerDropdownPanel) return;
            customerDropdownPanel.classList.add('hidden');
            customerDropdownChevron?.classList.remove('rotate-180');
        }

        if (customerSearchInput && customerDropdownPanel) {
            customerSearchInput.addEventListener('focus', () => {
                openCustomerDropdown(true);
            });

            customerSearchInput.addEventListener('input', () => {
                if (customerSelect) {
                    customerSelect.value = '';
                    updateFormCustomerTarget();
                }
                customerSearchInput.classList.remove('font-semibold');
                openCustomerDropdown(false);
            });

            customerDropdownToggle?.addEventListener('click', (e) => {
                e.stopPropagation();
                if (customerDropdownPanel.classList.contains('hidden')) {
                    customerSearchInput.focus();
                    openCustomerDropdown(true);
                } else {
                    closeCustomerDropdown();
                }
            });

            customerOptionBtns.forEach((btn) => {
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    const id = btn.dataset.id || '';
                    const label = btn.dataset.label || '';
                    if (customerSelect) {
                        customerSelect.value = id;
                        updateFormCustomerTarget();
                    }
                    customerSearchInput.value = label;
                    customerSearchInput.classList.toggle('font-semibold', id !== '');
                    customerOptionBtns.forEach((b) => {
                        const picked = (b.dataset.id || '') === id;
                        b.querySelector('.customer-check')?.classList.toggle('hidden', !picked);
                        b.classList.toggle('bg-blue-50/60', picked && id !== '');
                        b.classList.toggle('dark:bg-slate-800/70', picked);
                    });
                    closeCustomerDropdown();
                });
            });

            document.addEventListener('click', (event) => {
                if (!event.target.closest('#customer-dropdown-wrap')) {
                    closeCustomerDropdown();
                }
            });
        }

        if (customerSelect) {
            customerSelect.addEventListener('change', updateFormCustomerTarget);
            updateFormCustomerTarget();
        }

        if (quotationForm) {
            quotationForm.addEventListener('submit', (e) => {
                if (customerSelect && !customerSelect.value) {
                    e.preventDefault();
                    customerSearchInput?.focus();
                    openCustomerDropdown(true);
                    if (typeof crmAlert === 'function') {
                        crmAlert('Please select a Customer before saving the quotation.');
                    } else {
                        alert('Please select a Customer before saving the quotation.');
                    }
                    return;
                }

                if (isTechnician) {
                    let hasViolation = false;
                    let firstViolatingRow = null;
                    document.querySelectorAll('.item-row').forEach((row) => {
                        if (!validateRowUnitPrice(row)) {
                            hasViolation = true;
                            if (!firstViolatingRow) firstViolatingRow = row;
                        }
                    });
                    if (hasViolation) {
                        e.preventDefault();
                        if (firstViolatingRow) {
                            const input = firstViolatingRow.querySelector('.unit-price');
                            if (input) { input.focus(); input.select(); }
                        }
                        if (typeof crmAlert === 'function') {
                            crmAlert('Cannot submit quotation: One or more products have a price lower than the Admin scheduled price.');
                        } else {
                            alert('Cannot submit quotation: One or more products have a price lower than the Admin scheduled price.');
                        }
                    }
                }
            });
        }

        window.addEventListener('product-created-in-catalog', (e) => {
            const product = e.detail;
            if (!product) return;
            let row = quickAddTargetRow || activeRow;
            quickAddTargetRow = null;
            if (!row || row.querySelector('.product-id')?.value) {
                const emptyRow = Array.from(document.querySelectorAll('.item-row')).find(r => !r.querySelector('.product-id')?.value && !r.querySelector('.item-name')?.value);
                row = emptyRow || addNewItemRow();
            }
            selectProduct(row, product);
        });

        taxPercentInput?.addEventListener('input', calculateTotals);
        discountInput?.addEventListener('input', calculateTotals);

        renumberRows();
        calculateTotals();
    </script>
</x-app-layout>
