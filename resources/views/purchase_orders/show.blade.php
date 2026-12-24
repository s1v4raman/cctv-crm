<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('purchase-orders.index') }}" class="back-link">&larr; Back</a>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-1">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white font-mono">{{ $purchaseOrder->po_number }}</h2>
                    <div class="flex items-center gap-2 text-xs mt-1">
                        <span class="status-{{ $purchaseOrder->status === 'received' ? 'completed' : ($purchaseOrder->status === 'cancelled' ? 'cancelled' : 'progress') }}">
                            {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
                        </span>
                        <span class="text-slate-400">&bull;</span>
                        <span class="status-{{ $purchaseOrder->payment_status === 'paid' ? 'completed' : ($purchaseOrder->payment_status === 'unpaid' ? 'cancelled' : 'progress') }}">
                            Payment: {{ ucfirst(str_replace('_', ' ', $purchaseOrder->payment_status)) }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route('purchase-orders.preview', $purchaseOrder) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs" style="background-color: #16a34a !important; color: #ffffff !important;" title="Open Full-Page Purchase Order PDF Preview">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Preview</span>
                    </a>
                    @if(auth()->user()->isOffice())
                        <button type="button" onclick="openPoWhatsAppModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer" style="background-color: #059669 !important; color: #ffffff !important;">
                            <x-icon.whatsapp class="w-4 h-4 shrink-0 text-white" />
                            <span>WhatsApp PO</span>
                        </button>
                        <button type="button" onclick="openPoEmailModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer" style="background-color: #0284c7 !important; color: #ffffff !important;">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Email PO</span>
                        </button>
                        @if($purchaseOrder->balanceDue() > 0.009)
                            <button type="button" onclick="document.getElementById('po-record-payment-modal').style.display='flex'"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer"
                                    style="background-color: #059669 !important; color: #ffffff !important;">
                                <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span style="color: #ffffff !important; font-weight: 700;">Record Payment</span>
                            </button>
                        @endif
                    @endif
                    @if($purchaseOrder->status === 'draft')
                        <form method="POST" action="{{ route('purchase-orders.submit', $purchaseOrder) }}" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                                <span>Submit for Approval</span>
                            </button>
                        </form>
                    @endif

                    @if($purchaseOrder->status === 'pending_approval' && auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('purchase-orders.approve', $purchaseOrder) }}" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer" style="background-color: #16a34a !important; color: #ffffff !important;">
                                <span>Approve PO</span>
                            </button>
                        </form>
                        <button type="button" onclick="document.getElementById('rejectModal').classList.remove('hidden')" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer" style="background-color: #dc2626 !important; color: #ffffff !important;">
                            <span>Reject PO</span>
                        </button>
                    @endif

                    @if($purchaseOrder->status === 'approved')
                        <form method="POST" action="{{ route('purchase-orders.mark-sent', $purchaseOrder) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn-secondary">
                                Mark as Sent
                            </button>
                        </form>
                    @endif

                    @if(auth()->user()->isOffice() && in_array($purchaseOrder->status, ['sent', 'ordered', 'partially_received']))
                        <a href="{{ route('goods-receipts.create', ['purchase_order_id' => $purchaseOrder->id]) }}"
                           class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs"
                           style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                            <span>Create New Receipt</span>
                        </a>
                    @endif

                    @if($purchaseOrder->status === 'received')
                        <form method="POST" action="{{ route('purchase-orders.close', $purchaseOrder) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn-secondary">
                                Close Order
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('suppliers.show', $purchaseOrder->supplier) }}" class="btn-secondary">
                        Supplier Profile
                    </a>
                    @if(auth()->user()->isOffice() && $purchaseOrder->items->sum('quantity_received') <= 0)
                        <form method="POST" action="{{ route('purchase-orders.clear-data', $purchaseOrder) }}" data-confirm="Clear all items &amp; totals inside {{ $purchaseOrder->po_number }}? The PO number will be preserved." class="inline">
                            @csrf
                            <button type="submit" class="text-xs text-amber-700 dark:text-amber-400 hover:underline p-0 bg-transparent border-0 cursor-pointer ml-2">
                                Clear Data
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </x-slot>

    <div class="max-w-[1200px] mx-auto space-y-6">
        @if (session('status'))
            <div class="p-3 bg-white dark:bg-slate-900 border border-emerald-500 text-emerald-700 dark:text-emerald-300 rounded text-xs">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3 bg-white dark:bg-slate-900 border border-red-500 text-red-600 rounded text-xs">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Section 1: PO Overview Two-Column Table --}}
        <div class="crm-section">
            <div class="flex items-center justify-between pb-2 mb-3 border-b border-slate-200 dark:border-slate-800">
                <h3 class="m-0 border-0 pb-0">Purchase Order Details</h3>
                <form method="POST" action="{{ route('purchase-orders.updateStatus', $purchaseOrder) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    @php
                        $allowedTransitions = array_filter(
                            \App\Models\PurchaseOrder::TRANSITIONS[$purchaseOrder->status] ?? [],
                            fn($s) => $s !== \App\Models\PurchaseOrder::STATUS_RECEIVED
                        );
                    @endphp
                    @if(count($allowedTransitions) > 0)
                        <select aria-label="Status" name="status" class="crm-select text-xs py-1" style="height: 38px; width: 170px;">
                            <option value="{{ $purchaseOrder->status }}" selected disabled>{{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }} (Current)</option>
                            @foreach($allowedTransitions as $target)
                                <option value="{{ $target }}">&rarr; Move to {{ ucfirst(str_replace('_', ' ', $target)) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary">Update</button>
                    @else
                        <span class="text-xs text-slate-400 font-medium">Status Locked ({{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }})</span>
                    @endif
                </form>
            </div>

            <table class="crm-table">
                <tbody>
                    <tr>
                        <td class="w-1/3 text-slate-500 font-bold">PO Number</td>
                        <td class="w-2/3 text-slate-900 dark:text-white font-mono">{{ $purchaseOrder->po_number }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Status</td>
                        <td class="text-slate-900 dark:text-white">
                            <span class="font-bold text-xs uppercase px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
                            </span>
                        </td>
                    </tr>
                    @if($purchaseOrder->approvedBy)
                        <tr>
                            <td class="text-slate-500 font-bold">Approved By</td>
                            <td class="text-emerald-700 dark:text-emerald-400 font-semibold">
                                ✓ {{ $purchaseOrder->approvedBy->name }} on {{ $purchaseOrder->approved_at?->format('d M Y, h:i A') }}
                            </td>
                        </tr>
                    @endif
                    @if($purchaseOrder->rejectedBy)
                        <tr>
                            <td class="text-slate-500 font-bold">Rejected By</td>
                            <td class="text-rose-600 dark:text-rose-400 font-semibold">
                                ✕ {{ $purchaseOrder->rejectedBy->name }} on {{ $purchaseOrder->rejected_at?->format('d M Y, h:i A') }}
                                @if($purchaseOrder->rejection_reason)
                                    <div class="text-xs font-normal text-slate-600 dark:text-slate-400 mt-0.5">Reason: {{ $purchaseOrder->rejection_reason }}</div>
                                @endif
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="text-slate-500 font-bold">Supplier</td>
                        <td class="text-slate-900 dark:text-white">
                            <a href="{{ route('suppliers.show', $purchaseOrder->supplier) }}" class="action-link">
                                {{ $purchaseOrder->supplier->name }}
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Order Date</td>
                        <td class="text-slate-900 dark:text-white">{{ $purchaseOrder->order_date->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Expected Delivery</td>
                        <td class="text-slate-900 dark:text-white">{{ $purchaseOrder->expected_delivery_date?->format('d M Y') ?? 'Immediate' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Supplier Contact</td>
                        <td class="text-slate-900 dark:text-white">
                            {{ $purchaseOrder->supplier->contact_person ?: 'Not specified' }}
                            @if($purchaseOrder->supplier->phone)
                                (<a href="tel:{{ $purchaseOrder->supplier->phone }}" class="action-link">{{ $purchaseOrder->supplier->phone }}</a>)
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Supplier GSTIN</td>
                        <td class="text-slate-900 dark:text-white font-mono">{{ $purchaseOrder->supplier->gst_number ?: 'Unregistered' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Payment Terms</td>
                        <td class="text-slate-900 dark:text-white">{{ $purchaseOrder->supplier->payment_terms ?: 'Standard' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Created By</td>
                        <td class="text-slate-900 dark:text-white">{{ $purchaseOrder->createdBy->name ?? 'System' }}</td>
                    </tr>
                    @if($purchaseOrder->notes)
                        <tr>
                            <td class="text-slate-500 font-bold">Procurement Notes</td>
                            <td class="text-slate-900 dark:text-white whitespace-pre-line">{{ $purchaseOrder->notes }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Section 2: Ordered Items Table (Invoice Format + Inline Editor for Admin & Employee) --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm mb-5">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="font-bold text-slate-900 dark:text-white !mb-0 !pb-0 !border-b-0">Line Items ({{ $purchaseOrder->items->count() }})</h3>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                            Purchase Mode: With Product Cost
                        </span>
                    </div>
                    @if(auth()->user()->isOffice() && $purchaseOrder->canBeEdited())
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Search catalogue products or enter a custom specification.
                        </p>
                    @endif
                </div>
                @if(auth()->user()->isOffice() && $purchaseOrder->canBeEdited())
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('purchase-orders.edit', $purchaseOrder) }}"
                           class="btn-primary text-xs font-bold px-4 py-1.5 rounded-lg shadow-xs inline-flex items-center gap-1.5"
                           style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                            <span>{{ __('Edit PO') }}</span>
                        </a>
                    </div>
                @endif
            </div>

            <div class="p-5 space-y-4">
            @if(auth()->user()->isOffice() && $purchaseOrder->canBeEdited())
                <form method="POST" action="{{ route('purchase-orders.update-items', $purchaseOrder) }}" id="po-inline-items-form">
                    @csrf
                    <div class="border border-slate-200 dark:border-slate-700 rounded-[10px] overflow-x-auto">
                        <table class="w-full border-collapse text-xs crm-responsive crm-responsive-form" style="table-layout: fixed; min-width: 1000px;">
                            <colgroup>
                                <col style="width: 36px;">
                                <col>
                                <col style="width: 122px;">
                                <col style="width: 82px;">
                                <col style="width: 108px;">
                                <col style="width: 124px;">
                                <col style="width: 92px;">
                                <col style="width: 135px;">
                                <col style="width: 68px;">
                            </colgroup>
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                    <th class="text-center px-1 py-2.5 border-r border-slate-200 dark:border-slate-700 whitespace-nowrap">#</th>
                                    <th class="text-left px-2.5 py-2.5">Item / Product</th>
                                    <th class="text-left px-2 py-2.5">HSN/SAC</th>
                                    <th class="text-center px-1 py-2.5">Qty</th>
                                    <th class="text-left px-2 py-2.5">Unit</th>
                                    <th class="text-right px-2 py-2.5 whitespace-nowrap">Unit Price (₹)</th>
                                    <th class="text-right px-2 py-2.5 whitespace-nowrap">GST (%)</th>
                                    <th class="text-right px-2 py-2.5">Subtotal</th>
                                    <th class="text-center px-1.5 py-2.5">Action</th>
                                </tr>
                            </thead>
                            <tbody id="po-show-items-body" class="divide-y divide-slate-200 dark:divide-slate-700/70">
                                @forelse($purchaseOrder->items as $idx => $item)
                                    @php
                                        $itemTaxRate = (float) ($item->tax_rate ?: ($purchaseOrder->tax_percent ?: 18));
                                        $rateExcl = (float) $item->unit_cost;
                                        $itemUnit = $item->unit ?: ($item->product?->unit ?? 'Nos');
                                        $itemHsn = $item->hsn_code ?: ($item->product?->hsn_code ?? '');
                                        $lineBase = round(((int) $item->quantity_ordered) * $rateExcl, 2);
                                        $lineTotalIncl = round($lineBase * (1 + ($itemTaxRate / 100.0)), 2);
                                    @endphp
                                    <tr class="po-show-item-row hover:bg-slate-50/70 dark:hover:bg-slate-800/40 align-top" id="po-item-row-{{ $item->id }}">
                                        <td class="po-row-index text-center font-semibold text-slate-500 dark:text-slate-400 px-2 py-3 border-r border-slate-200 dark:border-slate-700" style="width: 36px; min-width: 36px; max-width: 36px;">{{ $idx + 1 }}</td>
                                        <td class="min-w-[200px] px-2 py-2.5">
                                            <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                                            <input type="hidden" class="po-product-id" name="items[{{ $idx }}][product_id]" value="{{ $item->product_id ?? '' }}">
                                            <input type="text"
                                                   name="items[{{ $idx }}][item_name]"
                                                   value="{{ $item->item_name }}"
                                                   autocomplete="off"
                                                   required
                                                   placeholder="Search camera, NVR, cable..."
                                                   class="po-item-name w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                                            <input type="text" name="items[{{ $idx }}][sku]" value="{{ $item->sku ?? '' }}" placeholder="Serial Number" class="po-item-sku mt-1.5 w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                                        </td>
                                        <td class="px-1 py-2.5">
                                            <input type="text" name="items[{{ $idx }}][hsn_code]" value="{{ $itemHsn }}" maxlength="8" placeholder="85258900" class="po-item-hsn w-full min-w-0 max-w-full box-border h-9 px-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold text-center">
                                        </td>
                                        <td class="text-center px-1 py-2.5">
                                            <input type="number" step="1" min="1" name="items[{{ $idx }}][quantity_ordered]" value="{{ $item->quantity_ordered }}" class="po-item-qty no-spinner w-full min-w-0 max-w-full box-border h-9 text-center px-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white font-mono">
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <select name="items[{{ $idx }}][unit]" data-searchable="false" style="display: block !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; box-sizing: border-box !important; padding-left: 8px !important; padding-right: 22px !important;" class="po-item-unit w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none">
                                                @foreach(['Nos', 'Mtr', 'Box', 'Set', 'Job'] as $uOpt)
                                                    <option value="{{ $uOpt }}" @selected($itemUnit === $uOpt)>{{ $uOpt }}</option>
                                                @endforeach
                                                @if(!in_array($itemUnit, ['Nos', 'Mtr', 'Box', 'Set', 'Job']))
                                                    <option value="{{ $itemUnit }}" selected>{{ $itemUnit }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="px-2 py-2.5 text-right" style="white-space: nowrap;">
                                            <input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_cost]" value="{{ $rateExcl }}" style="display: block !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; box-sizing: border-box !important;" class="po-item-cost w-full min-w-0 max-w-full box-border h-9 text-right px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                        </td>
                                        <td class="px-1.5 py-2.5 text-right" style="white-space: nowrap;">
                                            <div class="relative inline-flex items-center w-full">
                                                <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][tax_rate]" value="{{ $itemTaxRate }}" style="padding-left: 8px !important; padding-right: 26px !important;" class="po-item-tax w-full h-9 text-right pl-2 pr-6 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono">
                                                <span class="pointer-events-none absolute right-2 text-slate-400 text-[11px] font-semibold">%</span>
                                            </div>
                                        </td>
                                        <td class="po-row-subtotal text-right font-mono px-2 py-2.5" style="white-space: nowrap;">
                                            <div class="font-bold text-xs text-slate-900 dark:text-white">&#8377;{{ number_format($lineTotalIncl, 2) }}</div>
                                            <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">Base &#8377;{{ number_format($lineBase, 2) }} + {{ fmod($itemTaxRate, 1.0) == 0.0 ? (int) $itemTaxRate : rtrim(rtrim(number_format($itemTaxRate, 2, '.', ''), '0'), '.') }}%</div>
                                        </td>
                                        <td class="text-center px-1.5 py-2.5 pt-4">
                                            <button type="submit" form="delete-po-item-{{ $item->id }}" class="text-rose-600 hover:text-rose-700 dark:text-rose-400 font-semibold text-xs cursor-pointer" style="background: none !important; border: none !important; padding: 4px 6px !important;">Remove</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="po-show-empty-row">
                                        <td colspan="9" class="text-center py-6 text-slate-500 text-sm">No items on this Purchase Order yet. Click <strong>Add Row</strong> below.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 mb-4">
                        <button type="button"
                                id="po-show-add-item-btn"
                                class="h-9 px-4 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-2xs transition cursor-pointer">
                            Add Row
                        </button>
                    </div>

                    <div class="pt-4 pb-1 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4 flex-wrap">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.98] !text-white font-bold text-xs sm:text-sm inline-flex items-center gap-2 shadow-sm transition cursor-pointer" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                            <svg class="w-4 h-4 !text-white" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            <span class="!text-white font-bold">{{ __('Update Items & Recalculate') }}</span>
                        </button>
                    </div>
                </form>

                @foreach($purchaseOrder->items as $item)
                    <form id="delete-po-item-{{ $item->id }}" method="POST" action="{{ route('purchase-order-items.destroy', $item) }}" data-confirm="Remove '{{ $item->item_name }}' from Purchase Order?" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                @endforeach
            @else
                <div class="overflow-x-auto">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th class="text-center whitespace-nowrap">SI/NO</th>
                                <th>Description of Goods</th>
                                <th>HSN/SAC</th>
                                <th class="nowrap text-center">Qty</th>
                                <th class="nowrap text-center">per</th>
                                <th class="nowrap text-right">Rate (Incl. of Tax)</th>
                                <th class="nowrap text-right">Rate (Excl. Tax)</th>
                                <th class="nowrap text-right">GST (%)</th>
                                <th class="nowrap text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->items as $idx => $item)
                            @php
                                $itemTaxRate = (float) ($item->tax_rate ?: ($purchaseOrder->tax_percent ?: 18));
                                $rateExcl = (float) $item->unit_cost;
                                $rateIncl = $item->rate_incl_tax !== null ? (float) $item->rate_incl_tax : round($rateExcl * (1 + ($itemTaxRate / 100)), 2);
                                $itemUnit = $item->unit ?: ($item->product?->unit ?? 'Nos');
                                $itemHsn = $item->hsn_code ?: ($item->product?->hsn_code ?? '—');
                            @endphp
                            <tr>
                                <td class="text-center font-mono text-xs">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $item->item_name }}</div>
                                    @if($item->sku)
                                        <div class="font-mono text-[11px] text-slate-500">{{ $item->sku }}</div>
                                    @endif
                                </td>
                                <td class="font-mono text-xs">{{ $itemHsn }}</td>
                                <td class="nowrap text-center font-bold text-slate-900 dark:text-white">
                                    {{ $item->quantity_ordered }}
                                    @if($item->quantity_received > 0)
                                        <span class="block text-[10px] font-normal text-slate-500">Rcvd: {{ $item->quantity_received }}</span>
                                    @endif
                                </td>
                                <td class="nowrap text-center text-xs uppercase">{{ $itemUnit }}</td>
                                <td class="nowrap text-right font-mono text-slate-700 dark:text-slate-300">&#8377;{{ number_format($rateIncl, 2) }}</td>
                                <td class="nowrap text-right font-mono text-slate-900 dark:text-white">&#8377;{{ number_format($rateExcl, 2) }}</td>
                                <td class="nowrap text-right font-mono text-xs">{{ rtrim(rtrim(number_format($itemTaxRate, 2, '.', ''), '0'), '.') }}%</td>
                                <td class="nowrap text-right font-mono font-bold text-slate-900 dark:text-white">&#8377;{{ number_format($item->total_cost, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            </div>

            {{-- Totals & Amount in Words --}}
            <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 p-3.5 text-xs space-y-2">
                    <div class="font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">Amount Chargeable (in words)</div>
                    <div class="font-semibold text-slate-900 dark:text-white">{{ \App\Models\Quotation::indianRupeesWords((float) $purchaseOrder->total) }}</div>
                    <div class="pt-1 border-t border-slate-200 dark:border-slate-700 font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">Tax Amount (in words)</div>
                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ \App\Models\Quotation::indianRupeesWords((float) $purchaseOrder->tax_amount) }}</div>
                </div>

                <div class="flex justify-end">
                    <div class="w-full max-w-sm space-y-2 text-sm text-slate-700 dark:text-slate-300">
                        <div class="flex justify-between text-xs">
                            <span>Total Quantity:</span>
                            <span class="font-bold font-mono text-slate-900 dark:text-white">{{ $purchaseOrder->items->sum('quantity_ordered') }} NOS</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Subtotal (Taxable Value):</span>
                            <span class="font-bold font-mono text-slate-900 dark:text-white">&#8377;{{ number_format($purchaseOrder->subtotal, 2) }}</span>
                        </div>
                        @if((float) $purchaseOrder->igst_amount > 0)
                            <div class="flex justify-between">
                                <span>IGST:</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">&#8377;{{ number_format($purchaseOrder->igst_amount, 2) }}</span>
                            </div>
                        @else
                            <div class="flex justify-between">
                                <span>CGST:</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">&#8377;{{ number_format((float) $purchaseOrder->cgst_amount ?: ($purchaseOrder->tax_amount / 2), 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>SGST:</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">&#8377;{{ number_format((float) $purchaseOrder->sgst_amount ?: ($purchaseOrder->tax_amount / 2), 2) }}</span>
                            </div>
                        @endif
                        @if((float) $purchaseOrder->shipping_cost > 0)
                            <div class="flex justify-between">
                                <span>Shipping / Freight:</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">&#8377;{{ number_format($purchaseOrder->shipping_cost, 2) }}</span>
                            </div>
                        @endif
                        @if(abs((float) ($purchaseOrder->round_off ?? 0)) > 0)
                            <div class="flex justify-between">
                                <span>Rounding Off:</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">{{ (float) $purchaseOrder->round_off < 0 ? '(-)' : '' }}&#8377;{{ number_format(abs((float) $purchaseOrder->round_off), 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-slate-300 dark:border-slate-700 pt-2 font-bold text-base text-slate-900 dark:text-white">
                            <span>Total:</span>
                            <span class="font-mono">&#8377;{{ number_format($purchaseOrder->total, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-xs text-slate-500">
                            <span>Amount Paid:</span>
                            <span>&#8377;{{ number_format($purchaseOrder->amount_paid, 2) }}</span>
                        </div>
                        @if($purchaseOrder->balanceDue() > 0)
                            <div class="flex justify-between font-bold text-red-600 text-xs">
                                <span>Balance Due:</span>
                                <span>&#8377;{{ number_format($purchaseOrder->balanceDue(), 2) }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- HSN/SAC Tax Summary Table --}}
            @php
                $hsnGroups = [];
                foreach ($purchaseOrder->items as $it) {
                    $hsnKey = trim((string) ($it->hsn_code ?: ($it->product?->hsn_code ?? '—'))) ?: '—';
                    $tRate = (float) ($it->tax_rate ?: ($purchaseOrder->tax_percent ?: 18));
                    $gKey = $hsnKey . '::' . $tRate;
                    if (!isset($hsnGroups[$gKey])) {
                        $hsnGroups[$gKey] = [
                            'hsn' => $hsnKey,
                            'half_rate' => $tRate / 2,
                            'taxable' => 0.0,
                            'cgst' => 0.0,
                            'sgst' => 0.0,
                            'total_tax' => 0.0,
                        ];
                    }
                    $lineTaxable = (float) $it->total_cost;
                    $lineCgst = (float) $it->cgst_amount ?: round(($lineTaxable * ($tRate / 100)) / 2, 2);
                    $lineSgst = (float) $it->sgst_amount ?: round(($lineTaxable * ($tRate / 100)) - $lineCgst, 2);
                    $hsnGroups[$gKey]['taxable'] += $lineTaxable;
                    $hsnGroups[$gKey]['cgst'] += $lineCgst;
                    $hsnGroups[$gKey]['sgst'] += $lineSgst;
                    $hsnGroups[$gKey]['total_tax'] += ($lineCgst + $lineSgst);
                }
            @endphp
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="crm-table text-xs">
                    <thead>
                        <tr>
                            <th>HSN/SAC</th>
                            <th class="text-right">Taxable Value</th>
                            <th class="text-right">CGST Rate</th>
                            <th class="text-right">CGST Amount</th>
                            <th class="text-right">SGST/UTGST Rate</th>
                            <th class="text-right">SGST/UTGST Amount</th>
                            <th class="text-right">Total Tax Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($hsnGroups as $grp)
                            <tr>
                                <td class="font-mono font-semibold">{{ $grp['hsn'] }}</td>
                                <td class="text-right font-mono">{{ number_format($grp['taxable'], 2) }}</td>
                                <td class="text-right font-mono">{{ rtrim(rtrim(number_format($grp['half_rate'], 2, '.', ''), '0'), '.') }}%</td>
                                <td class="text-right font-mono">{{ number_format($grp['cgst'], 2) }}</td>
                                <td class="text-right font-mono">{{ rtrim(rtrim(number_format($grp['half_rate'], 2, '.', ''), '0'), '.') }}%</td>
                                <td class="text-right font-mono">{{ number_format($grp['sgst'], 2) }}</td>
                                <td class="text-right font-mono font-bold">{{ number_format($grp['total_tax'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 dark:bg-slate-800/60 font-bold">
                            <td>Total</td>
                            <td class="text-right font-mono">{{ number_format($purchaseOrder->subtotal, 2) }}</td>
                            <td></td>
                            <td class="text-right font-mono">{{ number_format((float) $purchaseOrder->cgst_amount ?: ($purchaseOrder->tax_amount / 2), 2) }}</td>
                            <td></td>
                            <td class="text-right font-mono">{{ number_format((float) $purchaseOrder->sgst_amount ?: ($purchaseOrder->tax_amount / 2), 2) }}</td>
                            <td class="text-right font-mono">{{ number_format($purchaseOrder->tax_amount, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Goods Receipts History Section --}}
        @if($purchaseOrder->goodsReceipts->isNotEmpty())
            <div class="crm-section">
                <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                    <div>
                        <h3 class="mb-0">Goods Receipt Notes (GRN History)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Verification receipts and delivery documents recorded against this Purchase Order.</p>
                    </div>
                </div>

                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th>GRN Number</th>
                                <th>Received Date</th>
                                <th>Delivery Note #</th>
                                <th>Received By</th>
                                <th class="text-center">Accepted Units</th>
                                <th class="text-center">Rejected Units</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->goodsReceipts as $grn)
                                <tr>
                                    <td class="font-mono font-bold">
                                        <a href="{{ route('goods-receipts.show', $grn) }}" class="text-blue-600 hover:underline">
                                            {{ $grn->grn_number }}
                                        </a>
                                    </td>
                                    <td>{{ $grn->received_date?->format('d M Y') }}</td>
                                    <td class="font-mono text-xs">{{ $grn->delivery_note_no ?: '-' }}</td>
                                    <td class="text-xs">{{ $grn->receivedBy?->name ?? 'Storekeeper' }}</td>
                                    <td class="text-center font-bold text-emerald-600">{{ $grn->totalReceivedQty() }}</td>
                                    <td class="text-center font-bold {{ $grn->totalRejectedQty() > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                        {{ $grn->totalRejectedQty() }}
                                    </td>
                                    <td class="text-right space-x-2">
                                        <a href="{{ route('goods-receipts.show', $grn) }}" class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:underline">
                                            View
                                        </a>
                                        <a href="{{ route('goods-receipts.pdf', $grn) }}" target="_blank" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                            PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Section 4: Payment Tracking & Transaction History --}}
        @php
            $poTotal = (float) $purchaseOrder->total;
            $poPaid = (float) $purchaseOrder->amount_paid;
            $poBalance = round($purchaseOrder->balanceDue(), 2);
            $paymentMethods = \App\Models\VendorPayment::paymentMethods();
        @endphp
        <div id="vendor-payment-tracking" class="crm-section">
            <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="mb-0">Vendor Payment Tracking</h3>
                        @if($purchaseOrder->payment_status === 'paid')
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Paid</span>
                        @elseif($purchaseOrder->payment_status === 'partially_paid')
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Partially Paid</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">Payable (Unpaid)</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Record partial or full payments with payment mode, view transaction history, and share payment advice.</p>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    <a href="{{ route('purchase-orders.supplierPayments', ['supplier_id' => $purchaseOrder->supplier_id]) }}"
                       class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                        Supplier PO Payments &rarr;
                    </a>
                </div>
            </div>

            {{-- Summary Strip: Total / Paid / Balance Due --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">PO Total Amount</div>
                    <div class="mt-1 text-lg font-mono font-bold text-slate-900 dark:text-white">₹{{ number_format($poTotal, 2) }}</div>
                </div>
                <div class="rounded-xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/20 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Paid So Far</div>
                    <div class="mt-1 text-lg font-mono font-bold text-emerald-700 dark:text-emerald-400">₹{{ number_format($poPaid, 2) }}</div>
                </div>
                <div class="rounded-xl border {{ $poBalance > 0 ? 'border-amber-200 dark:border-amber-900/60 bg-amber-50/60 dark:bg-amber-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50' }} px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider {{ $poBalance > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-500' }}">Balance Due to Pay</div>
                    <div class="mt-1 text-lg font-mono font-bold {{ $poBalance > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-600 dark:text-slate-400' }}">₹{{ number_format($poBalance, 2) }}</div>
                </div>
            </div>

            {{-- Transaction History Table --}}
            <div class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Transaction History ({{ $purchaseOrder->vendorPayments->count() }})</h4>
                </div>
                @if($purchaseOrder->vendorPayments->isNotEmpty())
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th class="whitespace-nowrap">Payment Ref</th>
                                    <th class="whitespace-nowrap">Date</th>
                                    <th class="whitespace-nowrap">Amount Paid</th>
                                    <th class="whitespace-nowrap">Payment Mode</th>
                                    <th class="whitespace-nowrap">UTR / Reference</th>
                                    <th>Notes</th>
                                    <th class="whitespace-nowrap">Recorded By</th>
                                    <th class="text-right whitespace-nowrap">Share Advice</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchaseOrder->vendorPayments as $pay)
                                    <tr>
                                        <td class="font-mono font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $pay->payment_reference }}</td>
                                        <td class="whitespace-nowrap">{{ $pay->payment_date ? $pay->payment_date->format('d M Y') : '—' }}</td>
                                        <td class="font-bold text-emerald-600 dark:text-emerald-400 font-mono whitespace-nowrap">₹{{ number_format((float) $pay->amount, 2) }}</td>
                                        <td class="whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 whitespace-nowrap">
                                                {{ \App\Models\VendorPayment::paymentMethodLabel($pay->payment_method) }}
                                            </span>
                                        </td>
                                        <td class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">{{ $pay->transaction_reference ?: '—' }}</td>
                                        <td class="text-xs text-slate-600 dark:text-slate-400 max-w-[200px]">{{ $pay->notes ?: '—' }}</td>
                                        <td class="text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ $pay->recordedBy?->name ?? 'System' }}</td>
                                        <td class="text-right whitespace-nowrap">
                                            @if(auth()->user()->isAdmin())
                                                <div class="inline-flex items-center gap-2 justify-end" x-data="{ includeMsg: false }">
                                                    <a href="{{ route('vendor-payments.streamPdf', $pay) }}" target="_blank"
                                                       style="height: 32px !important; min-height: 32px !important;"
                                                       class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition shadow-xs whitespace-nowrap"
                                                       title="View Remittance Advice PDF">
                                                        <span>View PDF</span>
                                                    </a>
                                                    <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 cursor-pointer select-none" title="Toggle ON to also include full payment data message in WhatsApp">
                                                        <input type="checkbox" x-model="includeMsg" class="w-3 h-3 rounded border-slate-300 text-emerald-600 focus:ring-0">
                                                        <span x-text="includeMsg ? 'Msg ON' : 'Msg OFF'">Msg OFF</span>
                                                    </label>
                                                    <button type="button"
                                                            @click="window.crmSharePdfViaWhatsApp({
                                                                pdfUrl: @js(route('vendor-payments.pdf', $pay)),
                                                                filename: @js('Remittance_Advice_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $pay->payment_reference) . '.pdf'),
                                                                phone: @js($purchaseOrder->supplier?->phone ?? ''),
                                                                shortCaption: @js($pay->buildShortWhatsAppCaption()),
                                                                fullMessage: @js($pay->buildWhatsAppMessage()),
                                                                includeMessage: includeMsg,
                                                                title: 'Remittance Advice PDF Ready',
                                                                logUrl: @js(route('vendor-payments.shareWhatsApp', $pay))
                                                            })"
                                                            style="background-color: #16A34A !important; color: #ffffff !important; height: 32px !important; min-height: 32px !important;"
                                                            class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold hover:opacity-95 !text-white transition shadow-xs cursor-pointer whitespace-nowrap"
                                                            title="Download Remittance Advice PDF & Open WhatsApp">
                                                        <span class="!text-white" style="color: #ffffff !important;">WhatsApp Advice</span>
                                                    </button>
                                                    <form method="POST" action="{{ route('vendor-payments.sendEmail', $pay) }}" class="inline">
                                                        @csrf
                                                        <button type="submit"
                                                                style="color: #ffffff !important; height: 32px !important; min-height: 32px !important;"
                                                                class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold bg-[#1453B8] hover:bg-[#0F4398] !text-white transition shadow-xs cursor-pointer whitespace-nowrap"
                                                                title="Email Remittance Advice Voucher to Supplier">
                                                            <span class="!text-white" style="color: #ffffff !important;">Email Advice</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-[11px] text-slate-400">Admin Only</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50/80 dark:bg-slate-900/60 font-bold text-xs">
                                    <td colspan="2" class="text-right text-slate-600 dark:text-slate-400">Total Recorded Payments:</td>
                                    <td class="font-mono text-emerald-700 dark:text-emerald-400">₹{{ number_format((float) $purchaseOrder->vendorPayments->sum('amount'), 2) }}</td>
                                    <td colspan="5"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-800 px-4 py-4 text-xs text-slate-500">
                        No payment transactions recorded yet.
                        @if($poPaid > 0)
                            <span class="font-semibold text-slate-700 dark:text-slate-300">(Legacy paid amount on record: ₹{{ number_format($poPaid, 2) }})</span>
                        @endif
                    </div>
                @endif
            </div>

            @if($poBalance <= 0.009)
                <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300 flex items-center justify-between flex-wrap gap-2">
                    <span>Fully Paid — ₹{{ number_format($poTotal, 2) }} settled. No balance due on this Purchase Order.</span>
                    <a href="{{ route('purchase-orders.supplierPayments', ['supplier_id' => $purchaseOrder->supplier_id]) }}" class="underline font-bold">View Supplier PO Payments</a>
                </div>
            @endif
        </div>
    </div>

    {{-- Purchase Order WhatsApp Sharing Modal --}}
    <div id="po-whatsapp-modal" style="display: none;" 
         onclick="if(event.target === this) closePoWhatsAppModal()"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-emerald-50/60 dark:bg-emerald-950/30">
                <div class="text-emerald-800 dark:text-emerald-300 font-bold text-sm">
                    <span>Share with Supplier via WhatsApp</span>
                </div>
                <button type="button" onclick="closePoWhatsAppModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg leading-none cursor-pointer">&times;</button>
            </div>
            <form id="po-whatsapp-form" method="POST" action="{{ route('purchase-orders.shareWhatsApp', $purchaseOrder) }}" target="_blank">
                @csrf
                <div class="p-5 space-y-4 text-xs">
                    {{-- 1-Click Inquiry Template Selector --}}
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Pre-built Inquiry Template</label>
                        <select id="po-wa-template-type" name="template_type" onchange="onPoWhatsAppTemplateChange(this.value)" class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-semibold">
                            <option value="po_dispatch" selected>PO Dispatch (Official PDF & Order Summary)</option>
                            <option value="stock_inquiry">Stock & Price Inquiry (SKU List & Availability)</option>
                            <option value="payment_confirmation">Payment Confirmation & Remittance (UTR)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Supplier Mobile Number *</label>
                        <input type="text" id="po-wa-phone" name="phone" value="{{ $purchaseOrder->supplier?->phone }}" required class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono">
                    </div>

                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-1 text-[11px]">
                        <div class="flex justify-between font-bold text-slate-800 dark:text-slate-200">
                            <span>PO #{{ $purchaseOrder->po_number }}</span>
                            <span>₹{{ number_format((float) $purchaseOrder->total, 2) }}</span>
                        </div>
                        <div class="text-slate-500">{{ $purchaseOrder->items->count() }} item(s) • {{ $purchaseOrder->supplier?->name }}</div>
                    </div>

                    {{-- Attached PDF Document Feature Card (for PO Dispatch) --}}
                    <div id="po-wa-pdf-card" class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-[11px] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-emerald-800 dark:text-emerald-300">Official PO PDF Document Included</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-200/80 dark:bg-emerald-800 text-emerald-900 dark:text-emerald-100">PDF Linked</span>
                        </div>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            A secure, official PDF link is generated and included inside the WhatsApp message so your vendor can view and download the signed document with one tap.
                        </p>
                        <div class="pt-1 border-t border-emerald-200/70 dark:border-emerald-800/60 space-y-1.5">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-slate-700 dark:text-slate-200 font-semibold select-none">
                                <input type="checkbox" id="po-wa-auto-download" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>Download official PDF file to attach directly in WhatsApp chat</span>
                            </label>
                            <div class="flex items-center justify-between gap-2 pt-1">
                                <span class="text-slate-700 dark:text-slate-200 font-semibold">Include Data Message in WhatsApp</span>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 cursor-pointer select-none">
                                    <input type="checkbox" id="po-wa-include-message" onchange="document.getElementById('po-wa-include-label').textContent = this.checked ? 'ON' : 'OFF'" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    <span id="po-wa-include-label" class="text-[11px] font-bold text-slate-700 dark:text-slate-200">OFF</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- SKU Quick-Add Chips for Stock & Price Inquiry --}}
                    <div id="po-wa-sku-chips-wrap" style="display: none;" class="p-3 rounded-xl bg-sky-50/60 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 space-y-1.5">
                        <span class="font-bold text-sky-800 dark:text-sky-300 text-[11px] block">Click SKU to append to inquiry note:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($purchaseOrder->items as $poItem)
                                <button type="button" onclick="insertSkuIntoPoWaNote('{{ addslashes($poItem->item_name . ($poItem->sku ? ' [SKU: ' . $poItem->sku . ']' : '')) }}')" class="px-2 py-1 rounded text-[10px] font-semibold bg-white dark:bg-slate-800 border border-sky-300 dark:border-sky-700 text-sky-900 dark:text-sky-200 hover:bg-sky-100 dark:hover:bg-sky-900/60 transition cursor-pointer">
                                    + {{ Str::limit($poItem->item_name, 22) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Payment Selector (for Payment Confirmation) --}}
                    @if($purchaseOrder->vendorPayments->isNotEmpty())
                        <div id="po-wa-payment-selector-wrap" style="display: none;">
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Select Recorded Payment (UTR)</label>
                            <select id="po-wa-payment-id" name="vendor_payment_id" class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                                @foreach($purchaseOrder->vendorPayments as $pay)
                                    <option value="{{ $pay->id }}">
                                        {{ $pay->payment_reference }} — ₹{{ number_format((float) $pay->amount, 2) }} (UTR: {{ $pay->transaction_reference ?: 'N/A' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Additional Note / Dispatch Instructions</label>
                        <textarea id="po-wa-note" name="custom_note" rows="2" placeholder="e.g. Please deliver by Thursday evening or dispatch through safe transport..." class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"></textarea>
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 flex items-center justify-between gap-2 flex-wrap">
                    <a href="{{ route('purchase-orders.pdf', $purchaseOrder) }}" class="btn-secondary text-xs">
                        <span>Download PDF</span>
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closePoWhatsAppModal()" class="btn-secondary">Cancel</button>
                        <button type="button" onclick="sendPoWhatsAppWithPdf()" class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-xs cursor-pointer">
                            <span>Share on WhatsApp</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Purchase Order Email Dispatch Modal --}}
    <div id="po-email-modal" style="display: none;" 
         onclick="if(event.target === this) closePoEmailModal()"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-blue-50/60 dark:bg-blue-950/30">
                <div class="text-blue-800 dark:text-blue-300 font-bold text-sm">
                    <span>Send Communication to Supplier via Email</span>
                </div>
                <button type="button" onclick="closePoEmailModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg leading-none cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('purchase-orders.sendEmail', $purchaseOrder) }}" onsubmit="closePoEmailModal()">
                @csrf
                <div class="p-5 space-y-4 text-xs">
                    {{-- 1-Click Template Selector --}}
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Pre-built Email Template</label>
                        <select id="po-email-template-type" name="template_type" onchange="onPoEmailTemplateChange(this.value)" class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-semibold">
                            <option value="po_dispatch" selected>PO Dispatch (Official PDF & Order Summary)</option>
                            <option value="stock_inquiry">Stock & Price Inquiry (SKU List & Availability)</option>
                            <option value="payment_confirmation">Payment Confirmation & Remittance (UTR)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Supplier Email *</label>
                        <input type="email" name="email" value="{{ $purchaseOrder->supplier?->email }}" required class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                    </div>

                    {{-- Payment Selector (for Payment Confirmation) --}}
                    @if($purchaseOrder->vendorPayments->isNotEmpty())
                        <div id="po-email-payment-selector-wrap" style="display: none;">
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Select Recorded Payment (UTR)</label>
                            <select name="vendor_payment_id" class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                                @foreach($purchaseOrder->vendorPayments as $pay)
                                    <option value="{{ $pay->id }}">
                                        {{ $pay->payment_reference }} — ₹{{ number_format((float) $pay->amount, 2) }} (UTR: {{ $pay->transaction_reference ?: 'N/A' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Subject</label>
                        <input type="text" id="po-email-subject" name="subject" value="Purchase Order #{{ $purchaseOrder->po_number }} — Precision IT Systems" required class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Custom Message / Order Instructions</label>
                        <textarea id="po-email-message" name="custom_message" rows="4" placeholder="Add specific order notes, delivery timeframe or terms..." class="w-full px-3 py-2 border rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">Please find attached our official Purchase Order #{{ $purchaseOrder->po_number }} for immediate processing. Kindly confirm delivery timeline and dispatch status.</textarea>
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 flex items-center justify-end gap-2">
                    <button type="button" onclick="closePoEmailModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white transition shadow-xs cursor-pointer">
                        <span>Send Email</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @php
        $vendorContactName = $purchaseOrder->supplier?->contact_person ?: ($purchaseOrder->supplier?->name ?: 'Vendor Partner');
        $poEmailPresets = [
            'po_dispatch' => [
                'subject' => "Purchase Order #{$purchaseOrder->po_number} — Precision IT Systems",
                'message' => "Please find attached our official Purchase Order #{$purchaseOrder->po_number} for immediate processing. Kindly confirm delivery timeline and dispatch status."
            ],
            'stock_inquiry' => [
                'subject' => "Stock & Price Inquiry for PO #{$purchaseOrder->po_number} — Precision IT Systems",
                'message' => "Dear {$vendorContactName},\n\nKindly check inventory availability and furnish your best dealer quotation for the hardware requirements on PO #{$purchaseOrder->po_number}.\n\nLooking forward to your quick confirmation."
            ],
            'payment_confirmation' => [
                'subject' => "Payment Remittance Advice — PO #{$purchaseOrder->po_number} — Precision IT Systems",
                'message' => "Dear {$vendorContactName},\n\nWe have processed payment against Purchase Order #{$purchaseOrder->po_number}.\nAmount Paid: ₹" . number_format((float) $purchaseOrder->amount_paid, 2) . "\nStatus: " . ucfirst(str_replace('_', ' ', $purchaseOrder->payment_status)) . "\n\nPlease find the transaction remittance advice and UTR reference attached."
            ]
        ];
    @endphp

    <script>
        const poPdfDownloadUrl = @json(route('purchase-orders.pdf', $purchaseOrder));
        const poShareWhatsAppUrl = @json(route('purchase-orders.shareWhatsApp', $purchaseOrder));
        const poEmailPresets = {!! json_encode($poEmailPresets) !!};

        function onPoWhatsAppTemplateChange(val) {
            const pdfCard = document.getElementById('po-wa-pdf-card');
            const paymentSelector = document.getElementById('po-wa-payment-selector-wrap');
            const skuChips = document.getElementById('po-wa-sku-chips-wrap');
            const noteTextarea = document.getElementById('po-wa-note');

            if (val === 'po_dispatch') {
                if (pdfCard) pdfCard.style.display = 'block';
                if (paymentSelector) paymentSelector.style.display = 'none';
                if (skuChips) skuChips.style.display = 'none';
                if (noteTextarea) noteTextarea.placeholder = 'e.g. Please deliver by Thursday evening or dispatch through safe transport...';
            } else if (val === 'stock_inquiry') {
                if (pdfCard) pdfCard.style.display = 'none';
                if (paymentSelector) paymentSelector.style.display = 'none';
                if (skuChips) skuChips.style.display = 'block';
                if (noteTextarea) noteTextarea.placeholder = 'e.g. Urgent requirement for project site. Please quote dealer prices for items listed above...';
            } else if (val === 'payment_confirmation') {
                if (pdfCard) pdfCard.style.display = 'none';
                if (paymentSelector) paymentSelector.style.display = 'block';
                if (skuChips) skuChips.style.display = 'none';
                if (noteTextarea) noteTextarea.placeholder = 'e.g. Payment processed via NEFT. Kindly acknowledge and send stamped invoice...';
            }
        }

        function onPoEmailTemplateChange(val) {
            const subjectInput = document.getElementById('po-email-subject');
            const messageInput = document.getElementById('po-email-message');
            const paymentSelector = document.getElementById('po-email-payment-selector-wrap');

            if (poEmailPresets[val]) {
                if (subjectInput) subjectInput.value = poEmailPresets[val].subject;
                if (messageInput) messageInput.value = poEmailPresets[val].message;
            }
            if (paymentSelector) {
                paymentSelector.style.display = (val === 'payment_confirmation') ? 'block' : 'none';
            }
        }

        function insertSkuIntoPoWaNote(skuText) {
            const noteTextarea = document.getElementById('po-wa-note');
            if (!noteTextarea) return;
            if (noteTextarea.value.trim().length > 0) {
                noteTextarea.value += ', ' + skuText;
            } else {
                noteTextarea.value = 'Inquiry for: ' + skuText;
            }
        }

        async function sendPoWhatsAppWithPdf() {
            const phoneInput = document.getElementById('po-wa-phone');
            const noteInput = document.getElementById('po-wa-note');
            const templateSelect = document.getElementById('po-wa-template-type');
            const paymentSelect = document.getElementById('po-wa-payment-id');
            const autoDownloadCheckbox = document.getElementById('po-wa-auto-download');
            const includeMsgCheckbox = document.getElementById('po-wa-include-message');
            const phone = phoneInput ? phoneInput.value.trim() : '';
            const templateType = templateSelect ? templateSelect.value : 'po_dispatch';
            const paymentId = paymentSelect ? paymentSelect.value : '';
            const autoDownload = autoDownloadCheckbox ? autoDownloadCheckbox.checked : true;
            const includeMessage = includeMsgCheckbox ? includeMsgCheckbox.checked : false;

            if (!phone) {
                crmAlert('Please enter a valid supplier phone number.');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('phone', phone);
                formData.append('template_type', templateType);
                if (paymentId) formData.append('vendor_payment_id', paymentId);
                formData.append('custom_note', noteInput ? noteInput.value : '');
                formData.append('include_message', includeMessage ? '1' : '0');
                formData.append('_token', @json(csrf_token()));

                const res = await fetch(poShareWhatsAppUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                const data = await res.json();

                if (autoDownload && window.crmSharePdfViaWhatsApp) {
                    const targetPdfUrl = (data && data.pdf_url) ? data.pdf_url : poPdfDownloadUrl;
                    const safePoNo = String(@json($purchaseOrder->po_number)).replace(/[\/\\]/g, '-');
                    const targetFilename = (data && data.filename) ? data.filename : ('PO_' + safePoNo + '.pdf');
                    await window.crmSharePdfViaWhatsApp({
                        pdfUrl: targetPdfUrl,
                        filename: targetFilename,
                        phone: phone,
                        shortCaption: (data && data.message) ? data.message : '',
                        fullMessage: (data && data.message) ? data.message : '',
                        includeMessage: includeMessage,
                        title: templateType === 'payment_confirmation' ? 'Remittance Advice PDF Ready' : 'Purchase Order PDF Ready',
                    });
                } else if (data && data.whatsapp_url) {
                    window.open(data.whatsapp_url, '_blank', 'noopener');
                } else {
                    document.getElementById('po-whatsapp-form').submit();
                }
            } catch (e) {
                document.getElementById('po-whatsapp-form').submit();
            }

            closePoWhatsAppModal();
        }

        function openPoWhatsAppModal() {
            const includeMsgCheckbox = document.getElementById('po-wa-include-message');
            const includeLabel = document.getElementById('po-wa-include-label');
            if (includeMsgCheckbox) includeMsgCheckbox.checked = false;
            if (includeLabel) includeLabel.textContent = 'OFF';
            const el = document.getElementById('po-whatsapp-modal');
            if (el) el.style.display = 'flex';
        }
        function closePoWhatsAppModal() {
            const el = document.getElementById('po-whatsapp-modal');
            if (el) el.style.display = 'none';
        }
        function openPoEmailModal() {
            const el = document.getElementById('po-email-modal');
            if (el) el.style.display = 'flex';
        }
        function closePoEmailModal() {
            const el = document.getElementById('po-email-modal');
            if (el) el.style.display = 'none';
        }

        const poPreviewUrl = @js(route('purchase-orders.preview', $purchaseOrder));

        function resizePoPreviewIframe(frame) {
            if (!frame) return;
            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (doc && doc.documentElement) {
                    const contentH = Math.max(doc.body?.scrollHeight || 0, doc.documentElement.scrollHeight || 0, 1123);
                    frame.style.height = contentH + 'px';
                }
            } catch (e) {
                frame.style.height = '1123px';
            }
        }

        function openPoPreviewModal() {
            const modal = document.getElementById('poPreviewModal');
            const frame = document.getElementById('po-preview-iframe');
            if (frame) {
                frame.onload = function() {
                    resizePoPreviewIframe(frame);
                };
                if (!frame.getAttribute('src')) {
                    frame.setAttribute('src', poPreviewUrl);
                } else {
                    resizePoPreviewIframe(frame);
                }
            }
            if (modal) modal.classList.remove('hidden');
        }

        function closePoPreviewModal() {
            const modal = document.getElementById('poPreviewModal');
            if (modal) modal.classList.add('hidden');
        }

        function printPoPdf() {
            const frame = document.getElementById('po-preview-iframe');
            if (!frame) return;

            const triggerPrint = () => {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (err) {
                    openPoPreviewModal();
                }
            };

            if (!frame.getAttribute('src')) {
                frame.onload = function() {
                    frame.onload = null;
                    triggerPrint();
                };
                frame.setAttribute('src', poPreviewUrl);
            } else {
                triggerPrint();
            }
        }

        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePoWhatsAppModal();
                closePoEmailModal();
                closePoPreviewModal();
            }
        });
    </script>

    {{-- In-Page Purchase Order Preview Modal --}}
    <div id="poPreviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4" onclick="if (event.target === this) closePoPreviewModal()">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl w-[96vw] max-w-6xl h-[94vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate">
                        Purchase Order Preview &mdash; {{ $purchaseOrder->po_number }}
                    </h3>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="printPoPdf()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print PDF</span>
                    </button>
                    <a href="{{ route('purchase-orders.pdf', $purchaseOrder) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Download PDF</span>
                    </a>
                    <button type="button" onclick="closePoPreviewModal()" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer">
                        <span>&times; Close</span>
                    </button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto bg-slate-200 dark:bg-slate-950 p-4 sm:p-8 flex justify-center items-start">
                <iframe id="po-preview-iframe" title="Purchase Order Preview" scrolling="no" style="height: 1123px;" class="w-full max-w-[820px] bg-white shadow-xl border border-slate-300 rounded-sm overflow-hidden"></iframe>
            </div>
        </div>
    </div>
    {{-- Reject PO Modal (Admin Only) --}}
    <div id="rejectModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">Reject Purchase Order #{{ $purchaseOrder->po_number }}</h3>
            <p class="text-xs text-slate-500 mb-4">Please provide a reason for rejecting this procurement request so staff can revise it.</p>
            <form method="POST" action="{{ route('purchase-orders.reject', $purchaseOrder) }}">
                @csrf
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Rejection Reason</label>
                    <textarea name="rejection_reason" rows="3" class="crm-input text-xs w-full" placeholder="e.g. Budget limit exceeded, wrong pricing, requires renegotiation..."></textarea>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="document.getElementById('rejectModal').classList.add('hidden')" class="btn-secondary">Cancel</button>
                    <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition shadow-xs cursor-pointer">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
    @if(auth()->user()->isOffice() && $purchaseOrder->canBeEdited())
    <script>
        (function () {
            const itemsBody = document.getElementById('po-show-items-body');
            const addItemBtn = document.getElementById('po-show-add-item-btn');
            if (!itemsBody) return;

            const defaultTax = {{ (float)($purchaseOrder->tax_percent ?? 18) }};
            const searchUrl = @json(route('products.search'));
            let nextIndex = {{ $purchaseOrder->items->count() }};
            let searchTimer = null;
            let searchController = null;
            let activeRow = null;
            let activeInput = null;
            let productDropdown = null;

            function escapeHtml(value) {
                const el = document.createElement('div');
                el.textContent = value ?? '';
                return el.innerHTML;
            }

            function formatInr(amount) {
                return new Intl.NumberFormat('en-IN', {
                    style: 'currency',
                    currency: 'INR',
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(amount || 0);
            }

            function renumberRows() {
                itemsBody.querySelectorAll('tr.po-show-item-row').forEach((row, idx) => {
                    const cell = row.querySelector('.po-row-index');
                    if (cell) cell.textContent = String(idx + 1);
                });
            }

            function updateRowSubtotal(row) {
                const qty = parseFloat(row.querySelector('.po-item-qty')?.value) || 0;
                const cost = parseFloat(row.querySelector('.po-item-cost')?.value) || 0;
                const taxRate = parseFloat(row.querySelector('.po-item-tax')?.value) || 0;
                const base = qty * cost;
                const totalIncl = base * (1 + (taxRate / 100.0));
                const rateText = Number.isInteger(taxRate) ? String(taxRate) : taxRate.toFixed(2).replace(/\.?0+$/, '');
                const subCell = row.querySelector('.po-row-subtotal');
                if (subCell) {
                    subCell.innerHTML = `<div class="font-bold text-xs text-slate-900 dark:text-white">${formatInr(totalIncl)}</div><div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">Base ${formatInr(base)} + ${rateText}%</div>`;
                }
            }

            function ensureDropdown() {
                if (productDropdown) return productDropdown;
                productDropdown = document.createElement('div');
                productDropdown.className = 'hidden fixed z-[9999] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl max-h-64 overflow-y-auto';
                document.body.appendChild(productDropdown);
                return productDropdown;
            }

            function hideDropdown() {
                if (productDropdown) productDropdown.classList.add('hidden');
            }

            function positionDropdown(input) {
                const dd = ensureDropdown();
                const rect = input.getBoundingClientRect();
                dd.style.top = `${rect.bottom + 4}px`;
                dd.style.left = `${Math.max(12, rect.left)}px`;
                dd.style.width = `${Math.max(rect.width, 320)}px`;
            }

            function selectProductForRow(row, product) {
                if (!row || !product) return;
                const pid = row.querySelector('.po-product-id');
                const name = row.querySelector('.po-item-name');
                const sku = row.querySelector('.po-item-sku');
                const hsn = row.querySelector('.po-item-hsn');
                const unit = row.querySelector('.po-item-unit');
                const cost = row.querySelector('.po-item-cost');

                if (pid) pid.value = product.id || '';
                if (name) name.value = product.name || '';
                if (sku && product.sku) sku.value = product.sku;
                if (hsn && product.hsn_code) hsn.value = String(product.hsn_code).replace(/[^0-9]/g, '').slice(0, 8);
                if (unit && product.unit) unit.value = product.unit;
                if (cost) cost.value = parseFloat(product.cost_price || product.unit_price) || 0;

                updateRowSubtotal(row);
                hideDropdown();
            }

            let lowStockOnly = false;

            async function searchProducts(row, query) {
                activeRow = row;
                activeInput = row.querySelector('.po-item-name');
                const q = (query || '').trim();

                if (searchController) searchController.abort();
                searchController = new AbortController();

                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}${lowStockOnly ? '&low_stock=1' : ''}`, {
                        headers: { Accept: 'application/json' },
                        signal: searchController.signal
                    });
                    if (!res.ok) return;
                    const products = await res.json();
                    const dd = ensureDropdown();

                    const lowBtnClass = lowStockOnly
                        ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-600 text-white border border-amber-700 cursor-pointer transition shrink-0'
                        : 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-amber-950/50 cursor-pointer transition shrink-0';
                    const addBtnHtml = `<div class="sticky top-0 z-10 w-full px-3.5 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2"><button type="button" data-quick-add="1" class="text-left text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline transition cursor-pointer">+ Add New Product to Catalog</button><button type="button" data-low-stock="1" class="${lowBtnClass}">Low Stock</button></div>`;
                    let listHtml = '';
                    if (!Array.isArray(products) || products.length === 0) {
                        listHtml = `<div class="px-3 py-2.5 text-xs text-slate-500">No catalog product found${q ? ' for "<strong>' + escapeHtml(q) + '</strong>"' : ''}. Enter custom specification manually.</div>`;
                    } else {
                        listHtml = products.map((p, idx) => {
                            const stockQty = Number(p.net_stock ?? p.stock_quantity ?? 0);
                            const stockUnit = p.unit ? ` ${escapeHtml(p.unit)}` : '';
                            const stockCls = stockQty > 5
                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border-emerald-200/80 dark:border-emerald-800/50'
                                : (stockQty > 0
                                    ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-800/50'
                                    : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border-rose-200/80 dark:border-rose-800/50');
                            const stockText = `Stock: ${stockQty}${stockUnit}`;
                            return `
                            <button type="button" data-idx="${idx}" class="w-full text-left px-3 py-2 hover:bg-blue-50 dark:hover:bg-slate-800 border-b border-slate-100 dark:border-slate-800 last:border-b-0 flex items-center justify-between gap-2 text-xs cursor-pointer">
                                <div>
                                    <div class="font-bold text-slate-900 dark:text-white">${escapeHtml(p.name)}</div>
                                    <div class="text-[11px] text-slate-500">${escapeHtml(p.sku || '')}${p.hsn_code ? ' · HSN ' + escapeHtml(p.hsn_code) : ''}</div>
                                </div>
                                <div class="shrink-0 text-right flex flex-col items-end gap-1">
                                    <div class="font-bold text-blue-600 dark:text-blue-400">${formatInr(parseFloat(p.cost_price || p.unit_price) || 0)}</div>
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-semibold border ${stockCls}">${stockText}</span>
                                </div>
                            </button>
                            `;
                        }).join('');
                    }
                    dd.innerHTML = addBtnHtml + listHtml;

                    const quickAddBtn = dd.querySelector('button[data-quick-add]');
                    if (quickAddBtn) {
                        quickAddBtn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            hideDropdown();
                            if (typeof window.openQuickAddProductModal === 'function') {
                                window.openQuickAddProductModal({ prefillName: q });
                            } else {
                                window.dispatchEvent(new CustomEvent('open-quick-product-modal', { detail: { prefillName: q } }));
                            }
                        });
                    }

                    const lowStockBtn = dd.querySelector('button[data-low-stock]');
                    if (lowStockBtn) {
                        lowStockBtn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            lowStockOnly = !lowStockOnly;
                            searchProducts(activeRow, activeInput ? activeInput.value : q);
                        });
                    }

                    dd.querySelectorAll('button[data-idx]').forEach((btn) => {
                        btn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            selectProductForRow(activeRow, products[parseInt(btn.dataset.idx, 10)]);
                        });
                    });

                    positionDropdown(activeInput);
                    dd.classList.remove('hidden');
                } catch (err) {
                    if (err.name !== 'AbortError') hideDropdown();
                }
            }

            function appendNewItemRow(prefill = null) {
                const emptyRow = document.getElementById('po-show-empty-row');
                if (emptyRow) emptyRow.remove();

                const idx = nextIndex++;
                const rowNum = itemsBody.querySelectorAll('tr.po-show-item-row').length + 1;
                const cost = prefill ? (parseFloat(prefill.cost_price || prefill.unit_price) || 0) : 0;
                const taxRate = prefill && parseFloat(prefill.tax_rate) > 0 ? parseFloat(prefill.tax_rate) : defaultTax;
                const unitVal = prefill?.unit || 'Nos';
                const totalIncl = cost * (1 + (taxRate / 100.0));
                const rateText = Number.isInteger(taxRate) ? String(taxRate) : taxRate.toFixed(2).replace(/\.?0+$/, '');
                const unitOptions = ['Nos', 'Mtr', 'Box', 'Set', 'Job'];
                if (!unitOptions.includes(unitVal)) unitOptions.push(unitVal);
                const unitOptionsHtml = unitOptions.map(u => `<option value="${escapeHtml(u)}"${u === unitVal ? ' selected' : ''}>${escapeHtml(u)}</option>`).join('');

                const tr = document.createElement('tr');
                tr.className = 'po-show-item-row bg-blue-50/40 dark:bg-blue-950/20 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 align-top';
                tr.innerHTML = `
                    <td class="po-row-index text-center font-semibold text-slate-500 dark:text-slate-400 px-2 py-3 border-r border-slate-200 dark:border-slate-700" style="width: 36px; min-width: 36px; max-width: 36px;">${rowNum}</td>
                    <td class="min-w-[200px] px-2 py-2.5">
                        <input type="hidden" class="po-product-id" name="items[${idx}][product_id]" value="${escapeHtml(prefill?.id || '')}">
                        <input type="text" name="items[${idx}][item_name]" value="${escapeHtml(prefill?.name || '')}" autocomplete="off" required placeholder="Search camera, NVR, cable..." class="po-item-name w-full h-9 px-2.5 rounded-lg border border-blue-300 dark:border-blue-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        <input type="text" name="items[${idx}][sku]" value="${escapeHtml(prefill?.sku || '')}" placeholder="Serial Number" class="po-item-sku mt-1.5 w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                    </td>
                    <td class="px-1 py-2.5">
                        <input type="text" name="items[${idx}][hsn_code]" value="${escapeHtml(prefill?.hsn_code || '')}" maxlength="8" placeholder="85258900" class="po-item-hsn w-full min-w-0 max-w-full box-border h-9 px-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold text-center">
                    </td>
                    <td class="text-center px-1 py-2.5">
                        <input type="number" step="1" min="1" name="items[${idx}][quantity_ordered]" value="1" class="po-item-qty no-spinner w-full min-w-0 max-w-full box-border h-9 text-center px-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white font-mono">
                    </td>
                    <td class="px-2 py-2.5">
                        <select name="items[${idx}][unit]" data-searchable="false" style="display: block !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; box-sizing: border-box !important; padding-left: 8px !important; padding-right: 22px !important;" class="po-item-unit w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none">
                            ${unitOptionsHtml}
                        </select>
                    </td>
                    <td class="px-2 py-2.5 text-right" style="white-space: nowrap;">
                        <input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" value="${cost}" style="display: block !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; box-sizing: border-box !important;" class="po-item-cost w-full min-w-0 max-w-full box-border h-9 text-right px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono">
                    </td>
                    <td class="px-1.5 py-2.5 text-right" style="white-space: nowrap;">
                        <div class="relative inline-flex items-center w-full">
                            <input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" value="${taxRate}" style="padding-left: 8px !important; padding-right: 26px !important;" class="po-item-tax w-full h-9 text-right pl-2 pr-6 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono">
                            <span class="pointer-events-none absolute right-2 text-slate-400 text-[11px] font-semibold">%</span>
                        </div>
                    </td>
                    <td class="po-row-subtotal text-right font-mono px-2 py-2.5" style="white-space: nowrap;">
                        <div class="font-bold text-xs text-slate-900 dark:text-white">${formatInr(totalIncl)}</div>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">Base ${formatInr(cost)} + ${rateText}%</div>
                    </td>
                    <td class="text-center px-1.5 py-2.5 pt-4">
                        <button type="button" class="po-remove-unsaved-row text-rose-600 hover:text-rose-700 dark:text-rose-400 font-semibold text-xs cursor-pointer" style="background: none !important; border: none !important; padding: 4px 6px !important;">Remove</button>
                    </td>
                `;

                itemsBody.appendChild(tr);
                renumberRows();
                if (!prefill) {
                    const nameInput = tr.querySelector('.po-item-name');
                    if (nameInput) nameInput.focus();
                }
            }

            if (addItemBtn) {
                addItemBtn.addEventListener('click', () => appendNewItemRow(null));
            }

            itemsBody.addEventListener('focusin', (e) => {
                if (e.target.classList.contains('po-item-name')) {
                    const row = e.target.closest('tr.po-show-item-row');
                    if (row) searchProducts(row, e.target.value);
                }
            });

            itemsBody.addEventListener('input', (e) => {
                const row = e.target.closest('tr.po-show-item-row');
                if (!row) return;
                if (e.target.classList.contains('po-item-qty') || e.target.classList.contains('po-item-cost') || e.target.classList.contains('po-item-tax')) {
                    updateRowSubtotal(row);
                }
                if (e.target.classList.contains('po-item-name')) {
                    const pid = row.querySelector('.po-product-id');
                    if (pid) pid.value = '';
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => searchProducts(row, e.target.value), 180);
                }
            });

            itemsBody.addEventListener('click', (e) => {
                const btn = e.target.closest('.po-remove-unsaved-row');
                if (btn) {
                    const row = btn.closest('tr.po-show-item-row');
                    if (row) { row.remove(); renumberRows(); }
                }
            });

            document.addEventListener('click', (e) => {
                if (productDropdown && !productDropdown.contains(e.target) && !e.target.classList.contains('po-item-name')) {
                    hideDropdown();
                }
            });

            window.addEventListener('product-created-in-catalog', (e) => {
                if (e.detail) appendNewItemRow(e.detail);
            });
        })();
    </script>
    @endif

    {{-- Record Payment Modal (Purchase Order Full / Partial Payment) --}}
    @if(auth()->user()->isOffice() && $purchaseOrder->balanceDue() > 0.009)
        @php
            $poModalBalance = round($purchaseOrder->balanceDue(), 2);
            $poModalMethods = \App\Models\VendorPayment::paymentMethods();
        @endphp
        <div id="po-record-payment-modal"
             onclick="if(event.target === this) this.style.display='none'"
             style="display:none;position:fixed;inset:0;z-index:50;background:rgba(6,9,19,0.75);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem;">
            <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-emerald-500/30 rounded-2xl p-6 max-w-lg w-full shadow-2xl">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h4 class="text-lg font-bold text-slate-900 dark:text-white uppercase font-heading">Record Payment</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            PO {{ $purchaseOrder->po_number }} &bull; Balance Due: <strong class="text-emerald-600 dark:text-emerald-400">₹ {{ number_format($poModalBalance, 2) }}</strong>
                        </p>
                    </div>
                    <x-close-button onclick="document.getElementById('po-record-payment-modal').style.display='none'" :label="__('Close')" />
                </div>
                <form method="POST" action="{{ route('purchase-orders.updatePayment', $purchaseOrder) }}" class="space-y-3.5">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="crm-label text-xs font-semibold mb-1">Amount Paid (₹) <span class="required-marker">*</span></label>
                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ number_format($poModalBalance, 2, '.', '') }}"
                               value="{{ number_format($poModalBalance, 2, '.', '') }}" required
                               class="crm-input w-full text-sm" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="crm-label text-xs font-semibold mb-1">Paid On <span class="required-marker">*</span></label>
                            <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required
                                   class="crm-input w-full text-sm" />
                        </div>
                        <div>
                            <label class="crm-label text-xs font-semibold mb-1">Method <span class="required-marker">*</span></label>
                            <select name="payment_method" required data-searchable="false"
                                    class="crm-select no-custom-select w-full text-sm">
                                @foreach($poModalMethods as $mKey => $mLabel)
                                    <option value="{{ $mKey }}" @selected($mKey === 'gpay')>{{ $mLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="crm-label text-xs font-semibold mb-1">Reference / UTR No.</label>
                        <input type="text" name="transaction_reference" placeholder="e.g. GPay / NEFT / Cheque Ref"
                               class="crm-input w-full text-sm" />
                    </div>
                    <div>
                        <label class="crm-label text-xs font-semibold mb-1">Notes</label>
                        <textarea name="notes" rows="2" placeholder="Optional payment remarks..."
                                  class="crm-input w-full text-sm"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" onclick="document.getElementById('po-record-payment-modal').style.display='none'"
                                class="btn-md min-h-[40px] px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 transition">Cancel</button>
                        <button type="submit" class="btn-md min-h-[40px] px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-xs">
                            <span style="color: #ffffff !important;">Save Payment</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-app-layout>
