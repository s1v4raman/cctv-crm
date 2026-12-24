@php
    $isAdminUser = auth()->check() && auth()->user()->isAdmin();
@endphp

<div x-data="quickAddProductModalHandler()"
     x-init="initModal()"
     x-show="isOpen"
     x-cloak
     class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
     role="dialog"
     aria-modal="true"
     aria-labelledby="quick-product-modal-title">

    <div @click.away="if (Date.now() - openedAt > 250) closeModal()" 
         class="relative w-full max-w-lg bg-white dark:bg-[#0f172a] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 my-8 space-y-4 text-slate-800 dark:text-slate-100">
        
        {{-- Header --}}
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div class="min-w-0 flex-1 space-y-2">
                <div>
                    <h3 id="quick-product-modal-title" class="font-bold text-base text-slate-900 dark:text-white leading-snug">
                        {{ __('Add New Product to Catalog') }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ __('Saves into Products & Pricing so it can be searched and used in all operations.') }}
                    </p>
                </div>
                <button type="button"
                        onclick="window.openHardwareScannerModal && window.openHardwareScannerModal('mobile')"
                        class="sm:hidden !w-auto !min-h-[34px] h-8 px-3 text-xs font-semibold rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition cursor-pointer inline-flex items-center gap-1.5"
                        title="{{ __('Scan Barcode / QR with Phone Camera') }}">
                    <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                    <span>{{ __('Scan Hardware') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" 
                        onclick="window.openHardwareScannerModal && window.openHardwareScannerModal('mobile')"
                        class="hidden sm:inline-flex h-8 px-3 text-xs font-bold rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition cursor-pointer items-center gap-1.5 shadow-2xs shrink-0"
                        title="{{ __('Scan Barcode / QR with Phone Camera') }}">
                    <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                    <span>{{ __('Scan Hardware') }}</span>
                </button>
                <x-close-button @click="closeModal()" class="shrink-0" />
            </div>
        </div>

        {{-- Error Banner --}}
        <template x-if="errorMessage">
            <div class="p-3 text-xs rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 flex items-start gap-2">
                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span x-text="errorMessage"></span>
            </div>
        </template>

        {{-- Form Fields --}}
        <form @submit.prevent="submitProduct()" class="space-y-3.5 text-xs">
            {{-- Product Name --}}
            <div>
                <label for="qp-name" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                    {{ __('Product / Item Name') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="qp-name"
                       x-model="form.name" 
                       required
                       placeholder="e.g. 4TB Surveillance HDD, 2MP Dome Camera, Cat6 Cable" 
                       class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>

            {{-- Category & Measurement Unit --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="qp-category" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                        {{ __('Category') }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="qp-category" x-model="form.category" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-medium">
                        <option value="camera">Camera</option>
                        <option value="recorder">Recorder / NVR / DVR</option>
                        <option value="storage">Storage / HDD / SSD</option>
                        <option value="cable">Cables & Wire</option>
                        <option value="power">Power Supply / SMPS / UPS</option>
                        <option value="networking">Networking & PoE Switches</option>
                        <option value="accessory">Accessories & Connectors</option>
                        <option value="service">Labor / Installation Service</option>
                    </select>
                </div>
                <div>
                    <label for="qp-unit" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                        {{ __('Unit of Measurement') }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="qp-unit" x-model="form.unit" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-medium">
                        <option value="Nos">Nos (Units / Pieces)</option>
                        <option value="Mtr">Mtr (Meters)</option>
                        <option value="Box">Box</option>
                        <option value="Set">Set</option>
                        <option value="Roll">Roll</option>
                        <option value="Pkt">Pkt (Packets)</option>
                        <option value="Job">Job (Service / Lumpsum)</option>
                    </select>
                </div>
            </div>

            {{-- SKU Code & Brand --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="qp-sku" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                        {{ __('Product SKU / Code') }} <span class="text-slate-400 text-[10px] font-normal">(Optional)</span>
                    </label>
                    <input type="text" 
                           id="qp-sku"
                           x-model="form.sku" 
                           placeholder="Auto-generated if empty" 
                           class="w-full px-3 py-2 text-xs font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none uppercase">
                </div>
                <div>
                    <label for="qp-brand" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                        {{ __('Brand / Manufacturer') }} <span class="text-slate-400 text-[10px] font-normal">(Optional)</span>
                    </label>
                    <input type="text" 
                           id="qp-brand"
                           x-model="form.brand" 
                           placeholder="e.g. Hikvision, CP Plus, Dahua" 
                           class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                </div>
            </div>

            @if($isAdminUser)
                {{-- Cost Price & Selling Price (Admin Only) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="qp-cost" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                            {{ __('Cost / Purchase Price (₹)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               id="qp-cost"
                               step="any" 
                               min="0" 
                               x-model="form.cost_price" 
                               required 
                               placeholder="0.00" 
                               @input="if(!form.unit_price || form.unit_price == 0) form.unit_price = Math.round(form.cost_price * 1.25)"
                               class="w-full px-3 py-2 text-xs font-mono font-bold bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="qp-price" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                            {{ __('Selling Price / Catalog Rate (₹)') }}
                        </label>
                        <input type="number" 
                               id="qp-price"
                               step="any" 
                               min="0" 
                               x-model="form.unit_price" 
                               placeholder="0.00" 
                               class="w-full px-3 py-2 text-xs font-mono font-bold bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none text-blue-600 dark:text-blue-400">
                    </div>
                </div>

                {{-- Opening Stock & Description --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="qp-stock" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                            {{ __('Opening Stock') }}
                        </label>
                        <input type="number" 
                               id="qp-stock"
                               step="any" 
                               min="0" 
                               x-model="form.stock_quantity" 
                               placeholder="0" 
                               class="w-full px-3 py-2 text-xs font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="qp-model" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                            {{ __('Model No. / Specs') }} <span class="text-slate-400 text-[10px] font-normal">(Optional)</span>
                        </label>
                        <input type="text" 
                               id="qp-model"
                               x-model="form.model_no" 
                               placeholder="e.g. DS-2CE16D0T-IRPF" 
                               class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>
                </div>
            @else
                {{-- Pricing Protected Notice for Employees and Technicians --}}
                <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 space-y-1">
                    <div class="flex items-center gap-2 font-bold text-xs">
                        <span>🔒</span>
                        <span>{{ __('Pricing Configured & Approved by Admin') }}</span>
                    </div>
                    <p class="text-[11px] text-amber-800 dark:text-amber-300">
                        {{ __('Cost price and selling rate are strictly configured and approved by Admin. This item will be placed in the Waiting List for price approval.') }}
                    </p>
                </div>

                {{-- Model No. / Specs for Non-Admins --}}
                <div>
                    <label for="qp-model" class="block font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                        {{ __('Model No. / Specs') }} <span class="text-slate-400 text-[10px] font-normal">(Optional)</span>
                    </label>
                    <input type="text" 
                           id="qp-model"
                           x-model="form.model_no" 
                           placeholder="e.g. DS-2CE16D0T-IRPF" 
                           class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                </div>
            @endif

            {{-- Footer Buttons --}}
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                <button type="button" @click="closeModal()" class="w-full sm:w-auto h-10 min-h-[40px] px-4 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-semibold text-xs sm:text-sm inline-flex items-center justify-center transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" 
                        :disabled="isSubmitting"
                        class="w-full sm:w-auto h-10 min-h-[40px] px-5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 active:scale-[0.98] text-white font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer shadow-md shadow-emerald-600/20 transition disabled:opacity-50">
                    <template x-if="isSubmitting">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    </template>
                    <svg class="w-4 h-4" x-show="!isSubmitting" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    <span x-text="isSubmitting ? 'Saving to Catalog...' : 'Save & Select Product'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function quickAddProductModalHandler() {
        return {
            isOpen: false,
            openedAt: 0,
            isSubmitting: false,
            errorMessage: null,
            targetSelectId: null,
            nameInputId: null,
            unitInputId: null,
            costInputId: null,
            isAdmin: @json($isAdminUser),
            form: {
                name: '',
                category: 'accessory',
                unit: 'Nos',
                sku: '',
                brand: '',
                model_no: '',
                cost_price: '',
                unit_price: '',
                stock_quantity: '0',
            },

            initModal() {
                window.openQuickAddProductModal = (options = {}) => {
                    this.resetForm();
                    this.openedAt = Date.now();
                    this.targetSelectId = options.targetSelectId || null;
                    this.nameInputId = options.nameInputId || null;
                    this.unitInputId = options.unitInputId || null;
                    this.costInputId = options.costInputId || null;
                    if (options.prefillName || options.name) {
                        this.form.name = options.prefillName || options.name;
                    }
                    this.isOpen = true;
                    this.$nextTick(() => {
                        const nameEl = document.getElementById('qp-name');
                        if (nameEl) nameEl.focus();
                    });
                };

                window.addEventListener('open-quick-product-modal', (e) => {
                    window.openQuickAddProductModal(e.detail || {});
                });
                window.addEventListener('open-quick-add-product', (e) => {
                    window.openQuickAddProductModal(e.detail || {});
                });

                window.addEventListener('hardware-scanned', (e) => {
                    const detail = e.detail || {};
                    if (this.isOpen) {
                        if (detail.product_name && (!this.form.name || this.form.name === '')) {
                            this.form.name = detail.product_name;
                        } else if (detail.model && (!this.form.name || this.form.name === '')) {
                            this.form.name = detail.model;
                        }
                        if (detail.model && (!this.form.model_no || this.form.model_no === '')) {
                            this.form.model_no = detail.model;
                        }
                        if (detail.brand && (!this.form.brand || this.form.brand === '')) {
                            this.form.brand = detail.brand;
                        }
                        if (detail.code && (!this.form.sku || this.form.sku === '')) {
                            this.form.sku = detail.code;
                        }
                    }
                });

                window.addEventListener('barcode-scanned', (e) => {
                    const detail = e.detail || {};
                    if (this.isOpen) {
                        if (detail.product_name && (!this.form.name || this.form.name === '')) {
                            this.form.name = detail.product_name;
                        } else if (detail.model && (!this.form.name || this.form.name === '')) {
                            this.form.name = detail.model;
                        }
                        if (detail.model && (!this.form.model_no || this.form.model_no === '')) {
                            this.form.model_no = detail.model;
                        }
                        if (detail.brand && (!this.form.brand || this.form.brand === '')) {
                            this.form.brand = detail.brand;
                        }
                        if (detail.code && (!this.form.sku || this.form.sku === '')) {
                            this.form.sku = detail.code;
                        }
                    }
                });
            },

            resetForm() {
                this.errorMessage = null;
                this.isSubmitting = false;
                this.form = {
                    name: '',
                    category: 'accessory',
                    unit: 'Nos',
                    sku: '',
                    brand: '',
                    model_no: '',
                    cost_price: '',
                    unit_price: '',
                    stock_quantity: '0',
                };
            },

            closeModal() {
                this.isOpen = false;
                this.resetForm();
            },

            async submitProduct() {
                if (!this.form.name || !this.form.name.trim()) {
                    this.errorMessage = 'Please enter a product name.';
                    return;
                }

                if (!this.isAdmin) {
                    this.form.cost_price = '0';
                    this.form.unit_price = '0';
                    this.form.stock_quantity = '0';
                }

                this.isSubmitting = true;
                this.errorMessage = null;

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                        || document.querySelector('input[name="_token"]')?.value;

                    const res = await fetch("{{ route('products.quick-store') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token || ''
                        },
                        body: JSON.stringify(this.form)
                    });

                    const data = await res.json();

                    if (!res.ok) {
                        const err = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Failed to save product.');
                        this.errorMessage = err;
                        this.isSubmitting = false;
                        return;
                    }

                    const prod = data.product;

                    // 1. If target select element is provided, append option and select it
                    if (this.targetSelectId) {
                        const selectEl = document.getElementById(this.targetSelectId);
                        if (selectEl) {
                            // Check if option already exists
                            let opt = Array.from(selectEl.options).find(o => o.value == prod.id);
                            if (!opt) {
                                opt = document.createElement('option');
                                opt.value = prod.id;
                                opt.dataset.name = prod.name;
                                opt.dataset.unit = prod.unit.toLowerCase();
                                opt.dataset.cost = prod.cost_price;
                                opt.dataset.price = prod.unit_price;
                                opt.textContent = `[${prod.sku}] ${prod.name}`;
                                selectEl.appendChild(opt);
                            }
                            selectEl.value = prod.id;
                            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }

                    // 2. If companion inputs are specified, auto-populate them
                    if (this.nameInputId) {
                        const nameEl = document.getElementById(this.nameInputId);
                        if (nameEl) {
                            nameEl.value = prod.name;
                            nameEl.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    }
                    if (this.unitInputId) {
                        const unitEl = document.getElementById(this.unitInputId);
                        if (unitEl) {
                            const val = prod.unit.toLowerCase();
                            // If select has this value or matching option
                            const matchingOpt = Array.from(unitEl.options || []).find(o => o.value.toLowerCase().includes(val) || val.includes(o.value.toLowerCase()));
                            if (matchingOpt) {
                                unitEl.value = matchingOpt.value;
                            } else {
                                unitEl.value = val;
                            }
                            unitEl.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }
                    if (this.costInputId && prod.cost_price > 0) {
                        const costEl = document.getElementById(this.costInputId);
                        if (costEl) {
                            costEl.value = prod.cost_price;
                            costEl.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    }

                    // 3. Dispatch global product creation event for any listeners
                    window.dispatchEvent(new CustomEvent('product-created-in-catalog', { detail: prod }));

                    // 4. Close modal
                    this.closeModal();

                } catch (e) {
                    this.errorMessage = e.message || 'Network error while creating product.';
                    this.isSubmitting = false;
                }
            }
        };
    }
</script>