<x-app-layout>
    @php
        $categories = ['camera' => 'Camera', 'recorder' => 'Recorder / NVR', 'storage' => 'Storage / HDD', 'cable' => 'Cables & Wire', 'power' => 'Power Supply / SMPS', 'accessory' => 'Accessories', 'networking' => 'Networking', 'service' => 'Labor / Service'];
        $views = [
            ['label' => 'All Products (' . $totalCount . ')', 'url' => route('products.index'), 'active' => ($statusFilter ?? 'all') === 'all'],
            ['label' => 'Waiting List / Price Approval (' . $pendingCount . ')', 'url' => route('products.index', ['status' => 'pending']), 'active' => $statusFilter === 'pending'],
            ['label' => 'Approved (' . $approvedCount . ')', 'url' => route('products.index', ['status' => 'approved']), 'active' => $statusFilter === 'approved'],
            ['label' => 'Rejected (' . ($rejectedCount ?? 0) . ')', 'url' => route('products.index', ['status' => 'rejected']), 'active' => $statusFilter === 'rejected'],
        ];
        $filterCount = collect(['search', 'category'])->filter(fn ($f) => request()->filled($f))->count();
    @endphp

    <div x-data="{
        approveModalOpen: false,
        mergeModalOpen: false,
        rejectModalOpen: false,
        importModalOpen: false,
        rejectionReason: '',
        importRows: [],
        importError: '',
        importSuccess: '',
        importSaving: false,
        importFileName: '',
        selectedProduct: { id: null, name: '', category: '', cost_price: 0, unit_price: 0, unit: 'Nos' },
        openApprove(p) { this.selectedProduct = Object.assign({}, p); this.approveModalOpen = true; },
        openMerge(p) { this.selectedProduct = Object.assign({}, p); this.mergeModalOpen = true; },
        openReject(p) { this.selectedProduct = Object.assign({}, p); this.rejectionReason = ''; this.rejectModalOpen = true; },
        openImportModal() {
            this.importError = '';
            this.importSuccess = '';
            this.importModalOpen = true;
        },
        downloadSampleExcel() {
            if (!window.XLSX) return;
            const sampleData = [
                {
                    'Product Name': 'Hikvision 2MP ColorVu Dome Camera',
                    'SKU': 'HIK-2CE76D0T-LPFS',
                    'Category': 'camera',
                    'Brand': 'Hikvision',
                    'Model No': 'DS-2CE76D0T-LPFS',
                    'Unit': 'Nos',
                    'Cost Price': 1350,
                    'Sale Price': 1750,
                    'Stock': 20,
                    'HSN Code': '85258900',
                    'Tax %': 18
                },
                {
                    'Product Name': 'Hikvision 2MP Bullet IR Camera',
                    'SKU': 'HIK-2CE16D0T-ITPF',
                    'Category': 'camera',
                    'Brand': 'Hikvision',
                    'Model No': 'DS-2CE16D0T-ITPF',
                    'Unit': 'Nos',
                    'Cost Price': 1150,
                    'Sale Price': 1550,
                    'Stock': 25,
                    'HSN Code': '85258900',
                    'Tax %': 18
                },
                {
                    'Product Name': 'CP Plus 4CH 1080p Lite DVR',
                    'SKU': 'CP-UVR-0401E1-CS',
                    'Category': 'recorder',
                    'Brand': 'CP Plus',
                    'Model No': 'CP-UVR-0401E1-CS',
                    'Unit': 'Nos',
                    'Cost Price': 3100,
                    'Sale Price': 3950,
                    'Stock': 10,
                    'HSN Code': '85219090',
                    'Tax %': 18
                },
                {
                    'Product Name': 'CP Plus 8CH 4K Network NVR',
                    'SKU': 'CP-UNR-4K2082-V3',
                    'Category': 'recorder',
                    'Brand': 'CP Plus',
                    'Model No': 'CP-UNR-4K2082-V3',
                    'Unit': 'Nos',
                    'Cost Price': 5400,
                    'Sale Price': 6800,
                    'Stock': 8,
                    'HSN Code': '85219090',
                    'Tax %': 18
                },
                {
                    'Product Name': 'WD Purple 2TB Surveillance HDD',
                    'SKU': 'WD-20PURZ',
                    'Category': 'storage',
                    'Brand': 'Western Digital',
                    'Model No': 'WD20PURZ',
                    'Unit': 'Nos',
                    'Cost Price': 4600,
                    'Sale Price': 5600,
                    'Stock': 12,
                    'HSN Code': '84717020',
                    'Tax %': 18
                },
                {
                    'Product Name': 'D-Link Cat6 UTP Cable 305m Box',
                    'SKU': 'DLK-NCB-C6UGRYR-305',
                    'Category': 'cable',
                    'Brand': 'D-Link',
                    'Model No': 'NCB-C6UGRYR-305',
                    'Unit': 'Box',
                    'Cost Price': 5900,
                    'Sale Price': 7200,
                    'Stock': 6,
                    'HSN Code': '85444999',
                    'Tax %': 18
                },
                {
                    'Product Name': 'Finolex 3+1 CCTV Coaxial Cable 90m',
                    'SKU': 'FIN-CCTV-3P1-90M',
                    'Category': 'cable',
                    'Brand': 'Finolex',
                    'Model No': 'FNX-3PLUS1-90M',
                    'Unit': 'Roll',
                    'Cost Price': 1350,
                    'Sale Price': 1800,
                    'Stock': 15,
                    'HSN Code': '85442090',
                    'Tax %': 18
                },
                {
                    'Product Name': 'CP Plus 8CH 12V 10A SMPS Power Supply',
                    'SKU': 'CP-DPS-MD80-12D',
                    'Category': 'power',
                    'Brand': 'CP Plus',
                    'Model No': 'CP-DPS-MD80-12D',
                    'Unit': 'Nos',
                    'Cost Price': 780,
                    'Sale Price': 1100,
                    'Stock': 18,
                    'HSN Code': '85044090',
                    'Tax %': 18
                },
                {
                    'Product Name': 'TP-Link 8-Port Gigabit PoE+ Switch',
                    'SKU': 'TPL-TL-SG1008MP',
                    'Category': 'networking',
                    'Brand': 'TP-Link',
                    'Model No': 'TL-SG1008MP',
                    'Unit': 'Nos',
                    'Cost Price': 4950,
                    'Sale Price': 6200,
                    'Stock': 7,
                    'HSN Code': '85176290',
                    'Tax %': 18
                },
                {
                    'Product Name': 'Dahua BNC & DC Connector Kit (Pack of 10)',
                    'SKU': 'DAH-BNC-DC-10PK',
                    'Category': 'accessory',
                    'Brand': 'Dahua',
                    'Model No': 'DH-PFM970-BNC',
                    'Unit': 'Pack',
                    'Cost Price': 240,
                    'Sale Price': 380,
                    'Stock': 40,
                    'HSN Code': '85366990',
                    'Tax %': 18
                }
            ];
            const ws = window.XLSX.utils.json_to_sheet(sampleData);
            const wb = window.XLSX.utils.book_new();
            window.XLSX.utils.book_append_sheet(wb, ws, 'Products');
            window.XLSX.writeFile(wb, 'products_import_template.xlsx');
        },
        handleExcelUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.importError = '';
            this.importSuccess = '';
            this.importFileName = file.name;

            if (!window.XLSX) {
                this.importError = 'Excel parser is still loading. Please try again.';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                try {
                    const data = new Uint8Array(e.target.result);
                    const wb = window.XLSX.read(data, { type: 'array' });
                    const firstSheet = wb.SheetNames[0];
                    if (!firstSheet) {
                        this.importError = 'The uploaded Excel file has no sheets.';
                        return;
                    }
                    const rawRows = window.XLSX.utils.sheet_to_json(wb.Sheets[firstSheet], { defval: '' });
                    if (!rawRows || rawRows.length === 0) {
                        this.importError = 'No product rows found in the uploaded sheet.';
                        return;
                    }

                    const normVal = (obj, keys) => {
                        for (const k of Object.keys(obj)) {
                            const nk = k.toLowerCase().replace(/[^a-z0-9]/g, '');
                            if (keys.includes(nk) && String(obj[k]).trim() !== '') {
                                return String(obj[k]).trim();
                            }
                        }
                        return '';
                    };

                    const mapped = rawRows.map((r) => {
                        const name = normVal(r, ['productname', 'itemname', 'name', 'product', 'item', 'productservice', 'description']);
                        const catRaw = normVal(r, ['category', 'cat', 'type']).toLowerCase();
                        let category = 'accessory';
                        if (catRaw.includes('cam')) category = 'camera';
                        else if (catRaw.includes('rec') || catRaw.includes('nvr') || catRaw.includes('dvr')) category = 'recorder';
                        else if (catRaw.includes('stor') || catRaw.includes('hdd') || catRaw.includes('ssd')) category = 'storage';
                        else if (catRaw.includes('cab') || catRaw.includes('wire')) category = 'cable';
                        else if (catRaw.includes('pow') || catRaw.includes('smps') || catRaw.includes('ups')) category = 'power';
                        else if (catRaw.includes('net') || catRaw.includes('poe') || catRaw.includes('switch')) category = 'networking';
                        else if (catRaw.includes('serv') || catRaw.includes('lab')) category = 'service';

                        return {
                            name,
                            sku: normVal(r, ['sku', 'productsku', 'code', 'itemcode']),
                            category,
                            brand: normVal(r, ['brand', 'manufacturer', 'make']),
                            model_no: normVal(r, ['modelno', 'model', 'modelnumber', 'partno']),
                            unit: normVal(r, ['unit', 'uom', 'unitofmeasurement']) || 'Nos',
                            cost_price: parseFloat(normVal(r, ['costprice', 'cost', 'purchaseprice', 'buyingprice']) || '0') || 0,
                            unit_price: parseFloat(normVal(r, ['saleprice', 'unitprice', 'price', 'sellingprice', 'rate', 'mrp']) || '0') || 0,
                            stock_quantity: parseInt(normVal(r, ['stock', 'stockquantity', 'openingstock', 'qty', 'quantity']) || '0', 10) || 0,
                            hsn_code: normVal(r, ['hsncode', 'hsn', 'sac']),
                            tax_rate: parseFloat(normVal(r, ['tax', 'taxrate', 'gst', 'gstpercent']) || '18') || 18,
                        };
                    }).filter(row => row.name !== '');

                    if (mapped.length === 0) {
                        this.importError = 'Could not find a Product Name column. Use headers like Product Name, SKU, Category, Brand, Model No, Cost Price, Sale Price.';
                        return;
                    }

                    this.importRows = mapped;
                } catch (err) {
                    this.importError = 'Unable to read Excel/CSV file: ' + (err.message || 'Invalid format');
                }
            };
            reader.readAsArrayBuffer(file);
            event.target.value = '';
        },
        addImportRow() {
            this.importRows.push({
                name: '', sku: '', category: 'camera', brand: '', model_no: '', unit: 'Nos',
                cost_price: 0, unit_price: 0, stock_quantity: 0, hsn_code: '', tax_rate: 18
            });
        },
        removeImportRow(idx) {
            this.importRows.splice(idx, 1);
        },
        async submitExcelImport() {
            this.importError = '';
            this.importSuccess = '';
            const validRows = this.importRows.filter(r => r.name && r.name.trim() !== '');
            if (validRows.length === 0) {
                this.importError = 'Please add at least one product with a Product Name before saving.';
                return;
            }
            this.importSaving = true;
            try {
                const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const res = await fetch('{{ route('products.import') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({ items: validRows })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    this.importError = data.message || 'Failed to import products.';
                    return;
                }
                this.importSuccess = data.message || 'Products imported successfully!';
                setTimeout(() => { window.location.reload(); }, 900);
            } catch (e) {
                this.importError = e.message || 'Network error while importing.';
            } finally {
                this.importSaving = false;
            }
        }
    }">
        @if ($errors->any())
            <div class="px-4 py-2 text-sm bg-rose-50 text-rose-800 border-b border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        {{-- Admin Alert Banner for Products in Waiting List --}}
        @if($pendingCount > 0 && auth()->user()->isAdmin())
            <div class="mb-4 p-4 rounded-2xl border border-amber-300 dark:border-amber-700 bg-amber-50/90 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 text-xs shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="text-xl shrink-0">⚠️</span>
                    <div>
                        <div class="font-bold text-sm text-slate-900 dark:text-white">
                            {{ __(':count product(s) in Waiting List (Pending Cost & Price Assignment)', ['count' => $pendingCount]) }}
                        </div>
                        <div class="text-xs text-amber-700 dark:text-amber-300 mt-0.5">
                            {{ __('Employees cannot add product costs. Please review the waiting list, set verified cost prices and quotation sale prices.') }}
                        </div>
                    </div>
                </div>
                <a href="{{ route('products.index', ['status' => 'pending']) }}" class="h-8 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs inline-flex items-center justify-center shrink-0 shadow-2xs transition">
                    <span>{{ __('Review Waiting List (:count)', ['count' => $pendingCount]) }} &rarr;</span>
                </a>
            </div>
        @endif

        <x-list-page key="products" :paginator="$products" :views="$views"
            :sorts="['review' => 'Waiting for review first', 'name' => 'Name, A to Z', 'price_desc' => 'Sale price, high to low', 'price_asc' => 'Sale price, low to high', 'newest' => 'Newest first']"
            :create-url="auth()->user()->isOffice() ? route('products.create') : null" create-label="Add Product"
            filter-title="Filter Products by" :filter-action="route('products.index')"
            :keep="['status' => ($statusFilter ?? 'all') === 'all' ? null : $statusFilter, 'sort' => request('sort'), 'per_page' => request('per_page')]"
            :filter-count="$filterCount" :clear-url="route('products.index', array_filter(['status' => ($statusFilter ?? 'all') === 'all' ? null : $statusFilter]))"
            :columns="['sku' => 'SKU', 'category' => 'Category', 'unit' => 'Unit', 'stock' => 'In Stock', 'quoted' => 'Quoted', 'net_stock' => 'Min / Net', 'cost' => 'Cost Price', 'price' => 'Sale Price', 'margin' => 'Margin', 'status' => 'Status']"
            empty-text="No products yet." filtered-text="No products match these filters.">

            <x-slot name="actions">
                @if(auth()->user()->isOffice())
                    <button type="button" @click="openImportModal()"
                            class="h-10 sm:h-9 px-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-[#1453B8] dark:text-blue-300 border border-[#CFE0FA] dark:border-blue-800 hover:bg-blue-100 dark:hover:bg-blue-900/50 font-bold text-xs inline-flex items-center gap-2 cursor-pointer shrink-0 shadow-xs transition active:scale-[0.98]"
                            title="Import Products from Excel or CSV">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        <span>{{ __('Import Excel') }}</span>
                    </button>
                @endif
                <button type="button" onclick="openHardwareScannerModal()" 
                        class="h-10 sm:h-9 px-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 font-bold text-xs inline-flex items-center gap-2 cursor-pointer shrink-0 shadow-xs transition active:scale-[0.98]" 
                        title="Scan hardware barcode via Camera or Mobile QR Sync">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                    <span>{{ __('Scan Hardware') }}</span>
                </button>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.product-aliases.index') }}" class="ld-outline plain-link font-semibold">
                        <span>Scan Aliases</span>
                    </a>
                    <form method="POST" action="{{ route('products.removeDuplicates') }}" data-confirm="Remove all duplicate products from the catalog while keeping primary records?" class="inline m-0">
                        @csrf
                        <button type="submit"
                                class="h-10 sm:h-9 px-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 hover:bg-rose-100 dark:hover:bg-rose-900/50 font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer shrink-0 shadow-xs transition active:scale-[0.98]"
                                title="Remove duplicate products already in the catalog">
                            <span>Remove Duplicates</span>
                        </button>
                    </form>
                @endif
            </x-slot>

            <x-slot name="filters">
                <div class="ld-sub">Name, SKU, brand or model</div>
                <input type="text" name="search" value="{{ request('search') }}" class="ld-input" aria-label="Name, SKU, brand or model">

                <div class="ld-sub">Category</div>
                <select name="category" class="ld-input" aria-label="Category">
                    <option value="">Any category</option>
                    @foreach($categories as $value => $label)
                        <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-slot>

            <x-slot name="head">
                <th style="min-width: 240px">Product / Service</th>
                <th x-show="cols.sku" style="min-width: 120px">SKU</th>
                <th x-show="cols.category" style="min-width: 130px">Category</th>
                <th x-show="cols.unit" style="min-width: 70px">Unit</th>
                <th x-show="cols.stock" style="min-width: 90px; text-align: right">In Stock</th>
                <th x-show="cols.quoted" style="min-width: 90px; text-align: right">Quoted</th>
                <th x-show="cols.net_stock" style="min-width: 105px; text-align: right">Min / Net</th>
                <th x-show="cols.cost" style="min-width: 110px; text-align: right">Cost Price</th>
                <th x-show="cols.price" style="min-width: 110px; text-align: right">Sale Price</th>
                <th x-show="cols.margin" style="min-width: 80px; text-align: right">Margin</th>
                <th x-show="cols.status" style="min-width: 120px">Status</th>
            </x-slot>

            @foreach ($products as $product)
                @php
                    $isPending = $product->status === 'pending';
                    $margin = $product->unit_price > 0 ? round((($product->unit_price - $product->cost_price) / $product->unit_price) * 100, 1) : 0;
                @endphp
                <tr>
                    <x-list-pick :id="$product->id" :label="$product->name" />
                    <td>
                        <div>{{ $product->name }}@if($isPending) <span class="text-xs" style="color: var(--ld-muted)">· added from a job</span>@endif</div>
                        @if($product->description)<div class="text-xs mt-0.5" style="color: var(--ld-muted)">{{ Str::limit($product->description, 60) }}</div>@endif
                    </td>
                    <td x-show="cols.sku" class="whitespace-nowrap">{{ $product->sku ?: '—' }}</td>
                    <td x-show="cols.category">{{ $categories[$product->category] ?? ($product->category ? ucfirst($product->category) : 'Uncategorized') }}</td>
                    <td x-show="cols.unit">{{ $product->unit ?: 'Nos' }}</td>
                    @php
                        $inStockQty = (float) ($product->stock_quantity ?? 0);
                        $quotedQty = (float) ($quotedQtyByProduct[$product->id] ?? 0);
                        $netQty = $inStockQty - $quotedQty;
                        $unitLbl = $product->unit ?: 'nos';
                    @endphp
                    <td x-show="cols.stock" class="whitespace-nowrap font-mono font-bold" style="text-align: right">
                        <span class="{{ $inStockQty <= 0 ? 'text-rose-600 dark:text-rose-400' : ($inStockQty <= ($product->min_stock_alert ?? 5) ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400') }}">
                            {{ rtrim(rtrim(number_format($inStockQty, 2, '.', ''), '0'), '.') }} {{ $unitLbl }}
                        </span>
                    </td>
                    <td x-show="cols.quoted" class="whitespace-nowrap font-mono" style="text-align: right">
                        @if($quotedQty > 0)
                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ rtrim(rtrim(number_format($quotedQty, 2, '.', ''), '0'), '.') }} {{ $unitLbl }}</span>
                        @else
                            <span class="text-slate-400">0</span>
                        @endif
                    </td>
                    <td x-show="cols.net_stock" class="whitespace-nowrap font-mono font-bold" style="text-align: right">
                        @if($netQty < 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                {{ rtrim(rtrim(number_format($netQty, 2, '.', ''), '0'), '.') }} {{ $unitLbl }}
                            </span>
                        @elseif($quotedQty > 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                +{{ rtrim(rtrim(number_format($netQty, 2, '.', ''), '0'), '.') }} {{ $unitLbl }}
                            </span>
                        @else
                            <span class="text-slate-600 dark:text-slate-300">{{ rtrim(rtrim(number_format($netQty, 2, '.', ''), '0'), '.') }} {{ $unitLbl }}</span>
                        @endif
                    </td>
                    <td x-show="cols.cost" class="whitespace-nowrap" style="text-align: right">
                        @if($isPending && $product->cost_price <= 0)
                            <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">Not Set</span>
                        @else
                            {{ \App\Support\Inr::money($product->cost_price) }}
                        @endif
                    </td>
                    <td x-show="cols.price" class="whitespace-nowrap" style="text-align: right">
                        @if($isPending && $product->unit_price <= 0)
                            <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">Not Set</span>
                        @else
                            {{ \App\Support\Inr::money($product->unit_price) }}
                        @endif
                    </td>
                    <td x-show="cols.margin" style="text-align: right">
                        @if($isPending && ($product->cost_price <= 0 || $product->unit_price <= 0))
                            <span class="text-xs text-slate-400">—</span>
                        @else
                            <span class="{{ $margin < 0 ? 'text-rose-700 dark:text-rose-400' : '' }}">{{ $margin }}%</span>
                        @endif
                    </td>
                    <td x-show="cols.status">
                        @if($isPending)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-800 whitespace-nowrap">Waiting for Cost Approval</span>
                        @elseif($product->status === 'rejected')
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-800 whitespace-nowrap">Rejected</span>
                        @elseif($product->is_active)
                            Approved
                        @else
                            <span style="color: var(--ld-muted)">Inactive</span>
                        @endif
                    </td>
                    <td>
                        @if(auth()->user()->isOffice())
                            <div class="ld-row-actions" @if($isPending) style="opacity: 1" @endif>
                                @if($isPending && auth()->user()->isAdmin())
                                    <button type="button" title="Approve & Set Cost Price" aria-label="Approve {{ $product->name }}"
                                            style="width: auto !important; height: 28px !important; padding: 0 10px !important; background-color: #16A34A !important; color: #ffffff !important; border-radius: 6px !important;"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold shadow-2xs cursor-pointer transition whitespace-nowrap"
                                            @click="openApprove({ id: {{ $product->id }}, name: @js($product->name), category: @js($product->category ?? ''), cost_price: {{ (float) $product->cost_price }}, unit_price: {{ (float) $product->unit_price }}, unit: @js($product->unit ?: 'Nos') })">
                                        <span>✓ Approve</span>
                                    </button>
                                    <button type="button" title="Reject Product" aria-label="Reject {{ $product->name }}"
                                            style="width: auto !important; height: 28px !important; padding: 0 10px !important; background-color: #DC2626 !important; color: #ffffff !important; border-radius: 6px !important;"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold shadow-2xs cursor-pointer transition whitespace-nowrap"
                                            @click="openReject({ id: {{ $product->id }}, name: @js($product->name) })">
                                        <span>✕ Reject</span>
                                    </button>
                                @endif
                                @if(auth()->user()->isAdmin())
                                    <button type="button" title="Merge into another product" aria-label="Merge {{ $product->name }}"
                                            @click="openMerge({ id: {{ $product->id }}, name: @js($product->name), sku: @js($product->sku ?? '') })">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 4v6a4 4 0 004 4h6m0 0l-3-3m3 3l-3 3M7 20v-4"/></svg>
                                    </button>
                                @endif
                                <a href="{{ route('products.edit', $product) }}" class="plain-link" title="Edit" aria-label="Edit {{ $product->name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 5.2l3.6 3.6M4 20l4.5-1 10.3-10.3a2.5 2.5 0 00-3.5-3.5L5 15.5 4 20z"/></svg>
                                </a>
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Delete {{ $product->name }}? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-cancel" title="Delete" aria-label="Delete {{ $product->name }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-list-page>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- MODAL 1: APPROVE PRODUCT & SET PRICE / CATEGORY                 --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="approveModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="approveModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Add Cost &amp; Approve Product</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Assign verified cost price and quotation sale price to activate this product in the catalog.</p>
                    </div>
                    <x-close-button @click="approveModalOpen = false" />
                </div>

                <form :action="selectedProduct?.id ? `/products/${selectedProduct.id}/approve` : '#'" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Product Name</label>
                        <div x-text="selectedProduct?.name" class="font-semibold text-slate-900 dark:text-white text-sm px-3 py-2 bg-slate-50 dark:bg-slate-800/80 rounded-lg border border-slate-200 dark:border-slate-700"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Category *</label>
                            <select aria-label="Category" name="category" x-model="selectedProduct.category" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none">
                                <option value="">-- Select Category --</option>
                                <option value="camera">Camera</option>
                                <option value="recorder">Recorder / NVR</option>
                                <option value="storage">Storage / HDD</option>
                                <option value="cable">Cables & Wire</option>
                                <option value="power">Power Supply / SMPS</option>
                                <option value="accessory">Accessories / Rack / Conduit</option>
                                <option value="networking">Networking (Switches, Routers)</option>
                                <option value="service">Labor / Service</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Unit of Measure *</label>
                            <select aria-label="Unit of Measure" name="unit" x-model="selectedProduct.unit" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none">
                                <option value="Nos">Nos</option>
                                <option value="Mtr">Mtr</option>
                                <option value="Box">Box</option>
                                <option value="Set">Set</option>
                                <option value="Job">Job</option>
                                <option value="Pkt">Pkt</option>
                                <option value="Roll">Roll</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Cost Price (₹) *</label>
                            <input aria-label="Cost Price (₹)" type="number" step="0.01" min="0" name="cost_price" x-model="selectedProduct.cost_price" required placeholder="0.00" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg font-mono font-bold outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Sale / Unit Price (₹) *</label>
                            <input aria-label="Sale / Unit Price (₹)" type="number" step="0.01" min="0" name="unit_price" x-model="selectedProduct.unit_price" required placeholder="0.00" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg font-mono font-bold outline-none">
                        </div>
                    </div>

                    <div x-show="selectedProduct.unit_price > 0" class="text-xs font-bold flex items-center justify-between px-3 py-2 bg-slate-50 dark:bg-slate-800/80 rounded-lg border border-slate-200 dark:border-slate-700">
                        <span class="text-slate-500 dark:text-slate-400">Calculated Profit Margin:</span>
                        <span :class="((selectedProduct.unit_price - selectedProduct.cost_price) / selectedProduct.unit_price) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                              x-text="Math.round(((selectedProduct.unit_price - selectedProduct.cost_price) / selectedProduct.unit_price) * 1000) / 10 + '% (₹' + Math.max(0, (selectedProduct.unit_price - selectedProduct.cost_price)).toFixed(2) + ' profit)'"></span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="approveModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Approve &amp; Activate in Catalog</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- MODAL 2: MERGE DUPLICATE PRODUCT                                --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="mergeModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="mergeModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Merge Duplicate Product</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Combine duplicate records into a master product</p>
                    </div>
                    <x-close-button @click="mergeModalOpen = false" />
                </div>

                <form :action="selectedProduct?.id ? `/products/${selectedProduct.id}/merge` : '#'" method="POST" class="space-y-4"
                      data-confirm="Are you sure you want to merge this product? All existing references will point to the target product and this duplicate will be deleted.">
                    @csrf

                    <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs leading-relaxed">
                        <span>Merging will reassign all Bill of Materials (BOM) items, quotation lines, and stock records referencing</span>
                        <strong x-text="` '${selectedProduct?.name}' `"></strong>
                        <span>to the master product selected below, then delete this duplicate.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Duplicate to Remove</label>
                        <div x-text="selectedProduct?.name" class="font-semibold text-rose-600 dark:text-rose-400 text-sm px-3 py-2 bg-slate-50 dark:bg-slate-800/80 rounded-lg border border-slate-200 dark:border-slate-700"></div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Target Master Product to Keep *</label>
                        <select aria-label="Target Master Product to Keep" name="target_product_id" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none font-medium">
                            <option value="">-- Choose Target Master Product --</option>
                            @foreach($allProducts as $ap)
                                <option value="{{ $ap->id }}" x-show="selectedProduct?.id !== {{ $ap->id }}">
                                    {{ $ap->name }} ({{ $ap->sku ?: 'No SKU' }}) [{{ ucfirst($ap->status ?: 'approved') }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="mergeModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-md px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md transition">
                            Merge &amp; Delete Duplicate
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- MODAL 3: REJECT PRODUCT                                         --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="rejectModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Reject Product</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Deactivate product added by employee or technician</p>
                    </div>
                    <x-close-button @click="rejectModalOpen = false" />
                </div>

                <form :action="selectedProduct?.id ? `/products/${selectedProduct.id}/reject` : '#'" method="POST" class="space-y-4">
                    @csrf
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs">
                        <span>Are you sure you want to reject </span>
                        <strong x-text="selectedProduct?.name"></strong>
                        <span>? It will be marked as Rejected and hidden from active catalog selection.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Rejection Reason (Optional)</label>
                        <textarea name="rejection_reason" x-model="rejectionReason" rows="2"
                                  placeholder="e.g. Duplicate item, invalid model name..."
                                  class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="rejectModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" style="background-color: #DC2626 !important; color: #ffffff !important;"
                                class="px-4 py-2 rounded-lg text-xs font-bold shadow-md transition cursor-pointer">
                            Confirm Reject
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- MODAL 4: IMPORT EXCEL / CSV & REVIEW PREVIEW                    --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="importModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-slate-900/65 backdrop-blur-xs">
            <div @click.away="importModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-[96vw] xl:max-w-7xl w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                {{-- Header --}}
                <div class="px-5 py-3.5 bg-[#0F2952] flex items-center justify-between gap-3 shrink-0 border-b border-white/10">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-bold truncate" style="color: #ffffff !important;">Import Products from Excel / CSV</h3>
                        <p class="text-[11px] truncate" style="color: #cbd5e1 !important;">Upload your sheet, review &amp; edit every row, then save to the Product Catalog</p>
                    </div>
                    <button type="button" @click="importModalOpen = false"
                            aria-label="Close modal"
                            style="width: 34px !important; height: 34px !important; min-width: 34px !important; background-color: rgba(255,255,255,0.14) !important; border: 1px solid rgba(255,255,255,0.28) !important; color: #ffffff !important;"
                            class="rounded-lg hover:opacity-90 flex items-center justify-center text-sm font-bold cursor-pointer shrink-0 transition">✕</button>
                </div>

                {{-- Body --}}
                <div class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1 bg-white dark:bg-[#0f172a]">
                    {{-- Upload & Sample Template Bar --}}
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 flex-wrap">
                            <input x-ref="excelFileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="handleExcelUpload($event)">
                            <button type="button" @click="$refs.excelFileInput.click()"
                                    style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important; border: 1px solid var(--crm-accent-hover, #1d4ed8) !important;"
                                    class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer inline-flex items-center gap-2 shadow-xs hover:opacity-95 transition">
                                <svg class="w-4 h-4 shrink-0" style="color: #ffffff !important; stroke: #ffffff !important;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6.75 12l-3-3m0 0l-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                <span style="color: #ffffff !important;">Choose Excel / CSV File</span>
                            </button>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 font-medium">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span x-text="importFileName ? ('Loaded: ' + importFileName + ' (' + importRows.length + ' rows)') : 'Supports .xlsx, .xls, .csv'"></span>
                            </span>
                        </div>
                        <button type="button" @click="downloadSampleExcel()"
                                class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5 shadow-2xs transition">
                            <svg class="w-4 h-4 shrink-0" style="color: #059669 !important; stroke: #059669 !important;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                            <span>Download Sample Excel</span>
                        </button>
                    </div>

                    <template x-if="importError">
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold" x-text="importError"></div>
                    </template>
                    <template x-if="importSuccess">
                        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-bold" x-text="importSuccess"></div>
                    </template>

                    {{-- Editable Review Table --}}
                    <div x-show="importRows.length > 0" class="border border-slate-200 dark:border-slate-700 rounded-xl overflow-auto max-h-[54vh]">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="sticky top-0 z-10">
                                <tr>
                                    <th class="px-3 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider w-10" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">#</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[260px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Product Name *</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[165px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">SKU</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[155px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Category</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[140px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Brand</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[165px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Model No</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[85px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Unit</th>
                                    @if(auth()->user()->isAdmin())
                                        <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[110px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Cost (₹)</th>
                                        <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[110px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Sale (₹)</th>
                                    @endif
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[85px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Stock</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[115px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">HSN Code</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider min-w-[80px]" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Tax %</th>
                                    <th class="px-2.5 py-2.5 whitespace-nowrap font-bold text-[11px] uppercase tracking-wider text-center w-12" style="background-color: var(--crm-accent-dark, #0F2952) !important; color: #ffffff !important;">Del</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-white dark:bg-slate-900">
                                <template x-for="(row, idx) in importRows" :key="idx">
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-2 font-bold text-slate-500 dark:text-slate-400 text-center" x-text="idx + 1"></td>
                                        <td class="px-1.5 py-2"><input type="text" x-model="row.name" :title="row.name" class="w-full min-w-[245px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-semibold focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2"><input type="text" x-model="row.sku" :title="row.sku" placeholder="Auto" class="w-full min-w-[150px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2">
                                            <select x-model="row.category" class="w-full min-w-[140px] h-9 px-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs focus:border-blue-500 focus:outline-none">
                                                @foreach($categories as $val => $lbl)
                                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-1.5 py-2"><input type="text" x-model="row.brand" :title="row.brand" class="w-full min-w-[125px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2"><input type="text" x-model="row.model_no" :title="row.model_no" class="w-full min-w-[150px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2"><input type="text" x-model="row.unit" class="w-full min-w-[72px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs text-center focus:border-blue-500 focus:outline-none"></td>
                                        @if(auth()->user()->isAdmin())
                                            <td class="px-1.5 py-2"><input type="number" step="0.01" min="0" x-model="row.cost_price" class="w-full min-w-[96px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono text-right focus:border-blue-500 focus:outline-none"></td>
                                            <td class="px-1.5 py-2"><input type="number" step="0.01" min="0" x-model="row.unit_price" class="w-full min-w-[96px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono text-right focus:border-blue-500 focus:outline-none"></td>
                                        @endif
                                        <td class="px-1.5 py-2"><input type="number" min="0" x-model="row.stock_quantity" class="w-full min-w-[72px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono text-right focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2"><input type="text" x-model="row.hsn_code" class="w-full min-w-[100px] h-9 px-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2"><input type="number" step="0.01" min="0" max="100" x-model="row.tax_rate" class="w-full min-w-[68px] h-9 px-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs font-mono text-right focus:border-blue-500 focus:outline-none"></td>
                                        <td class="px-1.5 py-2 text-center">
                                            <button type="button" @click="removeImportRow(idx)" class="text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg font-bold text-sm cursor-pointer px-2 py-1 transition">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Empty State Dropzone --}}
                    <div x-show="importRows.length === 0"
                         @click="$refs.excelFileInput.click()"
                         class="py-10 px-4 text-center border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-blue-400 dark:hover:border-blue-500 rounded-xl bg-slate-50/60 dark:bg-slate-800/30 cursor-pointer transition group">
                        <div class="w-11 h-11 mx-auto mb-3 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-100 dark:border-blue-900 flex items-center justify-center group-hover:scale-105 transition-transform">
                            <svg class="w-6 h-6" style="color: var(--crm-accent, #2563eb) !important; stroke: var(--crm-accent, #2563eb) !important;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        </div>
                        <p class="text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200">
                            Click to upload an Excel (<code class="px-1 py-0.5 rounded bg-slate-200/70 dark:bg-slate-700 text-[11px]">.xlsx</code>, <code class="px-1 py-0.5 rounded bg-slate-200/70 dark:bg-slate-700 text-[11px]">.xls</code>) or CSV file
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Review, edit, or add product rows in the table before saving to the Product Catalog.
                        </p>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
                    <button type="button" @click="addImportRow()"
                            class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5 shadow-2xs transition">
                        <svg class="w-3.5 h-3.5" style="color: var(--crm-accent, #2563eb) !important; stroke: var(--crm-accent, #2563eb) !important;" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span>Add Row</span>
                    </button>
                    <div class="flex items-center gap-2.5 ml-auto">
                        <button type="button" @click="importModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer transition">
                            Cancel
                        </button>
                        <button type="button" @click="submitExcelImport()" :disabled="importSaving || importRows.length === 0"
                                :style="(importSaving || importRows.length === 0) ? 'background-color: #94a3b8 !important; color: #ffffff !important; border: 1px solid #94a3b8 !important; cursor: not-allowed;' : 'background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important; border: 1px solid var(--crm-accent-hover, #1d4ed8) !important;'"
                                class="px-4 py-2 rounded-xl text-xs font-bold shadow-sm cursor-pointer inline-flex items-center gap-1.5 transition">
                            <svg class="w-3.5 h-3.5" style="color: #ffffff !important; stroke: #ffffff !important;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            <span style="color: #ffffff !important;" x-text="importSaving ? 'Importing...' : ('Import & Save to Catalog (' + importRows.length + ')')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
