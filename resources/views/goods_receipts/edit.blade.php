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

                {{-- Card 2: Inwarded Line Items --}}
                <div class="crm-section mb-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#ddd] dark:border-slate-800 mb-4 flex-wrap gap-2">
                        <div>
                            <h3 style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">Inwarded Line Items</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Modify line items, quantities, and rates, or add new catalog products.</p>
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
                                    <th style="width: 82px; padding: 8px 4px;" class="text-center">Quantity</th>
                                    <th style="width: 90px; padding: 8px 4px;">Unit</th>
                                    <th style="width: 110px; padding: 8px 4px;" class="text-right">Price/ Unit</th>
                                    <th style="width: 120px; padding: 8px 4px;" class="text-right">GST</th>
                                    <th style="width: 115px; padding: 8px 6px;" class="text-right">Amount</th>
                                    <th style="width: 48px; padding: 8px 4px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="align-top">
                                        <td style="width: 34px; padding: 8px 4px;" class="text-center font-mono text-xs font-semibold text-slate-500 pt-3" x-text="index + 1"></td>
                                        <td style="min-width: 220px; padding: 8px 6px;">
                                            <input type="hidden" :name="`items[${index}][id]`" :value="item.id || ''">
                                            <input type="hidden" :name="`items[${index}][product_id]`" :value="item.product_id || ''">
                                            <div class="relative">
                                                <input type="text"
                                                       :name="`items[${index}][item_name]`"
                                                       x-model="item.item_name"
                                                       @input="onItemSearch(index)"
                                                       @focus="openDropdownIndex = index"
                                                       @click.away="if (openDropdownIndex === index) openDropdownIndex = null"
                                                       autocomplete="off"
                                                       required
                                                       placeholder="Search catalog product or type custom item..."
                                                       class="crm-input text-xs font-semibold">
                                                <div x-show="openDropdownIndex === index && filteredProducts(item.item_name).length > 0"
                                                     class="absolute left-0 right-0 mt-1 z-30 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg shadow-xl max-h-56 overflow-y-auto">
                                                    <template x-for="prod in filteredProducts(item.item_name)" :key="prod.id">
                                                        <button type="button"
                                                                @mousedown.prevent="pickProduct(index, prod)"
                                                                class="w-full text-left px-3 py-2 text-xs hover:bg-blue-50 dark:hover:bg-slate-800 border-b border-slate-100 dark:border-slate-800 last:border-b-0 flex items-center justify-between gap-2 cursor-pointer">
                                                            <div>
                                                                <div class="font-bold text-slate-900 dark:text-white" x-text="prod.name"></div>
                                                                <div class="text-[11px] text-slate-500" x-text="(prod.sku || '') + (prod.hsn_code ? ' · HSN ' + prod.hsn_code : '')"></div>
                                                            </div>
                                                            <span class="font-bold text-blue-600 dark:text-blue-400" x-text="'₹' + (parseFloat(prod.cost_price || prod.unit_price) || 0).toFixed(2)"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                            <input type="text" :name="`items[${index}][sku]`" x-model="item.sku" placeholder="SKU / Serial Number" class="crm-input text-[11px] font-mono mt-1.5">
                                        </td>
                                        <td style="padding: 8px 4px;">
                                            <input type="text" :name="`items[${index}][hsn_code]`" x-model="item.hsn_code" maxlength="8" placeholder="HSN" class="crm-input text-xs font-mono">
                                        </td>
                                        <td style="padding: 8px 4px;">
                                            <input type="number" min="0" step="1" :name="`items[${index}][qty_received]`" x-model.number="item.qty_received" required class="crm-input text-xs text-center font-bold">
                                        </td>
                                        <td style="padding: 8px 4px;">
                                            <input type="text" :name="`items[${index}][unit]`" x-model="item.unit" class="crm-input text-xs text-center">
                                        </td>
                                        <td style="padding: 8px 4px;">
                                            <input type="number" min="0" step="0.01" :name="`items[${index}][unit_cost]`" x-model.number="item.unit_cost" required class="crm-input text-xs text-right font-mono">
                                        </td>
                                        <td style="padding: 8px 4px;">
                                            <div class="flex items-center gap-1 justify-end">
                                                <input type="number" min="0" max="100" step="0.01" :name="`items[${index}][tax_rate]`" x-model.number="item.tax_rate" class="crm-input text-xs text-right font-mono w-16">
                                                <span class="text-xs text-slate-400 font-semibold">%</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 text-right mt-1 font-mono" x-text="'₹' + lineTax(item).toFixed(2) + ' (' + (Number(item.tax_rate) || 0) + '%)'"></div>
                                        </td>
                                        <td style="padding: 8px 6px;" class="text-right font-mono font-bold text-slate-900 dark:text-white pt-3" x-text="'₹' + lineTotal(item).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></td>
                                        <td style="padding: 8px 4px;" class="text-center pt-2">
                                            <button type="button" @click="removeItem(index)" class="text-rose-500 hover:text-rose-700 font-bold text-sm px-2 py-1 cursor-pointer" title="Remove Item">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Hidden inputs for deleted existing items --}}
                    <template x-for="delId in deletedItemIds" :key="'del-' + delId">
                        <div>
                            <input type="hidden" :name="`items[${delId}][id]`" :value="delId">
                            <input type="hidden" :name="`items[${delId}][_delete]`" value="1">
                        </div>
                    </template>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn-primary text-xs px-5 py-2.5">Update GRN</button>
                            <a href="{{ route('goods-receipts.show', $goodsReceipt) }}" class="btn-secondary text-xs px-4 py-2.5">Cancel</a>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300 flex flex-wrap items-center gap-4">
                            <span>Subtotal: <strong class="font-mono text-slate-900 dark:text-white" x-text="'₹' + grandSubtotal().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></strong></span>
                            <span>GST: <strong class="font-mono text-slate-900 dark:text-white" x-text="'₹' + grandTax().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></strong></span>
                            <span class="text-sm">Grand Total: <strong class="font-mono text-blue-600 dark:text-blue-400" x-text="'₹' + grandTotal().toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></strong></span>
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
                suppliers: suppliers || [],
                supplierMode: initialSupplierMode || 'existing',
                selectedSupplierId: initialSupplierId || '',
                supplierName: @json(old('supplier_name', $goodsReceipt->supplier?->name ?? '')),
                supplierGst: @json(old('supplier_gst_number', $goodsReceipt->supplier?->gst_number ?? '')),
                supplierPhone: @json(old('supplier_phone', $goodsReceipt->supplier?->phone ?? '')),
                supplierState: @json(old('supplier_state', $goodsReceipt->supplier?->state ?? '')),
                supplierAddress: @json(old('supplier_address', $goodsReceipt->supplier?->address ?? '')),

                init() {
                    window.addEventListener('product-created-in-catalog', (e) => {
                        if (!e.detail) return;
                        const p = e.detail;
                        this.products.unshift(p);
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
                    if (!q) return this.products.slice(0, 12);
                    return this.products.filter(p =>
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
                    return this.grandSubtotal() + this.grandTax();
                },
            };
        }
    </script>
</x-app-layout>
