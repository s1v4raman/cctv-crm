<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit GRN #{{ $goodsReceipt->grn_number }}</h2>
    </x-slot>

    @php
        $poTaxRate = $goodsReceipt->purchaseOrder?->tax_percent > 0 ? (float) $goodsReceipt->purchaseOrder->tax_percent : 18.0;
        $existingItems = $goodsReceipt->items->map(function ($item) use ($poTaxRate) {
            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'item_name' => $item->item_name ?: ($item->product?->name ?: ($item->purchaseOrderItem?->item_name ?? 'Item')),
                'sku' => $item->sku ?: ($item->product?->sku ?: ($item->purchaseOrderItem?->sku ?? '')),
                'hsn_code' => $item->hsn_code ?: ($item->purchaseOrderItem?->hsn_code ?: ($item->product?->hsn_code ?? '')),
                'unit_cost' => (float) $item->unit_cost,
                'qty_received' => (int) $item->qty_received,
                'unit' => $item->unit ?: ($item->purchaseOrderItem?->unit ?: ($item->product?->unit ?? 'Nos')),
                'tax_rate' => (float) ($item->tax_rate ?? $item->purchaseOrderItem?->tax_rate ?? $item->product?->tax_rate ?? $poTaxRate),
            ];
        })->toArray();
    @endphp

    <div class="py-4" x-data="grnEditorBuilder(@js($products), @js(old('items', $existingItems)), @js($suppliers), @js(old('supplier_id', $goodsReceipt->supplier_id)), @js(old('supplier_mode', 'existing')))">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between mb-4">
                <a href="{{ route('goods-receipts.show', $goodsReceipt) }}" class="back-link !mb-0">&larr; Back to GRN</a>
                <span class="text-xs uppercase font-bold px-2.5 py-1 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
                    Status: Inwarded
                </span>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('goods-receipts.update', $goodsReceipt) }}">
                @csrf
                @method('PATCH')

                {{-- Card 1: GRN & Supplier Details --}}
                <div class="crm-section mb-4">
                    <h3>GRN &amp; Supplier Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="crm-label">GRN Number <span class="text-red-500">*</span></label>
                            <input type="text" name="grn_number" value="{{ old('grn_number', $goodsReceipt->grn_number) }}" required class="crm-input font-mono">
                        </div>
                        <div>
                            <label class="crm-label">Linked Purchase Order</label>
                            <select name="purchase_order_id" class="crm-input">
                                <option value="">— Standalone GRN (No PO) —</option>
                                @foreach($purchaseOrders as $po)
                                    <option value="{{ $po->id }}" @selected(old('purchase_order_id', $goodsReceipt->purchase_order_id) == $po->id)>
                                        {{ $po->po_number }} ({{ $po->supplier?->name ?? 'Supplier' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="crm-label">Received Date <span class="text-red-500">*</span></label>
                            <input type="date" name="received_date" value="{{ old('received_date', optional($goodsReceipt->received_date)->format('Y-m-d')) }}" required class="crm-input">
                        </div>
                        <div>
                            <label class="crm-label">Delivery Note / DC No.</label>
                            <input type="text" name="delivery_note_no" value="{{ old('delivery_note_no', $goodsReceipt->delivery_note_no) }}" placeholder="e.g. DC-488" class="crm-input">
                        </div>
                        <div>
                            <label class="crm-label">Supplier Invoice No.</label>
                            <input type="text" name="invoice_no" value="{{ old('invoice_no', $goodsReceipt->invoice_no) }}" placeholder="e.g. INV-2026-005" class="crm-input">
                        </div>
                        <div>
                            <label class="crm-label">Supplier Invoice Date</label>
                            <input type="date" name="invoice_date" value="{{ old('invoice_date', optional($goodsReceipt->invoice_date)->format('Y-m-d')) }}" class="crm-input">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Supplier Information</span>
                            <div class="flex items-center gap-4 text-xs">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold">
                                    <input type="radio" name="supplier_mode" value="existing" x-model="supplierMode">
                                    <span>Existing Supplier</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold">
                                    <input type="radio" name="supplier_mode" value="new" x-model="supplierMode">
                                    <span>New Supplier</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div x-show="supplierMode === 'existing'">
                                <label class="crm-label">Select Supplier</label>
                                <select name="supplier_id" x-model="selectedSupplierId" @change="onSupplierChange()" class="crm-input">
                                    <option value="">— Select Supplier —</option>
                                    @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="crm-label">Supplier Name <span class="text-red-500">*</span></label>
                                <input type="text" name="supplier_name" x-model="supplierName" required class="crm-input">
                            </div>
                            <div>
                                <label class="crm-label">Supplier GSTIN</label>
                                <input type="text" name="supplier_gst_number" x-model="supplierGst" placeholder="33AAECP..." class="crm-input font-mono">
                            </div>
                            <div>
                                <label class="crm-label">Phone</label>
                                <input type="text" name="supplier_phone" x-model="supplierPhone" class="crm-input">
                            </div>
                            <div>
                                <label class="crm-label">State</label>
                                <input type="text" name="supplier_state" x-model="supplierState" placeholder="e.g. Tamil Nadu" class="crm-input">
                            </div>
                            <div>
                                <label class="crm-label">Address</label>
                                <input type="text" name="supplier_address" x-model="supplierAddress" class="crm-input">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Line Items --}}
                <div class="crm-section mb-4">
                    <div class="pb-3 mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;" class="text-base font-bold text-slate-900 dark:text-white">
                                    Line Items (<span x-text="items.length"></span>)
                                </h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    GRN Mode: With Product Cost
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Search catalogue products or enter a custom specification.</p>
                        </div>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-700 rounded-[10px] overflow-x-auto lg:overflow-visible mb-3 max-lg:border-0 max-lg:overflow-visible">
                        <table class="w-full border-collapse text-xs crm-line-cards-table" style="table-layout: fixed; min-width: 960px;">
                            <colgroup>
                                <col style="width: 36px;">
                                <col>
                                <col style="width: 145px;">
                                <col style="width: 122px;">
                                <col style="width: 82px;">
                                <col style="width: 86px;">
                                <col style="width: 115px;">
                                <col style="width: 96px;">
                                <col style="width: 135px;">
                                <col style="width: 68px;">
                            </colgroup>
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                    <th class="text-center px-1 py-2.5 border-r border-slate-200 dark:border-slate-700 whitespace-nowrap">#</th>
                                    <th class="text-left px-2.5 py-2.5">Item / Product</th>
                                    <th class="text-left px-2.5 py-2.5">Serial Number</th>
                                    <th class="text-left px-2 py-2.5">HSN/SAC</th>
                                    <th class="text-center px-1 py-2.5">Qty</th>
                                    <th class="text-left px-2 py-2.5">Unit</th>
                                    <th class="text-right px-2 py-2.5 whitespace-nowrap">Unit Price (₹)</th>
                                    <th class="text-right px-2 py-2.5 whitespace-nowrap">GST (%)</th>
                                    <th class="text-right px-2 py-2.5">Amount</th>
                                    <th class="text-center px-1.5 py-2.5">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700/70">
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition align-top">
                                        <td class="crm-lc-index text-center font-semibold text-xs text-slate-500 dark:text-slate-400 px-1 py-3 border-r border-slate-200 dark:border-slate-700">
                                            <span class="crm-line-card-badge" x-text="index + 1"></span>
                                            <span class="crm-line-card-title">Line item</span>
                                        </td>
                                        <td class="crm-lc-item px-2 py-2.5">
                                            <label :for="`grne-item-name-${index}`" class="crm-line-card-label">Item / Product</label>
                                            <input type="hidden" :name="`items[${index}][id]`" :value="item.id || ''">
                                            <input type="hidden" :name="`items[${index}][product_id]`" :value="item.product_id || ''">
                                            <div class="relative">
                                                <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                <input :id="`grne-item-name-${index}`"
                                                       aria-label="Item / Product"
                                                       type="text"
                                                       :name="`items[${index}][item_name]`"
                                                       x-model="item.item_name"
                                                       @input="onItemSearch(index)"
                                                       @focus="openDropdownIndex = index"
                                                       @click.away="if (openDropdownIndex === index) openDropdownIndex = null"
                                                       autocomplete="off"
                                                       required
                                                       placeholder="Search camera, NVR, cable..."
                                                       class="item-name w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-bold px-2.5 shadow-2xs focus:border-blue-500 focus:outline-none placeholder-slate-400">
                                                <div x-show="openDropdownIndex === index"
                                                     class="absolute left-0 right-0 mt-1 z-30 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                                    <div class="sticky top-0 z-10 w-full px-3.5 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                                                        <button type="button"
                                                                @mousedown.prevent="activeProductIndex = index; openDropdownIndex = null; window.openQuickAddProductModal && window.openQuickAddProductModal({ prefillName: item.item_name || '' })"
                                                                class="text-left text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline transition cursor-pointer">
                                                            + Add New Product to Catalog
                                                        </button>
                                                        <button type="button"
                                                                @mousedown.prevent="lowStockOnly = !lowStockOnly"
                                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer shrink-0"
                                                                :class="lowStockOnly ? 'bg-amber-600 text-white border-amber-700' : 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-300 border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-amber-950/50'">
                                                            Low Stock
                                                        </button>
                                                    </div>
                                                    <template x-if="filteredProducts(item.item_name).length === 0">
                                                        <div class="px-3 py-2.5 text-xs text-slate-500 text-center">No matching catalog product.</div>
                                                    </template>
                                                    <template x-for="prod in filteredProducts(item.item_name)" :key="prod.id">
                                                        <button type="button"
                                                                @mousedown.prevent="pickProduct(index, prod)"
                                                                class="w-full text-left px-3 py-2 text-xs hover:bg-blue-50 dark:hover:bg-slate-800 flex items-center justify-between gap-2 cursor-pointer">
                                                            <div>
                                                                <div class="font-bold text-slate-900 dark:text-white" x-text="prod.name"></div>
                                                                <div class="text-[11px] text-slate-500" x-text="(prod.sku || '') + (prod.hsn_code ? ' · HSN ' + prod.hsn_code : '')"></div>
                                                            </div>
                                                            <div class="shrink-0 text-right flex flex-col items-end gap-1">
                                                                <span class="font-bold text-blue-600 dark:text-blue-400" x-text="'₹' + (parseFloat(prod.cost_price || prod.unit_price) || 0).toFixed(2)"></span>
                                                                <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-semibold border"
                                                                      :class="(Number(prod.net_stock ?? prod.stock_quantity ?? 0) > 5)
                                                                        ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border-emerald-200/80 dark:border-emerald-800/50'
                                                                        : (Number(prod.net_stock ?? prod.stock_quantity ?? 0) > 0
                                                                            ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-800/50'
                                                                            : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border-rose-200/80 dark:border-rose-800/50')"
                                                                      x-text="'Stock: ' + Number(prod.net_stock ?? prod.stock_quantity ?? 0) + (prod.unit ? ' ' + prod.unit : '')"></span>
                                                            </div>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="crm-lc-desc px-2 py-2.5">
                                            <label :for="`grne-item-sku-${index}`" class="crm-line-card-label">Serial Number</label>
                                            <input :id="`grne-item-sku-${index}`" aria-label="Serial Number" type="text" :name="`items[${index}][sku]`" x-model="item.sku" placeholder="Serial Number" class="w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 text-xs px-2.5 shadow-2xs focus:border-blue-500 focus:outline-none placeholder-slate-400">
                                        </td>
                                        <td class="crm-lc-hsn px-1 py-2.5">
                                            <label :for="`grne-item-hsn-${index}`" class="crm-line-card-label">HSN/SAC Code</label>
                                            <input :id="`grne-item-hsn-${index}`" aria-label="HSN/SAC Code" type="text" :name="`items[${index}][hsn_code]`" x-model="item.hsn_code" maxlength="8" placeholder="85258900" class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-1.5 shadow-2xs focus:border-blue-500 focus:outline-none font-mono font-semibold text-center">
                                        </td>
                                        <td class="crm-lc-qty px-1 py-2.5 text-center">
                                            <label :for="`grne-item-qty-${index}`" class="crm-line-card-label">Qty</label>
                                            <input :id="`grne-item-qty-${index}`" aria-label="Qty" type="number" min="0" step="1" :name="`items[${index}][qty_received]`" x-model.number="item.qty_received" required class="no-spinner w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-1 shadow-2xs focus:border-blue-500 focus:outline-none font-mono font-bold text-center">
                                        </td>
                                        <td class="crm-lc-unit px-1.5 py-2.5">
                                            <label :for="`grne-item-unit-${index}`" class="crm-line-card-label">Unit</label>
                                            <select :id="`grne-item-unit-${index}`" aria-label="Unit" :name="`items[${index}][unit]`" x-model="item.unit" data-searchable="false" class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none">
                                                <option value="Nos">Nos</option>
                                                <option value="Mtr">Mtr</option>
                                                <option value="Box">Box</option>
                                                <option value="Set">Set</option>
                                                <option value="Job">Job</option>
                                            </select>
                                        </td>
                                        <td class="crm-lc-price px-1.5 py-2.5 text-right">
                                            <label :for="`grne-item-price-${index}`" class="crm-line-card-label">Price (₹)</label>
                                            <input :id="`grne-item-price-${index}`" aria-label="Price (₹)" type="number" min="0" step="0.01" :name="`items[${index}][unit_cost]`" x-model.number="item.unit_cost" required class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none font-mono font-bold text-right [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                        </td>
                                        <td class="crm-lc-gst px-1.5 py-2.5 text-right">
                                            <label :for="`grne-item-gst-${index}`" class="crm-line-card-label">GST %</label>
                                            <select :id="`grne-item-gst-${index}`" aria-label="GST %" :name="`items[${index}][tax_rate]`" x-model.number="item.tax_rate" data-searchable="false" class="w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none font-mono font-bold">
                                                <option value="0">0%</option>
                                                <option value="5">5%</option>
                                                <option value="12">12%</option>
                                                <option value="18">18%</option>
                                                <option value="28">28%</option>
                                            </select>
                                            <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap"
                                                 x-text="'₹' + (((Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0)) * ((Number(item.tax_rate) || 0) / 100)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></div>
                                        </td>
                                        <td class="crm-lc-total px-2 py-2.5 text-right whitespace-nowrap font-mono">
                                            <span class="crm-line-card-base-hint" x-text="'Base ₹' + ((Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' + ' + (Number(item.tax_rate) || 0) + '% GST'"></span>
                                            <span class="crm-lc-subtotal-val font-bold text-xs text-slate-900 dark:text-white" x-text="'₹' + ((Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                                        </td>
                                        <td class="crm-lc-action px-2 py-2.5 text-center pt-4">
                                            <button type="button" @click="removeItem(index)" aria-label="Remove line item" title="Remove line item" class="crm-remove-icon-btn inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[var(--danger-bg)] text-[var(--danger-text)] transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="max-lg:hidden">
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-700 font-bold text-xs text-slate-900 dark:text-white">
                                    <td></td>
                                    <td colspan="3" class="px-2.5 py-2.5">Total</td>
                                    <td class="px-2 py-2.5 text-center font-mono" x-text="items.reduce((s, it) => s + (Number(it.qty_received) || 0), 0)"></td>
                                    <td></td>
                                    <td></td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span class="font-mono font-extrabold" x-text="'₹' + grandTax().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                                    </td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span class="font-mono font-extrabold text-blue-600 dark:text-amber-400" x-text="'₹' + grandSubtotal().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mb-4">
                        <button type="button"
                                @click="addItem()"
                                class="h-9 px-4 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-2xs transition cursor-pointer">
                            Add Row
                        </button>
                    </div>

                    {{-- Hidden inputs for deleted existing items --}}
                    <template x-for="delId in deletedItemIds" :key="'del-' + delId">
                        <div>
                            <input type="hidden" :name="`items[${delId}][id]`" :value="delId">
                            <input type="hidden" :name="`items[${delId}][_delete]`" value="1">
                        </div>
                    </template>

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 items-start mb-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/50 p-4 text-xs space-y-1">
                            <div class="font-bold text-slate-700 dark:text-slate-300 text-xs">Order Amount in Words</div>
                            <div class="font-semibold text-slate-900 dark:text-white text-sm" x-text="amountInWords(grandTotal())"></div>
                        </div>
                        <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/90 dark:border-slate-700/80 p-5 space-y-3">
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>Subtotal</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="'₹' + grandSubtotal().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                            </div>
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>CGST@9%</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="'₹' + (Math.round((grandTax() / 2) * 100) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                            </div>
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>SGST@9%</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="'₹' + (Math.round((grandTax() - (Math.round((grandTax() / 2) * 100) / 100)) * 100) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                            </div>
                            <div class="mt-2 flex justify-between items-center border-t border-slate-200 dark:border-slate-700 pt-3 text-sm font-extrabold text-slate-900 dark:text-white">
                                <span>Grand Total</span>
                                <span class="text-blue-600 dark:text-amber-400 font-mono text-xl font-black" x-text="'₹' + grandTotal().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn-primary text-xs px-5 py-2.5">Update GRN</button>
                            <a href="{{ route('goods-receipts.show', $goodsReceipt) }}" class="btn-secondary text-xs px-4 py-2.5">Cancel</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function grnEditorBuilder(products, initialItems, suppliers, initialSupplierId, initialSupplierMode) {
            return {
                products: products || [],
                items: (initialItems || []).length > 0 ? initialItems : [{
                    id: null,
                    product_id: null,
                    item_name: '',
                    sku: '',
                    hsn_code: '',
                    unit_cost: 0,
                    qty_received: 1,
                    unit: 'Nos',
                    tax_rate: {{ $poTaxRate }},
                }],
                deletedItemIds: [],
                openDropdownIndex: null,
                lowStockOnly: false,
                suppliers: suppliers || [],
                supplierMode: initialSupplierMode || 'existing',
                selectedSupplierId: initialSupplierId || '',
                supplierName: @json(old('supplier_name', $goodsReceipt->supplier?->name ?? '')),
                supplierGst: @json(old('supplier_gst_number', $goodsReceipt->supplier?->gst_number ?? '')),
                supplierPhone: @json(old('supplier_phone', $goodsReceipt->supplier?->phone ?? '')),
                supplierState: @json(old('supplier_state', $goodsReceipt->supplier?->state ?? '')),
                supplierAddress: @json(old('supplier_address', $goodsReceipt->supplier?->address ?? '')),
                activeProductIndex: null,

                init() {
                    window.addEventListener('product-created-in-catalog', (e) => {
                        if (!e.detail) return;
                        const p = e.detail;
                        if (!this.products.some(x => String(x.id) === String(p.id))) {
                            this.products.unshift(p);
                        }
                        if (this.activeProductIndex !== null && this.items[this.activeProductIndex]) {
                            this.selectProduct(this.activeProductIndex, p);
                            this.activeProductIndex = null;
                        } else {
                            this.items.push({
                                id: null,
                                product_id: p.id,
                                item_name: p.name || '',
                                sku: p.sku || '',
                                hsn_code: p.hsn_code || '',
                                unit_cost: parseFloat(p.cost_price || p.unit_price) || 0,
                                qty_received: 1,
                                unit: p.unit || 'Nos',
                                tax_rate: parseFloat(p.tax_rate) || {{ $poTaxRate }},
                            });
                        }
                    });
                },

                onSupplierChange() {
                    const s = this.suppliers.find(x => String(x.id) === String(this.selectedSupplierId));
                    if (s) {
                        this.supplierName = s.name || '';
                        this.supplierGst = s.gst_number || '';
                        this.supplierPhone = s.phone || '';
                        this.supplierState = s.state || '';
                        this.supplierAddress = s.address || '';
                    }
                },

                addItem() {
                    this.items.push({
                        id: null,
                        product_id: null,
                        item_name: '',
                        sku: '',
                        hsn_code: '',
                        unit_cost: 0,
                        qty_received: 1,
                        unit: 'Nos',
                        tax_rate: {{ $poTaxRate }},
                    });
                },

                removeItem(index) {
                    const row = this.items[index];
                    if (row && row.id && !this.deletedItemIds.includes(row.id)) {
                        this.deletedItemIds.push(row.id);
                    }
                    this.items.splice(index, 1);
                },

                onItemSearch(index) {
                    this.items[index].product_id = null;
                    this.openDropdownIndex = index;
                },

                filteredProducts(query) {
                    const q = (query || '').trim().toLowerCase();
                    const isLowStock = (p) => Number(p.stock_quantity ?? 0) <= Number(p.min_stock_alert ?? 5);
                    const base = this.lowStockOnly ? this.products.filter(isLowStock) : this.products;
                    if (!q) return base.slice(0, this.lowStockOnly ? 25 : 12);
                    return base.filter(p =>
                        (p.name && p.name.toLowerCase().includes(q)) ||
                        (p.sku && p.sku.toLowerCase().includes(q))
                    ).slice(0, 15);
                },

                pickProduct(index, prod) {
                    const row = this.items[index];
                    if (!row || !prod) return;
                    row.product_id = prod.id;
                    row.item_name = prod.name || '';
                    row.sku = prod.sku || '';
                    row.hsn_code = prod.hsn_code || '';
                    row.unit = prod.unit || 'Nos';
                    row.unit_cost = parseFloat(prod.cost_price || prod.unit_price) || 0;
                    if (prod.tax_rate !== undefined && prod.tax_rate !== null) {
                        row.tax_rate = parseFloat(prod.tax_rate) || 0;
                    }
                    this.openDropdownIndex = null;
                },

                lineTaxable(item) {
                    return (Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0);
                },

                lineTax(item) {
                    return this.lineTaxable(item) * ((Number(item.tax_rate) || 0) / 100);
                },

                lineTotal(item) {
                    return this.lineTaxable(item) + this.lineTax(item);
                },

                grandSubtotal() {
                    return this.items.reduce((sum, item) => sum + this.lineTaxable(item), 0);
                },

                grandTax() {
                    return this.items.reduce((sum, item) => sum + this.lineTax(item), 0);
                },

                grandTotal() {
                    return Math.floor(Math.max(0, this.grandSubtotal() + this.grandTax()) + 0.5);
                },

                amountInWords(num) {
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
                },
            };
        }
    </script>
</x-app-layout>
