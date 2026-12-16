<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $category = $request->input('category');
        $status = $request->input('status'); // all, in_stock, low_stock, out_of_stock

        $query = Product::query()->where('is_active', true);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                    ->orWhere('sku', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                    ->orWhere('brand', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                    ->orWhere('model_no', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }

        if ($category) {
            $normalizedCat = strtolower(trim((string) $category));
            if (in_array($normalizedCat, ['accessory', 'accessories'], true)) {
                $query->whereRaw('LOWER(TRIM(category)) IN (?, ?)', ['accessory', 'accessories']);
            } else {
                $query->whereRaw('LOWER(TRIM(category)) = ?', [$normalizedCat]);
            }
        }

        if ($status === 'low_stock') {
            $query->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'min_stock_alert');
        } elseif ($status === 'out_of_stock') {
            $query->where('stock_quantity', '<=', 0);
        } elseif ($status === 'in_stock') {
            $query->whereColumn('stock_quantity', '>', 'min_stock_alert');
        }

        $products = $query->orderBy('name')->paginate(15)->withQueryString();

        // Metrics
        $totalProducts = Product::where('is_active', true)->count();
        $lowStockCount = Product::where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'min_stock_alert')
            ->count();
        $outOfStockCount = Product::where('is_active', true)
            ->where('stock_quantity', '<=', 0)
            ->count();
        $totalUnits = (int) Product::where('is_active', true)->sum('stock_quantity');
        $totalValuation = (float) Product::where('is_active', true)
            ->sum(DB::raw('stock_quantity * cost_price'));

        $categories = Product::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->map(function ($cat) {
                $trimmed = trim((string) $cat);
                $lower = strtolower($trimmed);
                if ($lower === 'accessory' || $lower === 'accessories') {
                    return 'Accessories';
                }
                if ($lower === 'ip camera') {
                    return 'IP Camera';
                }
                if ($lower === 'terminal camera') {
                    return 'Terminal Camera';
                }
                return ucwords($lower);
            })
            ->unique(fn ($cat) => strtolower($cat))
            ->sort()
            ->values();

        $recentMovements = StockMovement::with(['product', 'user'])
            ->latest()
            ->limit(10)
            ->get();

        $allProducts = Product::where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'sku',
                'category',
                'brand',
                'model_no',
                'cost_price',
                'unit_price',
                'stock_quantity',
                'min_stock_alert',
                'unit',
                'default_warranty_months',
                'description',
            ]);

        $stockInOutMovements = StockMovement::with(['product:id,name,sku,unit', 'user:id,name'])
            ->whereIn('type', ['in', 'out'])
            ->latest()
            ->limit(50)
            ->get();

        return view('inventory.index', compact(
            'products',
            'allProducts',
            'stockInOutMovements',
            'totalProducts',
            'lowStockCount',
            'outOfStockCount',
            'totalUnits',
            'totalValuation',
            'categories',
            'recentMovements'
        ));
    }

    public function adjustStock(Request $request, Product $product, \App\Services\StockAlertService $stockAlertService): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:in,out,adjustment,return'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $type = $validated['type'];
        $qty = (int) $validated['quantity'];
        $currentStock = $product->stock_quantity;

        $stockService = app(\App\Services\StockService::class);
        $note = $validated['notes'] ?? 'Manual stock update';

        if ($type === 'in') {
            $stockService->recordReceipt($product, $qty, (float) $product->cost_price, ['note' => $note]);
        } elseif ($type === 'return') {
            $stockService->recordReturnToVendor($product, $qty, ['note' => $note]);
        } elseif ($type === 'out') {
            if ($qty > $currentStock) {
                return back()->withErrors(['quantity' => "Cannot dispatch {$qty} units. Only {$currentStock} in stock."]);
            }
            $stockService->recordIssue($product, $qty, ['note' => $note]);
        } elseif ($type === 'adjustment') {
            $stockService->recordAdjustment($product, $qty, $note, auth()->id());
        }

        $newStock = $product->fresh()->stock_quantity;

        // Trigger real-time low stock alert if threshold breached
        $product->refresh();
        $stockAlertService->checkAndTriggerAlert($product);

        return back()->with('status', "Stock for '{$product->name}' updated successfully (New balance: {$newStock} {$product->unit}).");
    }

    public function bulkAdjustStock(Request $request, \App\Services\StockAlertService $stockAlertService): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.type' => ['required', 'in:in,out,adjustment,return'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $stockService = app(\App\Services\StockService::class);
        $updatedCount = 0;

        try {
            DB::transaction(function () use ($validated, $stockService, $stockAlertService, &$updatedCount) {
                foreach ($validated['items'] as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                    $type = $item['type'];
                    $qty = (int) $item['quantity'];
                    $note = $item['notes'] ?? 'Batch stock update';

                    if ($type === 'in') {
                        $stockService->recordReceipt($product, $qty, (float) $product->cost_price, ['note' => $note]);
                    } elseif ($type === 'return') {
                        $stockService->recordReturnToVendor($product, $qty, ['note' => $note]);
                    } elseif ($type === 'out') {
                        if ($qty > $product->stock_quantity) {
                            throw new \RuntimeException("Cannot dispatch {$qty} {$product->unit} of '{$product->name}'. Only {$product->stock_quantity} in stock.");
                        }
                        $stockService->recordIssue($product, $qty, ['note' => $note]);
                    } elseif ($type === 'adjustment') {
                        $stockService->recordAdjustment($product, $qty, $note, auth()->id());
                    }

                    $product->refresh();
                    $stockAlertService->checkAndTriggerAlert($product);
                    $updatedCount++;
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()]);
        }

        return back()->with('status', "Successfully confirmed and saved {$updatedCount} stock movement(s).");
    }

    public function movements(Request $request): View
    {
        $query = StockMovement::with(['product', 'user'])->latest();

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->input('product_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->input('end_date'));
        }

        $allFiltered = (clone $query)->get(['id', 'type', 'qty', 'quantity']);
        $totalStockIn = 0;
        $totalStockOut = 0;
        foreach ($allFiltered as $m) {
            $absQty = abs((int) ($m->qty ?? $m->quantity ?? 0));
            $isOut = in_array($m->type, ['out', 'job_installation', 'return']) || ($m->qty !== null && (int) $m->qty < 0);
            if ($isOut) {
                $totalStockOut += $absQty;
            } else {
                $totalStockIn += $absQty;
            }
        }
        $netStockQty = $totalStockIn - $totalStockOut;

        $movements = $query->paginate(25)->withQueryString();
        $products = Product::orderBy('name')->get();

        return view('inventory.movements', compact('movements', 'products', 'totalStockIn', 'totalStockOut', 'netStockQty'));
    }
}
