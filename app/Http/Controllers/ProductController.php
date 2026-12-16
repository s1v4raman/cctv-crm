<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    use \App\Http\Controllers\Concerns\ListsRecords;

    public function index(Request $request): View
    {
        $statusFilter = $request->input('status', 'all');
        $query = Product::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $like = SearchHelper::likeOperator($query);
            $query->where(function($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                  ->orWhere('sku', $like, "%{$search}%")
                  ->orWhere('brand', $like, "%{$search}%")
                  ->orWhere('model_no', $like, "%{$search}%")
                  ->orWhere('category', $like, "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($statusFilter === 'pending') {
            $query->where('status', 'pending');
        } elseif ($statusFilter === 'approved') {
            $query->where(function ($q) {
                $q->where('status', 'approved')->orWhereNull('status');
            });
        } elseif ($statusFilter === 'rejected') {
            $query->where('status', 'rejected');
        }

        $pendingCount = Product::where('status', 'pending')->count();
        $approvedCount = Product::where(function ($q) {
            $q->where('status', 'approved')->orWhereNull('status');
        })->count();
        $rejectedCount = Product::where('status', 'rejected')->count();
        $totalCount = Product::count();

        // Sort menu; by default items waiting for review first, then by name
        match ($request->get('sort')) {
            'name'       => $query->orderBy('name'),
            'price_desc' => $query->orderByDesc('unit_price'),
            'price_asc'  => $query->orderBy('unit_price'),
            'newest'     => $query->latest(),
            default      => $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderBy('name'),
        };
        $products = $query->paginate($this->listPerPage($request))->withQueryString();

        $user = $request->user() ?: Auth::user();
        if ($user?->isTechnician() || $user?->isWorker()) {
            $products->getCollection()->makeHidden(['cost_price']);
            $products->getCollection()->each(function ($p) {
                $p->cost_price = 0;
            });
        }

        $allProducts = Product::select('id', 'name', 'sku', 'status')
            ->orderBy('name')
            ->get();

        return view('products.index', compact(
            'products',
            'statusFilter',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'totalCount',
            'allProducts'
        ));
    }

    public function create(): View
    {
        $product = new Product();

        return view('products.create', compact('product'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $isAdmin = Auth::user()?->isAdmin();

        $nameKey = Product::normalizeNameKey($data['name']);
        if ($nameKey !== '' && Product::where('name_key', $nameKey)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['name' => "Product '{$data['name']}' already exists in the catalog. Duplicate products cannot be added."]);
        }

        $data['created_by'] = Auth::id();
        $product = Product::create($data);

        if ($isAdmin && $product->stock_quantity > 0) {
            app(\App\Services\StockService::class)->recordOpening(
                $product,
                $product->stock_quantity,
                (float) $product->cost_price,
                auth()->id()
            );
        }

        if (!$isAdmin) {
            try {
                \App\Models\NotificationLog::create([
                    'channel'        => 'email',
                    'event_type'     => 'product_pending_cost_approval',
                    'recipient_type' => 'admin',
                    'recipient_name' => 'Administrator',
                    'subject'        => "Product Pricing Needed: {$product->name}",
                    'message_body'   => "Employee " . Auth::user()->name . " added new product '{$product->name}'. Waiting for Admin to assign cost price and sale price.",
                    'action_url'     => route('products.index', ['status' => 'pending']),
                    'status'         => 'delivered',
                    'reference_type' => get_class($product),
                    'reference_id'   => $product->id,
                    'sent_at'        => now(),
                    'created_by'     => Auth::id(),
                ]);
                $admins = \App\Models\User::where('role', 'admin')->get();
                foreach ($admins as $adminUser) {
                    \Illuminate\Support\Facades\Cache::forget("topbar_notifs_user_{$adminUser->id}");
                }
            } catch (\Throwable $e) {}

            if ($request->input('redirect_to') === 'inventory') {
                return redirect()
                    ->route('inventory.index', ['open_stock' => 'in', 'product_id' => $product->id])
                    ->with('status', "Product '{$product->name}' submitted! Add its Stock In/Out movement below and review before saving.");
            }

            return redirect()
                ->route('products.index', ['status' => 'pending'])
                ->with('status', "Product '{$product->name}' submitted! Placed in the Waiting List for Admin cost and pricing approval.");
        }

        if ($request->input('redirect_to') === 'inventory') {
            return redirect()
                ->route('inventory.index', ['open_stock' => 'in', 'product_id' => $product->id])
                ->with('status', "Product '{$product->name}' added! Add its Stock In/Out movement below and review before saving.");
        }

        return redirect()
            ->route('products.index')
            ->with('status', 'Product added successfully.');
    }

    /**
     * Instant On-the-Fly Product Creation (AJAX modal across all CRM pages).
     */
    public function quickStore(Request $request): JsonResponse
    {
        if (!Auth::user()->isInternal()) {
            return response()->json(['error' => 'Unauthorized. Only management and authorized staff can add products.'], 403);
        }

        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'sku'            => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')],
            'category'       => ['nullable', 'string', 'max:100'],
            'brand'          => ['nullable', 'string', 'max:100'],
            'model_no'       => ['nullable', 'string', 'max:100'],
            'unit'           => ['nullable', 'string', 'max:50'],
            'cost_price'     => ['nullable', 'numeric', 'min:0'],
            'unit_price'     => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'numeric', 'min:0'],
            'description'    => ['nullable', 'string'],
        ]);

        $name = Product::cleanName($validated['name']);

        // Check if product with same normalized name already exists
        $existing = Product::where('name_key', Product::normalizeNameKey($name))->first();
        if ($existing) {
            return response()->json([
                'success'     => true,
                'is_existing' => true,
                'message'     => "Product '{$existing->name}' already exists in Catalog.",
                'product'     => [
                    'id'                      => $existing->id,
                    'name'                    => $existing->name,
                    'sku'                     => $existing->sku,
                    'category'                => $existing->category,
                    'brand'                   => $existing->brand,
                    'model_no'                => $existing->model_no,
                    'unit'                    => $existing->unit,
                    'cost_price'              => (float) $existing->cost_price,
                    'unit_price'              => (float) $existing->unit_price,
                    'stock_quantity'          => (float) $existing->stock_quantity,
                    'min_stock_alert'         => (int) ($existing->min_stock_alert ?? 0),
                    'default_warranty_months' => (int) ($existing->default_warranty_months ?? 24),
                    'description'             => $existing->description,
                ]
            ]);
        }

        // Auto-generate SKU if omitted
        $sku = !empty($validated['sku']) ? trim($validated['sku']) : null;
        if (empty($sku)) {
            do {
                $sku = 'PRD-' . strtoupper(Str::random(6));
            } while (Product::where('sku', $sku)->exists());
        }

        $isAdmin = Auth::user()?->isAdmin();
        $costPrice = ($isAdmin && isset($validated['cost_price'])) ? (float) $validated['cost_price'] : 0.0;
        $unitPrice = ($isAdmin && isset($validated['unit_price'])) ? (float) $validated['unit_price'] : ($costPrice > 0 ? round($costPrice * 1.25, 2) : 0.0);
        $status    = $isAdmin ? 'approved' : 'pending';
        $unit      = !empty($validated['unit']) ? $validated['unit'] : 'Nos';
        $stockQty  = isset($validated['stock_quantity']) ? (float) $validated['stock_quantity'] : 0.0;

        $product = Product::create([
            'sku'                     => $sku,
            'name'                    => $name,
            'category'                => $validated['category'] ?? 'accessory',
            'brand'                   => $validated['brand'] ?? null,
            'model_no'                => $validated['model_no'] ?? null,
            'unit'                    => $unit,
            'cost_price'              => $costPrice,
            'unit_price'              => $unitPrice,
            'stock_quantity'          => $stockQty,
            'min_stock_alert'         => 5,
            'default_warranty_months' => 24,
            'description'             => $validated['description'] ?? null,
            'status'                  => $status,
            'is_active'               => true,
            'created_by'              => Auth::id(),
        ]);

        if ($isAdmin && $stockQty > 0) {
            app(\App\Services\StockService::class)->recordOpening(
                $product,
                (int) $stockQty,
                (float) $costPrice,
                Auth::id()
            );
        }

        if (!$isAdmin) {
            try {
                \App\Models\NotificationLog::create([
                    'channel'        => 'email',
                    'event_type'     => 'product_pending_cost_approval',
                    'recipient_type' => 'admin',
                    'recipient_name' => 'Administrator',
                    'subject'        => "Product Pricing Needed: {$product->name}",
                    'message_body'   => "Employee " . Auth::user()->name . " added new product '{$product->name}' via quick-add. Waiting for Admin to assign cost and sale price.",
                    'action_url'     => route('products.index', ['status' => 'pending']),
                    'status'         => 'delivered',
                    'reference_type' => get_class($product),
                    'reference_id'   => $product->id,
                    'sent_at'        => now(),
                    'created_by'     => Auth::id(),
                ]);
                $admins = \App\Models\User::where('role', 'admin')->get();
                foreach ($admins as $adminUser) {
                    \Illuminate\Support\Facades\Cache::forget("topbar_notifs_user_{$adminUser->id}");
                }
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'success'     => true,
            'is_existing' => false,
            'message'     => "Product '{$product->name}' [{$product->sku}] added to Catalog & Pricing!",
            'product'     => [
                'id'                      => $product->id,
                'name'                    => $product->name,
                'sku'                     => $product->sku,
                'category'                => $product->category,
                'brand'                   => $product->brand,
                'model_no'                => $product->model_no,
                'unit'                    => $product->unit,
                'cost_price'              => (float) $product->cost_price,
                'unit_price'              => (float) $product->unit_price,
                'stock_quantity'          => (float) $product->stock_quantity,
                'min_stock_alert'         => (int) ($product->min_stock_alert ?? 0),
                'default_warranty_months' => (int) ($product->default_warranty_months ?? 24),
                'description'             => $product->description,
            ]
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.edit', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedData($request, $product);

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('status', 'Product deleted successfully.');
    }

    public function approve(Request $request, Product $product): RedirectResponse
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only administrators can approve products and assign cost and sale pricing.');
        }

        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
        ]);

        $product->update([
            'category' => $validated['category'] ?? $product->category,
            'cost_price' => (float) $validated['cost_price'],
            'unit_price' => (float) $validated['unit_price'],
            'unit' => $validated['unit'] ?? ($product->unit ?: 'Nos'),
            'status' => 'approved',
            'is_active' => true,
        ]);

        return redirect()
            ->back()
            ->with('status', "Product '{$product->name}' approved with Cost ₹" . number_format((float) $validated['cost_price'], 2) . " and Sale Price ₹" . number_format((float) $validated['unit_price'], 2) . ".");
    }

    public function reject(Request $request, Product $product): RedirectResponse
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only administrators can reject products.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['rejection_reason'] ?? ''));
        $desc = $product->description;
        if ($reason !== '') {
            $desc = trim(($desc ? $desc . "\n" : '') . 'Rejected: ' . $reason);
        }

        $product->update([
            'status' => 'rejected',
            'is_active' => false,
            'description' => $desc,
        ]);

        return redirect()
            ->back()
            ->with('status', "Product '{$product->name}' has been rejected and deactivated.");
    }

    public function merge(Request $request, Product $product): RedirectResponse
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only administrators can merge duplicate products.');
        }

        $request->validate([
            'target_product_id' => ['required', 'exists:products,id', 'different:' . $product->id],
        ]);

        $targetProduct = Product::findOrFail($request->target_product_id);
        $deletedName = $product->name;

        DB::transaction(function () use ($product, $targetProduct) {
            // Reassign project materials
            \App\Models\ProjectMaterial::where('product_id', $product->id)
                ->update(['product_id' => $targetProduct->id]);

            // Reassign quotation items
            \App\Models\QuotationItem::where('product_id', $product->id)
                ->update(['product_id' => $targetProduct->id]);

            // Reassign stock movements
            \App\Models\StockMovement::where('product_id', $product->id)
                ->update(['product_id' => $targetProduct->id]);

            // Reassign installed equipment
            \App\Models\InstalledEquipment::where('product_id', $product->id)
                ->update(['product_id' => $targetProduct->id]);

            // Reassign task material consumptions
            \App\Models\TaskMaterialConsumption::where('product_id', $product->id)
                ->update(['product_id' => $targetProduct->id]);

            // Delete the duplicate product
            $product->delete();
        });

        return redirect()
            ->back()
            ->with('status', "Product '{$deletedName}' merged into '{$targetProduct->name}' and duplicate removed.");
    }

    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('q', ''));

        if ($search === '') {
            return response()->json([]);
        }

        $baseQuery = Product::query();
        $like = SearchHelper::likeOperator($baseQuery);

        $products = $baseQuery
            ->where('is_active', true)
            ->where(function ($query) use ($search, $like) {
                $query->where('name', $like, "%{$search}%")
                    ->orWhere('sku', $like, "%{$search}%")
                    ->orWhere('brand', $like, "%{$search}%")
                    ->orWhere('model_no', $like, "%{$search}%")
                    ->orWhere('description', $like, "%{$search}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get([
                'id',
                'sku',
                'name',
                'category',
                'brand',
                'model_no',
                'description',
                'unit',
                'unit_price',
                'hsn_code',
                'stock_quantity',
                'default_warranty_months',
            ]);

        return response()->json($products);
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        $skuRule = Rule::unique('products', 'sku');

        if ($product) {
            $skuRule->ignore($product);
        }

        $isAdmin = Auth::user()?->isAdmin();
        $costRule = $isAdmin ? ['required', 'numeric', 'min:0'] : ['nullable', 'numeric', 'min:0'];
        $priceRule = $isAdmin ? ['required', 'numeric', 'min:0'] : ['nullable', 'numeric', 'min:0'];

        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:50', $skuRule],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model_no' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', Rule::in(['Nos', 'Mtr', 'Box', 'Set', 'Job', 'Pkt', 'Roll'])],
            'cost_price' => $costRule,
            'unit_price' => $priceRule,
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'min_stock_alert' => ['nullable', 'integer', 'min:0'],
            'default_warranty_months' => ['nullable', 'integer', 'min:0'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'track_serial' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!$isAdmin) {
            if ($product) {
                // If editing existing product as non-admin, preserve existing prices
                $data['cost_price'] = (float) $product->cost_price;
                $data['unit_price'] = (float) $product->unit_price;
            } else {
                // When employee creates new product, cost and sale price are set to 0 pending admin approval
                $data['cost_price'] = 0.0;
                $data['unit_price'] = 0.0;
                $data['status'] = 'pending';
            }
        } else {
            $data['cost_price'] = (float) ($data['cost_price'] ?? 0);
            $data['unit_price'] = (float) ($data['unit_price'] ?? 0);
            $data['status'] = $product ? $product->status : 'approved';
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['track_serial'] = $request->boolean('track_serial');
        $data['tax_rate'] = $request->filled('tax_rate') ? (float) $request->input('tax_rate') : 18.0;
        $data['hsn_code'] = $request->filled('hsn_code') ? trim((string) $request->input('hsn_code')) : null;
        $data['stock_quantity'] = (int) ($data['stock_quantity'] ?? 0);
        $data['min_stock_alert'] = (int) ($data['min_stock_alert'] ?? 5);
        $data['default_warranty_months'] = (int) ($data['default_warranty_months'] ?? 24);

        return $data;
    }

    public function import(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !$user->isOffice()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'items'                  => ['required', 'array', 'min:1', 'max:500'],
            'items.*.name'           => ['required', 'string', 'max:255'],
            'items.*.sku'            => ['nullable', 'string', 'max:100'],
            'items.*.category'       => ['nullable', 'string', 'max:100'],
            'items.*.brand'          => ['nullable', 'string', 'max:120'],
            'items.*.model_no'       => ['nullable', 'string', 'max:120'],
            'items.*.unit'           => ['nullable', 'string', 'max:50'],
            'items.*.cost_price'     => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price'     => ['nullable', 'numeric', 'min:0'],
            'items.*.stock_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.hsn_code'       => ['nullable', 'string', 'max:50'],
            'items.*.tax_rate'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.description'    => ['nullable', 'string', 'max:1000'],
        ]);

        $isAdmin = $user->isAdmin();
        $created = 0;
        $skipped = 0;
        $skippedNames = [];
        $seenKeysInBatch = [];
        $seenSkusInBatch = [];

        DB::transaction(function () use ($validated, $isAdmin, $user, &$created, &$skipped, &$skippedNames, &$seenKeysInBatch, &$seenSkusInBatch) {
            foreach ($validated['items'] as $row) {
                $name = Product::cleanName($row['name']);
                if ($name === '') {
                    continue;
                }

                $sku = trim((string) ($row['sku'] ?? ''));
                $nameKey = Product::normalizeNameKey($name);
                $modelNo = trim((string) ($row['model_no'] ?? ''));

                // Never add already-existing or duplicate products (in DB or earlier in same Excel sheet)
                $isDuplicate = false;
                if ($nameKey !== '' && (isset($seenKeysInBatch[$nameKey]) || Product::where('name_key', $nameKey)->exists())) {
                    $isDuplicate = true;
                }
                if (!$isDuplicate && $sku !== '' && (isset($seenSkusInBatch[strtoupper($sku)]) || Product::where('sku', $sku)->exists())) {
                    $isDuplicate = true;
                }
                if (!$isDuplicate && $modelNo !== '' && Product::whereRaw('LOWER(TRIM(model_no)) = ?', [strtolower($modelNo)])->exists()) {
                    $isDuplicate = true;
                }

                if ($isDuplicate) {
                    $skipped++;
                    $skippedNames[] = $name;
                    continue;
                }

                $seenKeysInBatch[$nameKey] = true;
                if ($sku !== '') {
                    $seenSkusInBatch[strtoupper($sku)] = true;
                }

                $category = strtolower(trim((string) ($row['category'] ?? 'accessory')));
                $validCategories = ['camera', 'recorder', 'storage', 'cable', 'power', 'accessory', 'networking', 'service'];
                if (!in_array($category, $validCategories, true)) {
                    $category = 'accessory';
                }

                $costPrice = $isAdmin ? (float) ($row['cost_price'] ?? 0) : 0.0;
                $unitPrice = $isAdmin ? (float) ($row['unit_price'] ?? 0) : 0.0;

                if ($sku === '' || Product::where('sku', $sku)->exists()) {
                    $sku = 'PRD-' . strtoupper(Str::random(6));
                    while (Product::where('sku', $sku)->exists()) {
                        $sku = 'PRD-' . strtoupper(Str::random(6));
                    }
                }

                Product::create([
                    'name'                    => $name,
                    'sku'                     => $sku,
                    'category'                => $category,
                    'brand'                   => trim((string) ($row['brand'] ?? '')) ?: null,
                    'model_no'                => $modelNo ?: null,
                    'unit'                    => trim((string) ($row['unit'] ?? '')) ?: 'Nos',
                    'cost_price'              => $costPrice,
                    'unit_price'              => $unitPrice,
                    'stock_quantity'          => isset($row['stock_quantity']) ? (int) $row['stock_quantity'] : 0,
                    'hsn_code'                => trim((string) ($row['hsn_code'] ?? '')) ?: null,
                    'tax_rate'                => isset($row['tax_rate']) && $row['tax_rate'] !== '' ? (float) $row['tax_rate'] : 18.0,
                    'description'             => trim((string) ($row['description'] ?? '')) ?: null,
                    'status'                  => $isAdmin ? 'approved' : 'pending',
                    'is_active'               => $isAdmin,
                    'created_by'              => $user->id,
                    'min_stock_alert'         => 5,
                    'default_warranty_months' => 24,
                ]);
                $created++;
            }
        });

        $msg = "Imported {$created} new product(s).";
        if ($skipped > 0) {
            $preview = implode(', ', array_slice($skippedNames, 0, 5));
            $more = $skipped > 5 ? ' +' . ($skipped - 5) . ' more' : '';
            $msg .= " Skipped {$skipped} already-existing/duplicate product(s): {$preview}{$more}.";
        }

        return response()->json([
            'success'       => true,
            'created'       => $created,
            'skipped'       => $skipped,
            'skipped_names' => $skippedNames,
            'message'       => $msg,
        ]);
    }

    /**
     * Remove already-added duplicate products safely (Admin only).
     */
    public function removeDuplicates(): RedirectResponse
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Only administrators can remove duplicate products.');
        }

        $removed = 0;

        DB::transaction(function () use (&$removed) {
            $all = Product::orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
                ->orderByRaw('CASE WHEN unit_price > 0 THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->get();

            $groups = $all->groupBy(fn (Product $p) => Product::normalizeNameKey($p->name));

            foreach ($groups as $key => $items) {
                if ($key === '' || $items->count() <= 1) {
                    continue;
                }

                $keeper = $items->first();
                $duplicates = $items->slice(1);

                foreach ($duplicates as $dup) {
                    // Re-point any foreign key references to the kept primary product before deleting
                    foreach (['quotation_items', 'purchase_order_items', 'project_materials', 'stock_movements', 'product_aliases', 'assets'] as $table) {
                        if (\Illuminate\Support\Facades\Schema::hasTable($table) && \Illuminate\Support\Facades\Schema::hasColumn($table, 'product_id')) {
                            DB::table($table)->where('product_id', $dup->id)->update(['product_id' => $keeper->id]);
                        }
                    }

                    $dup->delete();
                    $removed++;
                }
            }
        });

        return redirect()
            ->route('products.index')
            ->with('status', $removed > 0
                ? "Removed {$removed} duplicate product(s) from the catalog."
                : 'No duplicate products found in the catalog.');
    }
}