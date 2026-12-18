<x-app-layout>
    @php
        $formItems = old(
            'items',
            $quotation->items->map(function ($item) {
                $catalogProduct = $item->product ?: ($item->product_id ? \App\Models\Product::find($item->product_id) : \App\Models\Product::where('name', trim($item->item_name))->first());
                $catalogPrice = $catalogProduct ? (float) $catalogProduct->unit_price : 0;
                $effectivePrice = (float) $item->unit_price;
                if ($effectivePrice <= 0 && $catalogPrice > 0) {
                    $effectivePrice = $catalogPrice;
                }
                return [
                    'product_id' => $item->product_id ?: ($catalogProduct?->id),
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'hsn_code' => $item->hsn_code ?: ($catalogProduct?->hsn_code ?? ''),
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $effectivePrice,
                    'tax_percent' => $item->tax_percent !== null ? (float) $item->tax_percent : (float) ($quotation->tax_percent ?? 18),
                    'admin_price' => $catalogPrice,
                ];
            })->values()->all()
        );

        $nextItemIndex = count($formItems) > 0
            ? max(array_keys($formItems)) + 1
            : 0;
    @endphp

    <x-slot name="header">
        <div>
            <a href="{{ route('quotations.show', $quotation) }}" class="back-link">&larr; Back</a>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white mt-1">Edit Quotation {{ $quotation->quotation_no }}</h2>
            <div class="text-xs text-slate-500 mt-0.5">
                Customer: <strong class="text-slate-900 dark:text-white">{{ $quotation->lead->customer_name }}</strong> ({{ $quotation->lead->phone }})@if($quotation->lead?->gstin) &bull; GSTIN: <strong class="font-mono text-slate-900 dark:text-white">{{ $quotation->lead->gstin }}</strong>@endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-visible bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm rounded-2xl">
                <form method="POST"
                      action="{{ route('quotations.update', $quotation) }}"
                      class="p-6">

                    @csrf
                    @method('PUT')

                    @if ($errors->any())
                        <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-rose-700 dark:text-rose-300">
                            <p class="font-bold text-xs">
                                Please correct the highlighted quotation fields.
                            </p>

                            <ul class="mt-2 list-disc pl-5 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="quotation_date"
                                   class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Quotation Date
                            </label>

                            <input type="date"
                                   id="quotation_date"
                                   name="quotation_date"
                                   required
                                   value="{{ old('quotation_date', $quotation->quotation_date ? \Illuminate\Support\Carbon::parse($quotation->quotation_date)->format('Y-m-d') : '') }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 min-h-[44px] shadow-xs focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">

                            @error('quotation_date')
                                <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="valid_until"
                                   class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Valid Until
                            </label>

                            <input type="date"
                                   id="valid_until"
                                   name="valid_until"
                                   value="{{ old('valid_until', $quotation->valid_until ? \Illuminate\Support\Carbon::parse($quotation->valid_until)->format('Y-m-d') : '') }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 min-h-[44px] shadow-xs focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">

                            @error('valid_until')
                                <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tax_percent"
                                   class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                GST / Tax (%)
                            </label>

                            <input type="number"
                                   id="tax_percent"
                                   name="tax_percent"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="{{ old('tax_percent', $quotation->tax_percent) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 min-h-[44px] shadow-xs focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition font-mono">

                            @error('tax_percent')
                                <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="discount"
                                   class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Discount (₹)
                            </label>

                            <input type="number"
                                   id="discount"
                                   name="discount"
                                   min="0"
                                   step="0.01"
                                   value="{{ old('discount', $quotation->discount) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 min-h-[44px] shadow-xs focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition font-mono">

                            @error('discount')
                                <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Default Quotation PDF Format --}}
                    <input type="hidden" name="pdf_format" value="{{ old('pdf_format', $quotation->pdf_format ?? '1') }}">

                    <div class="mt-8">
                        <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white font-heading">
                                    Quotation Items
                                </h3>

                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Search a catalogue product, or enter a custom item manually.
                                </p>
                            </div>
                        </div>

                        <div class="overflow-x-auto lg:overflow-visible rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="min-w-full border-collapse crm-responsive crm-responsive-form">
                                <thead class="bg-slate-50 dark:bg-slate-800/90 border-b border-slate-200 dark:border-slate-800">
                                    <tr>
                                        <th class="crm-col-index px-2 py-2.5 text-center text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            #
                                        </th>
                                        <th class="min-w-48 px-2.5 py-2.5 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Item / Service
                                        </th>
                                        <th class="min-w-40 px-2.5 py-2.5 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Description
                                        </th>
                                        <th class="crm-col-hsn px-3 py-3 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            HSN/SAC Code
                                        </th>
                                        <th class="px-3 py-3 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Qty
                                        </th>
                                        <th class="px-3 py-3 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Unit
                                        </th>
                                        <th class="px-3 py-3 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Unit Price
                                        </th>
                                        <th class="px-3 py-3 text-left text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            GST / Tax (%)
                                        </th>
                                        <th class="px-3 py-3 text-right text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Total
                                        </th>
                                        <th class="px-3 py-3"></th>
                                    </tr>
                                </thead>

                                <tbody id="items-body">
                                    @foreach ($formItems as $index => $item)
                                        <tr class="item-row border-b border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/20 transition">
                                            <td class="row-num crm-col-index p-2 align-middle text-center text-xs font-semibold text-slate-500">
                                                {{ $index + 1 }}
                                            </td>
                                            <td class="relative p-2 align-top">
                                                <input type="hidden"
                                                       class="product-id"
                                                       name="items[{{ $index }}][product_id]"
                                                       value="{{ $item['product_id'] ?? '' }}">

                                                <input aria-label="Search camera, NVR, cable" type="text"
                                                       name="items[{{ $index }}][item_name]"
                                                       value="{{ $item['item_name'] ?? '' }}"
                                                       required
                                                       autocomplete="off"
                                                       placeholder="Search camera, NVR, cable..."
                                                       class="item-name crm-item-search-input block w-full rounded-xl border border-[#D1D5DB] dark:border-[#334155] bg-white dark:bg-[#0F172A] text-[#111827] dark:text-[#F8FAFC] placeholder-[#6B7280] dark:placeholder-[#94A3B8] text-sm px-3 py-2 shadow-xs focus:outline-none">

                                                @error("items.$index.item_name")
                                                    <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                                                @enderror

                                                <div class="item-supplier-hint mt-1.5 text-xs"></div>
                                            </td>

                                            <td class="p-2 align-top">
                                                <input aria-label="Optional specification" type="text"
                                                       name="items[{{ $index }}][description]"
                                                       value="{{ $item['description'] ?? '' }}"
                                                       placeholder="Optional specification"
                                                       class="item-description block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm px-3 py-2 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 placeholder-slate-400">
                                            </td>

                                            <td class="crm-col-hsn p-2 align-top">
                                                <input aria-label="HSN/SAC Code" type="text"
                                                       name="items[{{ $index }}][hsn_code]"
                                                       value="{{ $item['hsn_code'] ?? '' }}"
                                                       maxlength="8"
                                                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)"
                                                       placeholder="85258900"
                                                       class="item-hsn crm-hsn-input rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2.5 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono">
                                            </td>

                                            <td class="p-2 align-top">
                                                <input aria-label="Quantity" type="number"
                                                       name="items[{{ $index }}][quantity]"
                                                       value="{{ max(1, (int) round((float) ($item['quantity'] ?? 1))) }}"
                                                       min="1"
                                                       step="1"
                                                       inputmode="numeric"
                                                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                                       required
                                                       class="quantity w-16 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono text-center">

                                                @error("items.$index.quantity")
                                                    <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                                                @enderror
                                            </td>

                                            <td class="p-2 align-top">
                                                <select aria-label="Unit" name="items[{{ $index }}][unit]"
                                                        data-searchable="false"
                                                        class="item-unit qc-cell-select rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs">
                                                    @foreach (['Nos', 'Mtr', 'Box', 'Set', 'Job'] as $unit)
                                                        <option value="{{ $unit }}"
                                                            @selected(($item['unit'] ?? 'Nos') === $unit)>
                                                            {{ $unit }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>

                                            <td class="p-2 align-top">
                                                <input aria-label="Unit price" type="number"
                                                       name="items[{{ $index }}][unit_price]"
                                                       value="{{ $item['unit_price'] ?? 0 }}"
                                                       min="0"
                                                       step="0.01"
                                                       required
                                                       data-admin-price="{{ $item['admin_price'] ?? $item['unit_price'] ?? 0 }}"
                                                       class="unit-price w-24 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2.5 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono">

                                                @error("items.$index.unit_price")
                                                    <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                                                @enderror

                                                <div class="item-admin-price-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium"></div>
                                            </td>

                                            <td class="p-2 align-top">
                                                <div class="relative flex items-center w-20">
                                                    <input aria-label="GST / Tax (%)" type="number"
                                                           name="items[{{ $index }}][tax_percent]"
                                                           value="{{ $item['tax_percent'] ?? old('tax_percent', $quotation->tax_percent ?? 18) }}"
                                                           min="0"
                                                           max="100"
                                                           step="0.01"
                                                           required
                                                           class="item-tax-percent w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs pl-2 pr-6 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono text-right">
                                                    <span class="pointer-events-none absolute right-2 text-[11px] font-semibold text-slate-400">%</span>
                                                </div>
                                                @error("items.$index.tax_percent")
                                                    <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                                                @enderror
                                            </td>

                                            <td class="line-total p-2 text-right text-xs font-bold text-slate-800 dark:text-amber-400 font-mono align-middle">
                                                ₹0.00
                                            </td>

                                            <td class="p-2 text-right align-middle">
                                                <button type="button"
                                                        class="remove-row crm-remove-icon-btn"
                                                        title="Remove"
                                                        aria-label="Remove">
                                                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3.5 flex items-center gap-2.5 flex-wrap">
                            <button type="button"
                                    id="add-row"
                                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition cursor-pointer shadow-2xs">
                                Add Row
                            </button>
                        </div>
                    </div>

                    <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="notes"
                                   class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Notes / Terms & Conditions
                            </label>

                            <textarea id="notes"
                                      name="notes"
                                      rows="6"
                                      class="mt-1 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs p-3 shadow-xs focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 placeholder-slate-400 leading-relaxed">{{ old('notes', $quotation->notes) }}</textarea>

                            @error('notes')
                                <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/90 dark:border-slate-700/80 p-5 space-y-3">
                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>Subtotal</span>
                                <span id="subtotal-display" class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm">₹0.00</span>
                            </div>

                            <div class="flex justify-between items-center text-xs text-slate-600 dark:text-slate-400">
                                <span>GST Amount</span>
                                <span id="tax-display" class="font-bold text-slate-900 dark:text-slate-100 font-mono text-sm">₹0.00</span>
                            </div>

                            <div class="mt-2 flex justify-between items-center border-t border-slate-200 dark:border-slate-700 pt-3 text-sm font-extrabold text-slate-900 dark:text-white">
                                <span>Grand Total</span>
                                <span id="grand-total-display" class="text-blue-600 dark:text-amber-400 font-mono text-xl font-black">₹0.00</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions mt-8 flex items-center justify-end gap-3 flex-wrap">
                        <a href="{{ route('quotations.show', $quotation) }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-semibold text-sm transition shadow-2xs">
                            {{ __('Cancel') }}
                        </a>

                        <button type="submit" name="action" value="save" class="btn-primary text-sm font-bold px-6 py-2.5 rounded-xl shadow-sm cursor-pointer transition" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                            <span>{{ __('Save') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <template id="item-row-template">
        <tr class="item-row border-b border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/20 transition">
            <td class="row-num crm-col-index p-2 align-middle text-center text-xs font-semibold text-slate-500">1</td>
            <td class="relative p-2 align-top">
                <input type="hidden"
                       class="product-id"
                       name="items[__INDEX__][product_id]"
                       value="">

                <input aria-label="Search camera, NVR, cable" type="text"
                       name="items[__INDEX__][item_name]"
                       required
                       autocomplete="off"
                       placeholder="Search camera, NVR, cable..."
                       class="item-name crm-item-search-input block w-full rounded-xl border border-[#D1D5DB] dark:border-[#334155] bg-white dark:bg-[#0F172A] text-[#111827] dark:text-[#F8FAFC] placeholder-[#6B7280] dark:placeholder-[#94A3B8] text-sm px-3 py-2 shadow-xs focus:outline-none">

                <div class="item-supplier-hint mt-1.5 text-xs"></div>
            </td>

            <td class="p-2 align-top">
                <input aria-label="Optional specification" type="text"
                       name="items[__INDEX__][description]"
                       placeholder="Optional specification"
                       class="item-description block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm px-3 py-2 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 placeholder-slate-400">
            </td>

            <td class="crm-col-hsn p-2 align-top">
                <input aria-label="HSN/SAC Code" type="text"
                       name="items[__INDEX__][hsn_code]"
                       value=""
                       maxlength="8"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)"
                       placeholder="85258900"
                       class="item-hsn crm-hsn-input rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2.5 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono">
            </td>

            <td class="p-2 align-top">
                <input aria-label="Quantity" type="number"
                       name="items[__INDEX__][quantity]"
                       value="1"
                       min="1"
                       step="1"
                       inputmode="numeric"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                       required
                       class="quantity w-16 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono text-center">
            </td>

            <td class="p-2 align-top">
                <select aria-label="Unit" name="items[__INDEX__][unit]"
                        data-searchable="false"
                        class="item-unit qc-cell-select rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs">
                    <option value="Nos">Nos</option>
                    <option value="Mtr">Mtr</option>
                    <option value="Box">Box</option>
                    <option value="Set">Set</option>
                    <option value="Job">Job</option>
                </select>
            </td>

            <td class="p-2 align-top">
                <input aria-label="Unit price" type="number"
                       name="items[__INDEX__][unit_price]"
                       value="0"
                       min="0"
                       step="0.01"
                       required
                       class="unit-price w-24 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs px-2.5 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono">
                <div class="item-admin-price-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium"></div>
            </td>

            <td class="p-2 align-top">
                <div class="relative flex items-center w-20">
                    <input aria-label="GST / Tax (%)" type="number"
                           name="items[__INDEX__][tax_percent]"
                           value="18"
                           min="0"
                           max="100"
                           step="0.01"
                           required
                           class="item-tax-percent w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs pl-2 pr-6 py-1.5 shadow-xs focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono text-right">
                    <span class="pointer-events-none absolute right-2 text-[11px] font-semibold text-slate-400">%</span>
                </div>
            </td>

            <td class="line-total p-2 text-right text-xs font-bold text-slate-800 dark:text-amber-400 font-mono align-middle">
                ₹0.00
            </td>

            <td class="p-2 text-right align-middle">
                <button type="button"
                        class="remove-row crm-remove-icon-btn"
                        title="Remove"
                        aria-label="Remove">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </td>
        </tr>
    </template>

    {{-- Floating Portal for Quotation Product Autocomplete Search (Theme-adaptive & never clipped by table overflow) --}}
    <div id="quotation-product-dropdown" 
         class="fixed z-[99999] hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-2xl divide-y divide-slate-100 dark:divide-slate-800">
    </div>

    <script>
        const isTechnician = {{ auth()->user()?->isTechnician() ? 'true' : 'false' }};
        const activeSuppliers = @js($suppliers ?? []);
        const itemsBody = document.getElementById('items-body');
        const template = document.getElementById('item-row-template').innerHTML;
        const addRowButton = document.getElementById('add-row');
        const taxPercentInput = document.getElementById('tax_percent');
        const discountInput = document.getElementById('discount');

        let nextItemIndex = {{ $nextItemIndex }};
        let searchTimer = null;
        let searchController = null;

        function detectCategory(itemName, category) {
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
        }

        function getSuggestedSuppliers(itemName, category) {
            const cat = detectCategory(itemName, category);
            if (!cat || !Array.isArray(activeSuppliers)) return [];
            return activeSuppliers.filter(s => {
                if (!s.categories) return false;
                if (Array.isArray(s.categories)) {
                    return s.categories.includes(cat);
                }
                return String(s.categories).includes(cat);
            });
        }

        function updateRowSupplierHint(row, product = null) {
            const hintEl = row.querySelector('.item-supplier-hint');
            if (!hintEl) return;
            const itemName = row.querySelector('.item-name')?.value || '';
            const cat = detectCategory(itemName, product?.category);
            if (!cat) {
                hintEl.innerHTML = '';
                return;
            }
            const suppliers = getSuggestedSuppliers(itemName, product?.category);
            let html = `<div class="flex flex-wrap items-center gap-1.5 text-xs">`;
            html += `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">${escapeHtml(cat)}</span>`;
            if (suppliers.length > 0) {
                html += `<span class="text-[10px] text-slate-500 font-semibold">Preferred Suppliers:</span>`;
                suppliers.slice(0, 3).forEach(s => {
                    const phone = s.phone ? ` (${escapeHtml(s.phone)})` : '';
                    html += `<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">${escapeHtml(s.name)}${phone}</span>`;
                });
            } else {
                html += `<span class="text-[10px] text-slate-400 italic">No supplier tagged with this category</span>`;
            }
            html += `</div>`;
            hintEl.innerHTML = html;
        }

        function money(value) {
            return new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(value || 0);
        }

        function escapeHtml(value) {
            const element = document.createElement('div');
            element.textContent = value || '';

            return element.innerHTML;
        }

        function calculateTotals() {
            let subtotal = 0;
            const rowsData = [];

            document.querySelectorAll('.item-row').forEach((row) => {
                const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
                const unitPrice = parseFloat(row.querySelector('.unit-price').value) || 0;
                const itemTaxInput = row.querySelector('.item-tax-percent');
                const itemTaxPercent = itemTaxInput && itemTaxInput.value !== ''
                    ? (parseFloat(itemTaxInput.value) || 0)
                    : (parseFloat(taxPercentInput?.value) || 18);
                const lineBase = quantity * unitPrice;
                const lineWithTax = lineBase + (lineBase * (itemTaxPercent / 100));

                const lineTotalEl = row.querySelector('.line-total');
                if (lineTotalEl) {
                    lineTotalEl.innerHTML = `${money(lineWithTax)}<div class="text-[10px] font-normal text-slate-400">Base ${money(lineBase)} + ${itemTaxPercent}%</div>`;
                }
                subtotal += lineBase;
                rowsData.push({ lineBase, itemTaxPercent });
            });

            const discount = parseFloat(discountInput.value) || 0;
            const effectiveDiscount = Math.min(discount, subtotal);
            const taxableAmount = Math.max(subtotal - effectiveDiscount, 0);
            const discountRatio = subtotal > 0 ? (taxableAmount / subtotal) : 1;

            let taxAmount = 0;
            rowsData.forEach(({ lineBase, itemTaxPercent }) => {
                taxAmount += (lineBase * discountRatio) * (itemTaxPercent / 100);
            });
            const grandTotal = taxableAmount + taxAmount;

            document.getElementById('subtotal-display').textContent = money(subtotal);
            document.getElementById('tax-display').textContent = money(taxAmount);
            document.getElementById('grand-total-display').textContent = money(grandTotal);
        }

        function updateRowAdminPriceHint(row, adminPrice) {
            const hintEl = row.querySelector('.item-admin-price-hint');
            if (!hintEl) return;
            const price = parseFloat(adminPrice) || 0;
            if (price > 0 && isTechnician) {
                hintEl.innerHTML = `<span class="inline-flex items-center gap-1 font-semibold text-amber-700 dark:text-amber-400">🛡️ Admin Min: <strong>${money(price)}</strong> (Cannot reduce)</span>`;
            } else if (price > 0) {
                hintEl.innerHTML = `<span>Admin Base: ${money(price)}</span>`;
            } else {
                hintEl.innerHTML = '';
            }
        }

        function validateRowUnitPrice(row) {
            const unitPriceInput = row.querySelector('.unit-price');
            const hintEl = row.querySelector('.item-admin-price-hint');
            if (!unitPriceInput) return true;

            const adminPrice = parseFloat(unitPriceInput.dataset.adminPrice) || 0;
            const enteredPrice = parseFloat(unitPriceInput.value) || 0;

            if (isTechnician && adminPrice > 0 && enteredPrice < (adminPrice - 0.001)) {
                unitPriceInput.classList.add('border-rose-500', 'bg-rose-50/60', 'text-rose-700');
                unitPriceInput.classList.remove('border-slate-300', 'dark:border-slate-700');
                if (hintEl) {
                    hintEl.innerHTML = `<span class="text-rose-600 dark:text-rose-400 font-bold">⚠️ Min price is ${money(adminPrice)}. Cannot quote below Admin schedule!</span>`;
                }
                return false;
            } else {
                unitPriceInput.classList.remove('border-rose-500', 'bg-rose-50/60', 'text-rose-700');
                unitPriceInput.classList.add('border-slate-300', 'dark:border-slate-700');
                if (hintEl && adminPrice > 0) {
                    if (enteredPrice > (adminPrice + 0.001)) {
                        hintEl.innerHTML = `<span class="text-emerald-600 dark:text-emerald-400 font-semibold">✓ Above Admin rate (${money(adminPrice)})</span>`;
                    } else {
                        updateRowAdminPriceHint(row, adminPrice);
                    }
                }
                return true;
            }
        }

        const productDropdown = document.getElementById('quotation-product-dropdown');
        let activeRow = null;
        let activeInput = null;
        let highlightedIndex = -1;
        let currentProducts = [];

        function hideAllProductResults() {
            if (productDropdown) {
                productDropdown.innerHTML = '';
                productDropdown.classList.add('hidden');
            }
            activeRow = null;
            activeInput = null;
            highlightedIndex = -1;
            currentProducts = [];
        }

        function positionDropdown(input) {
            if (!input || !productDropdown) return;
            const rect = input.getBoundingClientRect();
            const availableWidth = Math.max(0, window.innerWidth - 32);
            const targetWidth = Math.min(Math.max(rect.width, 380), availableWidth);

            // Compute space below vs above
            const spaceBelow = window.innerHeight - rect.bottom;
            const dropdownHeight = Math.min(productDropdown.scrollHeight || 260, 280);

            if (spaceBelow < dropdownHeight + 10 && rect.top > dropdownHeight + 10) {
                productDropdown.style.top = `${Math.max(10, rect.top - dropdownHeight - 6)}px`;
            } else {
                productDropdown.style.top = `${rect.bottom + 6}px`;
            }

            let left = rect.left;
            if (left + targetWidth > window.innerWidth - 16) {
                left = window.innerWidth - targetWidth - 16;
            }
            productDropdown.style.left = `${Math.max(16, left)}px`;
            productDropdown.style.width = `${targetWidth}px`;
        }

        function updateHighlight() {
            if (!productDropdown) return;
            const buttons = productDropdown.querySelectorAll('.product-item-btn');
            buttons.forEach((btn, idx) => {
                if (idx === highlightedIndex) {
                    btn.classList.add('bg-blue-50/90', 'dark:bg-slate-800', 'border-l-blue-600', 'dark:border-l-blue-400');
                    btn.classList.remove('border-l-transparent');
                    btn.scrollIntoView({ block: 'nearest' });
                } else {
                    btn.classList.remove('bg-blue-50/90', 'dark:bg-slate-800', 'border-l-blue-600', 'dark:border-l-blue-400');
                    btn.classList.add('border-l-transparent');
                }
            });
        }

        function escapeHtml(value) {
            const element = document.createElement('div');
            element.textContent = value || '';
            return element.innerHTML;
        }

        function selectProduct(row, product) {
            if (!row || !product) return;
            row.querySelector('.product-id').value = product.id;
            row.querySelector('.item-name').value = product.name;
            row.querySelector('.item-description').value = product.description || '';
            const hsnInput = row.querySelector('.item-hsn');
            if (hsnInput && product.hsn_code) {
                hsnInput.value = String(product.hsn_code).replace(/[^0-9]/g, '').slice(0, 8);
            }
            row.querySelector('.item-unit').value = product.unit;
            
            const unitPriceInput = row.querySelector('.unit-price');
            const minPrice = parseFloat(product.unit_price) || 0;
            if (unitPriceInput) {
                unitPriceInput.value = minPrice;
                unitPriceInput.dataset.adminPrice = minPrice;
                if (isTechnician && minPrice > 0) {
                    unitPriceInput.min = minPrice;
                }
            }

            hideAllProductResults();
            updateRowSupplierHint(row, product);
            updateRowAdminPriceHint(row, minPrice);
            validateRowUnitPrice(row);
            calculateTotals();

            const quantityInput = row.querySelector('.quantity');
            if (quantityInput) {
                quantityInput.focus();
                quantityInput.select();
            }
        }

        async function showProductResults(row, searchValue) {
            activeRow = row;
            activeInput = row.querySelector('.item-name');
            const searchText = searchValue.trim();

            if (searchText.length < 1) {
                hideAllProductResults();
                return;
            }

            if (searchController) {
                searchController.abort();
            }
            searchController = new AbortController();

            try {
                const response = await fetch(
                    `{{ route('products.search') }}?q=${encodeURIComponent(searchText)}`,
                    {
                        headers: { Accept: 'application/json' },
                        signal: searchController.signal
                    }
                );

                if (!response.ok) {
                    throw new Error('Product search failed.');
                }

                const products = await response.json();
                currentProducts = products;
                highlightedIndex = -1;

                const prependCatalogBtn = (qText = '') => {
                    const addBtn = document.createElement('button');
                    addBtn.type = 'button';
                    addBtn.className = 'sticky top-0 z-10 w-full px-4 py-2.5 text-left text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50/90 dark:bg-slate-800 hover:bg-blue-100/80 dark:hover:bg-slate-700 border-b border-slate-200 dark:border-slate-700 flex items-center gap-2 cursor-pointer transition';
                    addBtn.innerHTML = `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg><span>+ Add Product to Catalog</span>`;
                    const openModal = (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        window.__editQuotationQuickAddTargetRow = row;
                        hideAllProductResults();
                        if (typeof window.openQuickAddProductModal === 'function') {
                            window.openQuickAddProductModal({ name: qText });
                        }
                    };
                    addBtn.addEventListener('mousedown', openModal);
                    addBtn.addEventListener('click', openModal);
                    productDropdown.prepend(addBtn);
                };

                if (products.length === 0) {
                    productDropdown.innerHTML = `
                        <div class="px-4 py-3.5 text-xs text-slate-500 dark:text-slate-400 text-center font-medium">
                            No catalogue product found for "<span class="text-slate-800 dark:text-slate-200 font-bold">${escapeHtml(searchText)}</span>". Enter custom specification manually.
                        </div>
                    `;
                    prependCatalogBtn(searchText);
                    positionDropdown(activeInput);
                    productDropdown.classList.remove('hidden');
                    return;
                }

                productDropdown.innerHTML = '';
                prependCatalogBtn(searchText);

                products.forEach((product, idx) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.index = idx;
                    button.className = 'product-item-btn w-full px-4 py-3 text-left transition-colors flex items-start justify-between gap-3 cursor-pointer bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/80 border-l-4 border-l-transparent group';

                    const detectedCat = detectCategory(product.name, product.category);
                    const prodSuppliers = detectedCat ? getSuggestedSuppliers(product.name, product.category).slice(0, 2) : [];
                    let catSuppliersHtml = '';
                    if (detectedCat) {
                        catSuppliersHtml = `
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="px-1.5 py-0.5 text-[10px] font-medium rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    ${escapeHtml(detectedCat)}
                                </span>
                                ${prodSuppliers.map(s => `
                                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/50">
                                        Preferred: ${escapeHtml(s.name)}
                                    </span>
                                `).join('')}
                            </div>
                        `;
                    }

                    button.innerHTML = `
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-xs text-slate-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                ${escapeHtml(product.name)}
                            </div>
                            ${product.description ? `
                                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                    ${escapeHtml(product.description)}
                                </div>
                            ` : ''}
                            ${catSuppliersHtml}
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200/80 dark:border-emerald-800/50 shadow-2xs">
                                ${money(product.unit_price)}
                            </span>
                        </div>
                    `;

                    button.addEventListener('mousedown', (event) => {
                        event.preventDefault();
                        selectProduct(row, product);
                    });

                    productDropdown.appendChild(button);
                });

                positionDropdown(activeInput);
                productDropdown.classList.remove('hidden');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    productDropdown.innerHTML = `
                        <div class="px-4 py-3 text-xs text-rose-500 dark:text-rose-400 text-center">
                            Unable to search catalogue products.
                        </div>
                    `;
                    positionDropdown(activeInput);
                    productDropdown.classList.remove('hidden');
                }
            }
        }

        function bindRowEvents(row) {
            const itemNameInput = row.querySelector('.item-name');
            const productIdInput = row.querySelector('.product-id');
            const quantityInput = row.querySelector('.quantity');
            const unitPriceInput = row.querySelector('.unit-price');
            const removeButton = row.querySelector('.remove-row');

            itemNameInput.addEventListener('input', () => {
                productIdInput.value = '';
                updateRowSupplierHint(row);
                clearTimeout(searchTimer);

                searchTimer = setTimeout(() => {
                    showProductResults(row, itemNameInput.value);
                }, 200);
            });

            itemNameInput.addEventListener('focus', () => {
                if (itemNameInput.value.trim() !== '') {
                    showProductResults(row, itemNameInput.value);
                }
            });

            itemNameInput.addEventListener('blur', () => {
                if (!productIdInput.value && currentProducts && currentProducts.length > 0) {
                    const typedText = itemNameInput.value.trim().toLowerCase();
                    const exactMatch = currentProducts.find(p => p.name.trim().toLowerCase() === typedText)
                        || (currentProducts.length === 1 && currentProducts[0].name.toLowerCase().includes(typedText) ? currentProducts[0] : null);
                    if (exactMatch) {
                        selectProduct(row, exactMatch);
                    }
                }
                setTimeout(() => {
                    hideAllProductResults();
                }, 200);
            });

            itemNameInput.addEventListener('keydown', (e) => {
                if (!productDropdown || productDropdown.classList.contains('hidden') || currentProducts.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightedIndex = (highlightedIndex + 1) % currentProducts.length;
                    updateHighlight();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightedIndex = (highlightedIndex - 1 + currentProducts.length) % currentProducts.length;
                    updateHighlight();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const targetIdx = highlightedIndex >= 0 ? highlightedIndex : 0;
                    if (targetIdx >= 0 && targetIdx < currentProducts.length) {
                        selectProduct(row, currentProducts[targetIdx]);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    hideAllProductResults();
                }
            });

            quantityInput.addEventListener('input', calculateTotals);
            row.querySelector('.item-tax-percent')?.addEventListener('input', calculateTotals);
            unitPriceInput.addEventListener('input', () => {
                validateRowUnitPrice(row);
                calculateTotals();
            });
            unitPriceInput.addEventListener('change', () => {
                validateRowUnitPrice(row);
                calculateTotals();
            });

            removeButton.addEventListener('click', () => {
                const rows = document.querySelectorAll('.item-row');

                if (rows.length === 1) {
                    crmAlert('A quotation must contain at least one item.');
                    return;
                }

                hideAllProductResults();
                row.remove();
                renumberRows();
                calculateTotals();
            });
        }

        function renumberRows() {
            itemsBody.querySelectorAll('.item-row').forEach((r, idx) => {
                const numEl = r.querySelector('.row-num');
                if (numEl) numEl.textContent = idx + 1;
            });
        }

        // Global listeners for positioning and click away
        window.addEventListener('scroll', () => {
            if (activeInput && productDropdown && !productDropdown.classList.contains('hidden')) {
                positionDropdown(activeInput);
            }
        }, true);

        window.addEventListener('resize', () => {
            if (activeInput && productDropdown && !productDropdown.classList.contains('hidden')) {
                positionDropdown(activeInput);
            }
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('#quotation-product-dropdown') && !event.target.closest('.item-name')) {
                hideAllProductResults();
            }
        });

        function addNewItemRow() {
            const index = nextItemIndex++;

            itemsBody.insertAdjacentHTML(
                'beforeend',
                template.replaceAll('__INDEX__', index)
            );

            const row = itemsBody.lastElementChild;
            const rowTaxInput = row.querySelector('.item-tax-percent');
            if (rowTaxInput && taxPercentInput && taxPercentInput.value !== '') {
                rowTaxInput.value = taxPercentInput.value;
            }
            bindRowEvents(row);
            renumberRows();
            return row;
        }

        addRowButton.addEventListener('click', () => {
            const row = addNewItemRow();
            row.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            row.querySelector('.item-name').focus();
            calculateTotals();
        });

        document.querySelectorAll('.item-row').forEach((row) => {
            bindRowEvents(row);
            updateRowSupplierHint(row);
            const unitPriceInput = row.querySelector('.unit-price');
            const adminPrice = parseFloat(unitPriceInput?.dataset?.adminPrice) || parseFloat(unitPriceInput?.value) || 0;
            if (unitPriceInput && adminPrice > 0) {
                unitPriceInput.dataset.adminPrice = adminPrice;
                if (isTechnician) {
                    unitPriceInput.min = adminPrice;
                }
                updateRowAdminPriceHint(row, adminPrice);
            }
        });

        // Form submission safety guard for technicians
        const editQuotationForm = document.querySelector('form');
        if (editQuotationForm && isTechnician) {
            editQuotationForm.addEventListener('submit', (e) => {
                let hasViolation = false;
                let firstViolatingRow = null;

                document.querySelectorAll('.item-row').forEach((row) => {
                    if (!validateRowUnitPrice(row)) {
                        hasViolation = true;
                        if (!firstViolatingRow) firstViolatingRow = row;
                    }
                });

                if (hasViolation) {
                    e.preventDefault();
                    if (firstViolatingRow) {
                        const input = firstViolatingRow.querySelector('.unit-price');
                        if (input) {
                            input.focus();
                            input.select();
                        }
                    }
                    if (typeof crmAlert === 'function') {
                        crmAlert('Cannot update quotation: One or more products have a price lower than the Admin scheduled price. You can only quote the same or a higher price.');
                    } else {
                        alert('Cannot update quotation: One or more products have a price lower than the Admin scheduled price. You can only quote the same or a higher price.');
                    }
                }
            });
        }

        // Listen for products created on-the-fly from Quick Add Product modal
        window.addEventListener('product-created-in-catalog', (e) => {
            const product = e.detail;
            if (!product) return;

            let row = window.__editQuotationQuickAddTargetRow || activeRow;
            window.__editQuotationQuickAddTargetRow = null;
            if (!row || row.querySelector('.product-id')?.value) {
                const emptyRow = Array.from(document.querySelectorAll('.item-row')).find(r => !r.querySelector('.product-id')?.value && !r.querySelector('.item-name')?.value);
                row = emptyRow || addNewItemRow();
            }
            selectProduct(row, product);
        });

        taxPercentInput.addEventListener('input', calculateTotals);
        discountInput.addEventListener('input', calculateTotals);

        calculateTotals();
    </script>
</x-app-layout>