<?php

namespace App\Http\Controllers;

use App\Models\GatewaySetting;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class GoodsReceiptController extends Controller
{
    /**
     * Display a listing of Goods Receipt Notes (GRNs).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GoodsReceipt::class);

        $query = GoodsReceipt::with(['supplier', 'purchaseOrder', 'receivedBy', 'items'])
            ->latest('received_date')
            ->latest('id');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('grn_number', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                    ->orWhere('delivery_note_no', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                    ->orWhereHas('purchaseOrder', function ($poQ) use ($term) {
                        $poQ->where('po_number', \App\Support\SearchHelper::likeOperator(), "%{$term}%");
                    })
                    ->orWhereHas('supplier', function ($supQ) use ($term) {
                        $supQ->where('name', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                            ->orWhere('company_name', \App\Support\SearchHelper::likeOperator(), "%{$term}%");
                    });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('date_from')) {
            $query->where('received_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('received_date', '<=', $request->date_to);
        }

        $goodsReceipts = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::orderBy('name')->get();

        return view('goods_receipts.index', compact('goodsReceipts', 'suppliers'));
    }

    /**
     * Display the specified Goods Receipt Note detail.
     */
    public function show(GoodsReceipt $goodsReceipt): View
    {
        $this->authorize('view', $goodsReceipt);

        $goodsReceipt->load([
            'supplier',
            'purchaseOrder',
            'receivedBy',
            'items.product',
            'items.purchaseOrderItem',
            'items.serials',
        ]);

        $suppliers = Supplier::orderByRaw('COALESCE(company_name, name) ASC')
            ->get(['id', 'name', 'company_name', 'gst_number', 'phone', 'address', 'state']);
        $purchaseOrders = PurchaseOrder::orderByDesc('id')
            ->limit(150)
            ->get(['id', 'po_number']);
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'hsn_code', 'unit', 'cost_price', 'tax_rate', 'stock_quantity', 'min_stock_alert']);
        Product::attachNetStock($products);

        return view('goods_receipts.show', compact('goodsReceipt', 'suppliers', 'purchaseOrders', 'products'));
    }

    /**
     * Show the dedicated edit page for a Goods Receipt Note (Admin & Employee).
     */
    public function edit(GoodsReceipt $goodsReceipt): View
    {
        $this->authorize('update', $goodsReceipt);

        $goodsReceipt->load([
            'purchaseOrder.supplier',
            'supplier',
            'items.product',
            'items.purchaseOrderItem',
        ]);

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $purchaseOrders = PurchaseOrder::with('supplier')->orderByDesc('id')->limit(50)->get();
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'hsn_code', 'unit', 'cost_price', 'unit_price', 'tax_rate', 'stock_quantity', 'min_stock_alert']);
        Product::attachNetStock($products);

        return view('goods_receipts.edit', compact('goodsReceipt', 'suppliers', 'purchaseOrders', 'products'));
    }

    /**
     * Update GRN metadata, invoice details, supplier details, and item units.
     */
    public function update(Request $request, GoodsReceipt $goodsReceipt): RedirectResponse
    {
        $this->authorize('update', $goodsReceipt);

        $validated = $request->validate([
            'grn_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('goods_receipts', 'grn_number')->ignore($goodsReceipt->id),
            ],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'delivery_note_no' => ['nullable', 'string', 'max:120'],
            'received_date' => ['required', 'date'],
            'invoice_no' => ['nullable', 'string', 'max:120'],
            'invoice_date' => ['nullable', 'date'],
            'supplier_mode' => ['required', 'in:existing,new'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'supplier_name' => ['required', 'string', 'max:255'],
            'supplier_gst_number' => ['nullable', 'string', 'max:60'],
            'supplier_phone' => ['nullable', 'string', 'max:60'],
            'supplier_address' => ['nullable', 'string', 'max:1000'],
            'supplier_state' => ['nullable', 'string', 'max:100'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:goods_receipt_items,id'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.item_name' => ['required_without:items.*._delete', 'nullable', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:100'],
            'items.*.hsn_code' => ['nullable', 'string', 'max:20'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_cost' => ['required_without:items.*._delete', 'nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.qty_received' => ['required_without:items.*._delete', 'nullable', 'integer', 'min:0'],
            'items.*.qty_rejected' => ['nullable', 'integer', 'min:0'],
            'items.*._delete' => ['nullable', 'boolean'],
            'new_items' => ['nullable', 'array'],
            'new_items.*.product_id' => ['nullable', 'exists:products,id'],
            'new_items.*.is_new_product' => ['nullable', 'boolean'],
            'new_items.*.item_name' => ['required', 'string', 'max:255'],
            'new_items.*.sku' => ['nullable', 'string', 'max:100'],
            'new_items.*.hsn_code' => ['nullable', 'string', 'max:20'],
            'new_items.*.unit' => ['nullable', 'string', 'max:30'],
            'new_items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'new_items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'new_items.*.qty_received' => ['required', 'integer', 'min:0'],
            'new_items.*.qty_rejected' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $goodsReceipt) {
            $supName = trim($validated['supplier_name']);
            $supPayload = [
                'name' => $supName,
                'company_name' => $supName,
                'gst_number' => isset($validated['supplier_gst_number']) && trim($validated['supplier_gst_number']) !== '' ? trim($validated['supplier_gst_number']) : null,
                'phone' => isset($validated['supplier_phone']) && trim($validated['supplier_phone']) !== '' ? trim($validated['supplier_phone']) : null,
                'address' => isset($validated['supplier_address']) && trim($validated['supplier_address']) !== '' ? trim($validated['supplier_address']) : null,
                'state' => isset($validated['supplier_state']) && trim($validated['supplier_state']) !== '' ? trim($validated['supplier_state']) : null,
            ];

            if ($validated['supplier_mode'] === 'new') {
                $supplier = Supplier::create($supPayload);
                $supplierId = $supplier->id;
            } else {
                $supplierId = $validated['supplier_id'] ?? $goodsReceipt->supplier_id;
                if ($supplierId) {
                    $supplier = Supplier::find($supplierId);
                    if ($supplier) {
                        $supplier->update($supPayload);
                    }
                }
            }

            $goodsReceipt->update([
                'grn_number' => trim($validated['grn_number']),
                'purchase_order_id' => $validated['purchase_order_id'] ?: null,
                'supplier_id' => $supplierId,
                'delivery_note_no' => isset($validated['delivery_note_no']) && trim($validated['delivery_note_no']) !== '' ? trim($validated['delivery_note_no']) : null,
                'received_date' => $validated['received_date'],
                'invoice_no' => isset($validated['invoice_no']) && trim($validated['invoice_no']) !== '' ? trim($validated['invoice_no']) : null,
                'invoice_date' => $validated['invoice_date'] ?? null,
            ]);

            if (!empty($validated['items'])) {
                $goodsReceipt->load('items');
                $existingById = $goodsReceipt->items->keyBy('id');

                foreach ($validated['items'] as $row) {
                    $itemId = !empty($row['id']) ? (int) $row['id'] : null;

                    if (!empty($row['_delete'])) {
                        if ($itemId && ($existingItem = $existingById->get($itemId))) {
                            $existingItem->serials()->delete();
                            $existingItem->delete();
                        }
                        continue;
                    }

                    $itemName = trim((string) ($row['item_name'] ?? ''));
                    if ($itemName === '') {
                        continue;
                    }

                    $itemPayload = [
                        'product_id'   => !empty($row['product_id']) ? (int) $row['product_id'] : null,
                        'item_name'    => $itemName,
                        'sku'          => isset($row['sku']) && trim((string) $row['sku']) !== '' ? trim((string) $row['sku']) : null,
                        'hsn_code'     => isset($row['hsn_code']) && trim((string) $row['hsn_code']) !== '' ? trim((string) $row['hsn_code']) : null,
                        'unit'         => isset($row['unit']) && trim((string) $row['unit']) !== '' ? trim((string) $row['unit']) : 'Nos',
                        'unit_cost'    => (float) ($row['unit_cost'] ?? 0),
                        'tax_rate'     => isset($row['tax_rate']) && $row['tax_rate'] !== '' ? (float) $row['tax_rate'] : null,
                        'qty_received' => (int) ($row['qty_received'] ?? 0),
                    ];

                    if ($itemId && ($existingItem = $existingById->get($itemId))) {
                        $itemPayload['qty_rejected'] = array_key_exists('qty_rejected', $row) && $row['qty_rejected'] !== null
                            ? (int) $row['qty_rejected']
                            : (int) $existingItem->qty_rejected;
                        if ($itemPayload['product_id'] === null) {
                            $itemPayload['product_id'] = $existingItem->product_id;
                        }
                        $existingItem->update($itemPayload);
                    } else {
                        $itemPayload['qty_rejected'] = (int) ($row['qty_rejected'] ?? 0);
                        $goodsReceipt->items()->create($itemPayload);
                    }
                }
            }

            if (!empty($validated['new_items'])) {
                foreach ($validated['new_items'] as $newRow) {
                    $itemName = trim($newRow['item_name']);
                    if ($itemName === '') {
                        continue;
                    }
                    $productId = $newRow['product_id'] ?: null;
                    $sku = isset($newRow['sku']) && trim($newRow['sku']) !== '' ? trim($newRow['sku']) : null;
                    $hsn = isset($newRow['hsn_code']) && trim($newRow['hsn_code']) !== '' ? trim($newRow['hsn_code']) : null;
                    $unit = isset($newRow['unit']) && trim($newRow['unit']) !== '' ? trim($newRow['unit']) : 'Nos';
                    $unitCost = (float) $newRow['unit_cost'];
                    $taxRate = isset($newRow['tax_rate']) && $newRow['tax_rate'] !== '' ? (float) $newRow['tax_rate'] : 18.0;

                    if (!empty($newRow['is_new_product']) && !$productId) {
                        $product = Product::create([
                            'name'        => $itemName,
                            'sku'         => $sku ?: ('PRD-' . strtoupper(substr(md5($itemName . microtime(true)), 0, 6))),
                            'hsn_code'    => $hsn,
                            'unit'        => $unit,
                            'cost_price'  => $unitCost,
                            'unit_price'  => $unitCost,
                            'tax_rate'    => $taxRate,
                            'status'      => 'approved',
                            'created_by'  => auth()->id(),
                            'is_active'   => true,
                        ]);
                        $productId = $product->id;
                        $sku = $product->sku;
                    }

                    $goodsReceipt->items()->create([
                        'product_id'   => $productId,
                        'item_name'    => $itemName,
                        'sku'          => $sku,
                        'hsn_code'     => $hsn,
                        'unit'         => $unit,
                        'unit_cost'    => $unitCost,
                        'tax_rate'     => $taxRate,
                        'qty_received' => (int) $newRow['qty_received'],
                        'qty_rejected' => (int) ($newRow['qty_rejected'] ?? 0),
                    ]);
                }
            }
        });

        return redirect()
            ->route('goods-receipts.show', $goodsReceipt)
            ->with('status', 'GRN and Supplier details updated successfully.');
    }

    /**
     * Inline update, add, or remove GRN line items directly from the show view.
     */
    public function updateItems(Request $request, GoodsReceipt $goodsReceipt): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $goodsReceipt);

        $validated = $request->validate([
            'grn_number' => [
                'sometimes',
                'required',
                'string',
                'max:80',
                Rule::unique('goods_receipts', 'grn_number')->ignore($goodsReceipt->id),
            ],
            'purchase_order_id' => ['sometimes', 'nullable', 'exists:purchase_orders,id'],
            'delivery_note_no' => ['sometimes', 'nullable', 'string', 'max:120'],
            'received_date' => ['sometimes', 'required', 'date'],
            'supplier_id' => ['sometimes', 'required', 'exists:suppliers,id'],
            'invoice_no' => ['sometimes', 'nullable', 'string', 'max:120'],
            'invoice_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:goods_receipt_items,id'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*._delete' => ['nullable', 'boolean'],
            'items.*.item_name' => ['required_without:items.*._delete', 'nullable', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:100'],
            'items.*.hsn_code' => ['nullable', 'string', 'max:20'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_cost' => ['required_without:items.*._delete', 'nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.qty_received' => ['required_without:items.*._delete', 'nullable', 'integer', 'min:0'],
            'items.*.qty_rejected' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $goodsReceipt) {
            $metaUpdates = [];
            foreach (['grn_number', 'purchase_order_id', 'delivery_note_no', 'received_date', 'supplier_id', 'invoice_no', 'invoice_date', 'notes'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $metaUpdates[$field] = $validated[$field] === '' ? null : $validated[$field];
                }
            }
            if (!empty($metaUpdates)) {
                $goodsReceipt->update($metaUpdates);
            }

            $defaultTax = (float) ($goodsReceipt->purchaseOrder?->tax_percent > 0 ? $goodsReceipt->purchaseOrder->tax_percent : 18.0);

            foreach ($validated['items'] ?? [] as $row) {
                if (!empty($row['_delete'])) {
                    if (!empty($row['id'])) {
                        $grnItem = $goodsReceipt->items()->find($row['id']);
                        if ($grnItem) {
                            $grnItem->delete();
                        }
                    }
                    continue;
                }

                $itemName = trim((string) ($row['item_name'] ?? ''));
                if ($itemName === '') {
                    continue;
                }

                $catalogProduct = null;
                if (!empty($row['product_id'])) {
                    $catalogProduct = Product::find($row['product_id']);
                } else {
                    $catalogProduct = Product::where('name', $itemName)->orWhere('sku', $itemName)->first();
                }

                $payload = [
                    'product_id' => $catalogProduct?->id ?? ($row['product_id'] ?? null),
                    'item_name' => $itemName,
                    'sku' => isset($row['sku']) && trim((string) $row['sku']) !== '' ? trim((string) $row['sku']) : ($catalogProduct?->sku ?? null),
                    'hsn_code' => isset($row['hsn_code']) && trim((string) $row['hsn_code']) !== '' ? trim((string) $row['hsn_code']) : ($catalogProduct?->hsn_code ?? null),
                    'unit' => isset($row['unit']) && trim((string) $row['unit']) !== '' ? trim((string) $row['unit']) : ($catalogProduct?->unit ?? 'Nos'),
                    'unit_cost' => (float) ($row['unit_cost'] ?? 0),
                    'tax_rate' => isset($row['tax_rate']) && $row['tax_rate'] !== '' && is_numeric($row['tax_rate']) ? (float) $row['tax_rate'] : $defaultTax,
                    'qty_received' => (int) ($row['qty_received'] ?? 0),
                    'qty_rejected' => (int) ($row['qty_rejected'] ?? 0),
                ];

                if (!empty($row['id'])) {
                    $grnItem = $goodsReceipt->items()->find($row['id']);
                    if ($grnItem) {
                        if (!array_key_exists('qty_rejected', $row)) {
                            $payload['qty_rejected'] = (int) $grnItem->qty_rejected;
                        }
                        $grnItem->update($payload);
                    }
                } else {
                    $goodsReceipt->items()->create($payload);
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'grn_number' => $goodsReceipt->grn_number]);
        }

        return back()->with('status', "GRN {$goodsReceipt->grn_number} updated successfully.");
    }

    /**
     * Remove a single line item from a Goods Receipt Note.
     */
    public function destroyItem(GoodsReceiptItem $item): RedirectResponse
    {
        $goodsReceipt = $item->goodsReceipt;
        $this->authorize('update', $goodsReceipt);

        $itemName = $item->item_name ?: ($item->product?->name ?? 'Item');
        $item->delete();

        return back()->with('status', "Item '{$itemName}' removed from GRN {$goodsReceipt->grn_number}.");
    }

    /**
     * Delete a GRN (Admin only) and reverse its inwarded stock & PO received quantities.
     */
    public function destroy(GoodsReceipt $goodsReceipt): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Only administrators can delete Goods Receipt Notes.');

        $grnNumber = $goodsReceipt->grn_number;

        DB::transaction(function () use ($goodsReceipt, $grnNumber) {
            $goodsReceipt->load(['items.purchaseOrderItem', 'items.product', 'items.serials', 'purchaseOrder.items']);
            $stockService = app(\App\Services\StockService::class);
            $userId = auth()->id();

            foreach ($goodsReceipt->items as $item) {
                $qtyReceived = (int) $item->qty_received;

                if ($qtyReceived > 0) {
                    if ($item->purchaseOrderItem) {
                        $poItem = $item->purchaseOrderItem;
                        $poItem->update([
                            'quantity_received' => max(0, (int) $poItem->quantity_received - $qtyReceived),
                        ]);
                    }

                    if ($item->product) {
                        $lockedProduct = Product::where('id', $item->product->id)->lockForUpdate()->first();
                        if ($lockedProduct) {
                            $newStock = max(0, (int) $lockedProduct->stock_quantity - $qtyReceived);
                            $stockService->recordAdjustment(
                                $lockedProduct,
                                $newStock,
                                "GRN Deleted: {$grnNumber}",
                                $userId
                            );
                        }
                    }
                }

                $item->serials()->delete();
                $item->delete();
            }

            if ($goodsReceipt->purchaseOrder) {
                $po = $goodsReceipt->purchaseOrder;
                $allItems = $po->items()->get();
                $allComplete = $allItems->count() > 0 && $allItems->every(fn ($i) => $i->quantity_received >= $i->quantity_ordered);
                $anyReceived = $allItems->sum('quantity_received') > 0;

                if ($allComplete) {
                    $po->update(['status' => PurchaseOrder::STATUS_RECEIVED]);
                } elseif ($anyReceived) {
                    $po->update(['status' => PurchaseOrder::STATUS_PARTIALLY_RECEIVED]);
                } elseif (in_array($po->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
                    $po->update(['status' => PurchaseOrder::STATUS_SENT]);
                }
            }

            $goodsReceipt->delete();
        });

        return redirect()->route('goods-receipts.index')
            ->with('status', "Goods Receipt Note {$grnNumber} deleted and stock/PO quantities reversed.");
    }

    /**
     * Render Goods Receipt Note full-page PDF preview.
     */
    public function preview(GoodsReceipt $goodsReceipt): View
    {
        $this->authorize('view', $goodsReceipt);

        $goodsReceipt->load([
            'supplier',
            'purchaseOrder',
            'receivedBy',
            'items.product',
            'items.purchaseOrderItem',
            'items.serials',
        ]);

        return view('goods_receipts.preview', compact('goodsReceipt'));
    }

    /**
     * Render an unsaved draft GRN preview from the Create GRN form (Admin & Employee).
     */
    public function previewDraft(Request $request): View
    {
        $this->authorize('create', GoodsReceipt::class);

        $receivedDate = $request->input('received_date') ?: now()->toDateString();
        $invoiceDate = $request->input('invoice_date') ?: null;

        $purchaseOrder = $request->filled('purchase_order_id')
            ? PurchaseOrder::with('supplier')->find($request->input('purchase_order_id'))
            : null;

        $supplier = $request->filled('supplier_id')
            ? Supplier::find($request->input('supplier_id'))
            : $purchaseOrder?->supplier;

        $goodsReceipt = new GoodsReceipt([
            'grn_number'        => \App\Services\DocumentSequenceService::nextGoodsReceiptNumber($receivedDate),
            'purchase_order_id' => $purchaseOrder?->id,
            'supplier_id'       => $supplier?->id,
            'received_date'     => $receivedDate,
            'received_by'       => auth()->id(),
            'delivery_note_no'  => $request->input('delivery_note_no'),
            'invoice_no'        => $request->input('invoice_no'),
            'invoice_date'      => $invoiceDate,
            'notes'             => $request->input('notes'),
        ]);

        $goodsReceipt->setRelation('supplier', $supplier);
        $goodsReceipt->setRelation('purchaseOrder', $purchaseOrder);
        $goodsReceipt->setRelation('receivedBy', auth()->user());

        $rawItems = $request->input('items', []);
        $productIds = collect($rawItems)->pluck('product_id')->filter()->unique()->values();
        $productsMap = $productIds->isNotEmpty()
            ? Product::whereIn('id', $productIds)->get()->keyBy('id')
            : collect();

        $items = collect();
        foreach ($rawItems as $row) {
            $itemName = trim((string) ($row['item_name'] ?? ''));
            if ($itemName === '') {
                continue;
            }
            $productId = !empty($row['product_id']) ? (int) $row['product_id'] : null;
            $item = new GoodsReceiptItem([
                'product_id'   => $productId,
                'item_name'    => $itemName,
                'sku'          => !empty($row['sku']) ? trim((string) $row['sku']) : null,
                'hsn_code'     => !empty($row['hsn_code']) ? trim((string) $row['hsn_code']) : null,
                'unit'         => !empty($row['unit']) ? trim((string) $row['unit']) : 'Nos',
                'unit_cost'    => (float) ($row['unit_cost'] ?? 0),
                'tax_rate'     => isset($row['tax_rate']) && $row['tax_rate'] !== '' ? (float) $row['tax_rate'] : 18.0,
                'qty_received' => max(0, (int) ($row['qty_received'] ?? 0)),
                'qty_rejected' => 0,
            ]);
            $item->setRelation('product', $productId ? $productsMap->get($productId) : null);
            $item->setRelation('purchaseOrderItem', null);
            $item->setRelation('serials', collect());
            $items->push($item);
        }

        $goodsReceipt->setRelation('items', $items);
        $settings = GatewaySetting::first();

        return view('goods_receipts.pdf', compact('goodsReceipt', 'settings'));
    }

    /**
     * Stream or download Goods Receipt Note PDF.
     */
    public function pdf(Request $request, GoodsReceipt $goodsReceipt): Response
    {
        $this->authorize('pdf', $goodsReceipt);

        $goodsReceipt->load([
            'supplier',
            'purchaseOrder',
            'receivedBy',
            'items.product',
            'items.purchaseOrderItem',
            'items.serials',
        ]);

        $settings = GatewaySetting::first();
        $pdf = Pdf::loadView('goods_receipts.pdf', compact('goodsReceipt', 'settings'));
        $pdf->setPaper('a4', 'portrait');

        $filename = str_replace(['/', '\\'], '-', $goodsReceipt->grn_number) . '.pdf';

        return $request->has('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    /**
     * Show dedicated goods receipt form for a purchase order.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', GoodsReceipt::class);

        $poId = $request->query('purchase_order_id');
        $purchaseOrder = null;
        if ($poId) {
            $purchaseOrder = PurchaseOrder::with(['supplier', 'items.product'])->find($poId);
        }

        $purchaseOrders = PurchaseOrder::with(['supplier', 'items.product'])
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $suppliers = Supplier::where('is_active', true)
            ->orderByRaw('COALESCE(company_name, name) ASC')
            ->get(['id', 'name', 'company_name', 'gst_number', 'phone', 'address', 'state']);

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'hsn_code', 'unit', 'cost_price', 'unit_price', 'tax_rate', 'stock_quantity', 'min_stock_alert']);
        Product::attachNetStock($products);

        $now = now();
        $fyStart = $now->month >= 4 ? $now->year : $now->year - 1;
        $dateKey = substr((string) $fyStart, -2) . '-' . substr((string) ($fyStart + 1), -2);
        $lastSeq = (int) \App\Models\DocumentSequence::where('type', 'goods_receipt')->where('year', $dateKey)->value('last_number');
        $nextGrnNumber = 'GRN/' . $dateKey . '/' . str_pad((string) ($lastSeq + 1), 2, '0', STR_PAD_LEFT);

        return view('goods_receipts.create', compact('purchaseOrder', 'purchaseOrders', 'suppliers', 'products', 'nextGrnNumber'));
    }

    /**
     * Process Goods Receipt submission.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', GoodsReceipt::class);

        if ($request->has('items')) {
            $validated = $request->validate([
                'purchase_order_id'       => ['nullable', 'exists:purchase_orders,id'],
                'supplier_id'             => ['nullable', 'exists:suppliers,id'],
                'delivery_note_no'        => ['nullable', 'string', 'max:120'],
                'received_date'           => ['required', 'date'],
                'invoice_no'              => ['nullable', 'string', 'max:120'],
                'invoice_date'            => ['nullable', 'date'],
                'notes'                   => ['nullable', 'string'],
                'items'                   => ['required', 'array', 'min:1'],
                'items.*.product_id'      => ['nullable', 'exists:products,id'],
                'items.*.item_name'       => ['required', 'string', 'max:255'],
                'items.*.sku'             => ['nullable', 'string', 'max:100'],
                'items.*.hsn_code'        => ['nullable', 'string', 'max:20'],
                'items.*.qty_received'    => ['required', 'integer', 'min:1'],
                'items.*.unit'            => ['nullable', 'string', 'max:30'],
                'items.*.unit_cost'       => ['required', 'numeric', 'min:0'],
                'items.*.tax_rate'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            ]);

            $purchaseOrder = !empty($validated['purchase_order_id'])
                ? PurchaseOrder::with('items')->find($validated['purchase_order_id'])
                : null;

            $supplierId = $validated['supplier_id'] ?? $purchaseOrder?->supplier_id;
            if (!$supplierId) {
                return back()->withInput()->withErrors(['supplier_id' => 'Please select a Supplier / Vendor.']);
            }

            // Prevent accidental double-click duplicate GRN within 15 seconds
            $recentGrn = GoodsReceipt::where('supplier_id', $supplierId)
                ->when($purchaseOrder, fn ($q) => $q->where('purchase_order_id', $purchaseOrder->id))
                ->whereDate('received_date', $validated['received_date'] ?? now()->toDateString())
                ->where('created_at', '>=', now()->subSeconds(15))
                ->first();
            if ($recentGrn) {
                return redirect()
                    ->route('goods-receipts.index')
                    ->with('status', "Duplicate submission prevented — {$recentGrn->grn_number} already exists.");
            }

            $stockService = app(\App\Services\StockService::class);
            $goodsReceipt = DB::transaction(function () use ($validated, $purchaseOrder, $supplierId, $stockService) {
                $receivedDate = $validated['received_date'] ?? now()->toDateString();
                $grnNumber = \App\Services\DocumentSequenceService::nextGoodsReceiptNumber($receivedDate);

                $grn = GoodsReceipt::create([
                    'grn_number'        => $grnNumber,
                    'purchase_order_id' => $purchaseOrder?->id,
                    'supplier_id'       => $supplierId,
                    'received_date'     => $receivedDate,
                    'received_by'       => auth()->id(),
                    'delivery_note_no'  => $validated['delivery_note_no'] ?? null,
                    'invoice_no'        => $validated['invoice_no'] ?? null,
                    'invoice_date'      => $validated['invoice_date'] ?? null,
                    'notes'             => $validated['notes'] ?? null,
                ]);

                foreach ($validated['items'] as $row) {
                    $itemName = trim((string) $row['item_name']);
                    if ($itemName === '') {
                        continue;
                    }
                    $productId = !empty($row['product_id']) ? (int) $row['product_id'] : null;
                    $qty = max(1, (int) $row['qty_received']);
                    $unitCost = (float) $row['unit_cost'];
                    $taxRate = isset($row['tax_rate']) && $row['tax_rate'] !== '' ? (float) $row['tax_rate'] : 18.0;

                    $grn->items()->create([
                        'product_id'   => $productId,
                        'item_name'    => $itemName,
                        'sku'          => !empty($row['sku']) ? trim((string) $row['sku']) : null,
                        'hsn_code'     => !empty($row['hsn_code']) ? trim((string) $row['hsn_code']) : null,
                        'unit'         => !empty($row['unit']) ? trim((string) $row['unit']) : 'Nos',
                        'unit_cost'    => $unitCost,
                        'tax_rate'     => $taxRate,
                        'qty_received' => $qty,
                        'qty_rejected' => 0,
                    ]);

                    if ($productId) {
                        $product = Product::find($productId);
                        if ($product) {
                            $stockService->recordReceipt($product, $qty, $unitCost, [
                                'reference_type' => GoodsReceipt::class,
                                'reference_id'   => $grn->id,
                                'note'           => "GRN: {$grn->grn_number}",
                                'created_by'     => auth()->id(),
                            ]);
                        }
                    }
                }

                return $grn;
            });

            return redirect()->route('goods-receipts.index')
                ->with('status', "Goods Receipt Note {$goodsReceipt->grn_number} created and stock inwarded successfully.");
        }

        $validated = $request->validate([
            'purchase_order_id' => ['required', 'exists:purchase_orders,id'],
            'delivery_note_no'  => ['nullable', 'string', 'max:100'],
            'received_date'     => ['required', 'date'],
            'notes'             => ['nullable', 'string'],
            'received'          => ['sometimes', 'array'],
            'received.*'        => ['nullable', 'integer', 'min:0'],
            'rejected'          => ['nullable', 'array'],
            'rejected.*'        => ['nullable', 'integer', 'min:0'],
            'reject_reason'     => ['nullable', 'array'],
            'reject_reason.*'   => ['nullable', 'string', 'max:255'],
            'serials'           => ['nullable', 'array'],
            'mac_addresses'     => ['nullable', 'array'],
            'warranties'        => ['nullable', 'array'],
        ]);

        $purchaseOrder = PurchaseOrder::with('items.product')->findOrFail($validated['purchase_order_id']);

        $itemsData = [];
        $receivedInputs = $validated['received'] ?? [];
        $rejectedInputs = $validated['rejected'] ?? [];
        $rejectReasons = $validated['reject_reason'] ?? [];
        $serialsInputs = $validated['serials'] ?? [];
        $macInputs = $validated['mac_addresses'] ?? [];
        $warrantyInputs = $validated['warranties'] ?? [];

        foreach ($purchaseOrder->items as $item) {
            $itemId = $item->id;
            $qtyReceived = isset($receivedInputs[$itemId]) ? (int) $receivedInputs[$itemId] : 0;
            $qtyRejected = isset($rejectedInputs[$itemId]) ? (int) $rejectedInputs[$itemId] : 0;
            $reason = $rejectReasons[$itemId] ?? null;

            // Parse serial numbers
            $rawSerials = $serialsInputs[$itemId] ?? [];
            if (is_string($rawSerials)) {
                $rawSerials = preg_split('/[\r\n,]+/', $rawSerials, -1, PREG_SPLIT_NO_EMPTY);
            }

            $parsedSerials = [];
            foreach ($rawSerials as $idx => $sVal) {
                $sn = trim((string) $sVal);
                if ($sn !== '') {
                    $parsedSerials[] = [
                        'serial_no'      => $sn,
                        'mac_address'    => !empty($macInputs[$itemId][$idx]) ? trim($macInputs[$itemId][$idx]) : null,
                        'warranty_until' => !empty($warrantyInputs[$itemId][$idx]) ? $warrantyInputs[$itemId][$idx] : null,
                    ];
                }
            }

            if ($qtyReceived > 0 || $qtyRejected > 0) {
                $itemsData[$itemId] = [
                    'qty_received'  => $qtyReceived,
                    'qty_rejected'  => $qtyRejected,
                    'reject_reason' => $reason,
                    'serials'       => $parsedSerials,
                ];
            }
        }

        if (empty($itemsData)) {
            return back()->withInput()->withErrors(['received' => 'Please enter at least 1 unit to receive or reject.']);
        }

        try {
            $goodsReceipt = $purchaseOrder->inwardStock([
                'delivery_note_no' => $validated['delivery_note_no'] ?? null,
                'notes'            => $validated['notes'] ?? null,
                'received_date'    => $validated['received_date'] ?? now()->toDateString(),
                'items'            => $itemsData,
            ], auth()->id());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['received' => $e->getMessage()]);
        }

        return redirect()->route('goods-receipts.index')
            ->with('status', "Goods Receipt Note {$goodsReceipt->grn_number} created successfully.");
    }
}
