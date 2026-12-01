<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                    Supplier Purchase Order Payments
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    View payable (unpaid), partially paid, and settled (not payable) purchase orders for each supplier.
                </p>
            </div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="{{ route('purchase-orders.index') }}" class="ld-outline plain-link">
                    &larr; Purchase Orders
                </a>
                <a href="{{ route('finance.payables.index') }}" class="btn-primary plain-link">
                    Accounts Payable
                </a>
            </div>
        </div>

        {{-- Summary KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Balance Payable</div>
                <div class="mt-1.5 text-2xl font-mono font-bold text-slate-900 dark:text-white">₹{{ number_format((float) $summary['total_payable'], 2) }}</div>
                <div class="mt-1 text-xs text-slate-500">Across {{ $summary['total_pos'] }} active POs</div>
            </div>

            <div class="rounded-2xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/40 dark:bg-rose-950/20 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400">Payable (Unpaid)</div>
                <div class="mt-1.5 text-2xl font-mono font-bold text-rose-700 dark:text-rose-400">₹{{ number_format((float) $summary['unpaid_balance'], 2) }}</div>
                <div class="mt-1 text-xs text-rose-600/80 dark:text-rose-300/80">{{ $summary['unpaid_count'] }} PO(s) pending payment</div>
            </div>

            <div class="rounded-2xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/40 dark:bg-amber-950/20 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Partially Paid</div>
                <div class="mt-1.5 text-2xl font-mono font-bold text-amber-700 dark:text-amber-400">₹{{ number_format((float) $summary['partial_balance'], 2) }}</div>
                <div class="mt-1 text-xs text-amber-700/80 dark:text-amber-300/80">{{ $summary['partial_count'] }} PO(s) · ₹{{ number_format((float) $summary['partial_paid'], 2) }} paid</div>
            </div>

            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/40 dark:bg-emerald-950/20 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Paid (Not Payable)</div>
                <div class="mt-1.5 text-2xl font-mono font-bold text-emerald-700 dark:text-emerald-400">₹{{ number_format((float) $summary['paid_total'], 2) }}</div>
                <div class="mt-1 text-xs text-emerald-700/80 dark:text-emerald-300/80">{{ $summary['paid_count'] }} PO(s) settled</div>
            </div>
        </div>

        {{-- Filter Tabs & Search --}}
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $tabs = [
                        ''               => "All ({$summary['total_pos']})",
                        'unpaid'         => "Payable / Unpaid ({$summary['unpaid_count']})",
                        'partially_paid' => "Partially Paid ({$summary['partial_count']})",
                        'paid'           => "Not Payable / Paid ({$summary['paid_count']})",
                    ];
                @endphp
                <div class="inline-flex flex-wrap items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-1 gap-1">
                    @foreach($tabs as $tabKey => $tabLabel)
                        <a href="{{ route('purchase-orders.supplierPayments', array_filter(['payment_status' => $tabKey ?: null, 'supplier_id' => $supplierId, 'search' => $search ?: null])) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition plain-link {{ $paymentStatus === (string) $tabKey ? 'crm-pill-active' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-800' }}">
                            <span>{{ $tabLabel }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="GET" action="{{ route('purchase-orders.supplierPayments') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="payment_status" value="{{ $paymentStatus }}">

                <div class="sm:col-span-2">
                    <label class="crm-label">Search PO Number / Supplier / GSTIN</label>
                    <input type="text" name="search" value="{{ $search }}" class="crm-input" placeholder="Search PO-..., supplier name, GSTIN...">
                </div>

                <div>
                    <label class="crm-label">Supplier</label>
                    <select name="supplier_id" class="crm-select">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" @selected((string) $supplierId === (string) $sup->id)>
                                {{ $sup->company_name ?: $sup->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    @if($search !== '' || $supplierId || $paymentStatus !== '')
                        <a href="{{ route('purchase-orders.supplierPayments') }}" class="ld-outline plain-link">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Supplier-by-Supplier Breakdown --}}
        @forelse($supplierGroups as $group)
            @php
                $sup = $group['supplier'];
                $supName = $sup?->company_name ?: ($sup?->name ?: 'Unknown Supplier');
            @endphp
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
                {{-- Supplier Group Header --}}
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-950/60 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $supName }}</h2>
                            @if($sup?->gstin)
                                <span class="px-2 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                    GSTIN: {{ $sup->gstin }}
                                </span>
                            @endif
                            @if($group['unpaid_count'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">{{ $group['unpaid_count'] }} Unpaid</span>
                            @endif
                            @if($group['partial_count'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">{{ $group['partial_count'] }} Partial</span>
                            @endif
                            @if($group['paid_count'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">{{ $group['paid_count'] }} Paid</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap gap-x-4 gap-y-1">
                            @if($sup?->phone)<span>Phone: {{ $sup->phone }}</span>@endif
                            @if($sup?->email)<span>Email: {{ $sup->email }}</span>@endif
                            @if($sup)
                                <a href="{{ route('finance.payables.supplier', $sup) }}" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">
                                    Supplier Ledger &rarr;
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-xs font-mono">
                        <div>
                            <span class="text-slate-500 font-sans">PO Total:</span>
                            <span class="font-bold text-slate-900 dark:text-white">₹{{ number_format((float) $group['total_amount'], 2) }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 font-sans">Paid:</span>
                            <span class="font-bold text-emerald-700 dark:text-emerald-400">₹{{ number_format((float) $group['total_paid'], 2) }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 font-sans">Balance Payable:</span>
                            <span class="font-bold {{ $group['total_balance'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500' }}">
                                ₹{{ number_format((float) $group['total_balance'], 2) }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Purchase Orders Table for this Supplier --}}
                <div class="overflow-x-auto">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th>PO Number</th>
                                <th>Order Date</th>
                                <th class="text-right">PO Total</th>
                                <th class="text-right">Paid So Far</th>
                                <th class="text-right">Balance Payable</th>
                                <th>Payment Status</th>
                                <th>Transactions</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group['orders'] as $po)
                                @php
                                    $balance = $po->balanceDue();
                                    $latestPay = $po->vendorPayments->first();
                                @endphp
                                <tr>
                                    <td class="font-mono font-bold">
                                        <a href="{{ route('purchase-orders.show', $po) }}" class="text-emerald-700 dark:text-emerald-400 hover:underline">
                                            {{ $po->po_number }}
                                        </a>
                                    </td>
                                    <td>{{ $po->order_date ? $po->order_date->format('d M Y') : '—' }}</td>
                                    <td class="text-right font-mono font-semibold text-slate-800 dark:text-slate-100">₹{{ number_format((float) $po->total, 2) }}</td>
                                    <td class="text-right font-mono font-semibold text-emerald-700 dark:text-emerald-400">₹{{ number_format((float) $po->amount_paid, 2) }}</td>
                                    <td class="text-right font-mono font-bold {{ $balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                                        ₹{{ number_format($balance, 2) }}
                                    </td>
                                    <td>
                                        @if($po->payment_status === 'paid')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Paid (Not Payable)</span>
                                        @elseif($po->payment_status === 'partially_paid')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Partially Paid</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">Payable (Unpaid)</span>
                                        @endif
                                    </td>
                                    <td class="text-xs text-slate-600 dark:text-slate-400">
                                        @if($po->vendorPayments->isNotEmpty())
                                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $po->vendorPayments->count() }} txn(s)</span>
                                            @if($latestPay)
                                                <span class="text-slate-400">·</span>
                                                <span>{{ \App\Models\VendorPayment::paymentMethodLabel($latestPay->payment_method) }}</span>
                                                <span class="text-slate-400">·</span>
                                                <span>{{ $latestPay->payment_date?->format('d M') }}</span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">No txns</span>
                                        @endif
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('purchase-orders.show', $po) }}#vendor-payment-tracking"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold plain-link {{ $balance > 0 ? 'btn-primary' : 'ld-outline' }}">
                                            <span>{{ $balance > 0 ? 'Pay / History' : 'View History' }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-10 text-center">
                <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">No purchase orders match the selected filter.</p>
                <a href="{{ route('purchase-orders.supplierPayments') }}" class="inline-block mt-3 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                    Reset filters
                </a>
            </div>
        @endforelse
    </div>
</x-app-layout>
