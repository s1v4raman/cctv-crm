<x-app-layout>
    @php
        $statuses = ['draft' => 'Draft', 'ordered' => 'Ordered', 'partially_received' => 'Partly Received', 'received' => 'Received', 'cancelled' => 'Cancelled'];
        $payments = ['unpaid' => 'Unpaid', 'partially_paid' => 'Partly Paid', 'paid' => 'Paid'];
        $views = collect(['' => 'All Purchase Orders'] + $statuses)->map(fn ($label, $value) => [
            'label' => $value === '' ? $label : $label . ' Orders',
            'url' => route('purchase-orders.index', array_filter(['status' => $value ?: null])),
            'active' => (string) request('status', '') === (string) $value,
        ])->values()->all();
        $filterCount = collect(['search', 'status', 'payment_status', 'supplier_id'])->filter(fn ($f) => request()->filled($f))->count();
    @endphp

    <x-list-page key="purchase-orders" :paginator="$purchaseOrders" :views="$views"
        :sorts="['date_desc' => 'Order date, newest', 'date_asc' => 'Order date, oldest', 'total_desc' => 'Total, high to low', 'po_number' => 'PO number']"
        :create-url="auth()->user()->isOffice() ? route('purchase-orders.create') : null" create-label="New Purchase Order"
        filter-title="Filter Orders by" :filter-action="route('purchase-orders.index')" :keep="['sort' => request('sort'), 'per_page' => request('per_page')]"
        :filter-count="$filterCount" :clear-url="route('purchase-orders.index')"
        :columns="['date' => 'Order Date', 'received' => 'Received', 'total' => 'Total', 'status' => 'Status', 'payment' => 'Payment']"
        empty-text="No purchase orders yet." filtered-text="No purchase orders match these filters.">

        <x-slot name="actions">
            <button type="button" onclick="openHardwareScannerModal()" 
                    class="h-10 sm:h-9 px-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 font-bold text-xs inline-flex items-center gap-2 cursor-pointer shrink-0 shadow-xs transition active:scale-[0.98]" 
                    title="Scan hardware barcode via Camera or Mobile QR Sync">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                <span>{{ __('Scan Hardware') }}</span>
            </button>
            <a href="{{ route('purchase-orders.supplierPayments') }}" class="ld-outline plain-link">Supplier PO Payments</a>
            <a href="{{ route('suppliers.index') }}" class="ld-outline plain-link">Suppliers</a>
        </x-slot>

        <x-slot name="filters">
            <div class="ld-sub">PO no, supplier or item</div>
            <input type="text" name="search" value="{{ request('search') }}" class="ld-input" aria-label="PO number, supplier or item">

            <div class="ld-sub">Status</div>
            <select name="status" class="ld-input" aria-label="Status">
                <option value="">Any status</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <div class="ld-sub">Payment</div>
            <select name="payment_status" class="ld-input" aria-label="Payment">
                <option value="">Any payment</option>
                @foreach($payments as $value => $label)
                    <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <div class="ld-sub">Supplier</div>
            <select name="supplier_id" class="ld-input" aria-label="Supplier">
                <option value="">Any supplier</option>
                @foreach($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected((string) request('supplier_id') === (string) $sup->id)>{{ $sup->name }}</option>
                @endforeach
            </select>
        </x-slot>

        <x-slot name="head">
            <th style="min-width: 150px">PO No</th>
            <th style="min-width: 220px">Supplier</th>
            <th x-show="cols.date" style="min-width: 120px">Order Date</th>
            <th x-show="cols.received" style="min-width: 110px">Received</th>
            <th x-show="cols.total" style="min-width: 130px; text-align: right">Total</th>
            <th x-show="cols.status" style="min-width: 130px">Status</th>
            <th x-show="cols.payment" style="min-width: 110px">Payment</th>
        </x-slot>

        <x-slot:mobileCards>
            @foreach($purchaseOrders as $po)
                @php
                    $ordered = $po->items->sum('quantity_ordered');
                    $received = $po->items->sum('quantity_received');
                    $due = $po->balanceDue();
                @endphp
                <div class="p-3.5 space-y-2.5" :class="selected.includes({{ $po->id }}) && 'bg-blue-50/40 dark:bg-blue-950/20'">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <input type="checkbox" value="{{ $po->id }}" x-model.number="selected" aria-label="Select {{ $po->po_number }}" class="mt-1 rounded">
                            <div class="min-w-0">
                                <a href="{{ route('purchase-orders.show', $po) }}" class="ld-name plain-link text-sm font-bold block truncate">{{ $po->po_number }}</a>
                                <div class="text-xs text-slate-600 dark:text-slate-300 font-medium truncate">{{ $po->supplier->name ?? '—' }}</div>
                            </div>
                        </div>
                        <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $po->status === 'cancelled' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}">
                            {{ $statuses[$po->status] ?? ucfirst(str_replace('_', ' ', $po->status)) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-slate-600 dark:text-slate-300 pl-6">
                        <div><span class="text-slate-400">Total:</span> <span class="font-bold text-slate-900 dark:text-white">{{ \App\Support\Inr::money($po->total) }}</span></div>
                        <div><span class="text-slate-400">Received:</span> <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $received + 0 }} / {{ $ordered + 0 }}</span></div>
                        @if($due > 0)
                            <div class="col-span-2"><span class="text-slate-400">Due:</span> <span class="font-semibold text-amber-600 dark:text-amber-400">{{ \App\Support\Inr::money($due) }}</span></div>
                        @endif
                        <div class="col-span-2 truncate"><span class="text-slate-400">Date:</span> {{ $po->order_date?->format('d/m/Y') }} · <span class="{{ $po->payment_status === 'unpaid' && $po->status !== 'draft' ? 'text-amber-600 dark:text-amber-400 font-semibold' : '' }}">{{ $payments[$po->payment_status] ?? ucfirst(str_replace('_', ' ', $po->payment_status)) }}</span></div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pl-6 pt-1 border-t border-slate-100 dark:border-slate-800/60">
                        <a href="{{ route('purchase-orders.show', $po) }}" class="text-xs font-semibold hover:underline plain-link" style="color: var(--link-color)">View PO &rarr;</a>
                        <div class="flex items-center gap-2 flex-wrap">
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('purchase-orders.pdf', $po) }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 shadow-2xs transition" title="PDF">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>PDF</span>
                                </a>
                                @if($po->supplier?->phone)
                                    <button type="button"
                                            onclick="window.crmSharePdfViaWhatsApp({
                                                pdfUrl: @js(route('purchase-orders.pdf', $po)),
                                                filename: @js('PO_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $po->po_number) . '.pdf'),
                                                phone: @js($po->supplier->phone),
                                                shortCaption: @js($po->buildShortWhatsAppCaption(null, 'po_dispatch')),
                                                fullMessage: @js($po->buildWhatsAppMessage()),
                                                includeMessage: false,
                                                title: 'Purchase Order PDF Ready',
                                                logUrl: @js(route('purchase-orders.shareWhatsApp', $po))
                                            })"
                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 shadow-2xs transition cursor-pointer" title="Download PO PDF & Open WhatsApp">
                                        <x-icon.whatsapp class="w-[18px] h-[18px] shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span>WhatsApp</span>
                                    </button>
                                @endif
                            @endif
                            @if(auth()->user()->isOffice())
                                <a href="{{ route('purchase-orders.edit', $po) }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold border border-blue-500/40 bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 hover:bg-blue-100 shadow-2xs transition" title="Edit">
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 5.2l3.6 3.6M4 20l4.5-1 10.3-10.3a2.5 2.5 0 00-3.5-3.5L5 15.5 4 20z"/></svg>
                                    <span>Edit</span>
                                </a>
                            @endif
                            @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('purchase-orders.destroy', $po) }}" data-confirm="Delete purchase order {{ $po->po_number }}? This cannot be undone." class="inline m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </x-slot:mobileCards>

        @foreach($purchaseOrders as $po)
            @php
                $ordered = $po->items->sum('quantity_ordered');
                $received = $po->items->sum('quantity_received');
                $due = $po->balanceDue();
            @endphp
            <tr>
                <x-list-pick :id="$po->id" :label="$po->po_number" />
                <td class="whitespace-nowrap"><a href="{{ route('purchase-orders.show', $po) }}" class="ld-name plain-link">{{ $po->po_number }}</a></td>
                <td>
                    <div>{{ $po->supplier->name ?? '—' }}</div>
                    @if($po->supplier?->phone)<div class="text-xs mt-0.5" style="color: var(--ld-muted)">{{ $po->supplier->phone }}</div>@endif
                </td>
                <td x-show="cols.date" class="whitespace-nowrap">{{ $po->order_date?->format('d/m/Y') }}</td>
                <td x-show="cols.received" class="whitespace-nowrap">{{ $received + 0 }} of {{ $ordered + 0 }}</td>
                <td x-show="cols.total" class="whitespace-nowrap" style="text-align: right">
                    <div>{{ \App\Support\Inr::money($po->total) }}</div>
                    @if($due > 0)<div class="text-xs mt-0.5" style="color: var(--ld-muted)">{{ \App\Support\Inr::money($due) }} due</div>@endif
                </td>
                <td x-show="cols.status"><span class="{{ $po->status === 'cancelled' ? 'text-rose-700 dark:text-rose-400' : '' }}">{{ $statuses[$po->status] ?? ucfirst(str_replace('_', ' ', $po->status)) }}</span></td>
                <td x-show="cols.payment"><span class="{{ $po->payment_status === 'unpaid' && $po->status !== 'draft' ? 'text-amber-700 dark:text-amber-400' : '' }}">{{ $payments[$po->payment_status] ?? ucfirst(str_replace('_', ' ', $po->payment_status)) }}</span></td>
                <td class="whitespace-nowrap text-right" style="min-width: {{ auth()->user()->isAdmin() ? '250px' : '100px' }}">
                    <div class="inline-flex items-center justify-end gap-2">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('purchase-orders.pdf', $po) }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition shadow-2xs hover:shadow-xs plain-link" title="Download PDF" aria-label="Download PDF for {{ $po->po_number }}">
                                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span>PDF</span>
                            </a>
                            @if($po->supplier?->phone)
                                <button type="button"
                                        onclick="window.crmSharePdfViaWhatsApp({
                                            pdfUrl: @js(route('purchase-orders.pdf', $po)),
                                            filename: @js('PO_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $po->po_number) . '.pdf'),
                                            phone: @js($po->supplier->phone),
                                            shortCaption: @js($po->buildShortWhatsAppCaption(null, 'po_dispatch')),
                                            fullMessage: @js($po->buildWhatsAppMessage()),
                                            includeMessage: false,
                                            title: 'Purchase Order PDF Ready',
                                            logUrl: @js(route('purchase-orders.shareWhatsApp', $po))
                                        })"
                                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold border border-emerald-500/40 bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/80 text-emerald-700 dark:text-emerald-300 transition shadow-2xs hover:shadow-xs plain-link cursor-pointer" title="Download PO PDF & Open WhatsApp" aria-label="WhatsApp {{ $po->po_number }}">
                                    <x-icon.whatsapp class="w-[18px] h-[18px] shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span>WhatsApp</span>
                                </button>
                            @endif
                        @endif
                        @if(auth()->user()->isOffice())
                            <a href="{{ route('purchase-orders.edit', $po) }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold border border-blue-500/40 bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 dark:hover:bg-blue-900/80 text-blue-700 dark:text-blue-300 transition shadow-2xs hover:shadow-xs plain-link" title="Edit Purchase Order" aria-label="Edit {{ $po->po_number }}">
                                <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 5.2l3.6 3.6M4 20l4.5-1 10.3-10.3a2.5 2.5 0 00-3.5-3.5L5 15.5 4 20z"/></svg>
                                <span>Edit</span>
                            </a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('purchase-orders.destroy', $po) }}" data-confirm="Delete purchase order {{ $po->po_number }}? This cannot be undone." class="inline-block m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-rose-200 dark:border-rose-900/60 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/60 text-rose-600 dark:text-rose-400 transition cursor-pointer shadow-2xs" title="Delete" aria-label="Delete {{ $po->po_number }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-list-page>
</x-app-layout>
