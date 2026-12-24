<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white font-heading tracking-tight">
                        Create Goods Receipt Note
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                        New GRN
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Record inwarded stock, supplier details, and line items.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        onclick="openGrnDraftPreview()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer"
                        style="background-color: #16a34a !important; color: #ffffff !important;"
                        title="Preview GRN Document">
                    <svg class="w-4 h-4 !text-white" fill="none" stroke="#ffffff" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span class="!text-white font-bold">Preview</span>
                </button>
                <a href="{{ route('goods-receipts.index') }}" class="btn-secondary">
                    &larr; Back to GRN List
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $initialPoId = old('purchase_order_id', $purchaseOrder?->id ?? '');
        $initialSupplierId = old('supplier_id', $purchaseOrder?->supplier_id ?? '');
        $initialItems = old('items');

        if (!$initialItems && $purchaseOrder && $purchaseOrder->items->isNotEmpty()) {
            $poTax = (float) ($purchaseOrder->tax_percent > 0 ? $purchaseOrder->tax_percent : 18.0);
            $initialItems = $purchaseOrder->items->map(function ($it) use ($poTax) {
                $pending = max(0, (int) $it->quantity_ordered - (int) $it->quantity_received);
                return [
                    'product_id'   => $it->product_id,
                    'item_name'    => $it->item_name ?: ($it->product?->name ?? ''),
                    'sku'          => $it->sku ?: ($it->product?->sku ?? ''),
                    'hsn_code'     => $it->hsn_code ?: ($it->product?->hsn_code ?? ''),
                    'qty_received' => $pending > 0 ? $pending : (int) $it->quantity_ordered,
                    'unit'         => $it->unit ?: ($it->product?->unit ?? 'Nos'),
                    'unit_cost'    => (float) $it->unit_cost,
                    'tax_rate'     => (float) ($it->tax_rate ?? $it->product?->tax_rate ?? $poTax),
                ];
            })->values()->toArray();
        }

        $poPayload = $purchaseOrders->map(function ($po) {
            $poTax = (float) ($po->tax_percent > 0 ? $po->tax_percent : 18.0);
            return [
                'id'            => $po->id,
                'po_number'     => $po->po_number,
                'supplier_id'   => $po->supplier_id,
                'supplier_name' => $po->supplier?->company_name ?: ($po->supplier?->name ?? 'Supplier'),
                'items'       => $po->items->map(function ($it) use ($poTax) {
                    $pending = max(0, (int) $it->quantity_ordered - (int) $it->quantity_received);
                    return [
                        'product_id'   => $it->product_id,
                        'item_name'    => $it->item_name ?: ($it->product?->name ?? ''),
                        'sku'          => $it->sku ?: ($it->product?->sku ?? ''),
                        'hsn_code'     => $it->hsn_code ?: ($it->product?->hsn_code ?? ''),
                        'qty_received' => $pending > 0 ? $pending : (int) $it->quantity_ordered,
                        'unit'         => $it->unit ?: ($it->product?->unit ?? 'Nos'),
                        'unit_cost'    => (float) $it->unit_cost,
                        'tax_rate'     => (float) ($it->tax_rate ?? $it->product?->tax_rate ?? $poTax),
                    ];
                })->values()->toArray(),
            ];
        })->values()->toArray();
    @endphp

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
         x-data="grnCreatorBuilder(@js($products), @js($initialItems), @js($suppliers), @js($poPayload), @js($initialPoId), @js($initialSupplierId))"
         @supplier-added="supplierAdded($event.detail)">

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm">
                <strong class="font-bold">Please correct the following errors:</strong>
                <ul class="list-disc pl-5 mt-1 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="grn-create-form" method="POST" action="{{ route('goods-receipts.store') }}" class="space-y-6">
            @csrf

            {{-- Top 3 Compact Metadata Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Card 1: Receipt Metadata --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Receipt Metadata</div>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0">GRN Number:</span>
                            <strong class="font-mono text-slate-900 dark:text-white">{{ $nextGrnNumber ?? 'Auto' }}</strong>
                        </div>

                        <div class="relative" @click.away="isPoDropdownOpen = false">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 shrink-0 text-xs font-medium">PO Number:</span>
                                <div class="flex items-center gap-1.5 justify-end">
                                    <input type="hidden" name="purchase_order_id" :value="selectedPoId">
                                    <input type="text"
                                           x-model="poSearchQuery"
                                           @focus="openPoDropdown()"
                                           @input="isPoDropdownOpen = true"
                                           @keydown.escape="isPoDropdownOpen = false"
                                           autocomplete="off"
                                           placeholder="Direct Inward (No PO)"
                                           style="width: 142px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                           class="crm-input text-left font-semibold text-slate-900 dark:text-white">
                                    <button type="button"
                                            @click="isPoDropdownOpen ? (isPoDropdownOpen = false) : openPoDropdown()"
                                            title="Search PO Number"
                                            style="height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 9px !important; font-size: 11px !important; font-weight: 600 !important; border-radius: 6px !important;"
                                            class="inline-flex items-center gap-1 border border-indigo-200 dark:border-indigo-800 bg-indigo-50/80 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 transition cursor-pointer shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                                        <span>Search</span>
                                    </button>
                                </div>
                            </div>

                            <div x-show="isPoDropdownOpen"
                                 x-cloak
                                 style="display: none;"
                                 class="absolute left-0 right-0 mt-1 z-50 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden">
                                <a href="{{ route('purchase-orders.create') }}"
                                   class="block w-full px-3.5 py-2.5 text-left text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50/90 dark:bg-slate-800 hover:bg-blue-100/80 dark:hover:bg-slate-700 border-b border-slate-200 dark:border-slate-700 transition">
                                    + Create New Purchase Order...
                                </a>
                                <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                    <button type="button"
                                            @mousedown.prevent="selectPo('')"
                                            :class="selectedPoId === '' ? 'bg-blue-50 dark:bg-slate-800 font-bold text-blue-700 dark:text-blue-300' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                            class="w-full px-3.5 py-2 text-left text-xs cursor-pointer transition"
                                            style="background-color: transparent; justify-content: flex-start !important;">
                                        Direct Inward (No PO)
                                    </button>
                                    <template x-for="po in filteredPurchaseOrders()" :key="po.id">
                                        <button type="button"
                                                @mousedown.prevent="selectPo(po.id)"
                                                :class="String(selectedPoId) === String(po.id) ? 'bg-blue-50 dark:bg-slate-800 font-bold text-blue-700 dark:text-blue-300' : 'text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                                class="w-full px-3.5 py-2 text-left text-xs cursor-pointer transition flex items-center justify-between gap-2"
                                                style="background-color: transparent; justify-content: flex-start !important;">
                                            <span class="truncate" x-text="po.po_number + ' — ' + po.supplier_name"></span>
                                        </button>
                                    </template>
                                    <template x-if="filteredPurchaseOrders().length === 0">
                                        <div class="px-3.5 py-3 text-xs text-slate-500 text-center">No matching PO found.</div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">DC No:</span>
                            <input type="text" name="delivery_note_no" value="{{ old('delivery_note_no') }}" placeholder="None"
                                   style="width: 214px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="crm-input text-left font-mono font-semibold text-slate-900 dark:text-white">
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Received Date: <span class="text-rose-500">*</span></span>
                            <input type="date" name="received_date" value="{{ old('received_date', date('Y-m-d')) }}" required
                                   style="width: 214px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="crm-input text-left font-medium text-slate-900 dark:text-white">
                        </div>
                    </div>
                </div>

                {{-- Card 2: Supplier Details --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Supplier Details <span class="text-rose-500">*</span></div>
                        <button type="button"
                                @click="$dispatch('open-modal', 'add-supplier')"
                                class="text-[11px] font-semibold hover:underline cursor-pointer"
                                style="color: var(--link-color, #2563eb); background: none; border: none; padding: 0; height: auto !important; min-height: 0 !important;">
                            + Add Supplier
                        </button>
                    </div>

                    <div class="space-y-2 text-sm">
                        <div class="relative" @click.away="isSupplierDropdownOpen = false">
                            <input type="hidden" name="supplier_id" :value="selectedSupplierId">
                            <div class="flex items-center gap-1.5">
                                <input type="text"
                                       x-model="supplierSearchQuery"
                                       @focus="openSupplierDropdown()"
                                       @input="onSupplierInput()"
                                       @keydown.escape="isSupplierDropdownOpen = false"
                                       autocomplete="off"
                                       required
                                       placeholder="Search supplier (CRM or Google)..."
                                       style="height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 12px !important; border-radius: 6px !important;"
                                       class="crm-input w-full font-semibold text-slate-900 dark:text-white text-left">
                                <button type="button"
                                        @click="isSupplierDropdownOpen ? (isSupplierDropdownOpen = false) : openSupplierDropdown()"
                                        title="Search Supplier"
                                        style="height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 9px !important; font-size: 11px !important; font-weight: 600 !important; border-radius: 6px !important;"
                                        class="inline-flex items-center gap-1 border border-indigo-200 dark:border-indigo-800 bg-indigo-50/80 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 transition cursor-pointer shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                                    <span>Search</span>
                                </button>
                            </div>

                            <div x-show="isSupplierDropdownOpen"
                                 x-cloak
                                 style="display: none;"
                                 class="absolute left-0 right-0 mt-1 z-50 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden">
                                <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="sup in filteredSuppliers()" :key="'crm-' + sup.id">
                                        <button type="button"
                                                @mousedown.prevent="selectSupplier(sup)"
                                                :class="String(selectedSupplierId) === String(sup.id) ? 'bg-blue-50 dark:bg-slate-800 font-bold text-blue-700 dark:text-blue-300' : 'text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                                class="w-full px-3.5 py-2 text-left text-xs cursor-pointer transition flex flex-col items-start"
                                                style="background-color: transparent; justify-content: flex-start !important; align-items: flex-start !important;">
                                            <span class="truncate w-full" x-text="sup.company_name || sup.name"></span>
                                            <span x-show="sup.gst_number" class="text-[10px] text-slate-500 font-mono" x-text="'GSTIN: ' + sup.gst_number"></span>
                                        </button>
                                    </template>
                                    <template x-for="ext in externalSuppliers" :key="'ext-' + (ext.place_id || ext.name)">
                                        <button type="button"
                                                @mousedown.prevent="importExternalSupplier(ext)"
                                                class="w-full px-3.5 py-2 text-left text-xs cursor-pointer transition hover:bg-emerald-50 dark:hover:bg-slate-800/60 flex flex-col items-start"
                                                style="background-color: transparent; justify-content: flex-start !important; align-items: flex-start !important;">
                                            <span class="font-semibold text-emerald-700 dark:text-emerald-400 truncate w-full" x-text="ext.name + ' (Google / Live)'"></span>
                                            <span x-show="ext.address" class="text-[10px] text-slate-500 truncate w-full" x-text="ext.address"></span>
                                        </button>
                                    </template>
                                    <template x-if="filteredSuppliers().length === 0 && externalSuppliers.length === 0">
                                        <div class="px-3.5 py-3 text-xs text-slate-500 text-center">No matching supplier found.</div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="text-xs">
                            <span class="text-slate-500">GSTIN:</span>
                            <strong class="font-mono text-slate-900 dark:text-white" x-text="activeSupplier()?.gst_number || '—'"></strong>
                        </div>
                        <div class="text-xs text-slate-500 leading-snug" x-text="activeSupplier()?.address || 'Select a supplier to view address'"></div>
                    </div>
                </div>

                {{-- Card 3: Warehouse Verification --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Warehouse Verification</div>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Invoice No.:</span>
                            <input type="text" name="invoice_no" value="{{ old('invoice_no') }}" placeholder="e.g. 2026-27/009"
                                   style="width: 196px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="crm-input text-left font-mono font-semibold text-slate-900 dark:text-white">
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Invoice Date:</span>
                            <input type="date" name="invoice_date" value="{{ old('invoice_date') }}"
                                   style="width: 196px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="crm-input text-left font-medium text-slate-900 dark:text-white">
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Notes:</span>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Verification notes..."
                                   style="width: 196px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="crm-input text-left text-slate-900 dark:text-white">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Line Items Card (9-Column Unified Design) --}}
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h3 class="font-bold text-slate-900 dark:text-white !mb-0 !pb-0 !border-b-0">
                                Line Items (<span x-text="items.length"></span>)
                            </h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                GRN Mode: With Product Cost
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Search catalogue products or enter a custom specification.</p>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <div class="border border-slate-200 dark:border-slate-700 rounded-[10px] overflow-x-auto max-lg:border-0 max-lg:overflow-visible">
                        <table class="w-full border-collapse text-xs crm-line-cards-table" style="table-layout: fixed; min-width: 1000px;">
                            <colgroup>
                                <col style="width: 36px;">
                                <col>
                                <col style="width: 145px;">
                                <col style="width: 122px;">
                                <col style="width: 82px;">
                                <col style="width: 108px;">
                                <col style="width: 124px;">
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
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition align-top">
                                        <td class="crm-lc-index text-center font-semibold text-xs text-slate-500 dark:text-slate-400 px-2 py-3 border-r border-slate-200 dark:border-slate-700" style="width: 36px; min-width: 36px; max-width: 36px;">
                                            <span class="crm-line-card-badge" x-text="index + 1"></span>
                                            <span class="crm-line-card-title">Line item</span>
                                        </td>
                                        <td class="crm-lc-item min-w-[200px] px-2 py-2.5 relative">
                                            <label :for="`grnc-item-name-${index}`" class="crm-line-card-label">Item / Product</label>
                                            <input type="hidden" :name="`items[${index}][product_id]`" :value="item.product_id || ''">
                                            <div class="relative">
                                                <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                <input :id="`grnc-item-name-${index}`"
                                                       aria-label="Item / Product"
                                                       type="text"
                                                       :name="`items[${index}][item_name]`"
                                                       x-model="item.item_name"
                                                       @focus="onItemFocus(index, $event)"
                                                       @input="onItemInput(index, $event)"
                                                       @keydown.down.prevent="navigateDropdown(1)"
                                                       @keydown.up.prevent="navigateDropdown(-1)"
                                                       @keydown.enter.prevent="selectHighlighted(index)"
                                                       @keydown.escape="closeDropdown()"
                                                       autocomplete="off"
                                                       required
                                                       placeholder="Search camera, NVR, cable..."
                                                       class="item-name grn-item-name w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                                            </div>
                                        </td>
                                        <td class="crm-lc-desc px-2 py-2.5">
                                            <label :for="`grnc-item-sku-${index}`" class="crm-line-card-label">Serial Number</label>
                                            <input :id="`grnc-item-sku-${index}`"
                                                   aria-label="Serial Number"
                                                   type="text"
                                                   :name="`items[${index}][sku]`"
                                                   x-model="item.sku"
                                                   placeholder="Serial Number"
                                                   class="w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                                        </td>
                                        <td class="crm-lc-hsn px-1 py-2.5">
                                            <label :for="`grnc-item-hsn-${index}`" class="crm-line-card-label">HSN/SAC Code</label>
                                            <input :id="`grnc-item-hsn-${index}`"
                                                   aria-label="HSN/SAC Code"
                                                   type="text"
                                                   :name="`items[${index}][hsn_code]`"
                                                   x-model="item.hsn_code"
                                                   maxlength="8"
                                                   placeholder="85258900"
                                                   class="w-full min-w-0 max-w-full box-border h-9 px-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold text-center">
                                        </td>
                                        <td class="crm-lc-qty text-center px-1 py-2.5">
                                            <label :for="`grnc-item-qty-${index}`" class="crm-line-card-label">Qty</label>
                                            <input :id="`grnc-item-qty-${index}`"
                                                   aria-label="Qty"
                                                   type="number"
                                                   step="1"
                                                   min="1"
                                                   :name="`items[${index}][qty_received]`"
                                                   x-model.number="item.qty_received"
                                                   required
                                                   class="no-spinner w-full min-w-0 max-w-full box-border h-9 text-center px-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white font-mono">
                                        </td>
                                        <td class="crm-lc-unit px-2 py-2.5">
                                            <label :for="`grnc-item-unit-${index}`" class="crm-line-card-label">Unit</label>
                                            <select :id="`grnc-item-unit-${index}`"
                                                    aria-label="Unit"
                                                    :name="`items[${index}][unit]`"
                                                    x-model="item.unit"
                                                    data-searchable="false"
                                                    class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none">
                                                <option value="Nos">Nos</option>
                                                <option value="Mtr">Mtr</option>
                                                <option value="Box">Box</option>
                                                <option value="Set">Set</option>
                                                <option value="Job">Job</option>
                                            </select>
                                        </td>
                                        <td class="crm-lc-price px-2 py-2.5 text-right" style="white-space: nowrap;">
                                            <label :for="`grnc-item-price-${index}`" class="crm-line-card-label">Price (₹)</label>
                                            <input :id="`grnc-item-price-${index}`"
                                                   aria-label="Price (₹)"
                                                   type="number"
                                                   step="0.01"
                                                   min="0"
                                                   :name="`items[${index}][unit_cost]`"
                                                   x-model.number="item.unit_cost"
                                                   required
                                                   class="w-full min-w-0 max-w-full box-border h-9 text-right px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                        </td>
                                        <td class="crm-lc-gst px-1.5 py-2.5 text-right" style="white-space: nowrap;">
                                            <label :for="`grnc-item-gst-${index}`" class="crm-line-card-label">GST %</label>
                                            <select :id="`grnc-item-gst-${index}`"
                                                    aria-label="GST %"
                                                    :name="`items[${index}][tax_rate]`"
                                                    x-model.number="item.tax_rate"
                                                    data-searchable="false"
                                                    class="w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono px-2">
                                                <option value="0">0%</option>
                                                <option value="5">5%</option>
                                                <option value="12">12%</option>
                                                <option value="18">18%</option>
                                                <option value="28">28%</option>
                                            </select>
                                            <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap"
                                                 x-text="'₹' + formatNumber(((Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0)) * ((Number(item.tax_rate) || 0) / 100))"></div>
                                        </td>
                                        <td class="crm-lc-total text-right font-mono px-2 py-2.5" style="white-space: nowrap;">
                                            <span class="crm-line-card-base-hint" x-text="'Base ₹' + formatNumber((Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0)) + ' + ' + formatRate(item.tax_rate) + '% GST'"></span>
                                            <span class="crm-lc-subtotal-val font-bold text-xs text-slate-900 dark:text-white" x-text="'₹' + formatNumber((Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0))"></span>
                                        </td>
                                        <td class="crm-lc-action text-center px-1.5 py-2.5 pt-4">
                                            <button type="button"
                                                    @click="removeItem(index)"
                                                    aria-label="Remove line item"
                                                    title="Remove line item"
                                                    class="crm-remove-icon-btn inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[var(--danger-bg)] text-[var(--danger-text)] transition cursor-pointer">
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
                                    <td class="px-2 py-2.5 text-center font-mono" x-text="totalAcceptedQty()"></td>
                                    <td></td>
                                    <td></td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span class="font-mono font-extrabold" x-text="'₹ ' + formatNumber(grandTax())"></span>
                                    </td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span class="font-mono font-extrabold text-blue-600 dark:text-amber-400" x-text="'₹ ' + formatNumber(taxableSubtotal())"></span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-4 mb-4">
                        <button type="button"
                                @click="addItem()"
                                class="h-9 px-4 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-2xs transition cursor-pointer">
                            + Add Row
                        </button>
                    </div>

                    <div class="pt-4 pb-1 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4 flex-wrap">
                        <div class="flex items-center gap-3 flex-wrap">
                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.98] !text-white font-bold text-xs sm:text-sm inline-flex items-center gap-2 shadow-sm transition cursor-pointer"
                                    style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                                <svg class="w-4 h-4 !text-white" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span class="!text-white font-bold">Inward Stock &amp; Generate GRN</span>
                            </button>
                            <a href="{{ route('goods-receipts.index') }}" class="btn-secondary text-xs px-4 py-2.5">Cancel</a>
                        </div>
                    </div>

                    {{-- Order Amount in Words & Summary Card --}}
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 items-start text-xs">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/50 p-4 space-y-1">
                            <div class="font-bold text-slate-700 dark:text-slate-300 text-xs">Order Amount in Words</div>
                            <div class="font-semibold text-slate-900 dark:text-white text-sm" x-text="amountInWords(finalTotal())"></div>
                        </div>
                        <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/90 dark:border-slate-700/80 p-5 space-y-3">
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>Subtotal</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="'₹' + formatNumber(taxableSubtotal())"></span>
                            </div>
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>CGST@9%</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="'₹' + formatNumber(cgstAmount())"></span>
                            </div>
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>SGST@9%</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="'₹' + formatNumber(sgstAmount())"></span>
                            </div>
                            <div class="mt-2 flex justify-between items-center border-t border-slate-200 dark:border-slate-700 pt-3 text-sm font-extrabold text-slate-900 dark:text-white">
                                <span>Grand Total</span>
                                <span class="text-blue-600 dark:text-amber-400 font-mono text-xl font-black" x-text="'₹' + formatNumber(finalTotal())"></span>
                            </div>
                        </div>
                    </div>

                    {{-- HSN/SAC Tax Summary Table --}}
                    <div class="mt-4 overflow-x-auto border border-slate-300 dark:border-slate-700 rounded-lg">
                        <table class="w-full border-collapse text-xs text-slate-800 dark:text-slate-200">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/70 font-bold text-slate-900 dark:text-white border-b border-slate-300 dark:border-slate-700">
                                    <th rowspan="2" class="px-3 py-2 text-left border-r border-slate-300 dark:border-slate-700 align-middle">HSN/ SAC</th>
                                    <th rowspan="2" class="px-3 py-2 text-right border-r border-slate-300 dark:border-slate-700 align-middle">Taxable amount</th>
                                    <th colspan="2" class="px-3 py-1.5 text-center border-r border-b border-slate-300 dark:border-slate-700">CGST</th>
                                    <th colspan="2" class="px-3 py-1.5 text-center border-r border-b border-slate-300 dark:border-slate-700">SGST</th>
                                    <th rowspan="2" class="px-3 py-2 text-right align-middle">Total Tax Amount</th>
                                </tr>
                                <tr class="bg-slate-50 dark:bg-slate-800/70 font-bold text-slate-700 dark:text-slate-300 border-b border-slate-300 dark:border-slate-700">
                                    <th class="px-3 py-1.5 text-center border-r border-slate-300 dark:border-slate-700">Rate</th>
                                    <th class="px-3 py-1.5 text-right border-r border-slate-300 dark:border-slate-700">Amount</th>
                                    <th class="px-3 py-1.5 text-center border-r border-slate-300 dark:border-slate-700">Rate</th>
                                    <th class="px-3 py-1.5 text-right border-r border-slate-300 dark:border-slate-700">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                <template x-for="row in hsnSummary()" :key="row.hsn + '_' + row.rate">
                                    <tr>
                                        <td class="px-3 py-2 font-mono font-semibold border-r border-slate-200 dark:border-slate-700" x-text="row.hsn || '—'"></td>
                                        <td class="px-3 py-2 text-right font-mono border-r border-slate-200 dark:border-slate-700" x-text="'₹ ' + formatNumber(row.taxable)"></td>
                                        <td class="px-3 py-2 text-center font-mono border-r border-slate-200 dark:border-slate-700" x-text="formatRate(row.halfRate) + '%'"></td>
                                        <td class="px-3 py-2 text-right font-mono border-r border-slate-200 dark:border-slate-700" x-text="'₹ ' + formatNumber(row.cgst)"></td>
                                        <td class="px-3 py-2 text-center font-mono border-r border-slate-200 dark:border-slate-700" x-text="formatRate(row.halfRate) + '%'"></td>
                                        <td class="px-3 py-2 text-right font-mono border-r border-slate-200 dark:border-slate-700" x-text="'₹ ' + formatNumber(row.sgst)"></td>
                                        <td class="px-3 py-2 text-right font-mono font-bold" x-text="'₹ ' + formatNumber(row.totalTax)"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-t border-slate-300 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                                    <td class="px-3 py-2 text-center border-r border-slate-300 dark:border-slate-700">Total</td>
                                    <td class="px-3 py-2 text-right font-mono border-r border-slate-300 dark:border-slate-700" x-text="'₹ ' + formatNumber(taxableSubtotal())"></td>
                                    <td class="px-3 py-2 border-r border-slate-300 dark:border-slate-700"></td>
                                    <td class="px-3 py-2 text-right font-mono border-r border-slate-300 dark:border-slate-700" x-text="'₹ ' + formatNumber(cgstAmount())"></td>
                                    <td class="px-3 py-2 border-r border-slate-300 dark:border-slate-700"></td>
                                    <td class="px-3 py-2 text-right font-mono border-r border-slate-300 dark:border-slate-700" x-text="'₹ ' + formatNumber(sgstAmount())"></td>
                                    <td class="px-3 py-2 text-right font-mono" x-text="'₹ ' + formatNumber(grandTax())"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </form>

        {{-- Floating Dropdown for Product Catalog Autocomplete --}}
        <div id="grn-create-product-dropdown"
             x-show="isDropdownOpen"
             x-cloak
             class="fixed z-[99999] max-h-72 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-2xl divide-y divide-slate-100 dark:divide-slate-800/80"
             style="display: none;"
             @mousedown.stop>
            <div class="sticky top-0 z-10 w-full px-4 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                <button type="button"
                        @mousedown.prevent="openNewProductModal(activeItemIndex)"
                        class="text-left text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline transition cursor-pointer">
                    + Add New Product to Catalog
                </button>
                <button type="button"
                        @mousedown.prevent="lowStockOnly = !lowStockOnly; filterCatalog(currentSearchText)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer shrink-0"
                        :class="lowStockOnly ? 'bg-amber-600 text-white border-amber-700' : 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-300 border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-amber-950/50'">
                    Low Stock
                </button>
            </div>
            <template x-if="searchResults.length === 0">
                <div class="px-4 py-3.5 text-xs text-slate-500 dark:text-slate-400 text-center font-medium">
                    No catalogue product found for "<span class="text-slate-800 dark:text-slate-200 font-bold" x-text="currentSearchText"></span>". Enter custom specification manually.
                </div>
            </template>
            <template x-for="(prod, idx) in searchResults" :key="prod.id">
                <button type="button"
                        class="grn-prod-btn w-full px-4 py-3 text-left transition-colors flex items-start justify-between gap-3 cursor-pointer bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/80 border-l-4 group"
                        :class="highlightedIndex === idx ? 'bg-blue-50/90 dark:bg-slate-800 border-l-blue-600 dark:border-l-blue-400' : 'border-l-transparent'"
                        @mousedown.prevent="selectProduct(activeItemIndex, prod)"
                        @mouseenter="highlightedIndex = idx">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-xs text-slate-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors" x-text="prod.name"></div>
                        <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400" x-text="[prod.sku, prod.hsn_code ? 'HSN ' + prod.hsn_code : ''].filter(Boolean).join(' · ')"></div>
                    </div>
                    <div class="shrink-0 text-right flex flex-col items-end gap-1">
                        <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200/80 dark:border-emerald-800/50 shadow-2xs"
                              x-text="'₹' + formatNumber(prod.cost_price || prod.unit_price || 0)"></span>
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

        {{-- Quick Add Supplier Modal --}}
        <x-modal name="add-supplier" maxWidth="lg">
            <form class="p-6" x-data="grnNewSupplierForm(@js(route('suppliers.store')))" @submit.prevent="save($el)">
                @csrf
                <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Add New Supplier</h2>

                <template x-if="errorMessage">
                    <div class="mb-4 p-3 rounded border border-red-200 bg-red-50 text-red-600 text-xs" x-text="errorMessage"></div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div class="sm:col-span-2">
                        <label class="crm-label">Supplier / Company Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required class="crm-input">
                    </div>
                    <div>
                        <label class="crm-label">Phone</label>
                        <input type="text" name="phone" class="crm-input">
                    </div>
                    <div>
                        <label class="crm-label">GSTIN</label>
                        <input type="text" name="gst_number" class="crm-input font-mono uppercase">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="crm-label">Address</label>
                        <input type="text" name="address" class="crm-input">
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="$dispatch('close-modal', 'add-supplier')" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary" :disabled="saving">Save Supplier</button>
                </div>
            </form>
        </x-modal>
    </div>

    <script>
        function grnNewSupplierForm(url) {
            return {
                saving: false,
                errorMessage: '',
                async save(form) {
                    this.errorMessage = '';
                    if (!form.elements.name.value.trim()) {
                        this.errorMessage = 'Enter the supplier name.';
                        form.elements.name.focus();
                        return;
                    }
                    this.saving = true;
                    try {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: new FormData(form),
                        });
                        const data = await response.json().catch(() => ({}));
                        if (response.status === 201) {
                            this.$dispatch('supplier-added', data);
                            this.$dispatch('close-modal', 'add-supplier');
                            form.reset();
                        } else {
                            this.errorMessage = data.message || 'Could not save supplier.';
                        }
                    } catch (e) {
                        this.errorMessage = 'Network error while saving supplier.';
                    } finally {
                        this.saving = false;
                    }
                }
            };
        }

        function grnCreatorBuilder(products, initialItems, suppliers, purchaseOrders, initialPoId, initialSupplierId) {
            return {
                catalogProducts: products || [],
                suppliersList: suppliers || [],
                purchaseOrdersList: purchaseOrders || [],
                selectedPoId: initialPoId ? String(initialPoId) : '',
                selectedSupplierId: initialSupplierId ? String(initialSupplierId) : '',
                isPoDropdownOpen: false,
                poSearchQuery: '',
                isSupplierDropdownOpen: false,
                supplierSearchQuery: '',
                externalSuppliers: [],
                supplierAbortController: null,
                isDropdownOpen: false,
                roundOff: 0,
                advanceAmount: 0,
                searchResults: [],
                lowStockOnly: false,
                activeItemIndex: null,
                activeInputElement: null,
                highlightedIndex: -1,
                currentSearchText: '',
                searchAbortController: null,
                activeProductIndex: null,
                items: (initialItems && initialItems.length) ? initialItems : [
                    { product_id: '', item_name: '', sku: '', hsn_code: '', qty_received: 1, unit: 'Nos', unit_cost: 0, tax_rate: 18 }
                ],

                init() {
                    if (this.selectedPoId) {
                        const initPo = this.purchaseOrdersList.find(p => String(p.id) === String(this.selectedPoId));
                        if (initPo) this.poSearchQuery = `${initPo.po_number} — ${initPo.supplier_name}`;
                    }
                    if (this.selectedSupplierId) {
                        const initSup = this.activeSupplier();
                        if (initSup) this.supplierSearchQuery = initSup.company_name || initSup.name;
                    }
                    window.addEventListener('product-created-in-catalog', (e) => {
                        const newProd = e.detail;
                        if (!newProd || !newProd.id) return;

                        if (!this.catalogProducts.some(p => p.id == newProd.id)) {
                            this.catalogProducts.unshift(newProd);
                        }

                        if (this.activeProductIndex !== null && this.items[this.activeProductIndex]) {
                            this.selectProduct(this.activeProductIndex, newProd);
                        } else {
                            let targetIdx = this.items.findIndex(it => !it.product_id && !it.item_name);
                            if (targetIdx === -1) {
                                this.addItem();
                                targetIdx = this.items.length - 1;
                            }
                            this.selectProduct(targetIdx, newProd);
                        }
                        this.activeProductIndex = null;
                    });

                    const handleReposition = () => {
                        if (this.isDropdownOpen && this.activeInputElement) {
                            this.positionDropdown(this.activeInputElement);
                        }
                    };
                    window.addEventListener('scroll', handleReposition, true);
                    window.addEventListener('resize', handleReposition);

                    document.addEventListener('click', (e) => {
                        if (!e.target.closest('#grn-create-product-dropdown') && !e.target.closest('.grn-item-name')) {
                            this.closeDropdown();
                        }
                    });
                },

                activeSupplier() {
                    return this.suppliersList.find(s => String(s.id) === String(this.selectedSupplierId)) || null;
                },

                openPoDropdown() {
                    this.isPoDropdownOpen = true;
                    if (this.poSearchQuery === 'Direct Inward (No PO)') {
                        this.poSearchQuery = '';
                    }
                },

                filteredPurchaseOrders() {
                    const q = (this.poSearchQuery || '').toLowerCase().trim();
                    if (!q || q === 'direct inward (no po)') return this.purchaseOrdersList;
                    return this.purchaseOrdersList.filter(p =>
                        (p.po_number || '').toLowerCase().includes(q) ||
                        (p.supplier_name || '').toLowerCase().includes(q)
                    );
                },

                selectPo(poId) {
                    this.selectedPoId = poId ? String(poId) : '';
                    if (!this.selectedPoId) {
                        this.poSearchQuery = '';
                    } else {
                        const po = this.purchaseOrdersList.find(p => String(p.id) === String(this.selectedPoId));
                        this.poSearchQuery = po ? `${po.po_number} — ${po.supplier_name}` : '';
                    }
                    this.isPoDropdownOpen = false;
                    this.onPoChange();
                },

                openSupplierDropdown() {
                    this.isSupplierDropdownOpen = true;
                },

                onSupplierInput() {
                    this.isSupplierDropdownOpen = true;
                    this.selectedSupplierId = '';
                    const q = (this.supplierSearchQuery || '').trim();
                    if (q.length < 2) {
                        this.externalSuppliers = [];
                        return;
                    }
                    if (this.supplierAbortController) this.supplierAbortController.abort();
                    this.supplierAbortController = new AbortController();
                    fetch(`{{ route('suppliers.external-search') }}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: this.supplierAbortController.signal
                    }).then(r => r.ok ? r.json() : []).then(data => {
                        this.externalSuppliers = Array.isArray(data) ? data : (data.results || []);
                    }).catch(() => {});
                },

                filteredSuppliers() {
                    const q = (this.supplierSearchQuery || '').toLowerCase().trim();
                    if (!q) return this.suppliersList;
                    return this.suppliersList.filter(s =>
                        (s.company_name || '').toLowerCase().includes(q) ||
                        (s.name || '').toLowerCase().includes(q) ||
                        (s.gst_number || '').toLowerCase().includes(q)
                    );
                },

                selectSupplier(sup) {
                    this.selectedSupplierId = String(sup.id);
                    this.supplierSearchQuery = sup.company_name || sup.name;
                    this.isSupplierDropdownOpen = false;
                },

                async importExternalSupplier(ext) {
                    try {
                        const res = await fetch(@json(route('suppliers.import-external')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify(ext)
                        });
                        const data = await res.json();
                        if (data && data.supplier) {
                            this.supplierImported(data);
                            this.supplierSearchQuery = data.supplier.company_name || data.supplier.name;
                            this.isSupplierDropdownOpen = false;
                        }
                    } catch (e) {}
                },

                onPoChange() {
                    const po = this.purchaseOrdersList.find(p => String(p.id) === String(this.selectedPoId));
                    if (!po) return;
                    if (po.supplier_id) {
                        this.selectedSupplierId = String(po.supplier_id);
                        const sup = this.activeSupplier();
                        if (sup) this.supplierSearchQuery = sup.company_name || sup.name;
                    }
                    if (po.items && po.items.length > 0) {
                        this.items = po.items.map(it => ({ ...it }));
                    }
                },

                supplierImported(detail) {
                    if (!detail || !detail.supplier) return;
                    const sup = detail.supplier;
                    if (!this.suppliersList.some(s => String(s.id) === String(sup.id))) {
                        this.suppliersList.push({
                            id: sup.id,
                            name: sup.name,
                            company_name: sup.company_name,
                            gst_number: sup.gst_number || '',
                            address: sup.address || '',
                        });
                    }
                    this.selectedSupplierId = String(sup.id);
                },

                supplierAdded(supplier) {
                    this.selectedSupplierId = String(supplier.id);
                    this.supplierSearchQuery = supplier.company_name || supplier.name;
                    this.suppliersList.push({
                        id: supplier.id,
                        name: supplier.name,
                        company_name: supplier.company_name,
                        gst_number: supplier.gst_number || '',
                        address: supplier.address || '',
                    });
                },

                addItem() {
                    this.items.push({ product_id: '', item_name: '', sku: '', hsn_code: '', qty_received: 1, unit: 'Nos', unit_cost: 0, tax_rate: 18 });
                },

                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },

                onItemFocus(index, event) {
                    this.activeItemIndex = index;
                    this.activeInputElement = event.target;
                    this.currentSearchText = (this.items[index]?.item_name || '').trim();
                    this.filterCatalog(this.currentSearchText);
                    this.positionDropdown(event.target);
                    this.isDropdownOpen = true;
                    this.highlightedIndex = -1;
                },

                onItemInput(index, event) {
                    this.activeItemIndex = index;
                    this.activeInputElement = event.target;
                    this.currentSearchText = (event.target.value || '').trim();
                    this.items[index].product_id = '';
                    this.filterCatalog(this.currentSearchText);
                    this.positionDropdown(event.target);
                    this.isDropdownOpen = true;
                    this.highlightedIndex = -1;
                },

                async filterCatalog(query) {
                    const q = (query || '').toLowerCase().trim();
                    const isLowStock = (p) => Number(p.stock_quantity ?? 0) <= Number(p.min_stock_alert ?? 5);
                    if (!q) {
                        const base = this.lowStockOnly ? this.catalogProducts.filter(isLowStock) : this.catalogProducts;
                        this.searchResults = base.slice(0, this.lowStockOnly ? 25 : 10);
                        return;
                    }

                    this.searchResults = this.catalogProducts.filter(p => {
                        if (this.lowStockOnly && !isLowStock(p)) return false;
                        return (p.name || '').toLowerCase().includes(q)
                            || (p.sku || '').toLowerCase().includes(q)
                            || (p.hsn_code || '').toLowerCase().includes(q);
                    }).slice(0, 12);

                    if (this.searchAbortController) this.searchAbortController.abort();
                    this.searchAbortController = new AbortController();

                    try {
                        const res = await fetch(`{{ route('products.search') }}?q=${encodeURIComponent(q)}${this.lowStockOnly ? '&low_stock=1' : ''}`, {
                            headers: { 'Accept': 'application/json' },
                            signal: this.searchAbortController.signal
                        });
                        if (res.ok) {
                            const remote = await res.json();
                            if (Array.isArray(remote) && remote.length > 0) {
                                const ids = new Set(this.searchResults.map(p => p.id));
                                remote.forEach(rp => {
                                    if (!ids.has(rp.id)) {
                                        this.searchResults.push(rp);
                                        ids.add(rp.id);
                                        if (!this.catalogProducts.some(cp => cp.id == rp.id)) {
                                            this.catalogProducts.push(rp);
                                        }
                                    }
                                });
                            }
                        }
                    } catch (e) {}
                },

                positionDropdown(input) {
                    if (!input) return;
                    const dropdown = document.getElementById('grn-create-product-dropdown');
                    if (!dropdown) return;
                    const rect = input.getBoundingClientRect();
                    const availableWidth = Math.max(0, window.innerWidth - 32);
                    const targetWidth = Math.min(Math.max(rect.width, 440), availableWidth);
                    dropdown.style.top = `${rect.bottom + 4}px`;
                    dropdown.style.bottom = 'auto';
                    let left = rect.left;
                    if (left + targetWidth > window.innerWidth - 16) {
                        left = window.innerWidth - targetWidth - 16;
                    }
                    dropdown.style.left = `${Math.max(16, left)}px`;
                    dropdown.style.width = `${targetWidth}px`;
                },

                selectProduct(index, prod) {
                    if (index === null || !this.items[index] || !prod) return;
                    this.items[index].product_id = prod.id;
                    this.items[index].item_name = prod.name;
                    this.items[index].sku = prod.sku || '';
                    this.items[index].hsn_code = prod.hsn_code || '';
                    this.items[index].unit = prod.unit || 'Nos';
                    this.items[index].unit_cost = parseFloat(prod.cost_price || prod.unit_price) || 0;
                    this.items[index].tax_rate = parseFloat(prod.tax_rate) > 0 ? parseFloat(prod.tax_rate) : 18;
                    if (!this.items[index].qty_received || this.items[index].qty_received < 1) {
                        this.items[index].qty_received = 1;
                    }
                    this.closeDropdown();
                },

                navigateDropdown(step) {
                    if (!this.isDropdownOpen || this.searchResults.length === 0) return;
                    this.highlightedIndex += step;
                    if (this.highlightedIndex < 0) this.highlightedIndex = this.searchResults.length - 1;
                    if (this.highlightedIndex >= this.searchResults.length) this.highlightedIndex = 0;
                },

                selectHighlighted(index) {
                    if (this.isDropdownOpen && this.highlightedIndex >= 0 && this.searchResults[this.highlightedIndex]) {
                        this.selectProduct(index, this.searchResults[this.highlightedIndex]);
                    }
                },

                closeDropdown() {
                    this.isDropdownOpen = false;
                    this.highlightedIndex = -1;
                    this.activeInputElement = null;
                },

                openNewProductModal(index = null) {
                    this.activeProductIndex = index;
                    const prefill = (index !== null && this.items[index]?.item_name) ? this.items[index].item_name : '';
                    this.closeDropdown();
                    if (typeof window.openQuickAddProductModal === 'function') {
                        window.openQuickAddProductModal({ prefillName: prefill });
                    } else {
                        window.dispatchEvent(new CustomEvent('open-quick-product-modal', { detail: { prefillName: prefill } }));
                    }
                },

                lineTotal(item) {
                    const base = (Number(item.qty_received) || 0) * (Number(item.unit_cost) || 0);
                    return base * (1 + ((Number(item.tax_rate) || 0) / 100));
                },

                totalAcceptedQty() {
                    return this.items.reduce((sum, it) => sum + (parseInt(it.qty_received) || 0), 0);
                },

                grandTax() {
                    return this.items.reduce((sum, it) => {
                        const base = (Number(it.qty_received) || 0) * (Number(it.unit_cost) || 0);
                        return sum + (base * ((Number(it.tax_rate) || 0) / 100));
                    }, 0);
                },

                grandTotal() {
                    return this.items.reduce((sum, it) => sum + this.lineTotal(it), 0);
                },

                taxableSubtotal() {
                    return this.items.reduce((sum, it) => sum + ((Number(it.qty_received) || 0) * (Number(it.unit_cost) || 0)), 0);
                },

                finalTotal() {
                    return Math.floor(Math.max(0, this.grandTotal()) + 0.5);
                },

                balanceDue() {
                    return Math.max(0, this.finalTotal() - (parseFloat(this.advanceAmount) || 0));
                },

                cgstAmount() {
                    return Math.round((this.grandTax() / 2) * 100) / 100;
                },

                sgstAmount() {
                    return Math.round((this.grandTax() - this.cgstAmount()) * 100) / 100;
                },

                hsnSummary() {
                    const groups = {};
                    this.items.forEach(it => {
                        const hsn = (it.hsn_code || '').trim() || '—';
                        const rate = parseFloat(it.tax_rate) || 0;
                        const key = hsn + '_' + rate;
                        if (!groups[key]) {
                            groups[key] = { hsn, rate, halfRate: rate / 2, taxable: 0, cgst: 0, sgst: 0, totalTax: 0 };
                        }
                        const line = (Number(it.qty_received) || 0) * (Number(it.unit_cost) || 0);
                        const tax = line * (rate / 100);
                        const cgst = Math.round((tax / 2) * 100) / 100;
                        const sgst = Math.round((tax - cgst) * 100) / 100;
                        groups[key].taxable += line;
                        groups[key].cgst += cgst;
                        groups[key].sgst += sgst;
                        groups[key].totalTax += (cgst + sgst);
                    });
                    return Object.values(groups);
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

                formatRate(val) {
                    const n = parseFloat(val) || 0;
                    return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.?0+$/, '');
                },

                formatNumber(val) {
                    return (parseFloat(val) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            };
        }

        async function openGrnDraftPreview() {
            const form = document.getElementById('grn-create-form');
            const modal = document.getElementById('grnDraftPreviewModal');
            const frame = document.getElementById('grn-draft-preview-iframe');
            const loader = document.getElementById('grn-draft-preview-loading');
            if (!form || !modal || !frame) return;

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (loader) loader.classList.remove('hidden');
            frame.classList.add('opacity-0');

            try {
                const formData = new FormData(form);
                const res = await fetch(@js(route('goods-receipts.preview-draft')), {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || formData.get('_token') || '',
                    },
                    body: formData,
                });

                if (!res.ok) {
                    throw new Error('Failed to load GRN preview.');
                }

                const html = await res.text();
                frame.srcdoc = html;
                frame.onload = function () {
                    try {
                        const doc = frame.contentDocument || frame.contentWindow?.document;
                        if (doc && doc.body) {
                            const h = Math.max(doc.documentElement.scrollHeight || 0, doc.body.scrollHeight || 0);
                            if (h > 400) {
                                frame.style.height = (h + 24) + 'px';
                            }
                        }
                    } catch (e) {}
                    if (loader) loader.classList.add('hidden');
                    frame.classList.remove('opacity-0');
                };
            } catch (err) {
                if (loader) loader.classList.add('hidden');
                frame.classList.remove('opacity-0');
                frame.srcdoc = '<div style="padding:24px;font-family:sans-serif;color:#b91c1c;">Unable to generate GRN preview. Please check your entries and try again.</div>';
            }
        }

        function closeGrnDraftPreview() {
            const modal = document.getElementById('grnDraftPreviewModal');
            if (!modal) return;
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function printGrnDraftPreview() {
            const frame = document.getElementById('grn-draft-preview-iframe');
            if (frame && frame.contentWindow) {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            }
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeGrnDraftPreview();
            }
        });
    </script>

    {{-- In-Page Draft GRN Preview Modal --}}
    <div id="grnDraftPreviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4" onclick="if (event.target === this) closeGrnDraftPreview()">
        <div class="bg-white dark:bg-slate-900 w-full max-w-5xl rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col max-h-[92vh]">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50 dark:bg-slate-800/70">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">GRN Draft Preview</h3>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button"
                            onclick="printGrnDraftPreview()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-white transition shadow-xs cursor-pointer"
                            style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print</span>
                    </button>
                    <button type="button"
                            onclick="closeGrnDraftPreview()"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
            <div class="relative flex-1 overflow-y-auto bg-slate-200/80 dark:bg-slate-950 p-3 sm:p-6 flex justify-center">
                <div id="grn-draft-preview-loading" class="hidden absolute inset-0 flex items-center justify-center bg-slate-200/70 dark:bg-slate-950/70 z-10 text-xs font-semibold text-slate-700 dark:text-slate-200">
                    Generating GRN preview...
                </div>
                <iframe id="grn-draft-preview-iframe"
                        title="GRN Draft Preview"
                        scrolling="no"
                        style="height: 1123px;"
                        class="w-full max-w-[820px] bg-white shadow-xl border border-slate-300 rounded-sm overflow-hidden transition-opacity duration-150"></iframe>
            </div>
        </div>
    </div>
</x-app-layout>
