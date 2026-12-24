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
                @if(auth()->user()->isAdmin())
                    <form method="POST"
                          action="{{ route('goods-receipts.destroy', $goodsReceipt) }}"
                          data-confirm="Delete GRN {{ $goodsReceipt->grn_number }}? This will reverse received stock &amp; PO quantities."
                          class="inline m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition cursor-pointer">
                            <span>Delete GRN</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm">
                {{ session('status') }}
            </div>
        @endif

        {{-- Meta Information Cards (Direct Click & Edit for Office Users) --}}
        @if(auth()->user()->isOffice())
            @php
                $grnMetaPoList = $purchaseOrders->map(fn ($po) => [
                    'id' => $po->id,
                    'po_number' => $po->po_number,
                ])->values()->toArray();
                $grnMetaSupplierList = $suppliers->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'company_name' => $s->company_name,
                    'gst_number' => $s->gst_number,
                    'phone' => $s->phone,
                    'address' => $s->address,
                ])->values()->toArray();
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4"
                 x-data="{
                    poList: @js($grnMetaPoList),
                    supList: @js($grnMetaSupplierList),
                    grnNumber: @js($goodsReceipt->grn_number),
                    selectedPoId: @js($goodsReceipt->purchase_order_id ? (string) $goodsReceipt->purchase_order_id : ''),
                    poQuery: @js($goodsReceipt->purchaseOrder?->po_number ?? ''),
                    isPoOpen: false,
                    dcNo: @js($goodsReceipt->delivery_note_no ?? ''),
                    receivedDate: @js($goodsReceipt->received_date?->format('Y-m-d') ?? ''),
                    selectedSupId: @js($goodsReceipt->supplier_id ? (string) $goodsReceipt->supplier_id : ''),
                    supQuery: @js($goodsReceipt->supplier?->company_name ?: ($goodsReceipt->supplier?->name ?? '')),
                    isSupOpen: false,
                    invoiceNo: @js($goodsReceipt->invoice_no ?? ''),
                    invoiceDate: @js($goodsReceipt->invoice_date?->format('Y-m-d') ?? ''),
                    notes: @js($goodsReceipt->notes ?? ''),
                    savingMeta: false,
                    savedMeta: false,
                    activeSup() {
                        return this.supList.find(s => String(s.id) === String(this.selectedSupId)) || null;
                    },
                    filteredPos() {
                        const q = (this.poQuery || '').toLowerCase().trim();
                        if (!q) return this.poList;
                        return this.poList.filter(p => (p.po_number || '').toLowerCase().includes(q));
                    },
                    filteredSups() {
                        const q = (this.supQuery || '').toLowerCase().trim();
                        if (!q) return this.supList;
                        return this.supList.filter(s =>
                            (s.company_name || '').toLowerCase().includes(q) ||
                            (s.name || '').toLowerCase().includes(q) ||
                            (s.gst_number || '').toLowerCase().includes(q)
                        );
                    },
                    selectPo(po) {
                        this.selectedPoId = po ? String(po.id) : '';
                        this.poQuery = po ? po.po_number : '';
                        this.isPoOpen = false;
                        this.saveMeta();
                    },
                    selectSup(sup) {
                        this.selectedSupId = String(sup.id);
                        this.supQuery = sup.company_name || sup.name;
                        this.isSupOpen = false;
                        this.saveMeta();
                    },
                    async saveMeta() {
                        this.savingMeta = true;
                        this.savedMeta = false;
                        try {
                            const res = await fetch(@js(route('goods-receipts.update-items', $goodsReceipt)), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                                },
                                body: JSON.stringify({
                                    grn_number: this.grnNumber,
                                    purchase_order_id: this.selectedPoId || null,
                                    delivery_note_no: this.dcNo || null,
                                    received_date: this.receivedDate,
                                    supplier_id: this.selectedSupId,
                                    invoice_no: this.invoiceNo || null,
                                    invoice_date: this.invoiceDate || null,
                                    notes: this.notes || null,
                                })
                            });
                            if (res.ok) {
                                this.savedMeta = true;
                                setTimeout(() => { this.savedMeta = false; }, 2200);
                            }
                        } catch (e) {} finally {
                            this.savingMeta = false;
                        }
                    }
                 }">
                {{-- Card 1: Receipt Metadata --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Receipt Metadata</div>
                        <span x-show="savingMeta" x-cloak class="text-[10px] font-semibold text-blue-600">Saving...</span>
                        <span x-show="savedMeta" x-cloak class="text-[10px] font-semibold text-emerald-600">Saved ✓</span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">GRN Number:</span>
                            <input type="text" form="grn-inline-items-form" name="grn_number" value="{{ $goodsReceipt->grn_number }}" x-model="grnNumber" @change="saveMeta()"
                                   style="width: 196px !important; max-width: 196px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left font-mono font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>

                        <div class="relative" @click.away="isPoOpen = false">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 shrink-0 text-xs font-medium">PO Number:</span>
                                <div class="flex items-center gap-1.5 justify-end" style="width: 196px !important; max-width: 196px !important;">
                                    <input type="hidden" form="grn-inline-items-form" name="purchase_order_id" :value="selectedPoId">
                                    <input type="text"
                                           x-model="poQuery"
                                           @focus="isPoOpen = true"
                                           @input="isPoOpen = true"
                                           @keydown.escape="isPoOpen = false"
                                           autocomplete="off"
                                           placeholder="Direct Inward (No PO)"
                                           style="width: 124px !important; max-width: 124px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                           class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left font-mono font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                                    <button type="button"
                                            @click="isPoOpen = !isPoOpen"
                                            style="width: 66px !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11px !important; font-weight: 600 !important; border-radius: 6px !important;"
                                            class="inline-flex items-center justify-center gap-1 border border-indigo-200 dark:border-indigo-800 bg-indigo-50/80 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 transition cursor-pointer shrink-0">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                                        <span>Search</span>
                                    </button>
                                </div>
                            </div>
                            <div x-show="isPoOpen" x-cloak style="display: none;"
                                 class="absolute left-0 right-0 mt-1 z-50 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden max-h-52 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                <button type="button" @mousedown.prevent="selectPo(null)"
                                        class="w-full px-3.5 py-2 text-left text-xs cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60"
                                        style="background-color: transparent; justify-content: flex-start !important;">
                                    Direct Inward (No PO)
                                </button>
                                <template x-for="po in filteredPos()" :key="po.id">
                                    <button type="button" @mousedown.prevent="selectPo(po)"
                                            class="w-full px-3.5 py-2 text-left text-xs cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60"
                                            style="background-color: transparent; justify-content: flex-start !important;">
                                        <span x-text="po.po_number"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">DC No:</span>
                            <input type="text" form="grn-inline-items-form" name="delivery_note_no" value="{{ $goodsReceipt->delivery_note_no ?? '' }}" x-model="dcNo" @change="saveMeta()" placeholder="None"
                                   style="width: 196px !important; max-width: 196px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left font-mono font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Received Date:</span>
                            <input type="date" form="grn-inline-items-form" name="received_date" value="{{ $goodsReceipt->received_date?->format('Y-m-d') ?? '' }}" x-model="receivedDate" @change="saveMeta()"
                                   style="width: 196px !important; max-width: 196px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left font-medium text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- Card 2: Supplier Details --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Supplier Details</div>
                    <div class="space-y-2 text-sm">
                        <div class="relative" @click.away="isSupOpen = false">
                            <input type="hidden" form="grn-inline-items-form" name="supplier_id" :value="selectedSupId">
                            <div class="flex items-center gap-1.5">
                                <input type="text"
                                       x-model="supQuery"
                                       @focus="isSupOpen = true"
                                       @input="isSupOpen = true"
                                       @keydown.escape="isSupOpen = false"
                                       autocomplete="off"
                                       placeholder="Search supplier..."
                                       style="height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 8px !important; font-size: 12.5px !important; border-radius: 6px !important;"
                                       class="crm-input w-full font-bold text-slate-900 dark:text-white text-left">
                                <button type="button"
                                        @click="isSupOpen = !isSupOpen"
                                        style="height: 28px !important; min-height: 28px !important; max-height: 28px !important; padding: 0 9px !important; font-size: 11px !important; font-weight: 600 !important; border-radius: 6px !important;"
                                        class="inline-flex items-center gap-1 border border-indigo-200 dark:border-indigo-800 bg-indigo-50/80 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 transition cursor-pointer shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                                    <span>Search</span>
                                </button>
                            </div>
                            <div x-show="isSupOpen" x-cloak style="display: none;"
                                 class="absolute left-0 right-0 mt-1 z-50 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="sup in filteredSups()" :key="sup.id">
                                    <button type="button" @mousedown.prevent="selectSup(sup)"
                                            class="w-full px-3.5 py-2 text-left text-xs cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 flex flex-col items-start"
                                            style="background-color: transparent; justify-content: flex-start !important; align-items: flex-start !important;">
                                        <span class="truncate w-full" x-text="sup.company_name || sup.name"></span>
                                        <span x-show="sup.gst_number" class="text-[10px] text-slate-500 font-mono" x-text="'GSTIN: ' + sup.gst_number"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="text-xs">
                            <span class="text-slate-500">GSTIN:</span>
                            <strong class="font-mono text-slate-900 dark:text-white" x-text="activeSup()?.gst_number || '—'"></strong>
                        </div>
                        <div class="text-xs text-slate-500 leading-snug" x-text="activeSup()?.address || ''"></div>
                    </div>
                </div>

                {{-- Card 3: Warehouse Verification --}}
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Warehouse Verification</div>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Invoice No.:</span>
                            <input type="text" form="grn-inline-items-form" name="invoice_no" value="{{ $goodsReceipt->invoice_no ?? '' }}" x-model="invoiceNo" @change="saveMeta()" placeholder="—"
                                   style="width: 196px !important; max-width: 196px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left font-mono font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Invoice Date:</span>
                            <input type="date" form="grn-inline-items-form" name="invoice_date" value="{{ $goodsReceipt->invoice_date?->format('Y-m-d') ?? '' }}" x-model="invoiceDate" @change="saveMeta()"
                                   style="width: 196px !important; max-width: 196px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left font-medium text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 shrink-0 text-xs font-medium">Notes:</span>
                            <input type="text" form="grn-inline-items-form" name="notes" value="{{ $goodsReceipt->notes ?? '' }}" x-model="notes" @change="saveMeta()" placeholder="Verification notes..."
                                   style="width: 196px !important; max-width: 196px !important; min-width: 0 !important; height: 28px !important; min-height: 28px !important; max-height: 28px !important; box-sizing: border-box !important; padding: 0 8px !important; font-size: 11.5px !important; border-radius: 6px !important;"
                                   class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-left text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                </div>
            </div>
        @else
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
                        @if($goodsReceipt->notes)
                            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-400">
                                <strong>Notes:</strong> {{ $goodsReceipt->notes }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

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

            $amountInWords = \App\Models\Quotation::indianRupeesWords((int) round($displayGrandTotal));

            $fmt = fn (float $v): string => number_format($v, 2, '.', '');
            $fmtRate = fn (float $r): string => fmod($r, 1.0) == 0.0 ? (string) (int) $r : rtrim(rtrim(number_format($r, 2, '.', ''), '0'), '.');
        @endphp

        {{-- PO-Format Inwarded Line Items & Tax Summary --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="font-bold text-slate-900 dark:text-white">Line Items ({{ $goodsReceipt->items->count() }})</h3>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                            GRN Mode: With Product Cost
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Search catalogue products or enter a custom specification.</p>
                </div>
            </div>

            <div class="p-5 space-y-4">
                @if(auth()->user()->isOffice())
                    <form method="POST" action="{{ route('goods-receipts.update-items', $goodsReceipt) }}" id="grn-inline-items-form">
                        @csrf
                        <div class="border border-slate-200 dark:border-slate-700 rounded-[10px] overflow-x-auto">
                        <table class="w-full border-collapse text-xs crm-line-cards-table" style="table-layout: fixed; min-width: 960px;">
                            <colgroup>
                                <col style="width: 36px;">
                                <col>
                                <col style="width: 140px;">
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
                            <tbody id="grn-show-items-body" class="divide-y divide-slate-200 dark:divide-slate-700/70">
                                @forelse($goodsReceipt->items as $index => $item)
                                    @php
                                        $qty = (int) $item->qty_received;
                                        $unitPrice = (float) $item->unit_cost;
                                        $rate = (float) ($item->tax_rate ?? $item->purchaseOrderItem?->tax_rate ?? $item->product?->tax_rate ?? $poTaxRate);
                                        $hsn = trim((string) ($item->hsn_code ?: ($item->purchaseOrderItem?->hsn_code ?: ($item->product?->hsn_code ?: ''))));
                                        $unit = (string) ($item->unit ?: ($item->purchaseOrderItem?->unit ?: ($item->product?->unit ?: 'Nos')));
                                        $itemName = $item->item_name ?: ($item->product?->name ?: ($item->purchaseOrderItem?->item_name ?? 'Item'));
                                        $itemSku = $item->sku ?: ($item->product?->sku ?: ($item->purchaseOrderItem?->sku ?? ''));
                                        $lineBase = round($qty * $unitPrice, 2);
                                        $lineAmount = round($lineBase * (1 + ($rate / 100.0)), 2);
                                    @endphp
                                    <tr class="grn-show-item-row hover:bg-slate-50/70 dark:hover:bg-slate-800/40 align-top" id="grn-item-row-{{ $item->id }}">
                                        <td class="crm-lc-index text-center font-semibold text-slate-500 dark:text-slate-400 px-2 py-3 border-r border-slate-200 dark:border-slate-700" style="width: 36px; min-width: 36px; max-width: 36px;">
                                            <span class="crm-line-card-badge grn-row-index">{{ $index + 1 }}</span>
                                            <span class="crm-line-card-title">Line item</span>
                                        </td>
                                        <td class="crm-lc-item min-w-[200px] px-2 py-2.5">
                                            <label for="grns-item-name-{{ $index }}" class="crm-line-card-label">Item / Product</label>
                                            <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                                            <input type="hidden" class="grn-product-id" name="items[{{ $index }}][product_id]" value="{{ $item->product_id ?? '' }}">
                                            <div class="relative">
                                                <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                <input id="grns-item-name-{{ $index }}" aria-label="Item / Product" type="text" name="items[{{ $index }}][item_name]" value="{{ $itemName }}" autocomplete="off" required placeholder="Search camera, NVR, cable..." class="item-name grn-item-name w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                                            </div>
                                        </td>
                                        <td class="crm-lc-desc px-2 py-2.5">
                                            <label for="grns-item-sku-{{ $index }}" class="crm-line-card-label">Serial Number</label>
                                            <input id="grns-item-sku-{{ $index }}" aria-label="Serial Number" type="text" name="items[{{ $index }}][sku]" value="{{ $itemSku }}" placeholder="Serial Number" class="grn-item-sku w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                                        </td>
                                        <td class="crm-lc-hsn px-1 py-2.5">
                                            <label for="grns-item-hsn-{{ $index }}" class="crm-line-card-label">HSN/SAC Code</label>
                                            <input id="grns-item-hsn-{{ $index }}" aria-label="HSN/SAC Code" type="text" name="items[{{ $index }}][hsn_code]" value="{{ $hsn }}" maxlength="8" placeholder="85258900" class="grn-item-hsn w-full min-w-0 max-w-full box-border h-9 px-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold text-center">
                                        </td>
                                        <td class="crm-lc-qty text-center px-1 py-2.5">
                                            <label for="grns-item-qty-{{ $index }}" class="crm-line-card-label">Qty</label>
                                            <input id="grns-item-qty-{{ $index }}" aria-label="Qty" type="number" step="1" min="0" name="items[{{ $index }}][qty_received]" value="{{ $qty }}" class="grn-item-qty no-spinner w-full min-w-0 max-w-full box-border h-9 text-center px-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white font-mono">
                                        </td>
                                        <td class="crm-lc-unit px-1.5 py-2.5">
                                            <label for="grns-item-unit-{{ $index }}" class="crm-line-card-label">Unit</label>
                                            <select id="grns-item-unit-{{ $index }}" aria-label="Unit" name="items[{{ $index }}][unit]" data-searchable="false" class="grn-item-unit w-full min-w-0 max-w-full box-border h-9 px-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium">
                                                @foreach(['Nos', 'Mtr', 'Box', 'Set', 'Job'] as $uOpt)
                                                    <option value="{{ $uOpt }}" @selected($unit === $uOpt)>{{ $uOpt }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="crm-lc-price text-right px-1.5 py-2.5" style="white-space: nowrap;">
                                            <label for="grns-item-price-{{ $index }}" class="crm-line-card-label">Price (₹)</label>
                                            <input id="grns-item-price-{{ $index }}" aria-label="Price (₹)" type="number" step="0.01" min="0" name="items[{{ $index }}][unit_cost]" value="{{ $unitPrice }}" class="grn-item-cost w-full min-w-0 max-w-full box-border h-9 text-right px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                        </td>
                                        <td class="crm-lc-gst text-right px-1.5 py-2.5" style="white-space: nowrap;">
                                            <label for="grns-item-gst-{{ $index }}" class="crm-line-card-label">GST %</label>
                                            <select id="grns-item-gst-{{ $index }}" aria-label="GST %" name="items[{{ $index }}][tax_rate]" data-searchable="false" class="grn-item-tax w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono px-2">
                                                @foreach([0, 5, 12, 18, 28] as $gstOpt)
                                                    <option value="{{ $gstOpt }}" @selected(abs($rate - $gstOpt) < 0.001)>{{ $gstOpt }}%</option>
                                                @endforeach
                                            </select>
                                            <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap">&#8377;{{ $fmt(round($lineBase * ($rate / 100.0), 2)) }}</div>
                                        </td>
                                        <td class="grn-row-subtotal crm-lc-total text-right font-mono px-2 py-2.5" style="white-space: nowrap;">
                                            <span class="crm-line-card-base-hint">Base &#8377;{{ $fmt($lineBase) }} + {{ $fmtRate($rate) }}% GST</span>
                                            <span class="crm-lc-subtotal-val font-bold text-xs text-slate-900 dark:text-white">&#8377;{{ $fmt($lineBase) }}</span>
                                        </td>
                                        <td class="crm-lc-action text-center px-1.5 py-2.5 pt-4">
                                            <button type="submit" form="delete-grn-item-{{ $item->id }}" aria-label="Remove line item" title="Remove line item" class="crm-remove-icon-btn inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[var(--danger-bg)] text-[var(--danger-text)] transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="grn-show-empty-row">
                                        <td colspan="10" class="text-center py-6 text-slate-500 text-sm">No items on this GRN yet. Click <strong>Add Row</strong> below.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="max-lg:hidden">
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-700 font-bold text-xs text-slate-900 dark:text-white">
                                    <td></td>
                                    <td colspan="3" class="px-2.5 py-2.5">Total</td>
                                    <td id="grn-show-tfoot-qty" class="px-2 py-2.5 text-center font-mono">{{ $totalAcceptedQty }}</td>
                                    <td></td>
                                    <td></td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span id="grn-show-tfoot-tax" class="font-mono font-extrabold">&#8377;{{ $fmt($displayTaxAmount) }}</span>
                                    </td>
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        <span id="grn-show-tfoot-base" class="font-mono font-extrabold text-blue-600 dark:text-amber-400">&#8377;{{ $fmt($displaySubtotal) }}</span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                        </div>

                        <div class="mt-4 mb-4">
                            <button type="button"
                                    id="grn-show-add-item-btn"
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
                    <div class="p-4 sm:p-5 space-y-4 border-t border-slate-200 dark:border-slate-800">
                        {{-- Order Amount in Words & Amounts --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start text-xs">
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-1">
                                <div class="font-bold text-slate-700 dark:text-slate-300 text-xs">Order Amount in Words</div>
                                <div class="font-semibold text-slate-900 dark:text-white text-sm">{{ $amountInWords }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 overflow-hidden">
                                <div class="px-4 py-2 font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-700">Amounts</div>
                                <div class="divide-y divide-slate-200 dark:divide-slate-700">
                                    <div class="px-4 py-2 flex items-center justify-between">
                                        <span class="text-slate-600 dark:text-slate-400">Subtotal</span>
                                        <span class="font-mono font-bold text-slate-900 dark:text-white">&#8377; {{ $fmt($displaySubtotal) }}</span>
                                    </div>
                                    <div class="px-4 py-2 flex items-center justify-between">
                                        <span class="text-slate-600 dark:text-slate-400">CGST@9%</span>
                                        <span class="font-mono font-bold text-slate-900 dark:text-white">&#8377; {{ $fmt($cgstAmount) }}</span>
                                    </div>
                                    <div class="px-4 py-2 flex items-center justify-between">
                                        <span class="text-slate-600 dark:text-slate-400">SGST@9%</span>
                                        <span class="font-mono font-bold text-slate-900 dark:text-white">&#8377; {{ $fmt($sgstAmount) }}</span>
                                    </div>
                                    <div class="px-4 py-2.5 flex items-center justify-between font-bold bg-slate-50/70 dark:bg-slate-800/40">
                                        <span class="text-slate-900 dark:text-white">Grand Total</span>
                                        <span class="font-mono text-base font-extrabold text-blue-600 dark:text-amber-400">&#8377; {{ $fmt($displayGrandTotal) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- HSN / SAC Tax Summary Table --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                            <table class="w-full border-collapse text-xs text-slate-800 dark:text-slate-200">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white font-bold border-b border-slate-200 dark:border-slate-700">
                                        <th rowspan="2" class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-left align-middle">HSN/ SAC</th>
                                        <th rowspan="2" class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right align-middle">Taxable amount</th>
                                        <th colspan="2" class="border-r border-b border-slate-200 dark:border-slate-700 px-3 py-1.5 text-center">CGST</th>
                                        <th colspan="2" class="border-r border-b border-slate-200 dark:border-slate-700 px-3 py-1.5 text-center">SGST</th>
                                        <th rowspan="2" class="px-3 py-2 text-right align-middle">Total Tax Amount</th>
                                    </tr>
                                    <tr class="bg-slate-50 dark:bg-slate-800/70 text-slate-700 dark:text-slate-300 font-bold border-b border-slate-200 dark:border-slate-700">
                                        <th class="border-r border-slate-200 dark:border-slate-700 px-3 py-1.5 text-center">Rate</th>
                                        <th class="border-r border-slate-200 dark:border-slate-700 px-3 py-1.5 text-right">Amount</th>
                                        <th class="border-r border-slate-200 dark:border-slate-700 px-3 py-1.5 text-center">Rate</th>
                                        <th class="border-r border-slate-200 dark:border-slate-700 px-3 py-1.5 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                    @forelse($hsnGroups as $grp)
                                        <tr>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-left font-mono font-semibold">{{ $grp['hsn'] }}</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['taxable']) }}</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-center">{{ $fmtRate($grp['half_rate']) }}%</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['cgst']) }}</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-center">{{ $fmtRate($grp['half_rate']) }}%</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($grp['sgst']) }}</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold whitespace-nowrap">&#8377; {{ $fmt($grp['total_tax']) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-left">—</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right">&#8377; 0.00</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-center">0%</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right">&#8377; 0.00</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-center">0%</td>
                                            <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right">&#8377; 0.00</td>
                                            <td class="px-3 py-2 text-right">&#8377; 0.00</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-700 font-bold text-slate-900 dark:text-white">
                                        <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-center">Total</td>
                                        <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($displaySubtotal) }}</td>
                                        <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2"></td>
                                        <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($cgstAmount) }}</td>
                                        <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2"></td>
                                        <td class="border-r border-slate-200 dark:border-slate-700 px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($sgstAmount) }}</td>
                                        <td class="px-3 py-2 text-right font-mono whitespace-nowrap">&#8377; {{ $fmt($displayTaxAmount) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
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
                const base = qty * cost;
                const gst = base * (tax / 100);
                const gstHint = row.querySelector('.item-gst-amount-hint');
                if (gstHint) {
                    gstHint.textContent = formatInr(gst);
                }
                const subCell = row.querySelector('.grn-row-subtotal');
                if (subCell) {
                    subCell.innerHTML = `<span class="crm-line-card-base-hint">Base ${formatInr(base)} + ${tax}% GST</span><span class="crm-lc-subtotal-val font-bold text-xs text-slate-900 dark:text-white">${formatInr(base)}</span>`;
                }
                let totQty = 0, totTax = 0, totBase = 0;
                itemsBody.querySelectorAll('tr.grn-show-item-row').forEach((r) => {
                    const q = parseFloat(r.querySelector('.grn-item-qty')?.value) || 0;
                    const c = parseFloat(r.querySelector('.grn-item-cost')?.value) || 0;
                    const t = parseFloat(r.querySelector('.grn-item-tax')?.value) || 0;
                    const b = q * c;
                    totQty += q;
                    totBase += b;
                    totTax += b * (t / 100);
                });
                const tq = document.getElementById('grn-show-tfoot-qty');
                if (tq) tq.textContent = String(totQty);
                const tt = document.getElementById('grn-show-tfoot-tax');
                if (tt) tt.textContent = formatInr(totTax);
                const tb = document.getElementById('grn-show-tfoot-base');
                if (tb) tb.textContent = formatInr(totBase);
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

            let lowStockOnly = false;

            async function searchProducts(row, query) {
                activeRow = row;
                activeInput = row.querySelector('.grn-item-name');
                const q = (query || '').trim();
                if (!q && !lowStockOnly) { hideDropdown(); return; }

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
                    const addNewBtnHtml = `<div class="sticky top-0 z-10 w-full px-3.5 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2"><button type="button" id="grn-dd-add-product-btn" class="text-left text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline transition cursor-pointer">+ Add New Product to Catalog</button><button type="button" id="grn-dd-low-stock-btn" class="${lowBtnClass}">Low Stock</button></div>`;
                    if (!Array.isArray(products) || products.length === 0) {
                        dd.innerHTML = addNewBtnHtml + `<div class="px-3 py-2.5 text-xs text-slate-500">No catalog product found for "<strong>${escapeHtml(q)}</strong>". Custom item name will be saved.</div>`;
                    } else {
                        dd.innerHTML = addNewBtnHtml + products.map((p, idx) => {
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

                        dd.querySelectorAll('button[data-idx]').forEach((btn) => {
                            btn.addEventListener('mousedown', (e) => {
                                e.preventDefault();
                                selectProductForRow(activeRow, products[parseInt(btn.dataset.idx, 10)]);
                            });
                        });
                    }
                    const addProdBtn = dd.querySelector('#grn-dd-add-product-btn');
                    if (addProdBtn) {
                        addProdBtn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            window._grnShowQuickAddTargetRow = activeRow;
                            const prefill = activeInput ? activeInput.value : q;
                            hideDropdown();
                            if (window.openQuickAddProductModal) {
                                window.openQuickAddProductModal({ prefillName: prefill });
                            }
                        });
                    }
                    const lowStockBtn = dd.querySelector('#grn-dd-low-stock-btn');
                    if (lowStockBtn) {
                        lowStockBtn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            lowStockOnly = !lowStockOnly;
                            searchProducts(activeRow, activeInput ? activeInput.value : q);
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
                tr.className = 'grn-show-item-row bg-blue-50/40 dark:bg-blue-950/20 align-top';
                tr.innerHTML = `
                    <td class="crm-lc-index text-center font-semibold text-slate-500 dark:text-slate-400 px-2 py-3 border-r border-slate-200 dark:border-slate-700" style="width: 36px; min-width: 36px; max-width: 36px;">
                        <span class="crm-line-card-badge grn-row-index">${rowNum}</span>
                        <span class="crm-line-card-title">Line item</span>
                    </td>
                    <td class="crm-lc-item min-w-[200px] px-2 py-2.5">
                        <label for="grns-item-name-${idx}" class="crm-line-card-label">Item / Product</label>
                        <input type="hidden" class="grn-product-id" name="items[${idx}][product_id]" value="${escapeHtml(prefill?.id || '')}">
                        <div class="relative">
                            <svg class="crm-line-card-search-icon w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input id="grns-item-name-${idx}" aria-label="Item / Product" type="text" name="items[${idx}][item_name]" value="${escapeHtml(prefill?.name || '')}" autocomplete="off" required placeholder="Search camera, NVR, cable..." class="item-name grn-item-name w-full h-9 px-2.5 rounded-lg border border-blue-300 dark:border-blue-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </td>
                    <td class="crm-lc-desc px-2 py-2.5">
                        <label for="grns-item-sku-${idx}" class="crm-line-card-label">Serial Number</label>
                        <input id="grns-item-sku-${idx}" aria-label="Serial Number" type="text" name="items[${idx}][sku]" value="${escapeHtml(prefill?.sku || '')}" placeholder="Serial Number" class="grn-item-sku w-full h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                    </td>
                    <td class="crm-lc-hsn px-1 py-2.5">
                        <label for="grns-item-hsn-${idx}" class="crm-line-card-label">HSN/SAC Code</label>
                        <input id="grns-item-hsn-${idx}" aria-label="HSN/SAC Code" type="text" name="items[${idx}][hsn_code]" value="${escapeHtml(prefill?.hsn_code || '')}" maxlength="8" placeholder="85258900" class="grn-item-hsn w-full min-w-0 max-w-full box-border h-9 px-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold text-center">
                    </td>
                    <td class="crm-lc-qty text-center px-1 py-2.5">
                        <label for="grns-item-qty-${idx}" class="crm-line-card-label">Qty</label>
                        <input id="grns-item-qty-${idx}" aria-label="Qty" type="number" step="1" min="0" name="items[${idx}][qty_received]" value="1" class="grn-item-qty no-spinner w-full min-w-0 max-w-full box-border h-9 text-center px-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white font-mono">
                    </td>
                    <td class="crm-lc-unit px-1.5 py-2.5">
                        <label for="grns-item-unit-${idx}" class="crm-line-card-label">Unit</label>
                        <select id="grns-item-unit-${idx}" aria-label="Unit" name="items[${idx}][unit]" data-searchable="false" class="grn-item-unit w-full min-w-0 max-w-full box-border h-9 px-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium">
                            <option value="Nos" ${(prefill?.unit || 'Nos') === 'Nos' ? 'selected' : ''}>Nos</option>
                            <option value="Mtr" ${prefill?.unit === 'Mtr' ? 'selected' : ''}>Mtr</option>
                            <option value="Box" ${prefill?.unit === 'Box' ? 'selected' : ''}>Box</option>
                            <option value="Set" ${prefill?.unit === 'Set' ? 'selected' : ''}>Set</option>
                            <option value="Job" ${prefill?.unit === 'Job' ? 'selected' : ''}>Job</option>
                        </select>
                    </td>
                    <td class="crm-lc-price text-right px-1.5 py-2.5" style="white-space: nowrap;">
                        <label for="grns-item-price-${idx}" class="crm-line-card-label">Price (₹)</label>
                        <input id="grns-item-price-${idx}" aria-label="Price (₹)" type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" value="${cost}" class="grn-item-cost w-full min-w-0 max-w-full box-border h-9 text-right px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                    </td>
                    <td class="crm-lc-gst text-right px-1.5 py-2.5" style="white-space: nowrap;">
                        <label for="grns-item-gst-${idx}" class="crm-line-card-label">GST %</label>
                        <select id="grns-item-gst-${idx}" aria-label="GST %" name="items[${idx}][tax_rate]" data-searchable="false" class="grn-item-tax w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold font-mono px-2">
                            <option value="0" ${Number(defaultTax) === 0 ? 'selected' : ''}>0%</option>
                            <option value="5" ${Number(defaultTax) === 5 ? 'selected' : ''}>5%</option>
                            <option value="12" ${Number(defaultTax) === 12 ? 'selected' : ''}>12%</option>
                            <option value="18" ${Number(defaultTax) === 18 ? 'selected' : ''}>18%</option>
                            <option value="28" ${Number(defaultTax) === 28 ? 'selected' : ''}>28%</option>
                        </select>
                        <div class="item-gst-amount-hint mt-1 text-[10px] text-amber-600 dark:text-amber-400 font-medium text-right whitespace-nowrap">${formatInr(cost * (defaultTax / 100))}</div>
                    </td>
                    <td class="grn-row-subtotal crm-lc-total text-right font-mono px-2 py-2.5" style="white-space: nowrap;">
                        <span class="crm-line-card-base-hint">Base ${formatInr(cost)} + ${defaultTax}% GST</span>
                        <span class="crm-lc-subtotal-val font-bold text-xs text-slate-900 dark:text-white">${formatInr(cost)}</span>
                    </td>
                    <td class="crm-lc-action text-center px-2 py-2.5 pt-4">
                        <button type="button" aria-label="Remove line item" title="Remove line item" class="grn-remove-unsaved-row crm-remove-icon-btn inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[var(--danger-bg)] text-[var(--danger-text)] transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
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

            itemsBody.addEventListener('change', (e) => {
                const row = e.target.closest('tr.grn-show-item-row');
                if (!row) return;
                if (e.target.classList.contains('grn-item-tax')) {
                    updateRowSubtotal(row);
                }
            });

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
                    if (window._grnShowQuickAddTargetRow && document.body.contains(window._grnShowQuickAddTargetRow)) {
                        selectProductForRow(window._grnShowQuickAddTargetRow, e.detail);
                        window._grnShowQuickAddTargetRow = null;
                    } else {
                        appendNewItemRow(e.detail);
                    }
                }
            });
        })();
    </script>
    @endif
</x-app-layout>
