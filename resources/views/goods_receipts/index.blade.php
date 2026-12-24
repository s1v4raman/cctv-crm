<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white font-heading tracking-tight">Goods Receipt Notes (GRN)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Central warehouse receiving log, verification records, and item serial number registrations.</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="openHardwareScannerModal()" 
                        class="h-10 sm:h-9 px-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 font-bold text-xs inline-flex items-center gap-2 cursor-pointer shrink-0 shadow-xs transition active:scale-[0.98]" 
                        title="Scan hardware barcode via Camera or Mobile QR Sync">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                    <span>{{ __('Scan Hardware') }}</span>
                </button>
                <a href="{{ route('goods-receipts.create') }}" class="btn-primary inline-flex items-center gap-1.5" title="Create Goods Receipt Note (Inward Stock)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>New Receipt</span>
                </a>
                <a href="{{ route('purchase-orders.index') }}" class="btn-secondary">
                    Purchase Orders
                </a>
                <a href="{{ route('inventory.ledger') }}" class="btn-secondary">
                    Stock Ledger
                </a>
                <a href="{{ route('inventory.index') }}" class="btn-secondary">
                    Inventory Stock
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
            </div>
        @endif
        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm flex items-center justify-between">
                <span>{{ $errors->first() }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900">&times;</button>
            </div>
        @endif

        {{-- Filters & Search --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <form method="GET" action="{{ route('goods-receipts.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="GRN, PO, DC #, Supplier..." class="crm-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Supplier</label>
                    <select name="supplier_id" class="crm-input w-full">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                                {{ $sup->company_name ?: $sup->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="crm-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="crm-input w-full">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary w-full justify-center">Filter</button>
                    @if(request()->anyFilled(['search', 'supplier_id', 'date_from', 'date_to']))
                        <a href="{{ route('goods-receipts.index') }}" class="btn-secondary justify-center">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Receipts Table --}}
        @php
            $isAdmin = auth()->user()?->isAdmin() ?? false;
            $pageGrnIds = $goodsReceipts->getCollection()->pluck('id')->values()->all();
        @endphp
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm"
             @if($isAdmin)
             x-data="{
                 selectedIds: [],
                 allIds: @js($pageGrnIds),
                 toggleAll(checked) {
                     this.selectedIds = checked ? [...this.allIds] : [];
                 }
             }"
             @endif>
            @if($isAdmin)
                <div x-show="selectedIds.length > 0" x-cloak
                     class="px-4 py-2.5 bg-rose-50 dark:bg-rose-950/40 border-b border-rose-200 dark:border-rose-800/70 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-rose-800 dark:text-rose-200">
                        <span x-text="selectedIds.length"></span> {{ __('GRN(s) selected') }}
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="selectedIds = []" class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:underline px-2 py-1">
                            {{ __('Clear') }}
                        </button>
                        <form method="POST"
                              action="{{ route('list-actions.delete', ['list' => 'goods-receipts']) }}"
                              data-confirm="Delete the selected GRN(s)? This will reverse received stock and PO quantities."
                              class="inline m-0">
                            @csrf
                            <template x-for="id in selectedIds" :key="id">
                                <input type="hidden" name="ids[]" :value="id">
                            </template>
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition cursor-pointer">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>{{ __('Mass Delete') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
            <div class="overflow-x-auto">
                <table class="crm-table w-full">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 text-xs text-slate-500 font-semibold">
                            @if($isAdmin)
                                <th class="py-3 px-3 w-10 text-center">
                                    <input type="checkbox"
                                           aria-label="Select all GRNs"
                                           :checked="allIds.length > 0 && selectedIds.length === allIds.length"
                                           @change="toggleAll($event.target.checked)"
                                           class="rounded border-slate-300 text-blue-600 cursor-pointer">
                                </th>
                            @endif
                            <th class="py-3 px-4 text-left">GRN Number</th>
                            <th class="py-3 px-4 text-left">PO Reference</th>
                            <th class="py-3 px-4 text-left">Supplier</th>
                            <th class="py-3 px-4 text-left">Received Date</th>
                            <th class="py-3 px-4 text-left">Delivery Note #</th>
                            <th class="py-3 px-4 text-left">Received By</th>
                            <th class="py-3 px-4 text-center">Accepted</th>
                            <th class="py-3 px-4 text-center">Rejected</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        @forelse($goodsReceipts as $receipt)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/50 transition">
                                @if($isAdmin)
                                    <td class="py-3 px-3 text-center">
                                        <input type="checkbox"
                                               value="{{ $receipt->id }}"
                                               x-model.number="selectedIds"
                                               aria-label="Select {{ $receipt->grn_number }}"
                                               class="rounded border-slate-300 text-blue-600 cursor-pointer">
                                    </td>
                                @endif
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-white">
                                    <a href="{{ route('goods-receipts.show', $receipt) }}" class="text-blue-600 hover:underline">
                                        {{ $receipt->grn_number }}
                                    </a>
                                </td>
                                <td class="py-3 px-4 font-mono">
                                    @if($receipt->purchaseOrder)
                                        <a href="{{ route('purchase-orders.show', $receipt->purchaseOrder) }}" class="text-slate-700 dark:text-slate-300 hover:underline">
                                            {{ $receipt->purchaseOrder->po_number }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    {{ $receipt->supplier?->company_name ?: ($receipt->supplier?->name ?? '-') }}
                                </td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                    {{ $receipt->received_date?->format('d M Y') ?? '-' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-xs text-slate-600 dark:text-slate-400">
                                    {{ $receipt->delivery_note_no ?: '-' }}
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-600 dark:text-slate-400">
                                    {{ $receipt->receivedBy?->name ?? 'System' }}
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ $receipt->totalReceivedQty() }}
                                </td>
                                <td class="py-3 px-4 text-center font-bold {{ $receipt->totalRejectedQty() > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                                    {{ $receipt->totalRejectedQty() }}
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('goods-receipts.show', $receipt) }}"
                                           title="View GRN"
                                           aria-label="View {{ $receipt->grn_number }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 hover:text-slate-900 dark:hover:text-white transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        </a>
                                        <a href="{{ route('goods-receipts.pdf', $receipt) }}"
                                           target="_blank"
                                           title="Download / View PDF"
                                           aria-label="PDF {{ $receipt->grn_number }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 15.75h4.5m-4.5-3h2.25"/></svg>
                                        </a>
                                        @if($isAdmin)
                                            <form method="POST"
                                                  action="{{ route('goods-receipts.destroy', $receipt) }}"
                                                  data-confirm="Delete GRN {{ $receipt->grn_number }}? This will reverse received stock &amp; PO quantities."
                                                  class="inline m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        title="Delete GRN"
                                                        aria-label="Delete {{ $receipt->grn_number }}"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 10 : 9 }}" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                    No goods receipts found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($goodsReceipts->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $goodsReceipts->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
