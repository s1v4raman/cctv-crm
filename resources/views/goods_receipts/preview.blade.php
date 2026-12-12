<x-app-layout>
    @php
        $poTaxRate = $goodsReceipt->purchaseOrder?->tax_percent > 0 ? (float) $goodsReceipt->purchaseOrder->tax_percent : 18.0;
        $totalAcceptedQty = (int) $goodsReceipt->items->sum('qty_received');
        $grandTotal = $goodsReceipt->items->sum(function ($item) use ($poTaxRate) {
            $qty = (int) $item->qty_received;
            $unitCost = (float) $item->unit_cost;
            $rate = (float) ($item->tax_rate ?? $item->purchaseOrderItem?->tax_rate ?? $item->product?->tax_rate ?? $poTaxRate);
            return round(($qty * $unitCost) * (1 + ($rate / 100.0)), 2);
        });
    @endphp

    <div class="space-y-4">
        {{-- Top Navigation & Action Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xs">
            <div class="flex items-center gap-3">
                <a href="{{ route('goods-receipts.show', $goodsReceipt) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>{{ __('Back to GRN') }}</span>
                </a>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <span>GRN Preview #{{ $goodsReceipt->grn_number }}</span>
                        @if($goodsReceipt->supplier)
                            <span class="text-xs font-normal text-slate-500 dark:text-slate-400">({{ $goodsReceipt->supplier->company_name ?: $goodsReceipt->supplier->name }})</span>
                        @endif
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Total Amount: <strong class="text-slate-900 dark:text-white">₹{{ number_format(round($grandTotal)) }}</strong>
                        &bull; Total Items: <strong>{{ $goodsReceipt->items->count() }}</strong>
                        &bull; Accepted Qty: <strong>{{ $totalAcceptedQty }}</strong>
                        &bull; Supplier: {{ $goodsReceipt->supplier?->company_name ?: ($goodsReceipt->supplier?->name ?? '—') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('goods-receipts.pdf', [$goodsReceipt, 'download' => 1]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>{{ __('Download PDF') }}</span>
                </a>
            </div>
        </div>

        {{-- MAIN VIEWER CONTAINER --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden">
            {{-- TOOLBAR DIRECTLY ABOVE THE VIEWER --}}
            <div class="p-3 sm:p-4 bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700">
                <div class="flex flex-wrap items-center justify-between gap-3 p-2 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 inline-flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#4d8802] animate-pulse"></span>
                            <span>Goods Receipt Note &bull; Inwarded</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button"
                                onclick="toggleGrnFullscreen()"
                                class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-600 transition shadow-2xs flex items-center gap-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                            <span id="grn-fullscreen-text">{{ __('Full Screen') }}</span>
                        </button>

                        <a href="{{ route('goods-receipts.pdf', [$goodsReceipt, 'download' => 1]) }}"
                           class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-600 transition shadow-2xs flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>{{ __('Download') }}</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- LIVE FULL SIZE DOCUMENT VIEWER CONTAINER --}}
            <div id="grn-live-iframe-wrapper" class="relative w-full bg-slate-100 dark:bg-slate-900" style="height: 980px;">
                <iframe id="live-grn-iframe"
                        src="{{ route('goods-receipts.pdf', $goodsReceipt) }}"
                        class="w-full h-full border-none bg-white"
                        title="GRN PDF Live Document">
                </iframe>
            </div>
        </div>
    </div>

    <script>
        function toggleGrnFullscreen() {
            const wrapper = document.getElementById('grn-live-iframe-wrapper');
            const label = document.getElementById('grn-fullscreen-text');
            if (!wrapper) return;

            if (!document.fullscreenElement) {
                if (wrapper.requestFullscreen) {
                    wrapper.requestFullscreen();
                    if (label) label.innerText = 'Exit Full Screen';
                }
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                    if (label) label.innerText = 'Full Screen';
                }
            }
        }

        document.addEventListener('fullscreenchange', () => {
            const label = document.getElementById('grn-fullscreen-text');
            if (!document.fullscreenElement && label) {
                label.innerText = 'Full Screen';
            }
        });
    </script>
</x-app-layout>
