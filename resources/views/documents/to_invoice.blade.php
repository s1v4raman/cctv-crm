<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white font-heading tracking-tight">Ready to invoice</h2>
                    <span class="text-xs font-bold uppercase tracking-wider bg-amber-500/10 text-amber-600 dark:text-amber-400 px-2.5 py-1 rounded border border-amber-200 dark:border-amber-500/30">Billing Queue</span>
                </div>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Select new uninvoiced Delivery Challans to merge into a Tax Invoice, or view already generated Tax Invoices</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 font-bold text-xs border border-amber-300 dark:border-amber-800">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                    <span>{{ $totalUninvoicedCount }} Uninvoiced DC(s)</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6 pb-20"
         x-data="{
             selectedDcIds: [],
             allDcIds: {{ \Illuminate\Support\Js::from($uninvoicedDcIds) }},
             previewModalOpen: false,
             previewUrl: '',
             previewTitle: '',
             toggleAllDcs(checked) {
                 this.selectedDcIds = checked ? [...this.allDcIds] : [];
             },
             mergeDcsToInvoice() {
                 if (!this.selectedDcIds.length) return;
                 const baseUrl = '{{ route('quotations.create-general') }}';
                 const params = new URLSearchParams({
                     doc_type: 'invoice',
                     merge_dc_ids: this.selectedDcIds.join(','),
                 });
                 window.location.href = `${baseUrl}?${params.toString()}`;
             },
             openPreviewModal(url, title) {
                 this.previewUrl = url;
                 this.previewTitle = title || 'Document Preview';
                 this.previewModalOpen = true;
             }
         }">

        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
            </div>
        @endif

        {{-- Filter & Search Bar --}}
        <div class="p-4 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs flex flex-col lg:flex-row flex-wrap items-stretch lg:items-center justify-between gap-3">
            <form method="GET" action="{{ route('documents.to-invoice') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 w-full lg:w-auto lg:flex-1 min-w-0">
                <div class="relative w-full sm:w-64 md:w-72 flex items-center">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input aria-label="Search DC number, customer, item" type="text" name="search" value="{{ $search }}" placeholder="Search DC #, Invoice #, customer..." style="padding-left: 2.5rem !important;" class="crm-input h-9 w-full text-xs">
                </div>

                <div class="flex items-center flex-wrap gap-2 w-full sm:w-auto">
                    <select aria-label="Customer" name="customer" onchange="this.form.submit()" class="crm-input h-9 text-xs min-w-[190px]">
                        <option value="all">All Customers</option>
                        @foreach($customers as $cust)
                            <option value="{{ $cust->id }}" {{ (string) $customerFilter === (string) $cust->id ? 'selected' : '' }}>
                                {{ $cust->customer_name }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn-primary h-9 px-4 text-xs">Filter</button>
                    @if($search || $customerFilter !== 'all')
                        <a href="{{ route('documents.to-invoice') }}" class="btn-secondary h-9 px-3 text-xs flex items-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button"
                        @click="mergeDcsToInvoice()"
                        :disabled="selectedDcIds.length === 0"
                        class="px-3.5 h-9 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-45 disabled:cursor-not-allowed transition flex items-center gap-1.5 cursor-pointer">
                    <span>Merge &amp; Create New Invoice</span>
                    <template x-if="selectedDcIds.length > 0">
                        <span class="px-1.5 py-0.5 rounded bg-white/20 text-[10px]" x-text="selectedDcIds.length"></span>
                    </template>
                </button>
                <a href="{{ route('quotations.create-general', ['doc_type' => 'challan']) }}" class="btn-primary h-9 px-3.5 text-xs flex items-center">
                    Create Delivery Challan
                </a>
            </div>
        </div>

        {{-- Documents & Delivery Challans Table --}}
        <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm font-heading">Documents &amp; Delivery Challans</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Only new uninvoiced Delivery Challans can be selected to generate a Tax Invoice</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-12">
                                <input type="checkbox"
                                       @change="toggleAllDcs($event.target.checked)"
                                       :checked="allDcIds.length > 0 && selectedDcIds.length === allDcIds.length"
                                       :disabled="allDcIds.length === 0"
                                       aria-label="Select all uninvoiced Delivery Challans"
                                       class="rounded border-slate-300 text-blue-600 cursor-pointer disabled:opacity-40">
                            </th>
                            <th class="px-5 py-3.5">Type &amp; Title</th>
                            <th class="px-5 py-3.5">DC Number &amp; Date</th>
                            <th class="px-5 py-3.5">Items Summary</th>
                            <th class="px-5 py-3.5 text-center">Invoice Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($deliveryChallans as $dc)
                            @php
                                $dcItemsSummary = $dc->items->take(3)->map(fn ($i) => ($i->item_name ?: 'Item') . ' × ' . (int) $i->quantity)->implode(', ');
                                if ($dc->items->count() > 3) {
                                    $dcItemsSummary .= ' +' . ($dc->items->count() - 3) . ' more';
                                }
                                $resolvedInv = $dc->resolved_tax_invoice;
                                $legacyInv = $dc->invoices->first();
                                $isInvoiced = (bool) ($resolvedInv || $legacyInv);

                                $dcNoDisplay = $dc->getFormattedChallanNo($dc->pdf_format ?? '1');
                                $dcPreviewUrl = route('quotations.preview-pdf', ['quotation' => $dc, 'format' => $dc->pdf_format ?? '1', 'doc_type' => 'challan']);

                                $invNoDisplay = null;
                                $invPreviewUrl = null;
                                if ($resolvedInv) {
                                    $invNoDisplay = $resolvedInv->getFormattedInvoiceNo($resolvedInv->pdf_format ?? '1');
                                    $invPreviewUrl = route('quotations.preview-pdf', ['quotation' => $resolvedInv, 'format' => $resolvedInv->pdf_format ?? '1', 'doc_type' => 'invoice']);
                                } elseif ($legacyInv) {
                                    $invNoDisplay = $legacyInv->invoice_no;
                                }
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 cursor-pointer {{ $isInvoiced ? 'bg-slate-50/40 dark:bg-slate-900/40' : '' }}"
                                @click="openPreviewModal(@js($dcPreviewUrl), @js('Delivery Challan: ' . $dcNoDisplay))">
                                <td class="px-4 py-3.5 text-center" @click.stop>
                                    @if($isInvoiced)
                                        <input type="checkbox"
                                               disabled
                                               title="Already invoiced ({{ $invNoDisplay }}) — cannot create a duplicate invoice"
                                               class="rounded border-slate-300 opacity-35 cursor-not-allowed">
                                    @else
                                        <input type="checkbox"
                                               value="{{ $dc->id }}"
                                               x-model="selectedDcIds"
                                               aria-label="Select {{ $dcNoDisplay }}"
                                               class="rounded border-slate-300 text-blue-600 cursor-pointer">
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        {{ $dc->lead?->customer_name ?? 'Delivery Challan' }}
                                    </div>
                                    <div class="text-xs text-blue-600 dark:text-blue-400 font-semibold">
                                        Delivery Challan &bull; {{ $dc->items->count() }} item(s)
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $dcNoDisplay }}</span>
                                    <div class="text-[11px] text-slate-400">
                                        {{ optional($dc->quotation_date ?? $dc->created_at)->format('d M Y') }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs max-w-xs text-slate-600 dark:text-slate-300">
                                    {{ $dcItemsSummary ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-center" @click.stop>
                                    @if($isInvoiced)
                                        @if($invPreviewUrl)
                                            <button type="button"
                                                    @click="openPreviewModal(@js($invPreviewUrl), @js('Tax Invoice: ' . $invNoDisplay))"
                                                    class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 hover:bg-emerald-200 transition cursor-pointer"
                                                    title="Invoiced ({{ $invNoDisplay }}) — Click to preview Tax Invoice">
                                                Invoiced
                                            </button>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"
                                                  title="Invoiced ({{ $invNoDisplay }})">
                                                Invoiced
                                            </span>
                                        @endif
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                            Ready to Invoice
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right" @click.stop>
                                    <button type="button"
                                            @click="openPreviewModal(@js($dcPreviewUrl), @js('Delivery Challan: ' . $dcNoDisplay))"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 hover:bg-blue-100 transition cursor-pointer"
                                            title="Preview Delivery Challan">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Preview</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                                    No Delivery Challans found matching your filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($deliveryChallans->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800">
                    {{ $deliveryChallans->links() }}
                </div>
            @endif
        </div>

        {{-- Already Generated Tax Invoices (View / Preview Only — cannot be re-invoiced) --}}
        <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm font-heading">Generated Tax Invoices</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Already generated Tax Invoices (view and download only — cannot be converted into a new invoice)</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 self-start sm:self-auto">
                    {{ $generatedInvoices->count() }} Tax Invoice(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5">Customer</th>
                            <th class="px-5 py-3.5">Tax Invoice No &amp; Date</th>
                            <th class="px-5 py-3.5">Linked Delivery Challan(s)</th>
                            <th class="px-5 py-3.5 text-right">Total Value (₹)</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($generatedInvoices as $inv)
                            @php
                                $invNo = $inv->getFormattedInvoiceNo($inv->pdf_format ?? '1');
                                $invUrl = route('quotations.preview-pdf', ['quotation' => $inv, 'format' => $inv->pdf_format ?? '1', 'doc_type' => 'invoice']);
                                $linkedDcs = $inv->mergedChallans->map(fn ($c) => $c->getFormattedChallanNo($c->pdf_format ?? '1'))->implode(', ');
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 cursor-pointer"
                                @click="openPreviewModal(@js($invUrl), @js('Tax Invoice: ' . $invNo))">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $inv->lead?->customer_name ?? 'Customer' }}</div>
                                    <div class="text-xs text-slate-400">{{ $inv->items->count() }} item(s)</div>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs">
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $invNo }}</span>
                                    <div class="text-[11px] text-slate-400">{{ optional($inv->quotation_date ?? $inv->created_at)->format('d M Y') }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $linkedDcs ?: ($inv->notes ? \Illuminate\Support\Str::limit($inv->notes, 65) : 'Direct Tax Invoice') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900 dark:text-white">
                                    ₹ {{ number_format((float) $inv->total, 2) }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                        Invoiced
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right" @click.stop>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                @click="openPreviewModal(@js($invUrl), @js('Tax Invoice: ' . $invNo))"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 hover:bg-blue-100 transition cursor-pointer">
                                            <span>Preview</span>
                                        </button>
                                        <a href="{{ route('quotations.pdf', ['quotation' => $inv, 'format' => $inv->pdf_format ?? '1']) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 transition">
                                            PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-400">
                                    No Tax Invoices generated yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- In-Page Preview Modal --}}
        <div x-show="previewModalOpen"
             x-cloak
             @keydown.escape.window="previewModalOpen = false; previewUrl = ''"
             class="fixed inset-0 z-[60] flex items-center justify-center p-2 sm:p-4 bg-slate-900/75 backdrop-blur-xs">
            <div @click.away="previewModalOpen = false; previewUrl = ''"
                 style="width: 96vw; max-width: 1280px; height: 92vh; max-height: 92vh;"
                 class="bg-white dark:bg-[#0f172a] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0" style="height: 54px;">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate" x-text="previewTitle"></h3>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                @click="previewModalOpen = false; previewUrl = ''"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                            Close
                        </button>
                    </div>
                </div>
                <div class="flex-1 min-h-0 bg-slate-100 dark:bg-slate-950 overflow-hidden">
                    <template x-if="previewUrl">
                        <iframe :src="previewUrl"
                                class="w-full h-full border-0"
                                style="width: 100%; height: 100%; min-height: calc(92vh - 54px);"
                                title="Document Preview"></iframe>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
