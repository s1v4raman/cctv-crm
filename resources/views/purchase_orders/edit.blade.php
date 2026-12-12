<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit Purchase Order #{{ $purchaseOrder->po_number }}</h2>
    </x-slot>

    @php
        $existingItems = $purchaseOrder->items->map(function($i) {
            return [
                'product_id' => $i->product_id,
                'item_name' => $i->item_name,
                'sku' => $i->sku,
                'hsn_code' => $i->hsn_code,
                'unit_cost' => (float) $i->unit_cost,
                'rate_incl_tax' => $i->rate_incl_tax !== null ? (float) $i->rate_incl_tax : round((float) $i->unit_cost * (1 + ((float) ($i->tax_rate ?: 18.00) / 100)), 2),
                'quantity_ordered' => (int) $i->quantity_ordered,
                'unit' => $i->unit ?: 'Nos',
                'tax_rate' => (float) ($i->tax_rate ?: 18.00),
            ];
        })->toArray();
    @endphp

    <div class="py-4" x-data="purchaseOrderBuilder(@js($products), @js(old('items', $existingItems)), @js($suppliers), @js(old('supplier_id', $purchaseOrder->supplier_id)))">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between mb-4">
                <a href="{{ route('purchase-orders.show', $purchaseOrder) }}" class="back-link !mb-0">&larr; Back to Order</a>
                <span class="text-xs uppercase font-bold px-2.5 py-1 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200">
                    Status: {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
                </span>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-[4px] bg-red-50 border border-red-200 text-[#dc2626] text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('purchase-orders.update', $purchaseOrder) }}">
                @csrf
                @method('PUT')

                {{-- Supplier & Procurement Schedule --}}
                <div class="crm-section mb-4">
                    <h3>Supplier & Order Details</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label for="po-supplier" class="crm-label">Select Supplier <span class="required-marker">*</span></label>
                            <select id="po-supplier"
                                    name="supplier_id"
                                    required
                                    class="crm-select"
                                    x-model="selectedSupplierId"
                                    data-remote-supplier-search-url="{{ route('suppliers.external-search') }}"
                                    data-remote-supplier-import-url="{{ route('suppliers.import-external') }}">
                                <option value="">-- Choose Hardware Supplier --</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id', $purchaseOrder->supplier_id) == $supplier->id)>
                                        {{ $supplier->name }}{{ $supplier->company_name ? " ({$supplier->company_name})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('supplier_id') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Order Date <span class="required-marker">*</span></label>
                            <input aria-label="Order Date" type="date" name="order_date" value="{{ old('order_date', $purchaseOrder->order_date?->format('Y-m-d')) }}" required class="crm-input">
                            @error('order_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Expected Delivery Date</label>
                            <input aria-label="Expected Delivery Date" type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $purchaseOrder->expected_delivery_date?->format('Y-m-d')) }}" class="crm-input">
                            @error('expected_delivery_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="crm-label">Due Date</label>
                            <input aria-label="Due Date" type="date" name="due_date" value="{{ old('due_date', ($purchaseOrder->due_date ?? $purchaseOrder->order_date)?->format('Y-m-d')) }}" class="crm-input">
                            @error('due_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="crm-label">Place of supply</label>
                            <input aria-label="Place of supply" type="text" name="place_of_supply" value="{{ old('place_of_supply', $purchaseOrder->place_of_supply ?? '33-Tamil Nadu') }}" placeholder="e.g. 33-Tamil Nadu" class="crm-input">
                            @error('place_of_supply') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="crm-label">Procurement / Delivery Notes</label>
                            <input aria-label="Procurement / Delivery Notes" type="text" name="notes" value="{{ old('notes', $purchaseOrder->notes) }}" placeholder="e.g. Delivery to Central Warehouse" class="crm-input">
                        </div>
                    </div>
                </div>

                {{-- Line Items --}}
                <div class="crm-section mb-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#ddd] dark:border-slate-800 mb-4 flex-wrap gap-2">
                        <div>
                            <h3 style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">Ordered Line Items</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Modify line items, quantities, and rates before approval.</p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button"
                                    onclick="window.openQuickAddProductModal && window.openQuickAddProductModal()"
                                    class="btn-secondary text-xs font-bold cursor-pointer"
                                    title="Create and register a new item in Products & Pricing catalog">
                                + Add Product to Catalog
                            </button>
                            <button type="button" @click="addItem()" class="btn-primary text-xs">+ Add Item</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto lg:overflow-visible mb-4 rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="crm-table w-full table-auto">
                            <thead>
                                <tr>
                                    <th style="width: 44px; padding: 8px 4px;" class="text-center whitespace-nowrap">#</th>
                                    <th style="min-width: 230px; padding: 8px 6px;">Item name</th>
                                    <th style="width: 104px; padding: 8px 4px;">HSN/ SAC</th>
                                    <th style="width: 72px; padding: 8px 4px;" class="text-center">Quantity</th>
                                    <th style="width: 72px; padding: 8px 4px;">Unit</th>
                                    <th style="width: 100px; padding: 8px 4px;" class="text-right">Price/ Unit</th>
                                    <th style="width: 120px; padding: 8px 4px;" class="text-right">GST</th>
                                    <th style="width: 105px; padding: 8px 6px;" class="text-right">Amount</th>
                                    <th style="width: 48px; padding: 8px 4px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="align-top">
                                        <td style="width: 34px; padding: 8px 4px;" class="text-center font-mono text-xs font-semibold text-slate-500 pt-3" x-text="index + 1"></td>
                                        <td style="padding: 8px 6px;">
                                            <input type="text" :name="`items[${index}][item_name]`" x-model="item.item_name" required class="crm-input text-xs w-full" placeholder="Item name">
                                            <input type="text" :name="`items[${index}][sku]`" x-model="item.sku" class="mt-1 block w-full rounded-md border border-slate-200 dark:border-slate-700/80 bg-slate-50/60 dark:bg-slate-900/60 text-slate-700 dark:text-slate-300 text-[11px] px-2 py-1 font-mono" placeholder="Serial Number">
                                            <input type="hidden" :name="`items[${index}][product_id]`" x-model="item.product_id">
                                        </td>
                                        <td style="width: 104px; padding: 8px 4px;">
                                            <input type="text" maxlength="8" :name="`items[${index}][hsn_code]`" x-model="item.hsn_code" @input="item.hsn_code = ($event.target.value || '').replace(/[^0-9]/g, '').slice(0, 8)" style="width: 98px;" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-2 py-1.5 font-mono" placeholder="85176290">
                                        </td>
                                        <td style="width: 58px; padding: 8px 4px;" class="text-center">
                                            <input type="number" min="1" :name="`items[${index}][quantity_ordered]`" x-model.number="item.quantity_ordered" @input="syncRoundOff()" required style="width: 54px;" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-2 py-1.5 font-mono text-center [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                        </td>
                                        <td style="width: 66px; padding: 8px 4px;">
                                            <select :name="`items[${index}][unit]`" x-model="item.unit" data-searchable="false" style="width: 60px; padding-right: 1.25rem;" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs pl-1.5 py-1.5">
                                                <option value="Nos">Nos</option>
                                                <option value="Mtr">Mtr</option>
                                                <option value="Box">Box</option>
                                                <option value="Set">Set</option>
                                                <option value="Job">Job</option>
                                            </select>
                                        </td>
                                        <td class="!px-1.5 !py-2 text-right">
                                            <input type="hidden" :name="`items[${index}][rate_incl_tax]`" :value="item.rate_incl_tax || ''">
                                            <input type="number" step="0.01" min="0" :name="`items[${index}][unit_cost]`" x-model.number="item.unit_cost" @input="onUnitCostInput(index)" required style="width: 92px;" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-2 py-1.5 font-mono text-right">
                                        </td>
                                        <td class="!px-1.5 !py-2 text-right">
                                            <div class="inline-flex flex-col items-end gap-0.5">
                                                <div class="relative inline-flex items-center" style="width: 70px;">
                                                    <input type="number" step="0.01" min="0" max="100" :name="`items[${index}][tax_rate]`" x-model.number="item.tax_rate" @input="onTaxRateInput(index)" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs pl-1.5 pr-5 py-1.5 font-mono text-right">
                                                    <span class="pointer-events-none absolute right-1.5 text-[11px] font-semibold text-slate-400">%</span>
                                                </div>
                                                <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                                    ₹ <span x-text="formatNumber(lineTax(item))"></span> (<span x-text="formatRate(item.tax_rate ?? taxPercent)"></span>%)
                                                </span>
                                            </div>
                                        </td>
                                        <td class="!px-1.5 !py-2 text-right font-mono font-bold text-xs text-slate-900 dark:text-white whitespace-nowrap pt-3" x-text="'₹ ' + formatNumber(lineAmount(item))"></td>
                                        <td class="!px-1.5 !py-2 text-center pt-3">
                                            <button type="button" @click="removeItem(index)" class="danger-link text-xs p-1 cursor-pointer" title="Remove">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 font-bold text-xs text-slate-900 dark:text-white">
                                    <td class="px-2 py-2.5 text-center"></td>
                                    <td class="px-2 py-2.5">Total</td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5 text-center font-mono" x-text="totalQty()"></td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5 text-right font-mono whitespace-nowrap" x-text="'₹ ' + formatNumber(taxAmount())"></td>
                                    <td class="px-2 py-2.5 text-right font-mono whitespace-nowrap" x-text="'₹ ' + formatNumber(itemsTotalInclGst())"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Totals calculation --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                        <div class="space-y-4">
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/50 p-3.5 text-xs space-y-1.5">
                                <div class="font-bold text-slate-700 dark:text-slate-200 text-xs">Order Amount in Words</div>
                                <div class="font-semibold text-slate-900 dark:text-white text-sm" x-text="amountInWords(grandTotal())"></div>
                            </div>

                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 p-3.5 text-xs space-y-1.5">
                                <label class="crm-label mb-1">Terms and conditions</label>
                                <textarea name="terms_and_conditions" rows="2" class="crm-input text-xs" placeholder="Thanks for doing business with us!">{{ old('terms_and_conditions', $purchaseOrder->terms_and_conditions ?? 'Thanks for doing business with us!') }}</textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="crm-label">Default Tax Rate (%)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="tax_percent" x-model.number="taxPercent" class="crm-input text-xs">
                                </div>
                                <div>
                                    <label class="crm-label">Shipping (₹)</label>
                                    <input type="number" step="0.01" min="0" name="shipping_cost" x-model.number="shippingCost" @input="syncRoundOff()" class="crm-input text-xs">
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <div class="w-full sm:w-96 space-y-2 p-4 bg-slate-50 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-800 text-xs">
                                <div class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-1">Amounts</div>
                                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                                    <span>Sub Total</span>
                                    <span class="font-mono font-bold text-slate-900 dark:text-white" x-text="'₹ ' + formatNumber(itemsTotalInclGst() + (parseFloat(shippingCost) || 0))"></span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" x-model="autoRoundOff" @change="syncRoundOff()" class="rounded border-slate-300 text-blue-600">
                                        <span>Round off</span>
                                    </label>
                                    <input type="number" step="0.01" min="-10" max="10" name="round_off" x-model.number="roundOff" class="crm-input text-right w-24 py-1 text-xs font-mono">
                                </div>
                                <div class="flex justify-between font-bold text-sm pt-2 border-t border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white">
                                    <span>Total</span>
                                    <span class="font-mono" x-text="'₹ ' + formatNumber(grandTotal())"></span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                                    <span>Advance</span>
                                    <input type="number" step="0.01" min="0" name="amount_paid" x-model.number="advanceAmount" class="crm-input text-right w-24 py-1 text-xs font-mono">
                                </div>
                                <div class="flex justify-between font-bold text-sm pt-2 border-t border-slate-300 dark:border-slate-700 text-blue-600 dark:text-blue-400">
                                    <span>Balance</span>
                                    <span class="font-mono" x-text="'₹ ' + formatNumber(balanceDue())"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- HSN/SAC Tax Summary Table --}}
                    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="crm-table text-xs">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="align-middle">HSN/ SAC</th>
                                    <th rowspan="2" class="text-right align-middle">Taxable amount</th>
                                    <th colspan="2" class="text-center border-b border-slate-200 dark:border-slate-700">CGST</th>
                                    <th colspan="2" class="text-center border-b border-slate-200 dark:border-slate-700">SGST</th>
                                    <th rowspan="2" class="text-right align-middle">Total Tax Amount</th>
                                </tr>
                                <tr>
                                    <th class="text-right">Rate</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">Rate</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in hsnSummary()" :key="row.hsn + '_' + row.rate">
                                    <tr>
                                        <td class="font-mono font-semibold" x-text="row.hsn || '—'"></td>
                                        <td class="text-right font-mono" x-text="'₹ ' + formatNumber(row.taxable)"></td>
                                        <td class="text-right font-mono" x-text="formatRate(row.halfRate) + '%'"></td>
                                        <td class="text-right font-mono" x-text="'₹ ' + formatNumber(row.cgst)"></td>
                                        <td class="text-right font-mono" x-text="formatRate(row.halfRate) + '%'"></td>
                                        <td class="text-right font-mono" x-text="'₹ ' + formatNumber(row.sgst)"></td>
                                        <td class="text-right font-mono font-bold" x-text="'₹ ' + formatNumber(row.totalTax)"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 font-bold">
                                    <td>Total</td>
                                    <td class="text-right font-mono" x-text="'₹ ' + formatNumber(subtotal())"></td>
                                    <td></td>
                                    <td class="text-right font-mono" x-text="'₹ ' + formatNumber(cgstAmount())"></td>
                                    <td></td>
                                    <td class="text-right font-mono" x-text="'₹ ' + formatNumber(sgstAmount())"></td>
                                    <td class="text-right font-mono" x-text="'₹ ' + formatNumber(taxAmount())"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('purchase-orders.show', $purchaseOrder) }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function purchaseOrderBuilder(products, initialItems, suppliers, initialSupplierId) {
            return {
                products: products || [],
                suppliersList: suppliers || [],
                selectedSupplierId: initialSupplierId ? String(initialSupplierId) : '',
                taxPercent: {{ (float) ($purchaseOrder->tax_percent ?: 18.0) }},
                shippingCost: {{ (float) ($purchaseOrder->shipping_cost ?: 0.0) }},
                roundOff: {{ (float) ($purchaseOrder->round_off ?? 0.0) }},
                advanceAmount: {{ (float) old('amount_paid', $purchaseOrder->amount_paid ?? 0.0) }},
                autoRoundOff: {{ abs((float) ($purchaseOrder->round_off ?? 0.0)) > 0 ? 'true' : 'false' }},
                items: initialItems && initialItems.length ? initialItems : [
                    { product_id: '', item_name: '', sku: '', hsn_code: '', unit_cost: 0, rate_incl_tax: 0, quantity_ordered: 1, unit: 'Nos', tax_rate: 18.0 }
                ],

                addItem() {
                    const defaultTax = parseFloat(this.taxPercent) || 18.0;
                    this.items.push({ product_id: '', item_name: '', sku: '', hsn_code: '', unit_cost: 0, rate_incl_tax: 0, quantity_ordered: 1, unit: 'Nos', tax_rate: defaultTax });
                },

                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                        this.syncRoundOff();
                    }
                },

                onRateInclInput(index) {
                    const item = this.items[index];
                    if (!item) return;
                    const rateIncl = parseFloat(item.rate_incl_tax) || 0;
                    const tax = parseFloat(item.tax_rate) || 0;
                    item.unit_cost = parseFloat((rateIncl / (1 + (tax / 100))).toFixed(2));
                    this.syncRoundOff();
                },

                onUnitCostInput(index) {
                    const item = this.items[index];
                    if (!item) return;
                    const cost = parseFloat(item.unit_cost) || 0;
                    const tax = parseFloat(item.tax_rate) || 0;
                    item.rate_incl_tax = parseFloat((cost * (1 + (tax / 100))).toFixed(2));
                    this.syncRoundOff();
                },

                onTaxRateInput(index) {
                    const item = this.items[index];
                    if (!item) return;
                    const tax = parseFloat(item.tax_rate) || 0;
                    if ((parseFloat(item.rate_incl_tax) || 0) > 0) {
                        item.unit_cost = parseFloat(((parseFloat(item.rate_incl_tax) || 0) / (1 + (tax / 100))).toFixed(2));
                    } else {
                        item.rate_incl_tax = parseFloat(((parseFloat(item.unit_cost) || 0) * (1 + (tax / 100))).toFixed(2));
                    }
                    this.syncRoundOff();
                },

                totalQty() {
                    return this.items.reduce((sum, it) => sum + (parseInt(it.quantity_ordered) || 0), 0);
                },

                lineTax(it) {
                    const line = (parseFloat(it.unit_cost) || 0) * (parseInt(it.quantity_ordered) || 0);
                    const rate = it.tax_rate !== undefined && it.tax_rate !== '' ? (parseFloat(it.tax_rate) || 0) : (parseFloat(this.taxPercent) || 0);
                    return line * (rate / 100.0);
                },

                lineAmount(it) {
                    const line = (parseFloat(it.unit_cost) || 0) * (parseInt(it.quantity_ordered) || 0);
                    return line + this.lineTax(it);
                },

                itemsTotalInclGst() {
                    return this.subtotal() + this.taxAmount();
                },

                balanceDue() {
                    return Math.max(0, this.grandTotal() - (parseFloat(this.advanceAmount) || 0));
                },

                subtotal() {
                    return this.items.reduce((sum, it) => sum + ((parseFloat(it.unit_cost) || 0) * (parseInt(it.quantity_ordered) || 0)), 0);
                },

                taxAmount() {
                    return this.items.reduce((sum, it) => {
                        const line = (parseFloat(it.unit_cost) || 0) * (parseInt(it.quantity_ordered) || 0);
                        const rate = it.tax_rate !== undefined && it.tax_rate !== '' ? (parseFloat(it.tax_rate) || 0) : (parseFloat(this.taxPercent) || 0);
                        return sum + (line * (rate / 100.0));
                    }, 0);
                },

                cgstAmount() {
                    return Math.round((this.taxAmount() / 2) * 100) / 100;
                },

                sgstAmount() {
                    return Math.round((this.taxAmount() - this.cgstAmount()) * 100) / 100;
                },

                avgTaxRate() {
                    const sub = this.subtotal();
                    if (sub <= 0) return parseFloat(this.taxPercent) || 18.0;
                    return (this.taxAmount() / sub) * 100.0;
                },

                syncRoundOff() {
                    if (!this.autoRoundOff) return;
                    const raw = this.subtotal() + this.taxAmount() + (parseFloat(this.shippingCost) || 0);
                    this.roundOff = parseFloat((Math.round(raw) - raw).toFixed(2));
                },

                grandTotal() {
                    return this.subtotal() + this.taxAmount() + (parseFloat(this.shippingCost) || 0) + (parseFloat(this.roundOff) || 0);
                },

                hsnSummary() {
                    const groups = {};
                    this.items.forEach((it) => {
                        const hsn = (it.hsn_code || '—').trim() || '—';
                        const line = (parseFloat(it.unit_cost) || 0) * (parseInt(it.quantity_ordered) || 0);
                        const rate = it.tax_rate !== undefined && it.tax_rate !== '' ? (parseFloat(it.tax_rate) || 0) : (parseFloat(this.taxPercent) || 0);
                        const key = `${hsn}::${rate}`;
                        if (!groups[key]) {
                            groups[key] = { hsn, rate, halfRate: rate / 2, taxable: 0, cgst: 0, sgst: 0, totalTax: 0 };
                        }
                        const tax = line * (rate / 100.0);
                        const cgst = Math.round((tax / 2) * 100) / 100;
                        const sgst = Math.round((tax - cgst) * 100) / 100;
                        groups[key].taxable += line;
                        groups[key].cgst += cgst;
                        groups[key].sgst += sgst;
                        groups[key].totalTax += (cgst + sgst);
                    });
                    return Object.values(groups);
                },

                formatRate(val) {
                    const n = parseFloat(val) || 0;
                    return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.?0+$/, '');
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

                formatNumber(val) {
                    const num = parseFloat(val) || 0;
                    return num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            };
        }
    </script>
</x-app-layout>
