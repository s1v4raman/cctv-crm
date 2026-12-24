<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Create Purchase Order</h2>
    </x-slot>

    <div class="py-4" x-data="purchaseOrderBuilder(@js($products), @js(old('items')), @js($suppliers), @js(old('supplier_id', $selectedSupplierId)))" @supplier-added="supplierAdded($event.detail)">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <a href="{{ route('purchase-orders.index') }}" class="back-link">&larr; Back</a>

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-[4px] bg-red-50 border border-red-200 text-[#dc2626] text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('purchase-orders.store') }}">
                @csrf

                {{-- Supplier & Procurement Schedule --}}
                <div class="crm-section mb-4">
                    <h3>Supplier & Order Details</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                        <div class="relative" @click.away="isSupplierDropdownOpen = false">
                            <div class="flex flex-wrap items-center justify-between gap-x-2">
                                <label for="po-supplier-input" class="crm-label whitespace-nowrap">Select Supplier <span class="required-marker">*</span></label>
                                <button type="button" @click="$dispatch('open-modal', 'add-supplier')" class="mb-[0.45rem] inline-flex items-center gap-1 whitespace-nowrap text-xs font-semibold hover:underline cursor-pointer" style="color: var(--link-color); background: none; border: none; padding: 0;">
                                    Add new supplier
                                </button>
                            </div>
                            <input type="hidden" name="supplier_id" :value="selectedSupplierId">
                            <div class="relative">
                                <input id="po-supplier-input"
                                       type="text"
                                       x-model="supplierSearchQuery"
                                       @focus="isSupplierDropdownOpen = true"
                                       @input="onSupplierInput()"
                                       @keydown.escape="isSupplierDropdownOpen = false"
                                       autocomplete="off"
                                       required
                                       placeholder="-- Choose Hardware Supplier -- Type to search CRM or Google..."
                                       style="padding-right: 28px !important;"
                                       class="crm-input w-full text-xs text-left">
                                <button type="button"
                                        @click="isSupplierDropdownOpen = !isSupplierDropdownOpen"
                                        tabindex="-1"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                                        style="background: none !important; border: none !important; padding: 2px !important; height: auto !important; min-height: 0 !important;">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            </div>

                            <div x-show="isSupplierDropdownOpen"
                                 x-cloak
                                 style="display: none;"
                                 class="absolute left-0 right-0 mt-1 z-50 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden">
                                <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="sup in filteredSuppliers()" :key="'crm-' + sup.id">
                                        <button type="button"
                                                @mousedown.prevent="chooseSupplier(sup)"
                                                :class="String(selectedSupplierId) === String(sup.id) ? 'bg-blue-50 dark:bg-slate-800 font-bold text-blue-700 dark:text-blue-300' : 'text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                                class="w-full px-3.5 py-2 text-left text-xs cursor-pointer transition flex flex-col items-start"
                                                style="background-color: transparent; justify-content: flex-start !important; align-items: flex-start !important;">
                                            <span class="truncate w-full" x-text="sup.name + (sup.company_name ? ' (' + sup.company_name + ')' : '')"></span>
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

                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Type in the box above to search CRM or Google / Live Directory suppliers.</p>
                            <p x-show="supplierNote" x-text="supplierNote" x-cloak role="status" class="mt-1 text-xs font-semibold text-emerald-600"></p>
                            @error('supplier_id') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Order Date <span class="required-marker">*</span></label>
                            <input aria-label="Order Date" type="date" name="order_date" value="{{ old('order_date', now()->format('Y-m-d')) }}" required class="crm-input">
                            @error('order_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Expected Delivery Date</label>
                            <input aria-label="Expected Delivery Date" type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', now()->addDays(5)->format('Y-m-d')) }}" class="crm-input">
                            @error('expected_delivery_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="crm-label">Due Date</label>
                            <input aria-label="Due Date" type="date" name="due_date" value="{{ old('due_date', now()->format('Y-m-d')) }}" class="crm-input">
                            @error('due_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="crm-label">Place of supply</label>
                            <input aria-label="Place of supply" type="text" name="place_of_supply" value="{{ old('place_of_supply', '33-Tamil Nadu') }}" placeholder="e.g. 33-Tamil Nadu" class="crm-input">
                            @error('place_of_supply') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="crm-label">Initial PO Status</label>
                            <select aria-label="Initial PO Status" name="status" class="crm-select">
                                <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft (Default - Requires Approval)</option>
                                @if(auth()->user()->isAdmin())
                                    <option value="approved" @selected(old('status') === 'approved')>Approved (Admin Override)</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="crm-label">Procurement / Delivery Notes</label>
                            <input aria-label="Procurement / Delivery Notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Delivery to Central Warehouse" class="crm-input">
                        </div>
                    </div>
                </div>

                {{-- Line Items --}}
                <div class="crm-section mb-4">
                    <div class="pb-3 mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;" class="text-base font-bold text-slate-900 dark:text-white">
                                    Line Items (<span x-text="items.length"></span>)
                                </h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    Purchase Mode: With Product Cost
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Search catalogue products or enter a custom specification.</p>
                        </div>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-700 rounded-[10px] overflow-x-auto lg:overflow-x-auto mb-3 max-lg:border-0 max-lg:overflow-visible">
                        <table class="w-full border-collapse text-xs crm-line-cards-table" style="table-layout: fixed; min-width: 1000px;">
                            <colgroup>
                                <col style="width: 36px;">
                                <col>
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
                                        <td class="crm-lc-index text-center font-semibold text-xs text-slate-500 dark:text-slate-400 px-2 py-3 border-r border-slate-200 dark:border-slate-700" style="width: 36px; min-width: 36px; max-width: 36px;">
                                            <span class="crm-line-card-badge" x-text="index + 1"></span>
                                            <span class="crm-line-card-title">Line item</span>
                                        </td>
                                        <td class="crm-lc-item px-2 py-2.5 relative">
                                            <label :for="`po-item-name-${index}`" class="crm-line-card-label">Item / Product</label>
                                            <input type="hidden" :name="`items[${index}][product_id]`" x-model="item.product_id">
                                            <div class="relative">
                                                <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                <input :id="`po-item-name-${index}`"
                                                       aria-label="Item / Product"
                                                       type="text"
                                                       :name="`items[${index}][item_name]`"
                                                       x-model="item.item_name"
                                                       @input="onItemInput(index, $event)"
                                                       @focus="onItemFocus(index, $event)"
                                                       @keydown.down.prevent="navigateDropdown(1)"
                                                       @keydown.up.prevent="navigateDropdown(-1)"
                                                       @keydown.enter.prevent="selectHighlighted(index)"
                                                       @keydown.escape="closeDropdown()"
                                                       required
                                                       autocomplete="off"
                                                       placeholder="Search camera, NVR, cable..."
                                                       class="item-name item-name-input block w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2.5 shadow-2xs focus:border-blue-500 focus:outline-none placeholder-slate-400">
                                            </div>
                                            <input aria-label="Serial Number"
                                                   type="text"
                                                   :name="`items[${index}][sku]`"
                                                   x-model="item.sku"
                                                   placeholder="Serial Number"
                                                   class="mt-1.5 block w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 text-xs px-2.5 shadow-2xs focus:border-blue-500 focus:outline-none placeholder-slate-400">

                                            {{-- Automated Preferred Supplier & Category Suggestions --}}
                                            <template x-if="detectCategory(item.item_name, item.category)">
                                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700"
                                                          x-text="detectCategory(item.item_name, item.category)"></span>

                                                    <template x-if="getSuggestedSuppliersForItem(item).length > 0">
                                                        <div class="flex flex-wrap items-center gap-1">
                                                            <span class="text-[10px] font-semibold text-slate-500">Suppliers:</span>
                                                            <template x-for="s in getSuggestedSuppliersForItem(item)" :key="s.id">
                                                                <button type="button"
                                                                        @click="selectSupplier(s.id)"
                                                                        class="px-2 py-0.5 rounded text-[10px] font-semibold transition cursor-pointer"
                                                                        :class="String(selectedSupplierId) === String(s.id)
                                                                            ? 'bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-700'
                                                                            : 'bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800'"
                                                                        :title="s.phone ? 'Phone: ' + s.phone : 'Click to select this supplier'">
                                                                    <span x-text="s.name"></span>
                                                                    <span x-show="String(selectedSupplierId) === String(s.id)" class="ml-0.5 text-emerald-700 dark:text-emerald-300 font-bold">(Active)</span>
                                                                </button>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <template x-if="getSuggestedSuppliersForItem(item).length === 0">
                                                        <span class="text-[10px] text-slate-400 italic">No supplier tagged with this category</span>
                                                    </template>
                                                </div>
                                            </template>
                                        </td>
                                        <td class="crm-lc-hsn px-1 py-2.5">
                                            <label :for="`po-item-hsn-${index}`" class="crm-line-card-label">HSN/SAC Code</label>
                                            <input :id="`po-item-hsn-${index}`"
                                                   aria-label="HSN/SAC Code"
                                                   type="text"
                                                   maxlength="8"
                                                   :name="`items[${index}][hsn_code]`"
                                                   x-model="item.hsn_code"
                                                   @input="item.hsn_code = ($event.target.value || '').replace(/[^0-9]/g, '').slice(0, 8)"
                                                   placeholder="85258900"
                                                   class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-1.5 shadow-2xs focus:border-blue-500 focus:outline-none font-mono text-center">
                                        </td>
                                        <td class="crm-lc-qty px-1 py-2.5 text-center">
                                            <label :for="`po-item-qty-${index}`" class="crm-line-card-label">Qty</label>
                                            <input :id="`po-item-qty-${index}`"
                                                   aria-label="Qty"
                                                   type="number"
                                                   min="1"
                                                   :name="`items[${index}][quantity_ordered]`"
                                                   x-model.number="item.quantity_ordered"
                                                   @input="syncRoundOff()"
                                                   required
                                                   class="no-spinner w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-1 shadow-2xs focus:border-blue-500 focus:outline-none font-mono text-center">
                                        </td>
                                        <td class="crm-lc-unit px-2 py-2.5">
                                            <label :for="`po-item-unit-${index}`" class="crm-line-card-label">Unit</label>
                                            <select :id="`po-item-unit-${index}`"
                                                    aria-label="Unit"
                                                    :name="`items[${index}][unit]`"
                                                    x-model="item.unit"
                                                    data-searchable="false"
                                                    class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none">
                                                <option value="Nos">Nos</option>
                                                <option value="Mtr">Mtr</option>
                                                <option value="Box">Box</option>
                                                <option value="Set">Set</option>
                                                <option value="Job">Job</option>
                                            </select>
                                        </td>
                                        <td class="crm-lc-price px-2 py-2.5 text-right">
                                            <label :for="`po-item-price-${index}`" class="crm-line-card-label">Price (₹)</label>
                                            <input type="hidden" :name="`items[${index}][rate_incl_tax]`" :value="item.rate_incl_tax || ''">
                                            <input :id="`po-item-price-${index}`"
                                                   aria-label="Price (₹)"
                                                   type="number"
                                                   step="0.01"
                                                   min="0"
                                                   :name="`items[${index}][unit_cost]`"
                                                   x-model.number="item.unit_cost"
                                                   @input="onUnitCostInput(index)"
                                                   required
                                                   placeholder="0"
                                                   class="w-full min-w-0 max-w-full box-border h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2.5 shadow-2xs focus:border-blue-500 focus:outline-none font-mono text-right [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                        </td>
                                        <td class="crm-lc-gst px-1.5 py-2.5 text-right">
                                            <label :for="`po-item-gst-${index}`" class="crm-line-card-label">GST %</label>
                                            <select :id="`po-item-gst-${index}`"
                                                    aria-label="GST %"
                                                    :name="`items[${index}][tax_rate]`"
                                                    x-model.number="item.tax_rate"
                                                    @change="onTaxRateInput(index)"
                                                    data-searchable="false"
                                                    class="w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 shadow-2xs focus:border-blue-500 focus:outline-none font-mono">
                                                <option value="0">0%</option>
                                                <option value="5">5%</option>
                                                <option value="12">12%</option>
                                                <option value="18">18%</option>
                                                <option value="28">28%</option>
                                            </select>
                                            <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap"
                                                 x-text="'₹' + formatNumber(((Number(item.quantity_ordered) || 0) * (Number(item.unit_cost) || 0)) * ((Number(item.tax_rate ?? taxPercent) || 0) / 100))"></div>
                                        </td>
                                        <td class="crm-lc-total px-2 py-2.5 text-right whitespace-nowrap">
                                            <span class="crm-line-card-base-hint">Base ₹<span x-text="formatNumber((Number(item.quantity_ordered) || 0) * (Number(item.unit_cost) || 0))"></span> + <span x-text="formatRate(item.tax_rate ?? taxPercent)"></span>% GST</span>
                                            <span class="crm-lc-subtotal-val font-bold text-xs text-slate-900 dark:text-slate-100 font-mono">
                                                ₹<span x-text="formatNumber((Number(item.quantity_ordered) || 0) * (Number(item.unit_cost) || 0))"></span>
                                            </span>
                                        </td>
                                        <td class="crm-lc-action px-2 py-2.5 text-center pt-4">
                                            <button type="button"
                                                    @click="removeItem(index)"
                                                    class="crm-remove-icon-btn inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[var(--danger-bg)] text-[var(--danger-text)] transition cursor-pointer"
                                                    title="Remove line item"
                                                    aria-label="Remove line item">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="max-lg:hidden">
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-700 font-bold text-xs text-slate-900 dark:text-slate-100">
                                    <td class="px-2 py-2.5 text-center border-r border-slate-200 dark:border-slate-700"></td>
                                    <td class="px-2.5 py-2.5">Total</td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5 text-center font-mono" x-text="totalQty()"></td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span class="font-mono font-extrabold">₹ <span x-text="formatNumber(taxAmount())"></span></span>
                                    </td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span class="font-mono font-extrabold text-blue-600 dark:text-amber-400">₹ <span x-text="formatNumber(subtotal())"></span></span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div>
                        <button type="button"
                                @click="addItem()"
                                class="h-9 px-4 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-2xs transition cursor-pointer">
                            Add Row
                        </button>
                    </div>

                    {{-- Financials Summary Box (Matching PO Format) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-4 border-t border-[#ddd] dark:border-slate-800 items-start">
                        <div class="space-y-4">
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/50 p-3.5 text-xs space-y-1.5">
                                <div class="font-bold text-slate-700 dark:text-slate-200 text-xs">Order Amount in Words</div>
                                <div class="font-semibold text-slate-900 dark:text-white text-sm" x-text="amountInWords(grandTotal())"></div>
                            </div>

                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 p-3.5 text-xs space-y-1.5">
                                <label class="crm-label mb-1">Terms and conditions</label>
                                <textarea name="terms_and_conditions" rows="2" class="crm-input text-xs" placeholder="Thanks for doing business with us!">{{ old('terms_and_conditions', 'Thanks for doing business with us!') }}</textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="crm-label">Default GST Tax (%)</label>
                                    <input aria-label="Default GST Tax (%)" type="number" step="0.01" min="0" max="100" name="tax_percent" x-model.number="taxPercent" class="crm-input" placeholder="e.g. 18">
                                </div>
                                <div>
                                    <label class="crm-label">Shipping / Freight (₹)</label>
                                    <input aria-label="Shipping / Freight (₹)" type="number" step="0.01" min="0" name="shipping_cost" x-model.number="shippingCost" @input="syncRoundOff()" class="crm-input" placeholder="e.g. 0">
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="crm-section" style="background: #f8fafc; margin-bottom: 0;">
                                <div class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Amounts</div>
                                <div class="flex justify-between py-1.5 text-sm text-gray-700">
                                    <span>Subtotal</span>
                                    <span class="font-bold text-gray-900 font-mono">₹ <span x-text="formatNumber(subtotal())"></span></span>
                                </div>
                                <div class="flex justify-between py-1.5 text-sm text-gray-700">
                                    <span x-text="'CGST@' + formatRate((Number(taxPercent) || 18) / 2) + '%'">CGST@9%</span>
                                    <span class="font-bold text-gray-900 font-mono">₹ <span x-text="formatNumber(cgstAmount())"></span></span>
                                </div>
                                <div class="flex justify-between py-1.5 text-sm text-gray-700">
                                    <span x-text="'SGST@' + formatRate((Number(taxPercent) || 18) / 2) + '%'">SGST@9%</span>
                                    <span class="font-bold text-gray-900 font-mono">₹ <span x-text="formatNumber(sgstAmount())"></span></span>
                                </div>
                                <div class="flex justify-between items-center py-1.5 text-sm text-gray-700 gap-2">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" x-model="autoRoundOff" @change="syncRoundOff()" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span>Round off</span>
                                    </label>
                                    <input type="number" step="0.01" min="-10" max="10" name="round_off" x-model.number="roundOff" class="w-28 text-right rounded border border-slate-300 bg-white px-2 py-1 text-xs font-mono">
                                </div>
                                <div class="flex justify-between py-2 text-base font-bold text-gray-900 border-t border-[#ddd] mt-1">
                                    <span>Total</span>
                                    <span class="font-mono">₹ <span x-text="formatNumber(grandTotal())"></span></span>
                                </div>
                                <div class="flex justify-between items-center py-1.5 text-sm text-gray-700 gap-2">
                                    <span>Advance</span>
                                    <input aria-label="Advance" type="number" step="0.01" min="0" name="amount_paid" x-model.number="advanceAmount" placeholder="0.00" class="w-28 text-right rounded border border-slate-300 bg-white px-2 py-1 text-xs font-mono">
                                </div>
                                <div class="flex justify-between py-2 text-base font-bold text-blue-700 border-t border-[#ddd] mt-1">
                                    <span>Balance</span>
                                    <span class="font-mono">₹ <span x-text="formatNumber(balanceDue())"></span></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- HSN/SAC Tax Summary Table --}}
                    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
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
                                        <td class="text-right font-mono">₹ <span x-text="formatNumber(row.taxable)"></span></td>
                                        <td class="text-right font-mono" x-text="formatRate(row.halfRate) + '%'"></td>
                                        <td class="text-right font-mono">₹ <span x-text="formatNumber(row.cgst)"></span></td>
                                        <td class="text-right font-mono" x-text="formatRate(row.halfRate) + '%'"></td>
                                        <td class="text-right font-mono">₹ <span x-text="formatNumber(row.sgst)"></span></td>
                                        <td class="text-right font-mono font-bold">₹ <span x-text="formatNumber(row.totalTax)"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 font-bold">
                                    <td>Total</td>
                                    <td class="text-right font-mono">₹ <span x-text="formatNumber(subtotal())"></span></td>
                                    <td></td>
                                    <td class="text-right font-mono">₹ <span x-text="formatNumber(cgstAmount())"></span></td>
                                    <td></td>
                                    <td class="text-right font-mono">₹ <span x-text="formatNumber(sgstAmount())"></span></td>
                                    <td class="text-right font-mono">₹ <span x-text="formatNumber(taxAmount())"></span></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="{{ route('purchase-orders.index') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>

            {{-- Add a supplier without leaving the order; kept outside the order form so the two never mix. --}}
            <x-modal name="add-supplier" title="Add new supplier" maxWidth="xl">
                <form x-data="newSupplierForm(@js(route('suppliers.store')))" @submit.prevent="save($event.target)" class="p-6 space-y-4" novalidate>
                    @csrf
                    <p x-show="errorMessage" x-text="errorMessage" x-cloak role="alert" class="p-3 rounded-[4px] bg-red-50 border border-red-200 text-[#dc2626] text-sm"></p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="ns-name" class="crm-label">Supplier Name <span class="required-marker">*</span></label>
                            <input id="ns-name" type="text" name="name" required maxlength="255" placeholder="e.g. Hikvision India Central" class="crm-input">
                            <p x-show="errors.name" x-text="errors.name?.[0]" class="error-text"></p>
                        </div>
                        <div>
                            <label for="ns-company" class="crm-label">Company Name</label>
                            <input id="ns-company" type="text" name="company_name" maxlength="255" placeholder="e.g. Prama Hikvision Pvt Ltd" class="crm-input">
                            <p x-show="errors.company_name" x-text="errors.company_name?.[0]" class="error-text"></p>
                        </div>
                        <div>
                            <label for="ns-contact" class="crm-label">Contact Person</label>
                            <input id="ns-contact" type="text" name="contact_person" maxlength="255" placeholder="e.g. Ramesh Sharma" class="crm-input">
                        </div>
                        <div>
                            <label for="ns-phone" class="crm-label">Phone</label>
                            <input id="ns-phone" type="tel" name="phone" maxlength="50" placeholder="e.g. 9876543210" class="crm-input">
                            <p x-show="errors.phone" x-text="errors.phone?.[0]" class="error-text"></p>
                        </div>
                        <div>
                            <label for="ns-email" class="crm-label">Email</label>
                            <input id="ns-email" type="email" name="email" maxlength="255" placeholder="e.g. orders@supplier.com" class="crm-input">
                            <p x-show="errors.email" x-text="errors.email?.[0]" class="error-text"></p>
                        </div>
                        <div>
                            <label for="ns-gst" class="crm-label">GSTIN</label>
                            <input id="ns-gst" type="text" name="gst_number" maxlength="50" placeholder="e.g. 33AAAAA0000A1Z5" class="crm-input font-mono">
                            <p x-show="errors.gst_number" x-text="errors.gst_number?.[0]" class="error-text"></p>
                        </div>
                        <div>
                            <label for="ns-terms" class="crm-label">Payment Terms</label>
                            <input id="ns-terms" type="text" name="payment_terms" value="Net 30 Days" maxlength="100" class="crm-input">
                        </div>
                        <div>
                            <label for="ns-city" class="crm-label">City</label>
                            <input id="ns-city" type="text" name="city" maxlength="100" placeholder="e.g. Chennai" class="crm-input">
                        </div>
                        <div>
                            <label for="ns-state" class="crm-label">State</label>
                            <input id="ns-state" type="text" name="state" maxlength="100" placeholder="e.g. Tamil Nadu" class="crm-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ns-address" class="crm-label">Address</label>
                            <textarea id="ns-address" name="address" rows="3" class="crm-input" style="height: auto;" placeholder="e.g. 42 Industrial Estate, Guindy, Chennai"></textarea>
                            <p x-show="errors.address" x-text="errors.address?.[0]" class="error-text"></p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal', 'add-supplier')" class="btn-secondary">Cancel</button>
                        <button type="submit" :disabled="saving" class="btn-primary" x-text="saving ? 'Saving…' : 'Save supplier'">Save supplier</button>
                    </div>
                </form>
            </x-modal>

            {{-- Floating Dropdown for Product Catalog Autocomplete (Strict downward opening matching Image 1) --}}
            <div id="po-product-dropdown"
                 x-show="isDropdownOpen"
                 x-cloak
                 class="fixed z-[99999] max-h-72 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-2xl divide-y divide-slate-100 dark:divide-slate-800/80"
                 style="display: none;"
                 @mousedown.stop>
                <div class="sticky top-0 z-10 w-full px-4 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <button type="button"
                            @mousedown.prevent="openNewProductModal()"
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
                            class="product-item-btn w-full px-4 py-3 text-left transition-colors flex items-start justify-between gap-3 cursor-pointer bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/80 border-l-4 group"
                            :class="highlightedIndex === idx ? 'bg-blue-50/90 dark:bg-slate-800 border-l-blue-600 dark:border-l-blue-400' : 'border-l-transparent'"
                            @mousedown.prevent="selectProduct(activeItemIndex, prod)"
                            @mouseenter="highlightedIndex = idx">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-xs text-slate-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors"
                                 x-text="prod.name"></div>
                            <template x-if="prod.description">
                                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed"
                                     x-text="prod.description"></div>
                            </template>
                            <template x-if="!prod.description && (prod.brand || prod.model_no || prod.sku)">
                                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed"
                                     x-text="[prod.brand, prod.model_no || prod.sku].filter(Boolean).join(' • ')"></div>
                            </template>
                            <template x-if="detectCategory(prod.name, prod.category)">
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 text-[10px] font-medium rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700"
                                          x-text="detectCategory(prod.name, prod.category)"></span>
                                    <template x-for="s in getSuggestedSuppliersForProduct(prod)" :key="s.id">
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/50"
                                              x-text="'Preferred: ' + s.name"></span>
                                    </template>
                                </div>
                            </template>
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

        </div>
    </div>

    <script>
        function newSupplierForm(url) {
            return {
                saving: false,
                errors: {},
                errorMessage: '',
                async save(form) {
                    this.errors = {};
                    this.errorMessage = '';
                    if (!form.elements.name.value.trim()) {
                        this.errors = { name: ['Enter the supplier name.'] };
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
                        } else if (response.status === 422) {
                            this.errors = data.errors || {};
                            this.errorMessage = 'Please check the highlighted fields.';
                        } else if (response.status === 419) {
                            this.errorMessage = 'Your session expired. Reload the page and try again.';
                        } else {
                            this.errorMessage = data.message || 'The supplier could not be saved. Please try again.';
                        }
                    } catch (e) {
                        this.errorMessage = 'Could not reach the server. Check the connection and try again.';
                    } finally {
                        this.saving = false;
                    }
                },
            };
        }

        function purchaseOrderBuilder(catalogProducts, initialItems = null, suppliers = [], initialSupplierId = '') {
            return {
                catalogProducts: catalogProducts || [],
                suppliersList: suppliers || [],
                selectedSupplierId: initialSupplierId ? String(initialSupplierId) : '',
                isSupplierDropdownOpen: false,
                supplierSearchQuery: '',
                externalSuppliers: [],
                supplierAbortController: null,
                supplierNote: '',
                taxPercent: 18.0,
                shippingCost: 0.0,
                roundOff: 0.0,
                advanceAmount: {{ (float) old('amount_paid', 0) }},
                autoRoundOff: false,
                activeProductIndex: null,

                // Autocomplete Dropdown State (matching Image 1)
                isDropdownOpen: false,
                activeItemIndex: null,
                activeInputElement: null,
                highlightedIndex: -1,
                searchResults: [],
                lowStockOnly: false,
                currentSearchText: '',
                searchAbortController: null,

                items: initialItems && initialItems.length > 0
                    ? initialItems.map(it => ({
                        product_id: it.product_id || '',
                        item_name: it.item_name || '',
                        category: it.category || '',
                        sku: it.sku || '',
                        hsn_code: it.hsn_code || '',
                        unit_cost: parseFloat(it.unit_cost) || 0,
                        rate_incl_tax: it.rate_incl_tax !== undefined && it.rate_incl_tax !== null ? parseFloat(it.rate_incl_tax) : parseFloat(((parseFloat(it.unit_cost) || 0) * (1 + ((parseFloat(it.tax_rate) || 18) / 100))).toFixed(2)),
                        quantity_ordered: parseInt(it.quantity_ordered) || 1,
                        unit: it.unit || 'Nos',
                        tax_rate: it.tax_rate !== undefined && it.tax_rate !== null ? parseFloat(it.tax_rate) : 18.0
                    }))
                    : [
                        { product_id: '', item_name: '', category: '', sku: '', hsn_code: '', unit_cost: 0, rate_incl_tax: 0, quantity_ordered: 1, unit: 'Nos', tax_rate: 18.0 }
                    ],

                detectCategory(itemName, category) {
                    const cat = (category || '').toLowerCase().trim();
                    const name = (itemName || '').toLowerCase().trim();

                    if (['camera', 'recorder', 'cctv', 'nvr', 'dvr', 'cctv cameras & recorders'].includes(cat) ||
                        /\b(camera|nvr|dvr|dome|bullet|ptz|cctv|channel|4mp|2mp|8mp|hikvision|dahua|cp plus|uniview)\b/i.test(name)) {
                        return 'CCTV Cameras & Recorders';
                    }
                    if (['storage', 'hdd', 'hard_disk', 'hard drives & storage'].includes(cat) ||
                        /\b(hdd|hard\s*disk|purple|skyhawk|surveillance\s*hdd|\dtb|\d\s*tb|western digital|seagate)\b/i.test(name)) {
                        return 'Hard Drives & Storage';
                    }
                    if (['networking', 'switch', 'router', 'networking (poe switches, routers, patch panels)'].includes(cat) ||
                        /\b(poe|switch|router|patch\s*panel|rj45|gigabit|sfp|d-link|tp-link|cisco)\b/i.test(name)) {
                        return 'Networking (PoE Switches, Routers, Patch Panels)';
                    }
                    if (['cable', 'cables', 'conduit', 'wire', 'cables & conduits'].includes(cat) ||
                        /\b(cable|cat6|cat5|lan\s*cable|wire|conduit|casing|pvc\s*pipe|patch\s*cord)\b/i.test(name)) {
                        return 'Cables & Conduits';
                    }
                    if (['power', 'smps', 'ups', 'battery', 'rack', 'power supplies, batteries & racks'].includes(cat) ||
                        /\b(smps|power\s*supply|ups|battery|rack|4u|6u|9u|12v|adapter)\b/i.test(name)) {
                        return 'Power Supplies, Batteries & Racks';
                    }
                    return null;
                },

                getSuggestedSuppliersForItem(item) {
                    const cat = this.detectCategory(item.item_name, item.category);
                    if (!cat) return [];
                    return this.suppliersList.filter(s => {
                        if (!s.categories) return false;
                        if (Array.isArray(s.categories)) {
                            return s.categories.includes(cat);
                        }
                        return String(s.categories).includes(cat);
                    });
                },

                getSuggestedSuppliersForProduct(prod) {
                    const cat = this.detectCategory(prod.name, prod.category);
                    if (!cat) return [];
                    return this.suppliersList.filter(s => {
                        if (!s.categories) return false;
                        if (Array.isArray(s.categories)) {
                            return s.categories.includes(cat);
                        }
                        return String(s.categories).includes(cat);
                    }).slice(0, 2);
                },

                onSupplierInput() {
                    this.isSupplierDropdownOpen = true;
                    this.selectedSupplierId = '';
                    this.supplierNote = '';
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
                        (s.name || '').toLowerCase().includes(q) ||
                        (s.company_name || '').toLowerCase().includes(q) ||
                        (s.phone || '').toLowerCase().includes(q)
                    );
                },

                chooseSupplier(sup) {
                    this.selectedSupplierId = String(sup.id);
                    this.supplierSearchQuery = sup.name + (sup.company_name ? ' (' + sup.company_name + ')' : '');
                    this.isSupplierDropdownOpen = false;
                    this.supplierNote = '';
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
                            const sup = data.supplier;
                            if (!this.suppliersList.some(s => String(s.id) === String(sup.id))) {
                                this.suppliersList.push({
                                    id: sup.id,
                                    name: sup.name,
                                    company_name: sup.company_name,
                                    phone: sup.phone,
                                    categories: sup.categories || []
                                });
                            }
                            this.selectedSupplierId = String(sup.id);
                            this.supplierSearchQuery = sup.name + (sup.company_name ? ' (' + sup.company_name + ')' : '');
                            this.isSupplierDropdownOpen = false;
                            this.supplierNote = data.created ? ('Auto-imported & selected: ' + sup.name) : ('Selected existing supplier: ' + sup.name);
                        }
                    } catch (e) {}
                },

                selectSupplier(supplierId) {
                    this.selectedSupplierId = String(supplierId);
                    const sup = this.suppliersList.find(s => String(s.id) === String(supplierId));
                    if (sup) {
                        this.supplierSearchQuery = sup.name + (sup.company_name ? ' (' + sup.company_name + ')' : '');
                        this.supplierNote = `Active PO Supplier set to: ${sup.name}`;
                    }
                },

                init() {
                    if (this.selectedSupplierId) {
                        const initSup = this.suppliersList.find(s => String(s.id) === String(this.selectedSupplierId));
                        if (initSup) this.supplierSearchQuery = initSup.name + (initSup.company_name ? ' (' + initSup.company_name + ')' : '');
                    }
                    window.addEventListener('product-created-in-catalog', (e) => {
                        const newProd = e.detail;
                        if (!newProd || !newProd.id) return;

                        // Insert into catalogProducts list if not existing
                        if (!this.catalogProducts.some(p => p.id == newProd.id)) {
                            this.catalogProducts.unshift(newProd);
                        }

                        if (this.activeProductIndex !== null && this.items[this.activeProductIndex]) {
                            const idx = this.activeProductIndex;
                            this.items[idx].product_id = newProd.id;
                            this.items[idx].item_name = newProd.name;
                            this.items[idx].sku = '';
                            this.items[idx].unit_cost = parseFloat(newProd.cost_price || newProd.unit_price) || 0;
                        } else {
                            let targetIdx = this.items.findIndex(it => !it.product_id && !it.item_name);
                            if (targetIdx === -1) {
                                this.items.push({
                                    product_id: newProd.id,
                                    item_name: newProd.name,
                                    sku: '',
                                    unit_cost: parseFloat(newProd.cost_price || newProd.unit_price) || 0,
                                    quantity_ordered: 1
                                });
                            } else {
                                this.items[targetIdx].product_id = newProd.id;
                                this.items[targetIdx].item_name = newProd.name;
                                this.items[targetIdx].sku = '';
                                this.items[targetIdx].unit_cost = parseFloat(newProd.cost_price || newProd.unit_price) || 0;
                            }
                        }
                        this.activeProductIndex = null;
                    });

                    // Reposition dropdown on window scroll/resize
                    const handleReposition = () => {
                        if (this.isDropdownOpen && this.activeInputElement) {
                            this.positionDropdown(this.activeInputElement);
                        }
                    };
                    window.addEventListener('scroll', handleReposition, true);
                    window.addEventListener('resize', handleReposition);

                    // Click outside to dismiss
                    document.addEventListener('click', (e) => {
                        if (!e.target.closest('#po-product-dropdown') && !e.target.closest('.item-name-input')) {
                            this.closeDropdown();
                        }
                    });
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

                    // If user alters name manually, treat as custom until selected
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

                    // Fast local filter
                    const localMatches = this.catalogProducts.filter(p => {
                        if (this.lowStockOnly && !isLowStock(p)) return false;
                        const name = (p.name || '').toLowerCase();
                        const sku = (p.sku || '').toLowerCase();
                        const model = (p.model_no || '').toLowerCase();
                        const brand = (p.brand || '').toLowerCase();
                        const desc = (p.description || '').toLowerCase();
                        const cat = (p.category || '').toLowerCase();
                        return name.includes(q) || sku.includes(q) || model.includes(q) || brand.includes(q) || desc.includes(q) || cat.includes(q);
                    });
                    this.searchResults = localMatches.slice(0, 12);

                    // Background remote search fallback/sync
                    if (this.searchAbortController) {
                        this.searchAbortController.abort();
                    }
                    this.searchAbortController = new AbortController();

                    try {
                        const res = await fetch(`{{ route('products.search') }}?q=${encodeURIComponent(q)}${this.lowStockOnly ? '&low_stock=1' : ''}`, {
                            headers: { 'Accept': 'application/json' },
                            signal: this.searchAbortController.signal
                        });
                        if (res.ok) {
                            const remoteProducts = await res.json();
                            if (remoteProducts && remoteProducts.length > 0) {
                                const ids = new Set(this.searchResults.map(p => p.id));
                                remoteProducts.forEach(rp => {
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
                    } catch (e) {
                        // AbortError is expected
                    }
                },

                positionDropdown(input) {
                    if (!input) return;
                    const dropdown = document.getElementById('po-product-dropdown');
                    if (!dropdown) return;

                    const rect = input.getBoundingClientRect();
                    const availableWidth = Math.max(0, window.innerWidth - 32);
                    const targetWidth = Math.min(Math.max(rect.width, 440), availableWidth);

                    // Strict downward placement per design specification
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
                    this.items[index].category = prod.category || '';
                    this.items[index].sku = '';
                    this.items[index].hsn_code = prod.hsn_code || '';
                    this.items[index].unit = prod.unit || 'Nos';
                    this.items[index].tax_rate = parseFloat(prod.tax_rate) > 0 ? parseFloat(prod.tax_rate) : (parseFloat(this.taxPercent) || 18.0);
                    this.items[index].unit_cost = parseFloat(prod.cost_price || prod.unit_price) || 0;
                    this.items[index].rate_incl_tax = parseFloat((this.items[index].unit_cost * (1 + (this.items[index].tax_rate / 100))).toFixed(2));
                    if (!this.items[index].quantity_ordered || this.items[index].quantity_ordered < 1) {
                        this.items[index].quantity_ordered = 1;
                    }
                    this.syncRoundOff();

                    // Auto-suggest supplier if none currently chosen
                    if (!this.selectedSupplierId) {
                        const suggestions = this.getSuggestedSuppliersForProduct(prod);
                        if (suggestions && suggestions.length > 0) {
                            this.selectSupplier(suggestions[0].id);
                        }
                    }

                    this.closeDropdown();

                    this.$nextTick(() => {
                        const rows = document.querySelectorAll('tbody tr');
                        if (rows[index]) {
                            const qtyInput = rows[index].querySelector('input[name*="quantity_ordered"]');
                            if (qtyInput) {
                                qtyInput.focus();
                                qtyInput.select();
                            }
                        }
                    });
                },

                navigateDropdown(step) {
                    if (!this.isDropdownOpen || this.searchResults.length === 0) return;
                    this.highlightedIndex += step;
                    if (this.highlightedIndex < 0) {
                        this.highlightedIndex = this.searchResults.length - 1;
                    } else if (this.highlightedIndex >= this.searchResults.length) {
                        this.highlightedIndex = 0;
                    }
                    this.$nextTick(() => {
                        const dropdown = document.getElementById('po-product-dropdown');
                        const buttons = dropdown?.querySelectorAll('.product-item-btn');
                        if (buttons && buttons[this.highlightedIndex]) {
                            buttons[this.highlightedIndex].scrollIntoView({ block: 'nearest' });
                        }
                    });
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
                    if (typeof window.openQuickAddProductModal === 'function') {
                        window.openQuickAddProductModal({ prefillName: prefill });
                    } else {
                        window.dispatchEvent(new CustomEvent('open-quick-product-modal', { detail: { prefillName: prefill } }));
                    }
                },

                supplierAdded(supplier) {
                    this.selectedSupplierId = String(supplier.id);
                    this.supplierSearchQuery = supplier.name + (supplier.company_name ? ' (' + supplier.company_name + ')' : '');
                    this.suppliersList.push({
                        id: supplier.id,
                        name: supplier.name,
                        company_name: supplier.company_name,
                        phone: supplier.phone,
                        categories: supplier.categories || []
                    });
                    this.supplierNote = supplier.message;
                },

                addItem() {
                    const defaultTax = parseFloat(this.taxPercent) || 18.0;
                    this.items.push({ product_id: '', item_name: '', category: '', sku: '', hsn_code: '', unit_cost: 0, rate_incl_tax: 0, quantity_ordered: 1, unit: 'Nos', tax_rate: defaultTax });
                    this.$nextTick(() => {
                        const inputs = document.querySelectorAll('.item-name-input');
                        if (inputs.length) {
                            inputs[inputs.length - 1].focus();
                        }
                    });
                },

                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                        if (this.activeItemIndex === index) {
                            this.closeDropdown();
                        }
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
