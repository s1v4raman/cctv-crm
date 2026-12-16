<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Inventory Movement & Audit Logs</h2>
    </x-slot>

    <div class="py-5">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('inventory.index') }}" class="back-link">&larr; Back</a>

            {{-- Filter Bar --}}
            <div class="crm-section mb-4">
                <form method="GET" action="{{ route('inventory.movements') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Product</label>
                        <select aria-label="Product" name="product_id" class="crm-select min-w-[200px]" style="height: 38px;">
                            <option value="">All Products</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>
                                    {{ $p->name }} {{ $p->sku ? "({$p->sku})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Movement Type</label>
                        <select aria-label="Type" name="type" class="crm-select min-w-[185px]" style="height: 38px;">
                            <option value="">All Movement Types</option>
                            <option value="in" @selected(request('type') == 'in')>Stock IN (Purchase/Add)</option>
                            <option value="out" @selected(request('type') == 'out')>Stock OUT (Manual Dispatch)</option>
                            <option value="job_installation" @selected(request('type') == 'job_installation')>Installation Deployment</option>
                            <option value="adjustment" @selected(request('type') == 'adjustment')>Adjustment/Correction</option>
                            <option value="return" @selected(request('type') == 'return')>Customer/Vendor Return</option>
                        </select>
                    </div>

                    <div>
                        <label for="movements-start-date" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Start Date</label>
                        <input id="movements-start-date" type="date" name="start_date" value="{{ request('start_date') }}" class="crm-input text-xs" style="height: 38px; width: 150px;">
                    </div>

                    <div>
                        <label for="movements-end-date" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">End Date</label>
                        <input id="movements-end-date" type="date" name="end_date" value="{{ request('end_date') }}" class="crm-input text-xs" style="height: 38px; width: 150px;">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary" style="height: 38px;">Filter</button>
                        @if(request()->anyFilled(['product_id', 'type', 'start_date', 'end_date']))
                            <a href="{{ route('inventory.movements') }}" class="btn-secondary flex items-center" style="height: 38px;">Clear</a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Table --}}
            <div class="crm-section p-0 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 44px; min-width: 44px; max-width: 44px; padding-left: 8px !important; padding-right: 8px !important;">S/No</th>
                                <th>Date</th>
                                <th>Product Item</th>
                                <th>Category</th>
                                <th>Movement Type</th>
                                <th class="text-center">Stock In</th>
                                <th class="text-center">Stock Out</th>
                                <th class="text-center">Balance After</th>
                                <th>Logged By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $mov)
                            @php
                                $serialNo = ($movements->currentPage() - 1) * $movements->perPage() + $loop->iteration;
                                $absQty = abs((int) ($mov->qty ?? $mov->quantity ?? 0));
                                $isOut = in_array($mov->type, ['out', 'job_installation', 'return']) || ($mov->qty !== null && (int) $mov->qty < 0);
                            @endphp
                            <tr>
                                <td class="text-center text-gray-500 font-medium" style="width: 44px; min-width: 44px; max-width: 44px; padding-left: 8px !important; padding-right: 8px !important;">
                                    {{ $serialNo }}
                                </td>
                                <td class="whitespace-nowrap text-gray-700 font-medium">
                                    {{ $mov->created_at->format('d M Y') }}
                                </td>
                                <td>
                                    <div class="font-bold text-gray-900">{{ $mov->product?->name ?? 'Deleted Product' }}</div>
                                    @if($mov->product?->sku)
                                        <div class="text-xs text-gray-500">SKU: {{ $mov->product->sku }}</div>
                                    @endif
                                </td>
                                <td class="text-gray-700">
                                    {{ $mov->product?->category ?: '—' }}
                                </td>
                                <td>
                                    @if($mov->type === 'in')
                                        <span class="status-won">Stock In</span>
                                    @elseif($mov->type === 'out')
                                        <span class="status-cancelled">Stock Out</span>
                                    @elseif($mov->type === 'job_installation')
                                        <span class="status-progress">Job Installation</span>
                                    @elseif($mov->type === 'return')
                                        <span class="status-quoted">Return</span>
                                    @else
                                        <span class="status-quoted">Adjustment</span>
                                    @endif
                                </td>
                                <td class="text-center font-bold text-[#16a34a]">
                                    {{ !$isOut ? '+' . $absQty : '—' }}
                                </td>
                                <td class="text-center font-bold text-[#dc2626]">
                                    {{ $isOut ? '-' . $absQty : '—' }}
                                </td>
                                <td class="text-center font-bold text-gray-900">
                                    {{ $mov->balance_after }} {{ $mov->product?->unit ?? '' }}
                                </td>
                                <td class="whitespace-nowrap text-gray-600">
                                    {{ $mov->user?->name ?? 'System' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-gray-500">
                                    No stock movements recorded yet.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                            <tr>
                                <td colspan="5" class="px-4 py-3 text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Total Stock Quantity
                                    @if(request('start_date') || request('end_date'))
                                        <span class="font-medium normal-case text-slate-500 ml-1">
                                            ({{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d M Y') : 'Start' }}
                                            &ndash;
                                            {{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d M Y') : 'Today' }})
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center font-bold text-[#16a34a] py-3">
                                    +{{ number_format($totalStockIn) }}
                                </td>
                                <td class="text-center font-bold text-[#dc2626] py-3">
                                    -{{ number_format($totalStockOut) }}
                                </td>
                                <td class="text-center font-bold text-slate-900 py-3">
                                    Net: {{ $netStockQty >= 0 ? '+' : '' }}{{ number_format($netStockQty) }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($movements->hasPages())
                <div class="p-4 border-t border-[#ddd]">
                    {{ $movements->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
