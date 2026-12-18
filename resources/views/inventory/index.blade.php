<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white font-heading tracking-tight">Warehouse & Inventory Management</h2>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if(auth()->user()->isOffice())
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-stock-modal', { detail: { type: 'in' } }))"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[36px] rounded-[6px] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer"
                        style="color: #ffffff !important;">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m0 0l-4-4m4 4l4-4"/></svg>
                    <span>Stock In</span>
                </button>
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-stock-modal', { detail: { type: 'out' } }))"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[36px] rounded-[6px] bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer"
                        style="color: #ffffff !important;">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20V4m0 0l-4 4m4-4l4 4"/></svg>
                    <span>Stock Out</span>
                </button>
                @endif
                <a href="{{ route('inventory.movements') }}" class="btn-secondary">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    <span>Audit Log</span>
                </a>
                @if(auth()->user()->isOffice())
                <a href="{{ route('products.create', ['redirect_to' => 'inventory']) }}" class="btn-primary">
                    Add Product
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <style>
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        @media (min-width: 1024px) { .stat-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

        .stat-card {
            background: #ffffff;
            border-radius: 4px;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
        }
        html.dark .stat-card {
            background: #0f172a;
            border-color: var(--text-main);
        }
        .stat-label { font-size: 14px; font-weight: 500; color: #64748b; margin-bottom: 0.25rem; }
        html.dark .stat-label { color: var(--text-muted); }
        .stat-value { font-size: 1.6rem; font-weight: 700; color: var(--text-main); line-height: 1; }
        html.dark .stat-value { color: #ffffff; }

        .pg-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        html.dark .pg-card {
            background: #0f172a;
            border-color: var(--text-main);
        }

        .filter-bar {
            display: flex; align-items: center; gap: 0.75rem;
            padding: 0.75rem 1rem; border-bottom: 1px solid var(--card-border); flex-wrap: wrap;
            background: #ffffff;
        }
        html.dark .filter-bar {
            background: #0b1120;
            border-color: var(--card-border);
        }
        .filter-bar input, .filter-bar select {
            border: 1px solid var(--card-border); border-radius: 6px;
            height: 36px !important; min-height: 36px !important; max-height: 36px !important;
            padding: 0 0.75rem; font-size: 12px !important; color: var(--text-main);
            background: #ffffff; outline: none;
        }
        html.dark .filter-bar input, html.dark .filter-bar select {
            background: #0b1120; border-color: #475569; color: #ffffff;
        }
        .filter-bar input:focus, .filter-bar select:focus { border-color: var(--crm-accent, #2563eb); }

        .p-table { width: 100%; border-collapse: collapse; }
        .p-table thead { background: #f8fafc; border-bottom: 1px solid var(--card-border); }
        html.dark .p-table thead { background: #0b1120; border-color: var(--text-main); }
        .p-table thead th {
            border-right: 1px solid var(--card-border) !important;
            border-bottom: 1px solid var(--card-border) !important;
            padding: 0.75rem 1rem;
            font-size: 0.8rem; font-weight: 600; text-transform: none;
            color: #475569; text-align: left; white-space: nowrap;
        }
        html.dark .p-table thead th {
            border-right: 1px solid var(--card-border) !important;
            border-bottom: 1px solid var(--card-border) !important; color: var(--text-muted); }
        .p-table thead th.right { text-align: right; }
        .p-table thead th.center { text-align: center; }
        .p-table tbody tr { border-bottom: none !important; background: #ffffff; }
        html.dark .p-table tbody tr { border-bottom: 1px solid var(--card-border); background: #0f172a; }
        .p-table tbody tr:last-child { border-bottom: none; }
        .p-table tbody tr:hover { background: #f8fafc; }
        html.dark .p-table tbody tr:hover { background: var(--card-border); }
        .p-table tbody td {
            border-right: 1px solid var(--card-border) !important;
            border-bottom: 1px solid var(--card-border) !important; padding: 0.75rem 1rem; vertical-align: middle; font-size: 0.85rem; color: #475569; }
        html.dark .p-table tbody td {
            border-right: 1px solid var(--card-border) !important;
            border-bottom: 1px solid var(--card-border) !important; color: var(--text-muted); }
        .p-table tbody td.right { text-align: right; }
        .p-table tbody td.center { text-align: center; }

        .cell-name { font-size: 0.85rem; font-weight: 600; color: var(--text-main); }
        html.dark .cell-name { color: #ffffff; }
        .cell-sub  { font-size: 0.75rem; color: #64748b; margin-top: 0.15rem; }
        html.dark .cell-sub { color: var(--text-muted); }
        .cell-sku  { font-size: 0.8rem; font-family: ui-monospace,monospace; color: #475569; }
        html.dark .cell-sku { color: var(--text-muted); }
    </style>

    <div class="pg-wrap" x-data="inventoryManager()" @open-stock-modal.window="openQuickModal($event.detail.type)">
        <div class="pg-inner">

            @if (session('status'))
                <div class="mb-4 p-3 rounded bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-3 rounded bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-semibold">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <style>
                .inv-filter-btn {
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 8px !important;
                    height: var(--control-height, 36px) !important;
                    min-height: var(--control-height, 36px) !important;
                    max-height: var(--control-height, 36px) !important;
                    min-width: 140px !important;
                    padding: 0 12px !important;
                    font-size: 12px !important;
                    font-weight: 500 !important;
                    color: #0f172a !important;
                    background: #ffffff !important;
                    border: 1px solid #94a3b8 !important;
                    border-radius: var(--radius-control, 6px) !important;
                    cursor: pointer !important;
                    white-space: nowrap !important;
                    box-shadow: none !important;
                    transition: background-color 0.15s ease, border-color 0.15s ease !important;
                }
                .inv-filter-btn:hover {
                    background: #f8fafc !important;
                    border-color: #64748b !important;
                }
                .inv-filter-btn.is-filtered,
                .inv-filter-btn.is-open,
                .inv-filter-btn:active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 14%, transparent) !important;
                    color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
                    border-color: color-mix(in srgb, var(--crm-accent, #2563eb) 40%, transparent) !important;
                    font-weight: 600 !important;
                }
                html.dark .inv-filter-btn {
                    background: #1e293b !important;
                    border-color: #475569 !important;
                    color: #f8fafc !important;
                }
                html.dark .inv-filter-btn:hover {
                    background: #334155 !important;
                    border-color: #64748b !important;
                }
                html.dark .inv-filter-btn.is-filtered,
                html.dark .inv-filter-btn.is-open,
                html.dark .inv-filter-btn:active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 22%, #0f172a) !important;
                    color: #ffffff !important;
                    border-color: color-mix(in srgb, var(--crm-accent, #2563eb) 55%, transparent) !important;
                }
                .inv-filter-popover {
                    position: absolute !important;
                    top: calc(100% + 4px) !important;
                    left: 0 !important;
                    min-width: 190px !important;
                    max-height: 280px !important;
                    overflow-y: auto !important;
                    background: #ffffff !important;
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 10px !important;
                    padding: 6px !important;
                    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12) !important;
                    z-index: 60 !important;
                }
                html.dark .inv-filter-popover {
                    background: #0f172a !important;
                    border-color: #334155 !important;
                    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45) !important;
                }
                .inv-filter-item {
                    display: flex !important;
                    align-items: center !important;
                    width: 100% !important;
                    padding: 7px 10px !important;
                    border-radius: 6px !important;
                    font-size: 12px !important;
                    font-weight: 500 !important;
                    color: #0f172a !important;
                    background: transparent !important;
                    border: none !important;
                    text-align: left !important;
                    cursor: pointer !important;
                    transition: background-color 0.12s ease, color 0.12s ease !important;
                }
                .inv-filter-item:hover {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 10%, transparent) !important;
                    color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
                }
                .inv-filter-item.is-active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 16%, transparent) !important;
                    color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
                    font-weight: 600 !important;
                }
                html.dark .inv-filter-item {
                    color: #e2e8f0 !important;
                }
                html.dark .inv-filter-item:hover {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 20%, transparent) !important;
                    color: #ffffff !important;
                }
                html.dark .inv-filter-item.is-active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 26%, transparent) !important;
                    color: #ffffff !important;
                }
            </style>
            <div class="pg-card">
                {{-- Filter Bar (Medium 38px Height Level) --}}
                <form data-auto-submit method="GET" action="{{ route('inventory.index') }}" class="filter-bar flex items-center gap-2.5 flex-wrap p-2.5 text-xs">
                    <div class="relative w-72 min-w-[220px] flex items-center shrink-0">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input aria-label="Search product name, SKU" type="text" name="search" value="{{ request('search') }}" 
                               placeholder="Search product name, SKU..." 
                               style="height: var(--control-height) !important; min-height: var(--control-height) !important; max-height: var(--control-height) !important; border-radius: var(--radius-control) !important; padding-left: 36px !important;"
                               class="w-full text-xs" />
                    </div>

                    @if(count($categories) > 0)
                    <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false">
                        <input type="hidden" name="category" value="{{ request('category') }}" x-ref="catInput" />
                        <button type="button"
                                @click="open = !open"
                                class="inv-filter-btn {{ request('category') ? 'is-filtered' : '' }}"
                                :class="{ 'is-open': open }"
                                aria-label="Category">
                            <span>{{ request('category') ?: 'All Categories' }}</span>
                            <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak class="inv-filter-popover">
                            <button type="button"
                                    @click="$refs.catInput.value = ''; open = false; $el.closest('form').submit()"
                                    class="inv-filter-item {{ !request('category') ? 'is-active' : '' }}">
                                All Categories
                            </button>
                            @foreach($categories as $cat)
                                <button type="button"
                                        @click="$refs.catInput.value = @js($cat); open = false; $el.closest('form').submit()"
                                        class="inv-filter-item {{ request('category') == $cat ? 'is-active' : '' }}">
                                    {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    @php
                        $statusLabels = [
                            '' => 'All Stock Levels',
                            'in_stock' => 'In Stock',
                            'low_stock' => 'Low Stock',
                            'out_of_stock' => 'Out of Stock',
                        ];
                        $activeStatus = (string) request('status', '');
                    @endphp
                    <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false">
                        <input type="hidden" name="status" value="{{ $activeStatus }}" x-ref="statusInput" />
                        <button type="button"
                                @click="open = !open"
                                class="inv-filter-btn {{ $activeStatus !== '' ? 'is-filtered' : '' }}"
                                :class="{ 'is-open': open }"
                                aria-label="Stock Level">
                            <span>{{ $statusLabels[$activeStatus] ?? 'All Stock Levels' }}</span>
                            <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak class="inv-filter-popover">
                            @foreach($statusLabels as $sVal => $sLabel)
                                <button type="button"
                                        @click="$refs.statusInput.value = @js($sVal); open = false; $el.closest('form').submit()"
                                        class="inv-filter-item {{ $activeStatus === $sVal ? 'is-active' : '' }}">
                                    {{ $sLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" 
                            style="height: var(--control-height) !important; min-height: var(--control-height) !important; max-height: var(--control-height) !important; border-radius: var(--radius-control) !important;" 
                            class="px-4 rounded-md bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-xs inline-flex items-center justify-center cursor-pointer">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'category', 'status']))
                        <a href="{{ route('inventory.index') }}" 
                           style="height: var(--control-height) !important; min-height: var(--control-height) !important; max-height: var(--control-height) !important; border-radius: var(--radius-control) !important;" 
                           class="px-3.5 inline-flex items-center rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-700 dark:text-slate-200 text-xs font-medium transition">
                            Clear
                        </a>
                    @endif
                </form>

                {{-- Mobile Summary Cards (< 768px) --}}
                <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($products as $prod)
                        <div class="p-3.5 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $prod->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                        {{ $prod->sku ?: 'No SKU' }}@if($prod->model_no) · {{ $prod->model_no }}@endif
                                    </div>
                                </div>
                                @if($prod->stock_quantity <= 0)
                                    <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">Out (0 {{ $prod->unit }})</span>
                                @elseif($prod->isLowStock())
                                    <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">Low: {{ $prod->stock_quantity }} {{ $prod->unit }}</span>
                                @else
                                    <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">{{ $prod->stock_quantity }} {{ $prod->unit }}</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                                <div class="truncate"><span class="text-slate-400">Category:</span> {{ $prod->category ?: 'General' }}</div>
                                <div class="truncate"><span class="text-slate-400">Cost:</span> ₹{{ number_format($prod->cost_price, 2) }}</div>
                                <div class="truncate"><span class="text-slate-400">Brand:</span> {{ $prod->brand ?: 'Unbranded' }}</div>
                                <div class="truncate"><span class="text-slate-400">Value:</span> <span class="font-semibold text-slate-900 dark:text-white">₹{{ number_format($prod->cost_price * $prod->stock_quantity, 2) }}</span></div>
                            </div>

                            @if(auth()->user()->isOffice())
                                <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100 dark:border-slate-800 flex-wrap">
                                    <button type="button"
                                            @click="openViewModal({{ $prod->id }})"
                                            class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-blue-600 cursor-pointer">
                                        View
                                    </button>
                                    <a href="{{ route('products.edit', $prod) }}"
                                       class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                        Edit
                                    </a>
                                    <button type="button"
                                            @click="openModal({{ $prod->id }}, {{ json_encode($prod->name) }}, {{ json_encode($prod->sku ?? '') }}, {{ $prod->stock_quantity }}, {{ json_encode($prod->unit ?? 'pcs') }})"
                                            class="action-link text-xs font-semibold">
                                        Stock In/Out
                                    </button>
                                    @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('products.destroy', $prod) }}" class="inline" onsubmit="return confirm('Delete product {{ addslashes($prod->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-slate-500">No products yet</div>
                    @endforelse
                </div>

                {{-- Table (Desktop & Tablet >= 768px) --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="p-table crm-responsive">
                        <thead>
                            <tr>
                                <th class="col-name" style="min-width: 200px;">Product / Model</th>
                                <th>SKU</th>
                                <th>Category & Brand</th>
                                <th class="center">Stock Level</th>
                                <th class="right">Cost Price</th>
                                <th class="right">Stock Value</th>
                                <th class="center">Warranty</th>
                                @if(auth()->user()->isOffice())
                                <th class="right">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $prod)
                            <tr>
                                <td class="col-name" style="min-width: 200px;">
                                    <div class="cell-name">{{ $prod->name }}</div>
                                    @if($prod->model_no)
                                        <div class="cell-sub">Model: {{ $prod->model_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="cell-sku">{{ $prod->sku ?: '—' }}</span>
                                </td>
                                <td>
                                    <div class="font-medium text-slate-800 dark:text-slate-200 text-xs">{{ $prod->category ?: 'General' }}</div>
                                    <div class="cell-sub">{{ $prod->brand ?: 'Unbranded' }}</div>
                                </td>
                                <td class="center">
                                    @if($prod->stock_quantity <= 0)
                                        <span class="status-text" style="color: var(--status-danger-fg); font-weight: bold;">
                                            Out of Stock (0 {{ $prod->unit }})
                                        </span>
                                    @elseif($prod->isLowStock())
                                        <span class="status-text" style="color: var(--status-warning-fg); font-weight: bold;">
                                            Low: {{ $prod->stock_quantity }} {{ $prod->unit }}
                                        </span>
                                    @else
                                        <span class="status-text" style="color: var(--status-success-fg); font-weight: bold;">
                                            {{ $prod->stock_quantity }} {{ $prod->unit }}
                                        </span>
                                    @endif
                                </td>
                                <td class="right">
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200">₹{{ number_format($prod->cost_price, 2) }}</span>
                                </td>
                                <td class="right">
                                    <span class="text-xs font-semibold text-slate-900 dark:text-white">₹{{ number_format($prod->cost_price * $prod->stock_quantity, 2) }}</span>
                                </td>
                                <td class="center">
                                    <span class="text-xs text-slate-600 dark:text-slate-400">
                                        {{ $prod->default_warranty_months ?: 24 }} Mo
                                    </span>
                                </td>
                                @if(auth()->user()->isOffice())
                                <td class="whitespace-nowrap text-right text-sm table-actions" style="text-align:right;">
                                    <div class="inline-flex items-center justify-end gap-2.5">
                                        <button type="button"
                                                @click="openViewModal({{ $prod->id }})"
                                                class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-blue-400 cursor-pointer">
                                            View
                                        </button>
                                        <a href="{{ route('products.edit', $prod) }}"
                                           class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                            Edit
                                        </a>
                                        <button type="button" 
                                                @click="openModal({{ $prod->id }}, {{ json_encode($prod->name) }}, {{ json_encode($prod->sku ?? '') }}, {{ $prod->stock_quantity }}, {{ json_encode($prod->unit ?? 'pcs') }})"
                                                class="action-link text-xs font-semibold">
                                            Stock In/Out
                                        </button>
                                        @if(auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('products.destroy', $prod) }}" class="inline" onsubmit="return confirm('Delete product {{ addslashes($prod->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ auth()->user()->isOffice() ? 8 : 7 }}" class="text-center py-6 text-slate-500 text-sm">
                                    No products yet
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-3 bg-slate-50 dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 text-sm font-medium text-slate-600 dark:text-slate-400">
                    Total: {{ $products->total() }}
                </div>

                @if($products->hasPages())
                <div class="p-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $products->links() }}
                </div>
                @endif
            </div>

            {{-- Recent Movements Activity Feed --}}
            @if($recentMovements->count())
            <style>
                .inv-filter-btn {
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 8px !important;
                    height: var(--control-height, 36px) !important;
                    min-height: var(--control-height, 36px) !important;
                    max-height: var(--control-height, 36px) !important;
                    min-width: 140px !important;
                    padding: 0 12px !important;
                    font-size: 12px !important;
                    font-weight: 500 !important;
                    color: #0f172a !important;
                    background: #ffffff !important;
                    border: 1px solid #94a3b8 !important;
                    border-radius: var(--radius-control, 6px) !important;
                    cursor: pointer !important;
                    white-space: nowrap !important;
                    box-shadow: none !important;
                    transition: background-color 0.15s ease, border-color 0.15s ease !important;
                }
                .inv-filter-btn:hover {
                    background: #f8fafc !important;
                    border-color: #64748b !important;
                }
                .inv-filter-btn.is-filtered,
                .inv-filter-btn.is-open,
                .inv-filter-btn:active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 14%, transparent) !important;
                    color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
                    border-color: color-mix(in srgb, var(--crm-accent, #2563eb) 40%, transparent) !important;
                    font-weight: 600 !important;
                }
                html.dark .inv-filter-btn {
                    background: #1e293b !important;
                    border-color: #475569 !important;
                    color: #f8fafc !important;
                }
                html.dark .inv-filter-btn:hover {
                    background: #334155 !important;
                    border-color: #64748b !important;
                }
                html.dark .inv-filter-btn.is-filtered,
                html.dark .inv-filter-btn.is-open,
                html.dark .inv-filter-btn:active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 22%, #0f172a) !important;
                    color: #ffffff !important;
                    border-color: color-mix(in srgb, var(--crm-accent, #2563eb) 55%, transparent) !important;
                }
                .inv-filter-popover {
                    position: absolute !important;
                    top: calc(100% + 4px) !important;
                    left: 0 !important;
                    min-width: 190px !important;
                    max-height: 280px !important;
                    overflow-y: auto !important;
                    background: #ffffff !important;
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 10px !important;
                    padding: 6px !important;
                    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12) !important;
                    z-index: 60 !important;
                }
                html.dark .inv-filter-popover {
                    background: #0f172a !important;
                    border-color: #334155 !important;
                    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45) !important;
                }
                .inv-filter-item {
                    display: flex !important;
                    align-items: center !important;
                    width: 100% !important;
                    padding: 7px 10px !important;
                    border-radius: 6px !important;
                    font-size: 12px !important;
                    font-weight: 500 !important;
                    color: #0f172a !important;
                    background: transparent !important;
                    border: none !important;
                    text-align: left !important;
                    cursor: pointer !important;
                    transition: background-color 0.12s ease, color 0.12s ease !important;
                }
                .inv-filter-item:hover {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 10%, transparent) !important;
                    color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
                }
                .inv-filter-item.is-active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 16%, transparent) !important;
                    color: var(--crm-accent-hover, var(--crm-accent, #2563eb)) !important;
                    font-weight: 600 !important;
                }
                html.dark .inv-filter-item {
                    color: #e2e8f0 !important;
                }
                html.dark .inv-filter-item:hover {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 20%, transparent) !important;
                    color: #ffffff !important;
                }
                html.dark .inv-filter-item.is-active {
                    background: color-mix(in srgb, var(--crm-accent, #2563eb) 26%, transparent) !important;
                    color: #ffffff !important;
                }
            </style>
            <div class="pg-card">
                <div class="p-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="font-bold text-slate-800 dark:text-white text-sm">Recent Stock Movements</h3>
                    <a href="{{ route('inventory.movements') }}" class="text-xs font-semibold text-blue-600 hover:underline">View All Logs &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="p-table crm-responsive">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Product</th>
                                <th>Movement Type</th>
                                <th class="center">Qty</th>
                                <th class="center">Balance After</th>
                                <th>Notes / Reference</th>
                                <th>Logged By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentMovements as $mov)
                            <tr>
                                <td class="text-xs text-slate-500 whitespace-nowrap">
                                    {{ $mov->created_at->format('d M Y, h:i A') }}
                                </td>
                                <td>
                                    <span class="font-medium text-xs text-slate-900 dark:text-white">{{ $mov->product?->name ?? 'Unknown Product' }}</span>
                                </td>
                                <td>
                                    @if($mov->type === 'in')
                                        <span class="text-xs font-bold text-emerald-600">Stock IN (+)</span>
                                    @elseif($mov->type === 'out')
                                        <span class="text-xs font-bold text-red-600">Stock OUT (-)</span>
                                    @elseif($mov->type === 'job_installation')
                                        <span class="text-xs font-bold text-blue-600">Job Deployment</span>
                                    @elseif($mov->type === 'return')
                                        <span class="text-xs font-bold text-amber-600">Customer Return</span>
                                    @else
                                        <span class="text-xs font-bold text-slate-600">Adjustment</span>
                                    @endif
                                </td>
                                <td class="center font-semibold text-xs {{ $mov->quantity >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                                    {{ $mov->quantity > 0 ? '+' : '' }}{{ $mov->quantity }}
                                </td>
                                <td class="center text-xs text-slate-700 dark:text-slate-300">
                                    {{ $mov->balance_after }}
                                </td>
                                <td class="text-xs text-slate-500 max-w-xs truncate">
                                    {{ $mov->notes ?: '—' }}
                                </td>
                                <td class="text-xs text-slate-500">
                                    {{ $mov->user?->name ?? 'System' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

        </div>

        {{-- Stock In / Stock Out Workspace Modal --}}
        <div x-show="adjustModal" 
             style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white dark:bg-[#0f172a] rounded-xl max-w-5xl w-full max-h-[92vh] flex flex-col border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 shadow-2xl overflow-hidden" @click.outside="if (!viewModal && !addProductModal) adjustModal = false">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/80 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide"
                              :class="adjustType === 'in' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : (adjustType === 'out' ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800' : 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800')"
                              x-text="adjustType === 'in' ? 'Stock In' : (adjustType === 'out' ? 'Stock Out' : 'Adjustment')"></span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white truncate">Stock In &amp; Stock Out Operations</h3>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="openAddProductModal()"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition cursor-pointer"
                           style="color: #ffffff !important;">
                            <span>+ Add New Product</span>
                        </button>
                        <x-close-button @click="adjustModal = false" />
                    </div>
                </div>

                {{-- Modal Body (2-Column Workspace on Desktop + Pending Review Table Below) --}}
                <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-5 space-y-5">
                  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    {{-- Left: Add Stock In / Out Entry + Full Product Details --}}
                    <div class="lg:col-span-5 space-y-4">
                        <template x-if="selectedProductId || isQuickSelect">
                            <div class="space-y-4">
                                <template x-if="isQuickSelect">
                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Select Already-Added Product</label>
                                            <button type="button" @click="openAddProductModal()" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline cursor-pointer">+ New Product</button>
                                        </div>
                                        <select x-model="selectedProductId"
                                                @change="onSelectProduct($event.target.value)"
                                                class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-500">
                                            <option value="">-- Choose a product --</option>
                                            <template x-for="p in allProductsList" :key="p.id">
                                                <option :value="p.id" x-text="`${p.name}${p.sku ? ' (' + p.sku + ')' : ''} — Stock: ${p.stock_quantity} ${p.unit || 'Nos'}`"></option>
                                            </template>
                                        </select>
                                    </div>
                                </template>

                                {{-- Full Product Details Card --}}
                                <div x-show="selectedProductId && selectedProduct" class="p-3.5 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Selected Product Full Details</div>
                                            <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5" x-text="selectedProduct?.name || productName"></div>
                                        </div>
                                        <a x-show="selectedProductId" :href="`/products/${selectedProductId}/edit`" class="shrink-0 text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Edit</a>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-200 dark:border-slate-800">
                                        <div><span class="text-slate-400">SKU:</span> <span class="font-mono font-semibold" x-text="selectedProduct?.sku || '—'"></span></div>
                                        <div><span class="text-slate-400">Model:</span> <span class="font-medium" x-text="selectedProduct?.model_no || '—'"></span></div>
                                        <div><span class="text-slate-400">Category:</span> <span class="font-medium" x-text="selectedProduct?.category || 'General'"></span></div>
                                        <div><span class="text-slate-400">Brand:</span> <span class="font-medium" x-text="selectedProduct?.brand || 'Unbranded'"></span></div>
                                        <div><span class="text-slate-400">Current Stock:</span> <strong class="text-emerald-600 dark:text-emerald-400" x-text="(selectedProduct?.stock_quantity ?? productStock) + ' ' + (selectedProduct?.unit || productUnit)"></strong></div>
                                        <div><span class="text-slate-400">Min Alert:</span> <span class="font-medium" x-text="(selectedProduct?.min_stock_alert ?? 0) + ' ' + (selectedProduct?.unit || productUnit)"></span></div>
                                        <div><span class="text-slate-400">Cost Price:</span> <span class="font-semibold" x-text="'₹' + Number(selectedProduct?.cost_price ?? 0).toFixed(2)"></span></div>
                                        <div><span class="text-slate-400">Selling Price:</span> <span class="font-semibold" x-text="'₹' + Number(selectedProduct?.unit_price ?? 0).toFixed(2)"></span></div>
                                        <div class="col-span-2"><span class="text-slate-400">Warranty:</span> <span class="font-medium" x-text="(selectedProduct?.default_warranty_months || 24) + ' Months'"></span></div>
                                        <div x-show="selectedProduct?.description" class="col-span-2 text-[11px] text-slate-500 dark:text-slate-400" x-text="selectedProduct?.description"></div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Movement Action</label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <label class="flex items-center justify-center gap-1.5 min-h-[38px] px-2.5 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer"
                                               :class="adjustType === 'in' ? 'bg-emerald-600 !text-white border-emerald-600' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                                               :style="adjustType === 'in' ? 'color: #ffffff !important;' : ''">
                                            <input type="radio" name="type" value="in" x-model="adjustType" @change="historyFilter = 'in'" class="hidden">
                                            <span>Stock In</span>
                                        </label>
                                        <label class="flex items-center justify-center gap-1.5 min-h-[38px] px-2.5 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer"
                                               :class="adjustType === 'out' ? 'bg-rose-600 !text-white border-rose-600' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                                               :style="adjustType === 'out' ? 'color: #ffffff !important;' : ''">
                                            <input type="radio" name="type" value="out" x-model="adjustType" @change="historyFilter = 'out'" class="hidden">
                                            <span>Stock Out</span>
                                        </label>
                                        <label class="flex items-center justify-center gap-1.5 min-h-[38px] px-2.5 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer"
                                               :class="adjustType === 'adjustment' ? 'bg-blue-600 !text-white border-blue-600' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                                               :style="adjustType === 'adjustment' ? 'color: #ffffff !important;' : ''">
                                            <input type="radio" name="type" value="adjustment" x-model="adjustType" class="hidden">
                                            <span>Set Exact</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1"
                                               x-text="adjustType === 'adjustment' ? 'New Exact Count' : 'Quantity'"></label>
                                        <input aria-label="Quantity" type="number" name="quantity" min="1" required x-model="adjustQty"
                                               class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Reason / Notes</label>
                                        <input aria-label="Reason / Notes" type="text" name="notes" placeholder="e.g., Vendor Invoice, Dispatch" x-model="adjustNotes"
                                               class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-500">
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800 flex-wrap">
                                    <button type="button" @click="cancelEditPending()" x-show="editingIndex !== null"
                                            class="btn-md px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 rounded-lg border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                                        Cancel Edit
                                    </button>
                                    <button type="button" @click="stageMovement()"
                                            class="btn-md px-4 py-2 text-xs font-semibold rounded-lg bg-blue-600 hover:bg-blue-700 text-white transition cursor-pointer"
                                            style="color: #ffffff !important;">
                                        <span x-text="editingIndex !== null ? 'Update Review Item' : '+ Add to Review List'"></span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Right: Stock In & Stock Out History List --}}
                    <div class="lg:col-span-7 flex flex-col min-h-[300px] border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden bg-slate-50/50 dark:bg-slate-900/40">
                        <div class="px-3.5 py-2.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 flex-wrap bg-white dark:bg-slate-900">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Stock In &amp; Stock Out Data List</span>
                            <div class="inline-flex items-center gap-1">
                                <button type="button" @click="historyFilter = 'all'"
                                        class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer"
                                        :class="historyFilter === 'all' ? 'bg-slate-800 dark:bg-slate-700 text-white' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'">
                                    All
                                </button>
                                <button type="button" @click="historyFilter = 'in'"
                                        class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer"
                                        :class="historyFilter === 'in' ? 'bg-emerald-600 text-white' : 'text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40'">
                                    Stock In
                                </button>
                                <button type="button" @click="historyFilter = 'out'"
                                        class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer"
                                        :class="historyFilter === 'out' ? 'bg-rose-600 text-white' : 'text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40'">
                                    Stock Out
                                </button>
                            </div>
                        </div>

                        <div class="flex-1 overflow-y-auto max-h-[420px] divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse($stockInOutMovements ?? [] as $mov)
                                <div x-show="historyFilter === 'all' || historyFilter === '{{ $mov->type }}'"
                                     class="px-3.5 py-2.5 bg-white dark:bg-[#0f172a] hover:bg-slate-50 dark:hover:bg-slate-900/70 transition flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            @if($mov->type === 'in')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">Stock In</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">Stock Out</span>
                                            @endif
                                            <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $mov->product->name ?? 'Deleted Product' }}</span>
                                            @if($mov->product?->sku)
                                                <span class="text-[10px] font-mono text-slate-400">{{ $mov->product->sku }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-2 flex-wrap">
                                            <span>{{ $mov->created_at->format('d M Y, h:i A') }}</span>
                                            <span>&bull;</span>
                                            <span>By: {{ $mov->user?->name ?? 'System' }}</span>
                                            @if($mov->notes)
                                                <span>&bull;</span>
                                                <span class="italic truncate max-w-[200px]">{{ $mov->notes }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-xs font-extrabold {{ $mov->type === 'in' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $mov->quantity > 0 ? '+' : '' }}{{ $mov->quantity }} {{ $mov->product?->unit ?? 'pcs' }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">Bal: {{ $mov->balance_after }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-8 text-center text-xs text-slate-500">No Stock In or Stock Out records yet.</div>
                            @endforelse
                        </div>
                    </div>
                  </div>

                  {{-- Bottom Full-Width: Staged Pending Stock Updates (View / Edit / Delete / Confirm & Save All) --}}
                  <div class="border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden bg-white dark:bg-slate-900">
                      <div class="px-4 py-2.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/80 flex items-center justify-between gap-2 flex-wrap">
                          <div class="flex items-center gap-2">
                              <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Pending Stock Updates (Review Before Saving)</span>
                              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300" x-text="pendingMovements.length + ' queued'"></span>
                          </div>
                          <form method="POST" action="{{ route('inventory.bulk-adjust') }}" x-show="pendingMovements.length > 0"
                                @submit="sessionStorage.removeItem('inventory_pending_movements')"
                                onsubmit="return confirm('Confirm and save all queued Stock In / Stock Out movements?');">
                              @csrf
                              <template x-for="(item, idx) in pendingMovements" :key="'hidden-' + idx">
                                  <div>
                                      <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                                      <input type="hidden" :name="`items[${idx}][type]`" :value="item.type">
                                      <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                                      <input type="hidden" :name="`items[${idx}][notes]`" :value="item.notes">
                                  </div>
                              </template>
                              <button type="submit"
                                      class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer"
                                      style="color: #ffffff !important;">
                                  <span>Confirm &amp; Save All Movements</span>
                              </button>
                          </form>
                      </div>

                      <div x-show="pendingMovements.length === 0" class="p-4 text-center text-xs text-slate-500">
                          Select a product above, enter Stock In / Stock Out quantity, and click <strong>+ Add to Review List</strong> to review, edit, or delete before saving.
                      </div>

                      <div x-show="pendingMovements.length > 0" class="overflow-x-auto">
                          <table class="w-full text-left border-collapse text-xs">
                              <thead>
                                  <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                                      <th class="px-3 py-2 font-semibold">Product</th>
                                      <th class="px-3 py-2 font-semibold">Type</th>
                                      <th class="px-3 py-2 font-semibold">Qty</th>
                                      <th class="px-3 py-2 font-semibold">Stock Change</th>
                                      <th class="px-3 py-2 font-semibold">Notes</th>
                                      <th class="px-3 py-2 font-semibold text-right">Actions</th>
                                  </tr>
                              </thead>
                              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                  <template x-for="(item, idx) in pendingMovements" :key="idx">
                                      <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                          <td class="px-3 py-2">
                                              <div class="font-bold text-slate-900 dark:text-white" x-text="item.name"></div>
                                              <div class="text-[10px] font-mono text-slate-400" x-text="item.sku || 'No SKU'"></div>
                                          </td>
                                          <td class="px-3 py-2">
                                              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                    :class="item.type === 'in' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : (item.type === 'out' ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300' : 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300')"
                                                    x-text="item.type === 'in' ? 'Stock In' : (item.type === 'out' ? 'Stock Out' : 'Set Exact')"></span>
                                          </td>
                                          <td class="px-3 py-2 font-bold" x-text="item.quantity + ' ' + item.unit"></td>
                                          <td class="px-3 py-2">
                                              <span class="text-slate-500" x-text="item.current_stock"></span>
                                              <span class="mx-1">&rarr;</span>
                                              <strong class="text-slate-900 dark:text-white" x-text="item.projected_stock + ' ' + item.unit"></strong>
                                          </td>
                                          <td class="px-3 py-2 text-slate-500 max-w-[180px] truncate" x-text="item.notes || '—'"></td>
                                          <td class="px-3 py-2 text-right whitespace-nowrap">
                                              <div class="inline-flex items-center gap-2">
                                                  <button type="button" @click="openViewModal(item.product_id, idx)" class="text-slate-600 dark:text-slate-300 hover:text-blue-600 font-semibold cursor-pointer">View</button>
                                                  <button type="button" @click="editPending(idx)" class="text-blue-600 dark:text-blue-400 hover:underline font-semibold cursor-pointer">Edit</button>
                                                  <button type="button" @click="deletePending(idx)" class="text-rose-600 dark:text-rose-400 hover:underline font-semibold cursor-pointer">Delete</button>
                                              </div>
                                          </td>
                                      </tr>
                                  </template>
                              </tbody>
                          </table>
                      </div>
                  </div>
                </div>
            </div>
        </div>

        {{-- Inline Add New Product Sub-Modal (Stays on /inventory) --}}
        <div x-show="addProductModal"
             style="display: none;"
             class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white dark:bg-[#0f172a] rounded-xl max-w-lg w-full p-5 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 shadow-2xl max-h-[90vh] overflow-y-auto" @click.outside="addProductModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800 mb-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Quick Catalog Entry</span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Add New Product</h3>
                    </div>
                    <x-close-button @click="addProductModal = false" />
                </div>

                <div x-show="newProdError" class="mb-3 p-2.5 rounded bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold" x-text="newProdError"></div>

                <form @submit.prevent="submitNewProduct()" class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Product Name *</label>
                        <input type="text" x-model="newProd.name" required placeholder="e.g., Hikvision 2MP Dome Camera"
                               class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">SKU (optional)</label>
                            <input type="text" x-model="newProd.sku" placeholder="Auto if empty"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Model No</label>
                            <input type="text" x-model="newProd.model_no" placeholder="e.g., DS-2CE76D0T"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Category</label>
                            <input type="text" x-model="newProd.category" placeholder="Camera / NVR"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Brand</label>
                            <input type="text" x-model="newProd.brand" placeholder="Hikvision"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Unit</label>
                            <input type="text" x-model="newProd.unit" placeholder="Nos / Box / m"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                    </div>
                    @if(auth()->user()->isAdmin())
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Cost Price (₹)</label>
                            <input type="number" step="0.01" min="0" x-model="newProd.cost_price"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Selling Price (₹)</label>
                            <input type="number" step="0.01" min="0" x-model="newProd.unit_price"
                                   class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white">
                        </div>
                    </div>
                    @endif
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Description</label>
                        <textarea rows="2" x-model="newProd.description" placeholder="Optional product notes"
                                  class="w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 text-sm text-slate-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="addProductModal = false"
                                class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" :disabled="savingNewProd"
                                class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer disabled:opacity-60"
                                style="color: #ffffff !important;">
                            <span x-text="savingNewProd ? 'Saving...' : 'Save Product & Select'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Product Full Details View Modal --}}
        <div x-show="viewModal"
             style="display: none;"
             @click.stop
             class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white dark:bg-[#0f172a] rounded-xl max-w-lg w-full p-5 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 shadow-2xl" @click.outside="viewModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800 mb-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Product Full Details</span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white" x-text="selectedProduct?.name || 'Product'"></h3>
                    </div>
                    <x-close-button @click="viewModal = false" />
                </div>

                <template x-if="selectedProduct">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 dark:bg-slate-900 p-3.5 rounded-lg border border-slate-200 dark:border-slate-800">
                            <div>
                                <span class="text-slate-400 block">SKU</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white" x-text="selectedProduct.sku || '—'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Model No</span>
                                <span class="font-semibold text-slate-900 dark:text-white" x-text="selectedProduct.model_no || '—'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Category</span>
                                <span class="font-semibold text-slate-900 dark:text-white" x-text="selectedProduct.category || 'General'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Brand</span>
                                <span class="font-semibold text-slate-900 dark:text-white" x-text="selectedProduct.brand || 'Unbranded'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Current Stock</span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400" x-text="selectedProduct.stock_quantity + ' ' + (selectedProduct.unit || 'pcs')"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Min Stock Alert</span>
                                <span class="font-semibold text-slate-900 dark:text-white" x-text="(selectedProduct.min_stock_alert ?? 0) + ' ' + (selectedProduct.unit || 'pcs')"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Cost Price</span>
                                <span class="font-bold text-slate-900 dark:text-white" x-text="'₹' + Number(selectedProduct.cost_price ?? 0).toFixed(2)"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Selling Price</span>
                                <span class="font-bold text-slate-900 dark:text-white" x-text="'₹' + Number(selectedProduct.unit_price ?? 0).toFixed(2)"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Total Stock Value</span>
                                <span class="font-bold text-slate-900 dark:text-white" x-text="'₹' + (Number(selectedProduct.cost_price ?? 0) * Number(selectedProduct.stock_quantity ?? 0)).toFixed(2)"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Default Warranty</span>
                                <span class="font-semibold text-slate-900 dark:text-white" x-text="(selectedProduct.default_warranty_months || 24) + ' Months'"></span>
                            </div>
                            <div class="col-span-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                                <span class="text-slate-400 block mb-0.5">Description</span>
                                <p class="text-slate-700 dark:text-slate-300" x-text="selectedProduct.description || 'No description provided.'"></p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200 dark:border-slate-800 flex-wrap">
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click="viewModal = false; openModal(selectedProduct.id, selectedProduct.name, selectedProduct.sku, selectedProduct.stock_quantity, selectedProduct.unit); adjustType = 'in'; historyFilter = 'in';"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
                                        style="color: #ffffff !important;">
                                    + Stock In
                                </button>
                                <button type="button"
                                        @click="viewModal = false; openModal(selectedProduct.id, selectedProduct.name, selectedProduct.sku, selectedProduct.stock_quantity, selectedProduct.unit); adjustType = 'out'; historyFilter = 'out';"
                                        class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer"
                                        style="color: #ffffff !important;">
                                    - Stock Out
                                </button>
                            </div>
                            <div class="flex items-center gap-2">
                                <template x-if="viewingPendingIndex !== null">
                                    <button type="button"
                                            @click="viewModal = false; editPending(viewingPendingIndex);"
                                            class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer"
                                            style="color: #ffffff !important;">
                                        Edit in Stock Form
                                    </button>
                                </template>
                                <template x-if="viewingPendingIndex === null">
                                    <a :href="`/products/${selectedProduct.id}/edit`"
                                       class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
                                       style="color: #ffffff !important;">
                                        Edit Product
                                    </a>
                                </template>
                                <button type="button" @click="viewModal = false"
                                        class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">
                                    Close
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        function inventoryManager() {
            const rawCatalog = @json($allProducts ?? collect());
            const productsCatalog = {};
            rawCatalog.forEach(p => { productsCatalog[p.id] = p; });
            return {
                adjustModal: false,
                viewModal: false,
                addProductModal: false,
                savingNewProd: false,
                newProdError: '',
                isQuickSelect: false,
                historyFilter: 'all',
                allProductsList: rawCatalog,
                pendingMovements: [],
                editingIndex: null,
                viewingPendingIndex: null,
                selectedProductId: '',
                selectedProduct: null,
                productName: '',
                productSku: '',
                productStock: 0,
                productUnit: 'pcs',
                adjustType: 'in',
                adjustQty: 1,
                adjustNotes: '',
                newProd: { name: '', sku: '', model_no: '', category: '', brand: '', unit: 'Nos', cost_price: '', unit_price: '', description: '' },
                init() {
                    try {
                        const saved = sessionStorage.getItem('inventory_pending_movements');
                        if (saved) {
                            const parsed = JSON.parse(saved);
                            if (Array.isArray(parsed)) this.pendingMovements = parsed;
                        }
                    } catch (e) {}

                    const grnQueued = @json(session('grn_pending_movements', []));
                    if (Array.isArray(grnQueued) && grnQueued.length > 0) {
                        grnQueued.forEach(item => this.pendingMovements.push(item));
                        this.savePendingStorage();
                    }

                    const params = new URLSearchParams(window.location.search);
                    const openStock = params.get('open_stock');
                    const pid = params.get('product_id');
                    if (openStock) {
                        this.openQuickModal(openStock);
                        if (pid && productsCatalog[pid]) {
                            this.selectedProductId = String(pid);
                            this.onSelectProduct(pid);
                        }
                    }
                },
                savePendingStorage() {
                    try {
                        sessionStorage.setItem('inventory_pending_movements', JSON.stringify(this.pendingMovements));
                    } catch (e) {}
                },
                openModal(id, name, sku, stock, unit) {
                    this.isQuickSelect = false;
                    this.editingIndex = null;
                    this.selectedProductId = id;
                    this.selectedProduct = productsCatalog[id] || null;
                    this.productName = name;
                    this.productSku = sku || '';
                    this.productStock = stock;
                    this.productUnit = unit || 'pcs';
                    this.adjustType = 'in';
                    this.historyFilter = 'all';
                    this.adjustQty = 1;
                    this.adjustNotes = '';
                    this.adjustModal = true;
                },
                openQuickModal(type) {
                    this.isQuickSelect = true;
                    this.editingIndex = null;
                    this.selectedProductId = '';
                    this.selectedProduct = null;
                    this.productName = '';
                    this.productSku = '';
                    this.productStock = 0;
                    this.productUnit = 'pcs';
                    this.adjustType = type === 'out' ? 'out' : 'in';
                    this.historyFilter = type === 'out' ? 'out' : 'in';
                    this.adjustQty = 1;
                    this.adjustNotes = '';
                    this.adjustModal = true;
                },
                openViewModal(id, pendingIdx = null) {
                    const p = productsCatalog[id];
                    if (!p) return;
                    this.viewingPendingIndex = pendingIdx;
                    this.selectedProduct = p;
                    this.viewModal = true;
                },
                onSelectProduct(id) {
                    const p = productsCatalog[id];
                    this.selectedProduct = p || null;
                    if (!p) {
                        this.productName = '';
                        this.productSku = '';
                        this.productStock = 0;
                        this.productUnit = 'pcs';
                        return;
                    }
                    this.productName = p.name || '';
                    this.productSku = p.sku || '';
                    this.productStock = p.stock_quantity ?? 0;
                    this.productUnit = p.unit || 'pcs';
                },
                stageMovement() {
                    if (!this.selectedProductId) {
                        alert('Please select a product first.');
                        return;
                    }
                    const qty = parseInt(this.adjustQty, 10);
                    if (!qty || qty < 1) {
                        alert('Please enter a valid quantity (at least 1).');
                        return;
                    }
                    const p = productsCatalog[this.selectedProductId];
                    const currentStock = Number(p ? p.stock_quantity : this.productStock);
                    if (this.adjustType === 'out' && qty > currentStock) {
                        alert(`Cannot dispatch ${qty} ${this.productUnit}. Only ${currentStock} in stock.`);
                        return;
                    }
                    let projected = currentStock;
                    if (this.adjustType === 'in') projected = currentStock + qty;
                    else if (this.adjustType === 'out') projected = currentStock - qty;
                    else projected = qty;

                    const entry = {
                        product_id: this.selectedProductId,
                        name: p ? p.name : this.productName,
                        sku: p ? (p.sku || '') : this.productSku,
                        unit: p ? (p.unit || 'Nos') : this.productUnit,
                        type: this.adjustType,
                        quantity: qty,
                        current_stock: currentStock,
                        projected_stock: projected,
                        notes: this.adjustNotes || '',
                    };

                    if (this.editingIndex !== null) {
                        this.pendingMovements.splice(this.editingIndex, 1, entry);
                        this.editingIndex = null;
                    } else {
                        this.pendingMovements.push(entry);
                    }
                    this.savePendingStorage();
                    this.adjustQty = 1;
                    this.adjustNotes = '';
                },
                editPending(idx) {
                    const item = this.pendingMovements[idx];
                    if (!item) return;
                    this.editingIndex = idx;
                    this.isQuickSelect = true;
                    this.selectedProductId = String(item.product_id);
                    this.onSelectProduct(item.product_id);
                    this.adjustType = item.type;
                    this.adjustQty = item.quantity;
                    this.adjustNotes = item.notes || '';
                },
                cancelEditPending() {
                    this.editingIndex = null;
                    this.adjustQty = 1;
                    this.adjustNotes = '';
                },
                deletePending(idx) {
                    this.pendingMovements.splice(idx, 1);
                    this.savePendingStorage();
                    if (this.editingIndex === idx) {
                        this.cancelEditPending();
                    }
                },
                openAddProductModal() {
                    this.newProdError = '';
                    this.newProd = { name: '', sku: '', model_no: '', category: '', brand: '', unit: 'Nos', cost_price: '', unit_price: '', description: '' };
                    this.addProductModal = true;
                },
                async submitNewProduct() {
                    this.newProdError = '';
                    this.savingNewProd = true;
                    try {
                        const res = await fetch("{{ route('products.quick-store') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify(this.newProd)
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.newProdError = data.message || data.error || 'Could not save product.';
                            return;
                        }
                        const prod = data.product;
                        productsCatalog[prod.id] = prod;
                        if (!this.allProductsList.some(p => p.id === prod.id)) {
                            this.allProductsList.unshift(prod);
                        }
                        this.addProductModal = false;
                        this.isQuickSelect = true;
                        this.selectedProductId = String(prod.id);
                        this.onSelectProduct(prod.id);
                    } catch (e) {
                        this.newProdError = 'Network error while saving product.';
                    } finally {
                        this.savingNewProd = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
