<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white font-heading tracking-tight">
                    @if($tab === 'grn') GRN Report — Goods Receipt Notes
                    @elseif($tab === 'po') PO Report — Purchase Orders
                    @elseif($tab === 'dc') DC Report — Delivery Challans
                    @elseif($tab === 'invoice') Invoice Report — Tax Invoices
                    @else Transaction Report — Financial &amp; Cash Ledger
                    @endif
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Analyze, filter, view, and export structured report data across GRN, Purchase Orders, Delivery Challans, Tax Invoices, and Transactions.
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('goods-receipts.index') }}" class="btn-secondary text-xs">Goods Receipts</a>
                <a href="{{ route('purchase-orders.index') }}" class="btn-secondary text-xs">Purchase Orders</a>
                <a href="{{ route('quotations.index', ['doc_type' => 'challan']) }}" class="btn-secondary text-xs">Delivery Challans</a>
                <a href="{{ route('quotations.index', ['doc_type' => 'invoice']) }}" class="btn-secondary text-xs">Tax Invoices</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <style>
            .report-tab-btn {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                height: 34px !important;
                min-height: 34px !important;
                max-height: 34px !important;
                padding: 0 12px !important;
                border-radius: 7px !important;
                font-size: 12.5px !important;
                font-weight: 600;
                line-height: 1 !important;
                text-decoration: none !important;
                background-color: #ffffff;
                border: 1px solid #e2e8f0;
                color: #475569;
                transition: all 0.15s ease;
                white-space: nowrap;
            }
            .report-tab-btn:hover {
                background-color: #f8fafc;
                color: #0f172a;
                border-color: #cbd5e1;
            }
            html.dark .report-tab-btn {
                background-color: #131c2e;
                border-color: #334155;
                color: #cbd5e1;
            }
            html.dark .report-tab-btn:hover {
                background-color: #1e293b;
                color: #f8fafc;
            }
            .report-tab-btn.active,
            html.dark .report-tab-btn.active {
                background-color: #1e1b4b !important;
                border-color: #1e1b4b !important;
                color: #ffffff !important;
                font-weight: 700;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
            }
            .report-tab-count {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 19px !important;
                height: 19px !important;
                padding: 0 6px !important;
                border-radius: 9999px;
                font-size: 11px !important;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
                background-color: #f1f5f9;
                color: #475569;
            }
            html.dark .report-tab-count {
                background-color: #1e293b;
                color: #94a3b8;
            }
            .report-tab-btn.active .report-tab-count {
                background-color: rgba(255, 255, 255, 0.16);
                color: #ffffff;
            }
            input[type="date"].report-date-input {
                height: 36px !important;
                min-height: 36px !important;
                padding: 0 10px 0 12px !important;
                border-radius: 6px !important;
                font-size: 12px !important;
                font-weight: 500 !important;
                letter-spacing: 0 !important;
                display: flex !important;
                align-items: center !important;
            }
            input[type="date"].report-date-input::-webkit-datetime-edit {
                padding: 0 4px 0 0 !important;
            }
            input[type="date"].report-date-input::-webkit-calendar-picker-indicator {
                margin-left: 8px !important;
                padding: 2px !important;
                cursor: pointer !important;
                opacity: 0.75 !important;
            }
            input[type="date"].report-date-input::-webkit-calendar-picker-indicator:hover {
                opacity: 1 !important;
            }
        </style>

        {{-- Navigation Tabs matching the 4 Report Modules --}}
        <div>
            <nav class="flex items-center flex-nowrap overflow-x-auto no-scrollbar gap-2.5 py-0.5" role="tablist" aria-label="Report Modules">
                <a href="{{ route('reports.procurement.index', ['tab' => 'grn']) }}"
                   class="report-tab-btn shrink-0 {{ $tab === 'grn' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $tab === 'grn' ? 'true' : 'false' }}">
                    <span>GRN Report</span>
                    <span class="report-tab-count">{{ $moduleCounts['grn'] ?? 0 }}</span>
                </a>
                <a href="{{ route('reports.procurement.index', ['tab' => 'po']) }}"
                   class="report-tab-btn shrink-0 {{ $tab === 'po' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $tab === 'po' ? 'true' : 'false' }}">
                    <span>PO Report</span>
                    <span class="report-tab-count">{{ $moduleCounts['po'] ?? 0 }}</span>
                </a>
                <a href="{{ route('reports.procurement.index', ['tab' => 'dc']) }}"
                   class="report-tab-btn shrink-0 {{ $tab === 'dc' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $tab === 'dc' ? 'true' : 'false' }}">
                    <span>DC Report</span>
                    <span class="report-tab-count">{{ $moduleCounts['dc'] ?? 0 }}</span>
                </a>
                <a href="{{ route('reports.procurement.index', ['tab' => 'invoice']) }}"
                   class="report-tab-btn shrink-0 {{ $tab === 'invoice' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $tab === 'invoice' ? 'true' : 'false' }}">
                    <span>Invoice Report</span>
                    <span class="report-tab-count">{{ $moduleCounts['invoice'] ?? 0 }}</span>
                </a>
            </nav>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 1: GRN REPORT --}}
        {{-- ===================================================================== --}}
        @if($tab === 'grn')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total GRNs</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($grnData['totalGrns']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Matching current filter</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Received Qty</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($grnData['totalQty']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Units inwarded to warehouse</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Inward Value</div>
                    <div class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">₹ {{ number_format($grnData['totalValue'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Inclusive of item GST</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">PO vs Direct Inward</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">
                        {{ $grnData['poLinkedCount'] }} <span class="text-sm font-medium text-slate-400">/ {{ $grnData['directCount'] }}</span>
                    </div>
                    <div class="text-xs text-slate-400 mt-0.5">PO-linked / Direct GRNs</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <form method="GET" action="{{ route('reports.procurement.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="grn">
                    <div class="flex-1 min-w-[190px]">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="GRN #, PO #, Invoice #, Supplier..." class="crm-input h-9 text-xs w-full">
                    </div>
                    <div class="w-48">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Supplier</label>
                        <select name="supplier_id" class="crm-input h-9 text-xs w-full">
                            <option value="">All Suppliers</option>
                            @foreach($grnData['suppliers'] as $sup)
                                <option value="{{ $sup->id }}" {{ (string) request('supplier_id') === (string) $sup->id ? 'selected' : '' }}>
                                    {{ $sup->company_name ?: $sup->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-36">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Type</label>
                        <select name="inward_type" class="crm-input h-9 text-xs w-full">
                            <option value="">All Types</option>
                            <option value="po" {{ request('inward_type') === 'po' ? 'selected' : '' }}>PO-Linked</option>
                            <option value="direct" {{ request('inward_type') === 'direct' ? 'selected' : '' }}>Direct Inward</option>
                        </select>
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">From Date</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">To Date</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary h-9 px-4 text-xs">Filter</button>
                        @if(request()->anyFilled(['search', 'supplier_id', 'inward_type', 'date_from', 'date_to']))
                            <a href="{{ route('reports.procurement.index', ['tab' => 'grn']) }}" class="btn-secondary h-9 px-3 text-xs flex items-center">Reset</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('reports.procurement.grn.csv', request()->all()) }}" class="btn-secondary h-9 px-3 text-xs flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export CSV</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">GRN Number & Date</th>
                                <th class="px-4 py-3">PO Reference</th>
                                <th class="px-4 py-3">Supplier</th>
                                <th class="px-4 py-3">Invoice / DC No</th>
                                <th class="px-4 py-3 text-center">Items / Qty</th>
                                <th class="px-4 py-3 text-right">Total Value (₹)</th>
                                <th class="px-4 py-3">Received By</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($grnData['records'] as $grn)
                                @php
                                    $qty = $grn->items->sum('qty_received');
                                    $val = $grn->items->sum(function ($item) {
                                        $base = (int) $item->qty_received * (float) $item->unit_cost;
                                        return $base + ($base * ((float) ($item->tax_rate ?? 0) / 100));
                                    });
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('goods-receipts.show', $grn) }}" class="font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                            {{ $grn->grn_number }}
                                        </a>
                                        <div class="text-xs text-slate-400">{{ optional($grn->received_date)->format('d M Y') ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        @if($grn->purchaseOrder)
                                            <a href="{{ route('purchase-orders.show', $grn->purchaseOrder) }}" class="font-medium text-slate-800 dark:text-slate-200 hover:underline">
                                                {{ $grn->purchaseOrder->po_number }}
                                            </a>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">Direct Inward</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $grn->supplier?->company_name ?: ($grn->supplier?->name ?? '—') }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        <div>Inv: {{ $grn->invoice_no ?: '—' }}</div>
                                        <div>DC: {{ $grn->delivery_note_no ?: '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs">
                                        <span class="font-semibold text-slate-900 dark:text-white">{{ $grn->items->count() }}</span> items
                                        <span class="text-slate-400">({{ $qty }} qty)</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900 dark:text-white">
                                        ₹ {{ number_format($val, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $grn->receivedBy?->name ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('goods-receipts.show', $grn) }}" class="btn-secondary px-2.5 py-1 text-xs">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-400">No GRN records found matching your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($grnData['records']->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                        {{ $grnData['records']->links() }}
                    </div>
                @endif
            </div>

        {{-- ===================================================================== --}}
        {{-- TAB 2: PO REPORT --}}
        {{-- ===================================================================== --}}
        @elseif($tab === 'po')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Purchase Orders</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($poData['totalPos']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Matching current filter</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total PO Value</div>
                    <div class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">₹ {{ number_format($poData['totalValue'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Excludes cancelled & rejected</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Amount Paid</div>
                    <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">₹ {{ number_format($poData['totalPaid'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Settled to suppliers</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Balance Payable</div>
                    <div class="text-2xl font-bold {{ $poData['balancePayable'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }} mt-1">
                        ₹ {{ number_format($poData['balancePayable'], 2) }}
                    </div>
                    <div class="text-xs text-slate-400 mt-0.5">Remaining PO balance</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <form method="GET" action="{{ route('reports.procurement.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="po">
                    <div class="flex-1 min-w-[180px]">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="PO #, Supplier, Project..." class="crm-input h-9 text-xs w-full">
                    </div>
                    <div class="w-44">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Supplier</label>
                        <select name="supplier_id" class="crm-input h-9 text-xs w-full">
                            <option value="">All Suppliers</option>
                            @foreach($poData['suppliers'] as $sup)
                                <option value="{{ $sup->id }}" {{ (string) request('supplier_id') === (string) $sup->id ? 'selected' : '' }}>
                                    {{ $sup->company_name ?: $sup->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-36">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">PO Status</label>
                        <select name="status" class="crm-input h-9 text-xs w-full">
                            <option value="">All Statuses</option>
                            @foreach(['draft', 'pending_approval', 'approved', 'sent', 'partially_received', 'received', 'closed', 'rejected', 'cancelled'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-36">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Payment</label>
                        <select name="payment_status" class="crm-input h-9 text-xs w-full">
                            <option value="">All Payments</option>
                            <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="partially_paid" {{ request('payment_status') === 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                            <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">From Date</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">To Date</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary h-9 px-4 text-xs">Filter</button>
                        @if(request()->anyFilled(['search', 'supplier_id', 'status', 'payment_status', 'date_from', 'date_to']))
                            <a href="{{ route('reports.procurement.index', ['tab' => 'po']) }}" class="btn-secondary h-9 px-3 text-xs flex items-center">Reset</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('reports.procurement.po.csv', request()->all()) }}" class="btn-secondary h-9 px-3 text-xs flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export CSV</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">PO Number & Date</th>
                                <th class="px-4 py-3">Supplier</th>
                                <th class="px-4 py-3">Project</th>
                                <th class="px-4 py-3 text-right">Subtotal & GST</th>
                                <th class="px-4 py-3 text-right">Grand Total (₹)</th>
                                <th class="px-4 py-3 text-center">PO Status</th>
                                <th class="px-4 py-3 text-center">Payment</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($poData['records'] as $po)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('purchase-orders.show', $po) }}" class="font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                            {{ $po->po_number }}
                                        </a>
                                        <div class="text-xs text-slate-400">{{ optional($po->order_date)->format('d M Y') ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $po->supplier?->company_name ?: ($po->supplier?->name ?? '—') }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $po->project?->title ?? 'General Stock' }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs text-slate-500">
                                        <div>Sub: ₹ {{ number_format((float) $po->subtotal, 2) }}</div>
                                        <div>GST: ₹ {{ number_format((float) $po->tax_amount, 2) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900 dark:text-white">
                                        ₹ {{ number_format((float) $po->total, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ ucwords(str_replace('_', ' ', $po->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @php $ps = $po->payment_status ?? 'unpaid'; @endphp
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $ps === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : ($ps === 'partially_paid' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300') }}">
                                            {{ ucwords(str_replace('_', ' ', $ps)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('purchase-orders.show', $po) }}" class="btn-secondary px-2.5 py-1 text-xs">View</a>
                                            <a href="{{ route('purchase-orders.pdf', $po) }}" class="btn-secondary px-2.5 py-1 text-xs">PDF</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-400">No Purchase Orders found matching your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($poData['records']->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                        {{ $poData['records']->links() }}
                    </div>
                @endif
            </div>

        {{-- ===================================================================== --}}
        {{-- TAB 3: DC REPORT (DELIVERY CHALLANS) --}}
        {{-- ===================================================================== --}}
        @elseif($tab === 'dc')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Delivery Challans</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($dcData['totalDcs']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Matching current filter</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Dispatched Qty</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($dcData['totalQty']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Units across all DCs</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Challan Value</div>
                    <div class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">₹ {{ number_format($dcData['totalValue'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Cumulative dispatch value</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Accepted / Approved</div>
                    <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($dcData['approvedCount']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Signed-off Delivery Challans</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <form method="GET" action="{{ route('reports.procurement.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="dc">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="DC #, Customer, Company, Phone..." class="crm-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Status</label>
                        <select name="status" class="crm-input h-9 text-xs w-full">
                            <option value="">All Statuses</option>
                            @foreach(['draft', 'sent', 'accepted', 'approved', 'rejected'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">From Date</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">To Date</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary h-9 px-4 text-xs">Filter</button>
                        @if(request()->anyFilled(['search', 'status', 'date_from', 'date_to']))
                            <a href="{{ route('reports.procurement.index', ['tab' => 'dc']) }}" class="btn-secondary h-9 px-3 text-xs flex items-center">Reset</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('reports.procurement.dc.csv', request()->all()) }}" class="btn-secondary h-9 px-3 text-xs flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export CSV</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">DC Number & Date</th>
                                <th class="px-4 py-3">Customer / Company</th>
                                <th class="px-4 py-3">Phone</th>
                                <th class="px-4 py-3 text-center">Items / Qty</th>
                                <th class="px-4 py-3 text-right">Total Value (₹)</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3">Created By</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($dcData['records'] as $dc)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('quotations.show', $dc) }}" class="font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                            {{ $dc->display_no ?: $dc->quotation_no }}
                                        </a>
                                        <div class="text-xs text-slate-400">{{ optional($dc->quotation_date)->format('d M Y') ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $dc->lead?->company_name ?: ($dc->lead?->customer_name ?? '—') }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        {{ $dc->lead?->phone ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs">
                                        <span class="font-semibold text-slate-900 dark:text-white">{{ $dc->items->count() }}</span> items
                                        <span class="text-slate-400">({{ $dc->items->sum('qty') }} qty)</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900 dark:text-white">
                                        ₹ {{ number_format((float) $dc->total, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array($dc->status, ['accepted', 'approved']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                            {{ ucfirst($dc->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        {{ $dc->creator?->name ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('quotations.show', $dc) }}" class="btn-secondary px-2.5 py-1 text-xs">View</a>
                                            <a href="{{ route('quotations.preview', $dc) }}" class="btn-secondary px-2.5 py-1 text-xs">Preview</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-400">No Delivery Challans found matching your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($dcData['records']->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                        {{ $dcData['records']->links() }}
                    </div>
                @endif
            </div>

        {{-- ===================================================================== --}}
        {{-- TAB 4: INVOICE REPORT (TAX INVOICES) --}}
        {{-- ===================================================================== --}}
        @elseif($tab === 'invoice')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Tax Invoices</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($invoiceData['totalInvoices']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Matching current filter</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Taxable Subtotal</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">₹ {{ number_format($invoiceData['totalSubtotal'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Before GST</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total GST</div>
                    <div class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">₹ {{ number_format($invoiceData['totalGst'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Output GST across invoices</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Grand Total Billed</div>
                    <div class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">₹ {{ number_format($invoiceData['totalGrand'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Gross invoiced amount</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <form method="GET" action="{{ route('reports.procurement.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="invoice">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Customer, Company, Phone..." class="crm-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Status</label>
                        <select name="status" class="crm-input h-9 text-xs w-full">
                            <option value="">All Statuses</option>
                            @foreach(['draft', 'sent', 'accepted', 'approved', 'rejected'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">From Date</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">To Date</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary h-9 px-4 text-xs">Filter</button>
                        @if(request()->anyFilled(['search', 'status', 'date_from', 'date_to']))
                            <a href="{{ route('reports.procurement.index', ['tab' => 'invoice']) }}" class="btn-secondary h-9 px-3 text-xs flex items-center">Reset</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('reports.procurement.invoice.csv', request()->all()) }}" class="btn-secondary h-9 px-3 text-xs flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export CSV</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">Invoice Number & Date</th>
                                <th class="px-4 py-3">Customer / Company</th>
                                <th class="px-4 py-3 text-right">Subtotal (₹)</th>
                                <th class="px-4 py-3 text-right">GST (₹)</th>
                                <th class="px-4 py-3 text-right">Grand Total (₹)</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3">Created By</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($invoiceData['records'] as $inv)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('quotations.show', $inv) }}" class="font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                            {{ $inv->display_no ?: $inv->quotation_no }}
                                        </a>
                                        <div class="text-xs text-slate-400">{{ optional($inv->quotation_date)->format('d M Y') ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $inv->lead?->company_name ?: ($inv->lead?->customer_name ?? '—') }}
                                        @if($inv->lead?->phone)
                                            <div class="text-xs text-slate-400 font-normal">{{ $inv->lead->phone }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs text-slate-600 dark:text-slate-400">
                                        ₹ {{ number_format((float) $inv->subtotal, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs text-slate-600 dark:text-slate-400">
                                        ₹ {{ number_format((float) $inv->tax_amount, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900 dark:text-white">
                                        ₹ {{ number_format((float) $inv->total, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array($inv->status, ['accepted', 'approved']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                            {{ ucfirst($inv->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        {{ $inv->creator?->name ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('quotations.show', $inv) }}" class="btn-secondary px-2.5 py-1 text-xs">View</a>
                                            <a href="{{ route('quotations.pdf', $inv) }}" class="btn-secondary px-2.5 py-1 text-xs">PDF</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-400">No Tax Invoices found matching your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($invoiceData['records']->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                        {{ $invoiceData['records']->links() }}
                    </div>
                @endif
            </div>

        {{-- ===================================================================== --}}
        {{-- TAB 5: TRANSACTION REPORT --}}
        {{-- ===================================================================== --}}
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Transactions</div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ number_format($transactionData['totalTransactions']) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Matching current filter</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Customer Receipts</div>
                    <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">₹ {{ number_format($transactionData['totalInflow'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Total inflow recorded</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Vendor Payments</div>
                    <div class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1">₹ {{ number_format($transactionData['totalOutflow'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Total supplier outflow</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Petty Cash Volume</div>
                    <div class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">₹ {{ number_format($transactionData['totalPettyCash'], 2) }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Field &amp; cash vouchers</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <form method="GET" action="{{ route('reports.procurement.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="transaction">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ref #, Party, Method, UTR..." class="crm-input h-9 text-xs w-full">
                    </div>
                    <div class="w-44">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Transaction Type</label>
                        <select name="type" class="crm-input h-9 text-xs w-full">
                            <option value="">All Types</option>
                            <option value="inflow" {{ request('type') === 'inflow' ? 'selected' : '' }}>Customer Receipts</option>
                            <option value="outflow" {{ request('type') === 'outflow' ? 'selected' : '' }}>Vendor Payments</option>
                            <option value="petty_cash" {{ request('type') === 'petty_cash' ? 'selected' : '' }}>Petty Cash</option>
                        </select>
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">From Date</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="w-40">
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">To Date</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="crm-input report-date-input h-9 text-xs w-full">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary h-9 px-4 text-xs">Filter</button>
                        @if(request()->anyFilled(['search', 'type', 'date_from', 'date_to']))
                            <a href="{{ route('reports.procurement.index', ['tab' => 'transaction']) }}" class="btn-secondary h-9 px-3 text-xs flex items-center">Reset</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('reports.procurement.transaction.csv', request()->all()) }}" class="btn-secondary h-9 px-3 text-xs flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export CSV</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">Reference &amp; Date</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Party / Account</th>
                                <th class="px-4 py-3">Method &amp; UTR/Ref</th>
                                <th class="px-4 py-3 text-right">Amount (₹)</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3">Recorded By</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($transactionData['records'] as $tx)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3">
                                        @if($tx['url'])
                                            <a href="{{ $tx['url'] }}" class="font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                                {{ $tx['reference'] }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900 dark:text-white">{{ $tx['reference'] }}</span>
                                        @endif
                                        <div class="text-xs text-slate-400">{{ $tx['date'] ? \Carbon\Carbon::parse($tx['date'])->format('d M Y') : '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $badgeClass = match ($tx['type']) {
                                                'inflow'  => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                                'outflow' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                                default   => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                            };
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                            {{ $tx['type_label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $tx['party'] }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">
                                        <div>{{ $tx['method'] }}</div>
                                        @if($tx['ext_ref'] !== '—')
                                            <div class="text-slate-400">Ref: {{ $tx['ext_ref'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold {{ $tx['type'] === 'inflow' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white' }}">
                                        ₹ {{ number_format((float) $tx['amount'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $tx['status'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        {{ $tx['recorded_by'] }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($tx['url'])
                                            <a href="{{ $tx['url'] }}" class="btn-secondary px-2.5 py-1 text-xs">View</a>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-400">No transactions found matching your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transactionData['records']->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                        {{ $transactionData['records']->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
