<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold leading-tight text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-[0_0_10px_#10b981]"></span>
                    Cost and profit
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 font-medium">Operating profit calculated without tax, minus employee salary disbursements &amp; hardware buy cost</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('analytics.cost-profit.export-pdf', ['range' => $selectedRange, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
                   class="crm-btn-primary btn-amber inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white text-xs font-extrabold shadow-md transition"
                   style="background-color: var(--crm-accent, #2563eb);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Export Cost-Profit PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="pg-wrap">
        <div class="pg-inner space-y-6">

            {{-- Navigation Sub-Tabs Centered --}}
            <div class="flex items-center justify-center gap-2.5 py-1 overflow-x-auto">
                <a href="{{ route('analytics.index', ['range' => $selectedRange]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition whitespace-nowrap {{ request()->routeIs('analytics.index') ? 'bg-blue-600 text-white font-bold shadow-xs' : 'bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 shadow-xs' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('analytics.index') ? 'text-white' : 'text-slate-700 dark:text-slate-300' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                    <span>Executive Overview</span>
                </a>
                <a href="{{ route('analytics.technicians', ['range' => $selectedRange]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition whitespace-nowrap {{ request()->routeIs('analytics.technicians') ? 'bg-blue-600 text-white font-bold shadow-xs' : 'bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 shadow-xs' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('analytics.technicians') ? 'text-white' : 'text-slate-700 dark:text-slate-300' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.32l-3.276 3.277a3.004 3.004 0 01-2.25 2.25l-3.276-3.276a4.5 4.5 0 00-6.32 4.486c.118.58.094 1.193-.07 1.743"/></svg>
                    <span>Technician Performance (FTFR &amp; MTTR)</span>
                </a>
                <a href="{{ route('analytics.cost-profit', ['range' => $selectedRange]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition whitespace-nowrap {{ request()->routeIs('analytics.cost-profit') ? 'bg-blue-600 text-white font-bold shadow-xs' : 'bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 shadow-xs' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('analytics.cost-profit') ? 'text-white' : 'text-slate-700 dark:text-slate-300' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Cost &amp; Profit Analysis</span>
                </a>
            </div>

            {{-- Date Range Filter Bar --}}
            <div class="pg-card p-4 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] mr-2">Analysis Period:</span>
                    <a href="{{ route('analytics.cost-profit', ['range' => 'today']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition {{ $selectedRange === 'today' ? 'crm-pill-active text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}"
                       @if($selectedRange === 'today') style="background-color: var(--crm-accent, #2563eb);" @endif>
                        Today
                    </a>
                    <a href="{{ route('analytics.cost-profit', ['range' => 'this_month']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition {{ $selectedRange === 'this_month' ? 'crm-pill-active text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}"
                       @if($selectedRange === 'this_month') style="background-color: var(--crm-accent, #2563eb);" @endif>
                        This Month
                    </a>
                    <a href="{{ route('analytics.cost-profit', ['range' => 'last_month']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition {{ $selectedRange === 'last_month' ? 'crm-pill-active text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}"
                       @if($selectedRange === 'last_month') style="background-color: var(--crm-accent, #2563eb);" @endif>
                        Last Month
                    </a>
                    <a href="{{ route('analytics.cost-profit', ['range' => 'this_quarter']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition {{ $selectedRange === 'this_quarter' ? 'crm-pill-active text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}"
                       @if($selectedRange === 'this_quarter') style="background-color: var(--crm-accent, #2563eb);" @endif>
                        This Quarter
                    </a>
                    <a href="{{ route('analytics.cost-profit', ['range' => 'this_year']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition {{ $selectedRange === 'this_year' ? 'crm-pill-active text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}"
                       @if($selectedRange === 'this_year') style="background-color: var(--crm-accent, #2563eb);" @endif>
                        This Year (FY)
                    </a>
                    <a href="{{ route('analytics.cost-profit', ['range' => 'all_time']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition {{ $selectedRange === 'all_time' ? 'crm-pill-active text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}"
                       @if($selectedRange === 'all_time') style="background-color: var(--crm-accent, #2563eb);" @endif>
                        All Time
                    </a>
                </div>

                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-900 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-white/5">
                    Date Window: <strong class="text-slate-900 dark:text-white">{{ $startDate->format('d M Y') }} - {{ $endDate->format('d M Y') }}</strong>
                </div>
            </div>

            @if(($data['financials']['revenue_without_tax'] ?? 0) <= 0)
                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="text-amber-800 dark:text-amber-300 font-semibold">
                        No billings or invoices recorded in this date window (<strong>{{ $startDate->format('d M Y') }} – {{ $endDate->format('d M Y') }}</strong>).
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('analytics.cost-profit', ['range' => 'this_month']) }}" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-bold hover:bg-amber-700 transition">View This Month</a>
                        <a href="{{ route('analytics.cost-profit', ['range' => 'all_time']) }}" class="px-3 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-300 font-bold hover:bg-amber-100 dark:hover:bg-slate-700 transition">View All Time</a>
                    </div>
                </div>
            @endif

            {{-- 5 High-Impact KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

                {{-- Revenue Without Tax --}}
                <div class="bg-white dark:bg-[#0f172a] p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Revenue (Without Tax)</span>
                            <span class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold">Subtotal Billings</span>
                        </div>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6H2.25m0 0v10.5m0-10.5h16.5m-16.5 0a2.25 2.25 0 00-2.25 2.25v7.5a2.25 2.25 0 002.25 2.25m16.5-12a2.25 2.25 0 012.25 2.25v7.5a2.25 2.25 0 01-2.25 2.25m-16.5-12h16.5M12 9.75a2.25 2.25 0 100 4.5 2.25 2.25 0 000-4.5z"/></svg>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-slate-900 dark:text-white leading-tight font-heading">₹{{ number_format($data['financials']['revenue_without_tax'], 2) }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1">
                            <span>+ ₹{{ number_format($data['financials']['tax_collected_cost'], 2) }} GST</span>
                        </div>
                    </div>
                </div>

                {{-- Product Buy Cost (COGS) --}}
                <div class="bg-white dark:bg-[#0f172a] p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Product Buy Cost</span>
                            <span class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold">Hardware COGS</span>
                        </div>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-slate-900 dark:text-white leading-tight font-heading">₹{{ number_format($data['financials']['product_buy_cost'], 2) }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Equipment purchase cost
                        </div>
                    </div>
                </div>

                {{-- Gross Profit (Without Tax) --}}
                <div class="bg-white dark:bg-[#0f172a] p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Gross Profit</span>
                            <span class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold">Pre-Tax Margin</span>
                        </div>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-slate-900 dark:text-white leading-tight font-heading">₹{{ number_format($data['financials']['gross_profit_without_tax'], 2) }}</div>
                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-1">
                            {{ $data['financials']['gross_margin_without_tax_percent'] }}% Gross Margin
                        </div>
                    </div>
                </div>

                {{-- Employee Salary & Worker Cost --}}
                <div class="bg-white dark:bg-[#0f172a] p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Salary &amp; Worker Cost</span>
                            <span class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold">Staff + Site Labor</span>
                        </div>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-extrabold text-slate-900 dark:text-white leading-tight font-heading">₹{{ number_format(($data['financials']['employee_salary_cost'] ?? 0) + ($data['financials']['worker_cost'] ?? 0), 2) }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Staff ₹{{ number_format($data['financials']['employee_salary_cost'] ?? 0, 0) }} • Workers ₹{{ number_format($data['financials']['worker_cost'] ?? 0, 0) }}
                        </div>
                    </div>
                </div>

                {{-- NET OPERATING PROFIT / LOSS (Without Tax) --}}
                <div class="bg-white dark:bg-[#0f172a] p-5 rounded-2xl border-2 {{ $data['financials']['net_profit_without_tax'] >= 0 ? 'border-emerald-500/50 bg-gradient-to-br from-emerald-50/20 dark:from-emerald-950/20 to-transparent' : 'border-rose-500/50 bg-gradient-to-br from-rose-50/20 dark:from-rose-950/20 to-transparent' }} shadow-lg flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider {{ $data['financials']['net_profit_without_tax'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} block">NET {{ $data['financials']['net_profit_without_tax'] >= 0 ? 'PROFIT' : 'LOSS' }} (Without Tax)</span>
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">After COGS, Salary &amp; Workers</span>
                        </div>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0012 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 01-2.031.352 5.988 5.988 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 01-2.031.352 5.989 5.989 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971z"/></svg>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black leading-tight font-heading {{ $data['financials']['net_profit_without_tax'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            ₹{{ number_format($data['financials']['net_profit_without_tax'], 2) }}
                        </div>
                        <div class="text-[11px] font-extrabold {{ $data['financials']['net_profit_without_tax'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} mt-1">
                            {{ $data['financials']['net_margin_percent'] }}% Net Operating Margin
                        </div>
                    </div>
                </div>

            </div>

            {{-- Procurement, Warehouse Storeroom Stock, Net Cash & GST ITC Strip --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-[#0f172a] p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Total Purchased Cost (POs)</span>
                    <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-1 font-heading">₹{{ number_format($data['procurement']['po_total_procurement_cost'] ?? 0, 2) }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Paid ₹{{ number_format($data['procurement']['po_amount_paid'] ?? 0, 0) }} &bull; Pending ₹{{ number_format($data['procurement']['po_amount_pending'] ?? 0, 0) }}
                    </div>
                </div>
                <div class="bg-white dark:bg-[#0f172a] p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 block">Warehouse Storeroom Stock Cost</span>
                    <div class="text-xl font-extrabold text-indigo-600 dark:text-indigo-300 mt-1 font-heading">₹{{ number_format($data['warehouse_stock']['warehouse_stock_cost'] ?? 0, 2) }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        {{ number_format($data['warehouse_stock']['total_units_in_stock'] ?? 0) }} units &bull; Retail ₹{{ number_format($data['warehouse_stock']['warehouse_stock_sale_value'] ?? 0, 0) }}
                    </div>
                </div>
                <div class="bg-white dark:bg-[#0f172a] p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400 block">Net Cash Position (AR − AP)</span>
                    @php $netCash = $data['financials']['net_cash_position'] ?? 0; @endphp
                    <div class="text-xl font-extrabold {{ $netCash >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} mt-1 font-heading">₹{{ number_format($netCash, 2) }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Receivable ₹{{ number_format($data['financials']['total_receivables'] ?? 0, 0) }} − Payable ₹{{ number_format($data['financials']['po_amount_pending'] ?? 0, 0) }}
                    </div>
                </div>
                <div class="bg-white dark:bg-[#0f172a] p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 block">GST ITC Credit &amp; Pipeline</span>
                    <div class="text-xl font-extrabold text-amber-600 dark:text-amber-300 mt-1 font-heading">₹{{ number_format($data['procurement']['itc_credit_available'] ?? 0, 2) }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Available Input GST Credit &bull; Quotes ₹{{ number_format($data['quotation_pipeline']['pipeline_total'] ?? 0, 0) }}
                    </div>
                </div>
            </div>

            {{-- Master P&L Statement Waterfall Table --}}
            <div class="pg-card overflow-hidden">
                <div class="p-4 bg-slate-50 dark:bg-[#0b1120] border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <svg class="w-4 h-4 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                            <span>Full Cost &amp; Profit Statement (Income Ledger)</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Line-by-line operating statement separating sales turnover, material buy cost, and auto-computed employee payroll</p>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 font-bold border border-blue-200 dark:border-blue-800">
                            Pre-Tax Reconciliation Mode
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                            
                            {{-- Line 1: Invoiced Revenue (Without Tax) --}}
                            <tr class="bg-blue-50/20 dark:bg-blue-950/10">
                                <td class="px-6 py-3.5 text-slate-900 dark:text-white font-bold flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-blue-500 text-white flex items-center justify-center font-bold text-xs">+</span>
                                    <span>Total Invoiced Revenue (Without Tax / Subtotal)</span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500 dark:text-slate-400 text-right">Gross operating sales turnover before taxes</td>
                                <td class="px-6 py-3.5 text-right font-bold text-base text-slate-900 dark:text-white font-mono">
                                    ₹{{ number_format($data['financials']['revenue_without_tax'], 2) }}
                                </td>
                            </tr>

                            {{-- Line 2: Product Buy Cost (COGS) --}}
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                <td class="px-6 py-3.5 text-slate-700 dark:text-slate-300 font-semibold flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-rose-500 text-white flex items-center justify-center font-bold text-xs">−</span>
                                    <span>Product Buy Cost (Hardware Equipment &amp; Cables)</span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500 dark:text-slate-400 text-right">Direct cost of cameras, NVRs, HDDs, cables &amp; accessories</td>
                                <td class="px-6 py-3.5 text-right font-bold text-base text-rose-600 dark:text-rose-400 font-mono">
                                    − ₹{{ number_format($data['financials']['product_buy_cost'], 2) }}
                                </td>
                            </tr>

                            {{-- Line 3: Gross Profit Without Tax --}}
                            <tr class="bg-slate-50/60 dark:bg-slate-800/60 border-y border-slate-200 dark:border-slate-700">
                                <td class="px-6 py-3.5 text-slate-900 dark:text-white font-bold flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-amber-500 text-slate-950 dark:text-slate-950 flex items-center justify-center font-bold text-xs">=</span>
                                    <span>Gross Operating Profit (Without Tax)</span>
                                </td>
                                <td class="px-6 py-3.5 text-amber-600 dark:text-amber-400 font-semibold text-right">
                                    Gross Margin: {{ $data['financials']['gross_margin_without_tax_percent'] }}%
                                </td>
                                <td class="px-6 py-3.5 text-right font-black text-base text-amber-600 dark:text-amber-400 font-mono">
                                    ₹{{ number_format($data['financials']['gross_profit_without_tax'], 2) }}
                                </td>
                            </tr>

                            {{-- Line 4: Employee Salary Expense --}}
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                <td class="px-6 py-3.5 text-slate-700 dark:text-slate-300 font-semibold flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-purple-500 text-white flex items-center justify-center font-bold text-xs">−</span>
                                    <span>Employee Salaries &amp; Staff Compensation (Recorded Payroll)</span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500 dark:text-slate-400 text-right">
                                    Admin (₹{{ number_format($data['salary']['role_breakdown']['admin']['salary'], 2) }}) + Staff (₹{{ number_format($data['salary']['role_breakdown']['staff']['salary'], 2) }}) + Technicians (₹{{ number_format($data['salary']['role_breakdown']['technician']['salary'], 2) }})
                                </td>
                                <td class="px-6 py-3.5 text-right font-bold text-base text-purple-600 dark:text-purple-400 font-mono">
                                    − ₹{{ number_format($data['financials']['employee_salary_cost'], 2) }}
                                </td>
                            </tr>

                            {{-- Line 4b: Worker Cost (Daily Site Labor) --}}
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                <td class="px-6 py-3.5 text-slate-700 dark:text-slate-300 font-semibold flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-amber-500 text-slate-950 flex items-center justify-center font-bold text-xs">−</span>
                                    <span>Worker Cost (Daily Site Labor &amp; Installation Wages)</span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500 dark:text-slate-400 text-right">
                                    {{ $data['worker_cost']['total_shifts'] ?? 0 }} approved shifts ({{ $data['worker_cost']['active_workers_count'] ?? 0 }} workers) &bull; Paid: ₹{{ number_format($data['financials']['worker_paid_cost'] ?? 0, 2) }} &bull; Pending: ₹{{ number_format($data['financials']['worker_pending_cost'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-3.5 text-right font-bold text-base text-amber-600 dark:text-amber-400 font-mono">
                                    − ₹{{ number_format($data['financials']['worker_cost'] ?? 0, 2) }}
                                </td>
                            </tr>

                            {{-- Line 5: NET OPERATING PROFIT WITHOUT TAX --}}
                            <tr class="bg-emerald-500/10 border-t-2 border-emerald-500">
                                <td class="px-6 py-4 text-slate-900 dark:text-white font-extrabold text-sm flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-emerald-600 text-white flex items-center justify-center font-bold text-xs">★</span>
                                    <span>NET OPERATING PROFIT (WITHOUT TAX)</span>
                                </td>
                                <td class="px-6 py-4 text-emerald-600 dark:text-emerald-400 font-extrabold text-right text-xs uppercase tracking-wider">
                                    Bottom-Line Pre-Tax Net Margin: {{ $data['financials']['net_margin_percent'] }}%
                                </td>
                                <td class="px-6 py-4 text-right font-black text-xl font-mono {{ $data['financials']['net_profit_without_tax'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    ₹{{ number_format($data['financials']['net_profit_without_tax'], 2) }}
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                {{-- Non-Operating Tax Reference Box --}}
                <div class="p-4 bg-slate-50 dark:bg-slate-900/60 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400 font-bold uppercase tracking-wider text-[11px]">Tax &amp; Compliance Memo (Excluded from Pre-Tax Profit):</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-[11px]">
                        <div>Sales GST Billed to Clients: <strong class="text-blue-600 dark:text-sky-400">₹{{ number_format($data['financials']['tax_collected_cost'], 2) }}</strong></div>
                        <div>Procurement Tax Paid on POs: <strong class="text-slate-700 dark:text-slate-300">₹{{ number_format($data['financials']['tax_paid_cost'], 2) }}</strong></div>
                        <div>Net GST Liability to Remit: <strong class="text-amber-600 dark:text-amber-400">₹{{ number_format($data['procurement']['net_tax_liability'], 2) }}</strong></div>
                    </div>
                </div>
            </div>

            {{-- 2 Sub-Sections: Employee Salary Deduction Roster & Invoiced Jobs Profitability --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                {{-- Employee Salary Breakdown --}}
                <div class="pg-card overflow-hidden">
                    <div class="p-4 bg-slate-50 dark:bg-[#0b1120] border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                                <span>Employee Salary Deduction Ledger ({{ $data['salary']['employee_count'] }} Staff)</span>
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Manually recorded payrolls deducted from operating profit</p>
                        </div>
                        @if(auth()->user()->isAdmin())
                        <a href="{{ route('finance.salaries.index') }}" class="text-[11px] text-blue-600 font-bold hover:underline">Manage Salaries →</a>
                        @endif
                    </div>
                    
                    <div class="overflow-x-auto max-h-80 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] sticky top-0">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Staff Name</th>
                                    <th class="px-4 py-2.5 text-left">Role</th>
                                    <th class="px-4 py-2.5 text-right">Monthly Base</th>
                                    <th class="px-4 py-2.5 text-right">Period Salary</th>
                                    <th class="px-4 py-2.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($data['salary']['details'] as $emp)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                        <td class="px-4 py-2.5 font-bold text-slate-800 dark:text-slate-200">
                                            {{ $emp['name'] }}
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-extrabold uppercase {{ $emp['role'] === 'technician' ? 'bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800' : ($emp['role'] === 'admin' ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800' : 'bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-200 dark:border-purple-800') }}">
                                                {{ $emp['role'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-slate-500 font-mono">
                                            ₹{{ number_format($emp['monthly_base'], 2) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-bold text-purple-600 dark:text-purple-400 font-mono">
                                            ₹{{ number_format($emp['computed_salary'], 2) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            @if($emp['is_credited'])
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                                    ✓ Credited
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                                    Accrued
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-400">No active employees found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Invoiced Client Projects (Without-Tax Profitability) --}}
                <div class="pg-card overflow-hidden">
                    <div class="p-4 bg-slate-50 dark:bg-[#0b1120] border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z"/></svg>
                                <span>Client Invoiced Jobs (Pre-Tax Profit Breakdown)</span>
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Shows subtotal vs hardware buy cost per job</p>
                        </div>
                        <a href="{{ route('invoices.index') }}" class="text-[11px] text-blue-600 font-bold hover:underline">All Invoices →</a>
                    </div>
                    
                    <div class="overflow-x-auto max-h-80 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] sticky top-0">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Invoice #</th>
                                    <th class="px-4 py-2.5 text-left">Customer</th>
                                    <th class="px-4 py-2.5 text-right">Subtotal (Excl Tax)</th>
                                    <th class="px-4 py-2.5 text-right">Buy Cost</th>
                                    <th class="px-4 py-2.5 text-right">Gross Profit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($data['recent_invoices'] as $inv)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                        <td class="px-4 py-2.5 font-bold font-mono text-blue-600 dark:text-sky-400">
                                            {{ $inv['invoice_no'] }}
                                        </td>
                                        <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-200 truncate max-w-[140px]">
                                            {{ $inv['client_name'] }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-bold text-slate-900 dark:text-white font-mono">
                                            ₹{{ number_format($inv['subtotal'], 2) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-rose-600 dark:text-rose-400 font-mono">
                                            ₹{{ number_format($inv['product_buy_cost'], 2) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-extrabold text-emerald-600 dark:text-emerald-400 font-mono">
                                            ₹{{ number_format($inv['profit_without_tax'], 2) }}
                                            <span class="text-[11px] block text-slate-400">({{ $inv['margin_percent'] }}%)</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-400">No invoices in this timeframe.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            {{-- Worker Cost & Site Labor Breakdown --}}
            <div class="pg-card overflow-hidden">
                <div class="p-4 bg-slate-50 dark:bg-[#0b1120] border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z"/></svg>
                            <span>Worker Cost &amp; Daily Site Labor Ledger ({{ $data['worker_cost']['active_workers_count'] ?? 0 }} Active / {{ $data['worker_cost']['total_shifts'] ?? 0 }} Shifts)</span>
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Approved field attendance wages, cabling output, and wage settlement status</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-[11px]">
                        <span class="px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 font-bold border border-sky-200 dark:border-sky-800">
                            Cost/Cam: ₹{{ number_format($data['worker_cost']['cost_per_camera'] ?? 0, 2) }} &bull; Cost/m: ₹{{ number_format($data['worker_cost']['cost_per_metre'] ?? 0, 2) }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 font-bold border border-amber-200 dark:border-amber-800">
                            Earned: ₹{{ number_format($data['worker_cost']['total_worker_cost'] ?? 0, 2) }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 font-bold border border-emerald-200 dark:border-emerald-800">
                            Paid: ₹{{ number_format($data['worker_cost']['worker_paid_cost'] ?? 0, 2) }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 font-bold border border-rose-200 dark:border-rose-800">
                            Pending: ₹{{ number_format($data['worker_cost']['worker_pending_cost'] ?? 0, 2) }}
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Worker Name</th>
                                <th class="px-4 py-2.5 text-left">Designation</th>
                                <th class="px-4 py-2.5 text-right">Daily Rate</th>
                                <th class="px-4 py-2.5 text-center">Shifts</th>
                                <th class="px-4 py-2.5 text-right">Earned</th>
                                <th class="px-4 py-2.5 text-right">Paid</th>
                                <th class="px-4 py-2.5 text-right">Pending</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($data['worker_cost']['details'] ?? [] as $wk)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-4 py-2.5 font-bold text-slate-800 dark:text-slate-200">{{ $wk['name'] }}</td>
                                    <td class="px-4 py-2.5 text-slate-500 dark:text-slate-400">{{ $wk['designation'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-slate-500">₹{{ number_format($wk['daily_rate'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-center font-bold text-slate-700 dark:text-slate-300">{{ $wk['shifts_count'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-amber-600 dark:text-amber-400 font-mono">₹{{ number_format($wk['earned_amount'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400 font-mono">₹{{ number_format($wk['paid_amount'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold font-mono {{ $wk['pending_amount'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">₹{{ number_format($wk['pending_amount'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-400">No approved worker attendance or wage payments in this timeframe.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Project Cost & Profit / Loss Breakdown --}}
            <div class="pg-card overflow-hidden">
                <div class="p-4 bg-slate-50 dark:bg-[#0b1120] border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">
                            Project Cost &amp; Profit / Loss Analysis ({{ $data['project_pnl']['total_count'] ?? 0 }} Projects)
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Budget / Approved Value vs Site Worker Cost &amp; Actual Project Spend</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-[11px]">
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold">
                            Budget: ₹{{ number_format($data['project_pnl']['total_budget_value'] ?? 0, 2) }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 font-bold border border-amber-200 dark:border-amber-800">
                            Actual Cost: ₹{{ number_format($data['project_pnl']['total_actual_cost'] ?? 0, 2) }}
                        </span>
                        @php $netProjPnl = $data['project_pnl']['net_project_pnl'] ?? 0; @endphp
                        <span class="px-2.5 py-1 rounded-lg font-bold border {{ $netProjPnl >= 0 ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800' }}">
                            Net {{ $netProjPnl >= 0 ? 'Profit' : 'Loss' }}: ₹{{ number_format($netProjPnl, 2) }}
                        </span>
                    </div>
                </div>
                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Project</th>
                                <th class="px-4 py-2.5 text-left">Status</th>
                                <th class="px-4 py-2.5 text-center">Output</th>
                                <th class="px-4 py-2.5 text-right">Budget / Value</th>
                                <th class="px-4 py-2.5 text-right">Worker Cost</th>
                                <th class="px-4 py-2.5 text-right">Actual Cost</th>
                                <th class="px-4 py-2.5 text-right">Profit / Loss</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($data['project_pnl']['projects'] ?? [] as $pr)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-4 py-2.5 font-bold text-slate-800 dark:text-slate-200">
                                        {{ $pr['project_code'] }}
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $pr['title'] }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 capitalize text-slate-600 dark:text-slate-300">{{ str_replace('_', ' ', $pr['status']) }}</td>
                                    <td class="px-4 py-2.5 text-center text-slate-500">{{ $pr['cameras_installed'] }} cam &bull; {{ $pr['cabling_metres'] }}m</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-slate-700 dark:text-slate-300">₹{{ number_format($pr['budget_value'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-amber-600 dark:text-amber-400">₹{{ number_format($pr['worker_cost'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-rose-600 dark:text-rose-400">₹{{ number_format($pr['actual_cost'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold font-mono {{ $pr['profit_or_loss'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        ₹{{ number_format($pr['profit_or_loss'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-400">No projects found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        (function () {
            const apiUrl = {!! json_encode(route('analytics.api.cost-profit', ['range' => $selectedRange, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')])) !!};
            let lastSig = {!! json_encode(md5(json_encode([
                $data['financials']['revenue_without_tax'] ?? 0,
                $data['financials']['product_buy_cost'] ?? 0,
                $data['financials']['employee_salary_cost'] ?? 0,
                $data['financials']['worker_cost'] ?? 0,
                count($data['recent_invoices'] ?? []),
            ]))) !!};

            async function checkCostProfitUpdate() {
                if (document.hidden) return;
                try {
                    const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) return;
                    const payload = await res.json();
                    const fin = payload.financials || {};
                    const sig = [
                        Number(fin.revenue_without_tax || 0).toFixed(2),
                        Number(fin.product_buy_cost || 0).toFixed(2),
                        Number(fin.employee_salary_cost || 0).toFixed(2),
                        Number(fin.worker_cost || 0).toFixed(2),
                        (payload.recent_invoices || []).length,
                    ].join('|');
                    if (window.__cpLastSig && window.__cpLastSig !== sig) {
                        window.location.reload();
                    }
                    window.__cpLastSig = sig;
                } catch (e) {}
            }

            window.addEventListener('DOMContentLoaded', checkCostProfitUpdate);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) checkCostProfitUpdate();
            });
            setInterval(checkCostProfitUpdate, 60000);
        })();
    </script>
</x-app-layout>
