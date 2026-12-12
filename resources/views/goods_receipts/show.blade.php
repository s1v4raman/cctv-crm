<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white font-heading tracking-tight">
                        Goods Receipt Note: {{ $goodsReceipt->grn_number }}
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                        Inwarded
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Received on {{ $goodsReceipt->received_date?->format('d M Y') }} by {{ $goodsReceipt->receivedBy?->name ?? 'System' }}
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('goods-receipts.index') }}" class="btn-secondary">
                    &larr; Back to GRN List
                </a>
                @if($goodsReceipt->purchaseOrder)
                    <a href="{{ route('purchase-orders.show', $goodsReceipt->purchaseOrder) }}" class="btn-secondary">
                        View PO #{{ $goodsReceipt->purchaseOrder->po_number }}
                    </a>
                @endif
                <a href="{{ route('goods-receipts.preview', $goodsReceipt) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs" style="background-color: #16a34a !important; color: #ffffff !important;" title="Open Full-Page GRN PDF Preview">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Preview PDF</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm">
                {{ session('status') }}
            </div>
        @endif

        {{-- Meta Information Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Receipt Metadata</div>
                <div class="space-y-1.5 text-sm">
                    <div><span class="text-slate-500">GRN Number:</span> <strong class="font-mono text-slate-900 dark:text-white">{{ $goodsReceipt->grn_number }}</strong></div>
                    <div><span class="text-slate-500">PO Number:</span> <strong class="font-mono text-slate-900 dark:text-white">{{ $goodsReceipt->purchaseOrder?->po_number ?? '-' }}</strong></div>
                    <div><span class="text-slate-500">DC No:</span> <strong class="font-mono text-slate-900 dark:text-white">{{ $goodsReceipt->delivery_note_no ?: 'None' }}</strong></div>
                    <div><span class="text-slate-500">Received Date:</span> <span>{{ $goodsReceipt->received_date?->format('d F Y') }}</span></div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Supplier Details</div>
                <div class="space-y-1.5 text-sm">
                    <div class="font-bold text-slate-900 dark:text-white">{{ $goodsReceipt->supplier?->company_name ?: ($goodsReceipt->supplier?->name ?? 'Vendor') }}</div>
                    @if($goodsReceipt->supplier?->gst_number)
                        <div class="text-xs"><span class="text-slate-500">GSTIN:</span> <strong class="font-mono">{{ $goodsReceipt->supplier->gst_number }}</strong></div>
                    @endif
                    @if($goodsReceipt->supplier?->phone)
                        <div class="text-xs"><span class="text-slate-500">Phone:</span> {{ $goodsReceipt->supplier->phone }}</div>
                    @endif
                    <div class="text-xs text-slate-500">{{ $goodsReceipt->supplier?->address }}</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Warehouse Verification</div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Invoice No.:</span>
                        <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $goodsReceipt->invoice_no ?: '—' }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Invoice Date:</span>
                        <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $goodsReceipt->invoice_date?->format('d M Y') ?: '—' }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Accepted Units:</span>
                        <span class="text-lg font-bold text-emerald-600 dark:text-emerald-400">{{ $goodsReceipt->totalReceivedQty() }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Rejected Units:</span>
                        <span class="text-lg font-bold {{ $goodsReceipt->totalRejectedQty() > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">{{ $goodsReceipt->totalRejectedQty() }}</span>
                    </div>
                    @if($goodsReceipt->notes)
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-400">
                            <strong>Notes:</strong> {{ $goodsReceipt->notes }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @php
            $poTaxRate = (float) ($goodsReceipt->purchaseOrder?->tax_percent > 0 ? $goodsReceipt->purchaseOrder->tax_percent : 18.0);
            $displaySubtotal = 0.0;
            $displayTaxAmount = 0.0;
            $itemsTotalInclGst = 0.0;
            $totalAcceptedQty = $goodsReceipt->totalReceivedQty();
            $hsnGroups = [];

            foreach ($goodsReceipt->items as $it) {
                $qty = (int) $it->qty_received;
                $unitPrice = (float) $it->unit_cost;
                $rate = (float) ($it->tax_rate ?? $it->purchaseOrderItem?->tax_rate ?? $it->product?->tax_rate ?? $poTaxRate);
                $hsn = trim((string) ($it->hsn_code ?: ($it->purchaseOrderItem?->hsn_code ?: ($it->product?->hsn_code ?: '—'))));
                $lineTaxable = round($qty * $unitPrice, 2);
                $lineTax = round($lineTaxable * ($rate / 100.0), 2);
                $lineAmount = round($lineTaxable + $lineTax, 2);

                $displaySubtotal += $lineTaxable;
                $displayTaxAmount += $lineTax;
                $itemsTotalInclGst += $lineAmount;

                $key = $hsn . '::' . $rate;
                $lineCgst = round($lineTax / 2, 2);
                $lineSgst = round($lineTax - $lineCgst, 2);
                if (!isset($hsnGroups[$key])) {
                    $hsnGroups[$key] = [
                        'hsn' => $hsn,
                        'half_rate' => $rate / 2,
                        'taxable' => 0.0,
                        'cgst' => 0.0,
                        'sgst' => 0.0,
                        'total_tax' => 0.0,
                    ];
                }
                $hsnGroups[$key]['taxable'] += $lineTaxable;
                $hsnGroups[$key]['cgst'] += $lineCgst;
                $hsnGroups[$key]['sgst'] += $lineSgst;
                $hsnGroups[$key]['total_tax'] += ($lineCgst + $lineSgst);
            }

            $displayGrandTotal = round($itemsTotalInclGst);
            $roundOff = round($displayGrandTotal - $itemsTotalInclGst, 2);
            $advancePaid = (float) ($goodsReceipt->purchaseOrder?->amount_paid ?? 0.0);
            $balanceDue = max(0.0, round($displayGrandTotal - $advancePaid, 2));
            $cgstAmount = round(collect($hsnGroups)->sum('cgst'), 2);
            $sgstAmount = round(collect($hsnGroups)->sum('sgst'), 2);

            try {
                $f = new \NumberFormatter("en_IN", \NumberFormatter::SPELLOUT);
                $amountInWords = ucwords($f->format((int) round($displayGrandTotal))) . ' Rupees only';
            } catch (\Throwable $e) {
                $amountInWords = 'Rupees ' . number_format($displayGrandTotal, 2) . ' only';
            }

            $fmt = fn (float $v): string => number_format($v, 2, '.', '');
            $fmtRate = fn (float $r): string => fmod($r, 1.0) == 0.0 ? (string) (int) $r : rtrim(rtrim(number_format($r, 2, '.', ''), '0'), '.');
        @endphp

        {{-- PO-Format Inwarded Line Items & Tax Summary --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2">
                <div class="flex items-center gap-3">
                    <h3 class="font-bold text-slate-900 dark:text-white">Inwarded Line Items &amp; Tax Summary</h3>
                    <span class="text-xs text-slate-500">{{ $goodsReceipt->items->count() }} item line(s)</span>
                </div>
                @if(auth()->user()->isOffice())
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button"
                                onclick="window.openQuickAddProductModal && window.openQuickAddProductModal()"
                                class="btn-secondary text-xs font-bold px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition cursor-pointer"
                                title="Create and register a new item in Products & Pricing catalog">
                            + Add Product to Catalog
                        </button>
                        <button type="button"
                                id="grn-show-add-item-btn"
                                class="btn-secondary text-xs font-bold px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition cursor-pointer">
                            + Add Item
                        </button>
                        <a href="{{ route('goods-receipts.edit', $goodsReceipt) }}"
                           class="btn-primary text-xs font-bold px-4 py-1.5 rounded-lg shadow-xs inline-flex items-center gap-1.5"
                           style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                            <span>Edit GRN &amp; Supplier</span>
                        </a>
                    </div>
                @endif
            </div>

            <div class="p-4 overflow-x-auto space-y-0">
                @if(auth()->user()->isOffice())
                    <form method="POST" action="{{ route('goods-receipts.update-items', $goodsReceipt) }}" id="grn-inline-items-form">
                        @csrf
                        <table class="crm-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th class="text-center w-10">#</th>
                                    <th>Item / Product</th>
                                    <th>SKU</th>
                                    <th>HSN/SAC</th>
                                    <th class="text-right">Quantity</th>
                                    <th>Unit</th>
                                    <th class="text-right">Price/Unit (₹)</th>
                                    <th class="text-right">GST (%)</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="grn-show-items-body">
                                @forelse($goodsReceipt->items as $index => $item)
                                    @php
                                        $qty = (int) $item->qty_received;
                                        $unitPrice = (float) $item->unit_cost;
                                        $rate = (float) ($item->tax_rate ?? $item->purchaseOrderItem?->tax_rate ?? $item->product?->tax_rate ?? $poTaxRate);
                                        $hsn = trim((string) ($item->hsn_code ?: ($item->purchaseOrderItem?->hsn_code ?: ($item->product?->hsn_code ?: ''))));
                                        $unit = (string) ($item->unit ?: ($item->purchaseOrderItem?->unit ?: ($item->product?->unit ?: 'Nos')));
                                        $itemName = $item->item_name ?: ($item->product?->name ?: ($item->purchaseOrderItem?->item_name ?? 'Item'));
                                        $itemSku = $item->sku ?: ($item->product?->sku ?: ($item->purchaseOrderItem?->sku ?? ''));
                                        $lineAmount = round(($qty * $unitPrice) * (1 + ($rate / 100.0)), 2);
                                    @endphp
                                    <tr class="grn-show-item-row" id="grn-item-row-{{ $item->id }}">
                                        <td class="grn-row-index text-center font-mono">{{ $index + 1 }}</td>
                                        <td class="min-w-[200px]">
                                            <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                                            <input type="hidden" class="grn-product-id" name="items[{{ $index }}][product_id]" value="{{ $item->product_id ?? '' }}">
                                            <input type="text" name="items[{{ $index }}][item_name]" value="{{ $itemName }}" autocomplete="off" required placeholder="Search camera, NVR, cable..." class="grn-item-name w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                                        </td>
                                        <td>
                                            <input type="text" name="items[{{ $index }}][sku]" value="{{ $itemSku }}" placeholder="SKU" class="grn-item-sku w-28 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono">
                                        </td>
                                        <td>
                                            <input type="text" name="items[{{ $index }}][hsn_code]" value="{{ $hsn }}" maxlength="8" placeholder="HSN" class="grn-item-hsn w-24 px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold">
                                        </td>
                                        <td class="text-right">
                                            <input type="number" step="1" min="0" name="items[{{ $index }}][qty_received]" value="{{ $qty }}" class="grn-item-qty w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                                        </td>
                                        <td>
                                            <input type="text" name="items[{{ $index }}][unit]" value="{{ $unit }}" class="grn-item-unit w-20 px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium">
                                        </td>
                                        <td class="text-right" style="white-space: nowrap;">
                                            <div class="inline-flex items-center gap-1 justify-end">
                                                <span class="text-slate-400 font-bold">₹</span>
                                                <input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_cost]" value="{{ $unitPrice }}" class="grn-item-cost w-24 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold">
                                            </div>
                                        </td>
                                        <td class="text-right" style="white-space: nowrap;">
                                            <div class="inline-flex items-center gap-1 justify-end">
                                                <input type="number" step="0.01" min="0" max="100" name="items[{{ $index }}][tax_rate]" value="{{ $rate }}" class="grn-item-tax w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold">
                                                <span class="text-slate-400 text-xs font-semibold">%</span>
                                            </div>
                                        </td>
                                        <td class="grn-row-subtotal text-right font-mono font-bold text-slate-900 dark:text-white" style="white-space: nowrap;">&#8377;{{ $fmt($lineAmount) }}</td>
                                        <td class="text-right">
                                            <button type="submit" form="delete-grn-item-{{ $item->id }}" class="danger-link text-xs cursor-pointer">Remove</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="grn-show-empty-row">
                                        <td colspan="10" class="text-center py-6 text-slate-500 text-sm">No items on this GRN yet. Click <strong>+ Add Item</strong> above.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>

                        <div class="mt-4 flex items-center justify-between gap-4 flex-wrap">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.98] !text-white font-bold text-xs sm:text-sm inline-flex items-center gap-2 shadow-sm transition cursor-pointer" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                                <svg class="w-4 h-4 !text-white" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span class="!text-white font-bold">{{ __('Update Items & Recalculate') }}</span>
                            </button>
                            <div class="text-xs text-slate-600 dark:text-slate-300 font-semibold">
                                Accepted Qty: <span class="font-bold text-slate-900 dark:text-white">{{ $totalAcceptedQty }}</span> &middot;
                                Tax: <span class="font-bold text-slate-900 dark:text-white">&#8377;{{ $fmt($displayTaxAmount) }}</span> &middot;
                                Total (Incl. GST): <span class="font-bold text-blue-600 dark:text-blue-400">&#8377;{{ $fmt($itemsTotalInclGst) }}</span>
                            </div>
                        </div>
                    </form>

                    @foreach($goodsReceipt->items as $item)
                        <form id="delete-grn-item-{{ $item->id }}" method="POST" action="{{ route('goods-receipt-items.destroy', $item) }}" data-confirm="Remove '{{ $item->item_name ?: ($item->product?->name ?? 'Item') }}' from GRN?" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    @endforeach
                @else
                <table class="w-full border-collapse text-xs text-slate-800 dark:text-slate-200">
                    <thead>
                        <tr class="bg-slate-200/80 dark:bg-slate-800 text-slate-900 dark:text-white font-bold">
                            <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left w-10">#</th>
                            <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left">Item name</th>
                            <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left">HSN/ SAC</th>
                            <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">Quantity</th>
                            <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-center">Unit</th>
                            @if(auth()->user()->isOffice())
                                <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">Price/ Unit</th>
                                <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">GST</th>
                                <th class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">Amount</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($goodsReceipt->items as $index => $item)
                            @php
                                $qty = (int) $item->qty_received;
                                $unitPrice = (float) $item->unit_cost;
                                $rate = (float) ($item->tax_rate ?? $item->purchaseOrderItem?->tax_rate ?? $item->product?->tax_rate ?? $poTaxRate);
                                $hsn = trim((string) ($item->hsn_code ?: ($item->purchaseOrderItem?->hsn_code ?: ($item->product?->hsn_code ?: '—'))));
                                $unit = strtoupper((string) ($item->unit ?: ($item->purchaseOrderItem?->unit ?: ($item->product?->unit ?: 'NOS'))));
                                $itemName = $item->item_name ?: ($item->product?->name ?: ($item->purchaseOrderItem?->item_name ?? 'Item'));
                                $itemSku = $item->sku ?: ($item->product?->sku ?: $item->purchaseOrderItem?->sku);
                                $lineTaxable = round($qty * $unitPrice, 2);
                                $lineTax = round($lineTaxable * ($rate / 100.0), 2);
                                $lineAmount = round($lineTaxable + $lineTax, 2);
                            @endphp
                            <tr class="align-top">
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left">{{ $index + 1 }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2">
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        {{ $itemName }}
                                    </div>
                                    @if($itemSku)
                                        <div class="text-[11px] text-slate-500 font-mono">SKU: {{ $itemSku }}</div>
                                    @endif
                                    @if($item->qty_rejected > 0)
                                        <div class="text-[11px] text-rose-600 dark:text-rose-400 mt-0.5">
                                            Rejected: {{ $item->qty_rejected }} @if($item->reject_reason)({{ $item->reject_reason }})@endif
                                        </div>
                                    @endif
                                    @if($item->serials->isNotEmpty())
                                        <div class="mt-1.5 flex flex-wrap gap-1 font-mono">
                                            @foreach($item->serials as $s)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                    {{ $s->serial_no }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left font-mono">{{ $hsn }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right font-semibold">{{ $qty }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-center">{{ $unit }}</td>
                                @if(auth()->user()->isOffice())
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right whitespace-nowrap">&#8377; {{ $fmt($unitPrice) }}</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right whitespace-nowrap">&#8377; {{ $fmt($lineTax) }} ({{ $fmtRate($rate) }}%)</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right font-semibold whitespace-nowrap">&#8377; {{ $fmt($lineAmount) }}</td>
                                @endif
                            </tr>
                        @endforeach
                        <tr class="bg-slate-100 dark:bg-slate-800/70 font-bold text-slate-900 dark:text-white">
                            <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2"></td>
                            <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left">Total</td>
                            <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2"></td>
                            <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">{{ $totalAcceptedQty }}</td>
                            <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2"></td>
                            @if(auth()->user()->isOffice())
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2"></td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right whitespace-nowrap">&#8377; {{ $fmt($displayTaxAmount) }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right whitespace-nowrap">&#8377; {{ $fmt($itemsTotalInclGst) }}</td>
                            @endif
                        </tr>
                    </tbody>
                </table>
                @endif

                @if(auth()->user()->isOffice())
                    {{-- Order Amount in Words & Amounts --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 border-x border-b border-slate-400 dark:border-slate-700 text-xs">
                        <div class="p-3 border-b md:border-b-0 md:border-r border-slate-400 dark:border-slate-700">
                            <div class="font-bold text-slate-900 dark:text-white mb-1">Order Amount in Words</div>
                            <div class="font-bold text-slate-800 dark:text-slate-200">{{ $amountInWords }}</div>
                        </div>
                        <div class="text-xs">
                            <div class="px-3 py-1.5 font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700">Amounts</div>
                            <table class="w-full">
                                <tr>
                                    <td class="px-3 py-1 text-left">Sub Total</td>
                                    <td class="px-3 py-1 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($itemsTotalInclGst) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-1 text-left">Round off</td>
                                    <td class="px-3 py-1 text-right font-mono whitespace-nowrap">{{ $roundOff < 0 ? '- ' : '' }}&#8377; {{ $fmt(abs($roundOff)) }}</td>
                                </tr>
                                <tr class="border-t border-slate-300 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                                    <td class="px-3 py-1.5 text-left">Total</td>
                                    <td class="px-3 py-1.5 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($displayGrandTotal) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-1 text-left">Advance</td>
                                    <td class="px-3 py-1 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($advancePaid) }}</td>
                                </tr>
                                <tr class="border-t border-slate-300 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                                    <td class="px-3 py-1.5 text-left">Balance</td>
                                    <td class="px-3 py-1.5 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($balanceDue) }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- HSN / SAC Tax Summary Table --}}
                    <table class="w-full border-collapse text-xs text-slate-800 dark:text-slate-200">
                        <thead>
                            <tr class="bg-slate-200/80 dark:bg-slate-800 text-slate-900 dark:text-white font-bold">
                                <th rowspan="2" class="border-x border-b border-slate-400 dark:border-slate-700 px-2.5 py-2 text-left">HSN/ SAC</th>
                                <th rowspan="2" class="border-x border-b border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">Taxable amount</th>
                                <th colspan="2" class="border-x border-b border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-center">CGST</th>
                                <th colspan="2" class="border-x border-b border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-center">SGST</th>
                                <th rowspan="2" class="border-x border-b border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right">Total Tax Amount</th>
                            </tr>
                            <tr class="bg-slate-200/80 dark:bg-slate-800 text-slate-900 dark:text-white font-bold">
                                <th class="border border-slate-400 dark:border-slate-700 px-2 py-1 text-center">Rate</th>
                                <th class="border border-slate-400 dark:border-slate-700 px-2 py-1 text-right">Amount</th>
                                <th class="border border-slate-400 dark:border-slate-700 px-2 py-1 text-center">Rate</th>
                                <th class="border border-slate-400 dark:border-slate-700 px-2 py-1 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($hsnGroups as $grp)
                                <tr>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-left font-mono">{{ $grp['hsn'] }}</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['taxable']) }}</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-center">{{ $fmtRate($grp['half_rate']) }}%</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['cgst']) }}</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-center">{{ $fmtRate($grp['half_rate']) }}%</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['sgst']) }}</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['total_tax']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-left">—</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right">&#8377; 0.00</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-center">0%</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right">&#8377; 0.00</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-center">0%</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right">&#8377; 0.00</td>
                                    <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-1.5 text-right">&#8377; 0.00</td>
                                </tr>
                            @endforelse
                            <tr class="bg-slate-100 dark:bg-slate-800/70 font-bold text-slate-900 dark:text-white">
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-center">Total</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($displaySubtotal) }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2"></td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($cgstAmount) }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2"></td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($sgstAmount) }}</td>
                                <td class="border border-slate-400 dark:border-slate-700 px-2.5 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($displayTaxAmount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    {{-- In-Page GRN Preview Modal --}}
    <div id="grnPreviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4" onclick="if (event.target === this) closeGrnPreviewModal()">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl w-[96vw] max-w-6xl h-[94vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate">
                        GRN Preview &mdash; {{ $goodsReceipt->grn_number }}
                    </h3>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="printGrnPdf()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print PDF</span>
                    </button>
                    <a href="{{ route('goods-receipts.pdf', ['goods_receipt' => $goodsReceipt, 'download' => 1]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Download PDF</span>
                    </a>
                    <button type="button" onclick="closeGrnPreviewModal()" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer">
                        <span>&times; Close</span>
                    </button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto bg-slate-200 dark:bg-slate-950 p-4 sm:p-8 flex justify-center items-start">
                <iframe id="grn-preview-iframe" title="GRN Preview" scrolling="no" style="height: 1123px;" class="w-full max-w-[820px] bg-white shadow-xl border border-slate-300 rounded-sm overflow-hidden"></iframe>
            </div>
        </div>
    </div>

    <script>
        const grnPreviewUrl = @json(route('goods-receipts.preview', $goodsReceipt));

        function resizeGrnPreviewIframe(frame) {
            if (!frame) return;
            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (doc && doc.body) {
                    const h = Math.max(doc.body.scrollHeight, doc.documentElement?.scrollHeight || 0, 1050);
                    frame.style.height = (h + 24) + 'px';
                }
            } catch (err) {}
        }

        function openGrnPreviewModal() {
            const modal = document.getElementById('grnPreviewModal');
            const frame = document.getElementById('grn-preview-iframe');
            if (frame) {
                frame.onload = function () {
                    resizeGrnPreviewIframe(frame);
                };
                if (!frame.getAttribute('src')) {
                    frame.setAttribute('src', grnPreviewUrl);
                } else {
                    resizeGrnPreviewIframe(frame);
                }
            }
            if (modal) modal.classList.remove('hidden');
        }

        function closeGrnPreviewModal() {
            const modal = document.getElementById('grnPreviewModal');
            if (modal) modal.classList.add('hidden');
        }

        function printGrnPdf() {
            const frame = document.getElementById('grn-preview-iframe');
            if (!frame) return;

            const triggerPrint = () => {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (err) {
                    openGrnPreviewModal();
                }
            };

            if (!frame.getAttribute('src')) {
                frame.onload = function () {
                    frame.onload = null;
                    resizeGrnPreviewIframe(frame);
                    triggerPrint();
                };
                frame.setAttribute('src', grnPreviewUrl);
            } else {
                triggerPrint();
            }
        }

        window.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeGrnPreviewModal();
            }
        });
    </script>



    @if(auth()->user()->isOffice())
    <script>
        (function () {
            const itemsBody = document.getElementById('grn-show-items-body');
            const addItemBtn = document.getElementById('grn-show-add-item-btn');
            if (!itemsBody) return;

            const defaultTax = {{ (float)($poTaxRate ?? 18) }};
            const searchUrl = @json(route('products.search'));
            let nextIndex = {{ $goodsReceipt->items->count() }};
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
                itemsBody.querySelectorAll('tr.grn-show-item-row').forEach((row, idx) => {
                    const cell = row.querySelector('.grn-row-index');
                    if (cell) cell.textContent = String(idx + 1);
                });
            }

            function updateRowSubtotal(row) {
                const qty = parseFloat(row.querySelector('.grn-item-qty')?.value) || 0;
                const cost = parseFloat(row.querySelector('.grn-item-cost')?.value) || 0;
                const tax = parseFloat(row.querySelector('.grn-item-tax')?.value) || 0;
                const subCell = row.querySelector('.grn-row-subtotal');
                if (subCell) subCell.textContent = formatInr((qty * cost) * (1 + (tax / 100)));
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
                const pid = row.querySelector('.grn-product-id');
                const name = row.querySelector('.grn-item-name');
                const sku = row.querySelector('.grn-item-sku');
                const hsn = row.querySelector('.grn-item-hsn');
                const unit = row.querySelector('.grn-item-unit');
                const cost = row.querySelector('.grn-item-cost');

                if (pid) pid.value = product.id || '';
                if (name) name.value = product.name || '';
                if (sku && product.sku) sku.value = product.sku;
                if (hsn && product.hsn_code) hsn.value = String(product.hsn_code).replace(/[^0-9]/g, '').slice(0, 8);
                if (unit && product.unit) unit.value = product.unit;
                if (cost) cost.value = parseFloat(product.cost_price || product.unit_price) || 0;

                updateRowSubtotal(row);
                hideDropdown();
            }

            async function searchProducts(row, query) {
                activeRow = row;
                activeInput = row.querySelector('.grn-item-name');
                const q = query.trim();
                if (!q) { hideDropdown(); return; }

                if (searchController) searchController.abort();
                searchController = new AbortController();

                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                        signal: searchController.signal
                    });
                    if (!res.ok) return;
                    const products = await res.json();
                    const dd = ensureDropdown();

                    if (!Array.isArray(products) || products.length === 0) {
                        dd.innerHTML = `<div class="px-3 py-2.5 text-xs text-slate-500">No catalog product found for "<strong>${escapeHtml(q)}</strong>". Custom item name will be saved.</div>`;
                    } else {
                        dd.innerHTML = products.map((p, idx) => `
                            <button type="button" data-idx="${idx}" class="w-full text-left px-3 py-2 hover:bg-blue-50 dark:hover:bg-slate-800 border-b border-slate-100 dark:border-slate-800 last:border-b-0 flex items-center justify-between gap-2 text-xs cursor-pointer">
                                <div>
                                    <div class="font-bold text-slate-900 dark:text-white">${escapeHtml(p.name)}</div>
                                    <div class="text-[11px] text-slate-500">${escapeHtml(p.sku || '')}${p.hsn_code ? ' · HSN ' + escapeHtml(p.hsn_code) : ''}</div>
                                </div>
                                <div class="font-bold text-blue-600 dark:text-blue-400 shrink-0">${formatInr(parseFloat(p.cost_price || p.unit_price) || 0)}</div>
                            </button>
                        `).join('');

                        dd.querySelectorAll('button[data-idx]').forEach((btn) => {
                            btn.addEventListener('mousedown', (e) => {
                                e.preventDefault();
                                selectProductForRow(activeRow, products[parseInt(btn.dataset.idx, 10)]);
                            });
                        });
                    }
                    positionDropdown(activeInput);
                    dd.classList.remove('hidden');
                } catch (err) {
                    if (err.name !== 'AbortError') hideDropdown();
                }
            }

            function appendNewItemRow(prefill = null) {
                const emptyRow = document.getElementById('grn-show-empty-row');
                if (emptyRow) emptyRow.remove();

                const idx = nextIndex++;
                const rowNum = itemsBody.querySelectorAll('tr.grn-show-item-row').length + 1;
                const cost = prefill ? (parseFloat(prefill.cost_price || prefill.unit_price) || 0) : 0;
                const amount = cost * (1 + (defaultTax / 100));

                const tr = document.createElement('tr');
                tr.className = 'grn-show-item-row bg-blue-50/40 dark:bg-blue-950/20';
                tr.innerHTML = `
                    <td class="grn-row-index text-center font-mono">${rowNum}</td>
                    <td class="min-w-[200px]">
                        <input type="hidden" class="grn-product-id" name="items[${idx}][product_id]" value="${escapeHtml(prefill?.id || '')}">
                        <input type="text" name="items[${idx}][item_name]" value="${escapeHtml(prefill?.name || '')}" autocomplete="off" required placeholder="Search camera, NVR, cable..." class="grn-item-name w-full px-2.5 py-1.5 rounded-lg border border-blue-300 dark:border-blue-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                    </td>
                    <td>
                        <input type="text" name="items[${idx}][sku]" value="${escapeHtml(prefill?.sku || '')}" placeholder="SKU" class="grn-item-sku w-28 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono">
                    </td>
                    <td>
                        <input type="text" name="items[${idx}][hsn_code]" value="${escapeHtml(prefill?.hsn_code || '')}" maxlength="8" placeholder="HSN" class="grn-item-hsn w-24 px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold">
                    </td>
                    <td class="text-right">
                        <input type="number" step="1" min="0" name="items[${idx}][qty_received]" value="1" class="grn-item-qty w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                    </td>
                    <td>
                        <input type="text" name="items[${idx}][unit]" value="${escapeHtml(prefill?.unit || 'Nos')}" class="grn-item-unit w-20 px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium">
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        <div class="inline-flex items-center gap-1 justify-end">
                            <span class="text-slate-400 font-bold">₹</span>
                            <input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" value="${cost}" class="grn-item-cost w-24 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold">
                        </div>
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        <div class="inline-flex items-center gap-1 justify-end">
                            <input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" value="${defaultTax}" class="grn-item-tax w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold">
                            <span class="text-slate-400 text-xs font-semibold">%</span>
                        </div>
                    </td>
                    <td class="grn-row-subtotal text-right font-mono font-bold text-slate-900 dark:text-white" style="white-space: nowrap;">${formatInr(amount)}</td>
                    <td class="text-right">
                        <button type="button" class="grn-remove-unsaved-row danger-link text-xs cursor-pointer">Remove</button>
                    </td>
                `;

                itemsBody.appendChild(tr);
                renumberRows();
                if (!prefill) {
                    const nameInput = tr.querySelector('.grn-item-name');
                    if (nameInput) nameInput.focus();
                }
            }

            if (addItemBtn) {
                addItemBtn.addEventListener('click', () => appendNewItemRow(null));
            }

            itemsBody.addEventListener('input', (e) => {
                const row = e.target.closest('tr.grn-show-item-row');
                if (!row) return;
                if (e.target.classList.contains('grn-item-qty') || e.target.classList.contains('grn-item-cost') || e.target.classList.contains('grn-item-tax')) {
                    updateRowSubtotal(row);
                }
                if (e.target.classList.contains('grn-item-name')) {
                    const pid = row.querySelector('.grn-product-id');
                    if (pid) pid.value = '';
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => searchProducts(row, e.target.value), 180);
                }
            });

            itemsBody.addEventListener('click', (e) => {
                const btn = e.target.closest('.grn-remove-unsaved-row');
                if (btn) {
                    const row = btn.closest('tr.grn-show-item-row');
                    if (row) { row.remove(); renumberRows(); }
                }
            });

            document.addEventListener('click', (e) => {
                if (productDropdown && !productDropdown.contains(e.target) && !e.target.classList.contains('grn-item-name')) {
                    hideDropdown();
                }
            });

            window.addEventListener('product-created-in-catalog', (e) => {
                if (e.detail) {
                    appendNewItemRow(e.detail);
                }
            });
        })();
    </script>
    @endif
</x-app-layout>
