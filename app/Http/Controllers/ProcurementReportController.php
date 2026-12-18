<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\Payment;
use App\Models\PettyCashTransaction;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Quotation;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\VendorPayment;
use App\Services\AccountsPayableService;
use App\Support\SearchHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProcurementReportController extends Controller
{
    public function __construct(
        protected AccountsPayableService $apService
    ) {}

    /**
     * Unified Module Reports Dashboard (GRN, PO, DC, Tax Invoice, Transaction).
     */
    public function index(Request $request): View
    {
        $this->authorizeOffice();

        $rawTab = $request->query('tab', 'grn');
        $tabMap = [
            'stock'        => 'grn',
            'purchases'    => 'po',
            'projects'     => 'dc',
            'payables'     => 'invoice',
            'transactions' => 'transaction',
        ];
        $tab = $tabMap[$rawTab] ?? $rawTab;
        if (!in_array($tab, ['grn', 'po', 'dc', 'invoice', 'transaction'], true)) {
            $tab = 'grn';
        }

        $grnData = null;
        $poData = null;
        $dcData = null;
        $invoiceData = null;
        $transactionData = null;

        if ($tab === 'grn') {
            $grnData = $this->getGrnReport($request);
        } elseif ($tab === 'po') {
            $poData = $this->getPoReport($request);
        } elseif ($tab === 'dc') {
            $dcData = $this->getDcReport($request);
        } elseif ($tab === 'invoice') {
            $invoiceData = $this->getInvoiceReport($request);
        } elseif ($tab === 'transaction') {
            $transactionData = $this->getTransactionReport($request);
        }

        $moduleCounts = [
            'grn'         => GoodsReceipt::count(),
            'po'          => PurchaseOrder::count(),
            'dc'          => Quotation::where('doc_type', 'challan')->count(),
            'invoice'     => Quotation::where('doc_type', 'invoice')->count(),
            'transaction' => Payment::count() + VendorPayment::count() + PettyCashTransaction::count(),
        ];

        return view('reports.procurement.index', compact(
            'tab',
            'moduleCounts',
            'grnData',
            'poData',
            'dcData',
            'invoiceData',
            'transactionData'
        ));
    }

    /**
     * Stock on hand and low stock data.
     */
    protected function getStockOnHandReport(Request $request): array
    {
        $query = Product::query()->orderBy('name');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                    ->orWhere('sku', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                    ->orWhere('brand', \App\Support\SearchHelper::likeOperator(), "%{$term}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->boolean('low_stock_only')) {
            $query->whereRaw('stock_quantity <= COALESCE(min_stock_alert, 5)');
        }

        $allProducts = (clone $query)->get();
        $totalValuation = $allProducts->sum(fn ($p) => (float) $p->stock_quantity * (float) $p->cost_price);
        $totalUnits = $allProducts->sum('stock_quantity');
        $lowStockCount = Product::whereRaw('stock_quantity <= COALESCE(min_stock_alert, 5)')->count();

        $products = $query->paginate(25)->withQueryString();
        $categories = Product::select('category')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->map(function ($cat) {
                $lower = strtolower(trim((string) $cat));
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

        return compact('products', 'categories', 'totalValuation', 'totalUnits', 'lowStockCount');
    }

    /**
     * Purchases by Dimension (Supplier, Product, Project).
     */
    protected function getPurchasesReport(Request $request): array
    {
        $dimension = $request->query('dimension', 'supplier');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $rows = collect();
        $totalSpend = 0.0;

        if ($dimension === 'supplier') {
            $query = PurchaseOrder::with('supplier')
                ->whereNotIn('status', ['draft', 'cancelled', 'rejected']);

            if ($dateFrom) {
                $query->where('order_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->where('order_date', '<=', $dateTo);
            }

            $orders = $query->get();
            $grouped = $orders->groupBy('supplier_id');

            foreach ($grouped as $supplierId => $pos) {
                $supplier = $pos->first()->supplier;
                $val = (float) $pos->sum('total');
                $totalSpend += $val;
                $rows->push([
                    'id'          => $supplierId,
                    'name'        => $supplier?->company_name ?: ($supplier?->name ?? 'Unknown Supplier'),
                    'secondary'   => $supplier?->gst_number ?? 'â€”',
                    'po_count'    => $pos->count(),
                    'total_spend' => $val,
                    'status_breakdown' => $pos->groupBy('status')->map->count()->all(),
                ]);
            }
        } elseif ($dimension === 'product') {
            $query = PurchaseOrderItem::with(['product', 'purchaseOrder'])
                ->whereHas('purchaseOrder', function ($poQ) use ($dateFrom, $dateTo) {
                    $poQ->whereNotIn('status', ['draft', 'cancelled', 'rejected']);
                    if ($dateFrom) {
                        $poQ->where('order_date', '>=', $dateFrom);
                    }
                    if ($dateTo) {
                        $poQ->where('order_date', '<=', $dateTo);
                    }
                });

            $items = $query->get();
            $grouped = $items->groupBy('product_id');

            foreach ($grouped as $productId => $pItems) {
                $product = $pItems->first()->product;
                $val = (float) $pItems->sum('total_cost');
                $totalSpend += $val;
                $rows->push([
                    'id'          => $productId,
                    'name'        => $product?->name ?? $pItems->first()->item_name,
                    'secondary'   => 'SKU: ' . ($product?->sku ?? 'â€”'),
                    'ordered_qty' => $pItems->sum('quantity_ordered'),
                    'received_qty'=> $pItems->sum('quantity_received'),
                    'total_spend' => $val,
                ]);
            }
        } elseif ($dimension === 'project') {
            $query = PurchaseOrder::with(['project.client', 'supplier'])
                ->whereNotNull('project_id')
                ->whereNotIn('status', ['draft', 'cancelled', 'rejected']);

            if ($dateFrom) {
                $query->where('order_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->where('order_date', '<=', $dateTo);
            }

            $orders = $query->get();
            $grouped = $orders->groupBy('project_id');

            foreach ($grouped as $projectId => $pos) {
                $project = $pos->first()->project;
                $val = (float) $pos->sum('total');
                $totalSpend += $val;
                $rows->push([
                    'id'          => $projectId,
                    'name'        => $project?->title ?: ($project?->project_code ?? 'Project #' . $projectId),
                    'secondary'   => 'Client: ' . ($project?->company_name ?: ($project?->contact_person ?? 'â€”')),
                    'po_count'    => $pos->count(),
                    'total_spend' => $val,
                ]);
            }
        }

        $rows = $rows->sortByDesc('total_spend')->values();

        return compact('dimension', 'rows', 'totalSpend', 'dateFrom', 'dateTo');
    }

    /**
     * Vendor Outstanding & Aging Report.
     */
    protected function getPayablesReport(): array
    {
        $summary = $this->apService->getAccountsPayableSummary();
        $suppliers = $this->apService->getSupplierPayablesList();

        return compact('summary', 'suppliers');
    }

    /**
     * Project Material Cost & Budget Report.
     */
    protected function getProjectMaterialCostReport(Request $request): array
    {
        $query = Project::with(['purchaseOrders'])->latest('id');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('title', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                    ->orWhere('company_name', \App\Support\SearchHelper::likeOperator(), "%{$term}%")
                    ->orWhere('project_code', \App\Support\SearchHelper::likeOperator(), "%{$term}%");
            });
        }

        $projects = $query->paginate(20)->withQueryString();

        $rows = $projects->map(function (Project $p) {
            $materialBudget = (float) ($p->budget ?? 0.0);

            // Calculate actual issued materials from StockMovement
            $stockIssuedCost = (float) StockMovement::where('project_id', $p->id)
                ->where('movement_type', StockMovement::TYPE_ISSUE)
                ->sum(DB::raw('abs(qty) * unit_cost'));

            // Calculate PO Procurement Spend
            $poSpend = (float) $p->purchaseOrders
                ->whereNotIn('status', ['draft', 'cancelled', 'rejected'])
                ->sum('total');

            $actualCost = $stockIssuedCost > 0 ? $stockIssuedCost : $poSpend;
            $variance = $materialBudget > 0 ? ($materialBudget - $actualCost) : 0;

            return [
                'project'         => $p,
                'name'            => $p->title ?: ($p->project_code ?? 'Project #' . $p->id),
                'client_name'     => $p->company_name ?: ($p->contact_person ?? 'â€”'),
                'budget'          => $materialBudget,
                'issued_cost'     => $stockIssuedCost,
                'po_spend'        => $poSpend,
                'actual_cost'     => $actualCost,
                'variance'        => $variance,
                'is_over_budget'  => $materialBudget > 0 && $actualCost > $materialBudget,
            ];
        });

        return compact('projects', 'rows');
    }

    /* ================= CSV EXPORTS (ADMIN ONLY) ================= */

    public function exportStockOnHandCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();

        $query = Product::query()->orderBy('name');
        if ($request->boolean('low_stock_only')) {
            $query->whereRaw('stock_quantity <= COALESCE(min_stock_alert, 5)');
        }
        $products = $query->get();

        $filename = 'stock_on_hand_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($products) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Product ID', 'Name', 'SKU', 'Category', 'Unit', 'Stock Qty', 'Min Level', 'Cost Price (INR)', 'Stock Valuation (INR)', 'Status']);

            foreach ($products as $p) {
                $isLow = $p->stock_quantity <= ($p->min_stock_alert ?: 5);
                fputcsv($handle, [
                    $p->id,
                    $p->name,
                    $p->sku,
                    $p->category,
                    $p->unit ?? 'Nos',
                    $p->stock_quantity,
                    $p->min_stock_alert ?? 5,
                    number_format((float) $p->cost_price, 2, '.', ''),
                    number_format((float) $p->stock_quantity * (float) $p->cost_price, 2, '.', ''),
                    $isLow ? 'LOW STOCK' : 'IN STOCK',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportPurchasesCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();

        $report = $this->getPurchasesReport($request);
        $dimension = $report['dimension'];
        $filename = 'purchases_by_' . $dimension . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($report, $dimension) {
            $handle = fopen('php://output', 'w');

            if ($dimension === 'supplier') {
                fputcsv($handle, ['Supplier Name', 'GSTIN', 'Total PO Count', 'Total Spend (INR)']);
                foreach ($report['rows'] as $r) {
                    fputcsv($handle, [$r['name'], $r['secondary'], $r['po_count'], number_format($r['total_spend'], 2, '.', '')]);
                }
            } elseif ($dimension === 'product') {
                fputcsv($handle, ['Product Name', 'SKU', 'Ordered Qty', 'Received Qty', 'Total Spend (INR)']);
                foreach ($report['rows'] as $r) {
                    fputcsv($handle, [$r['name'], $r['secondary'], $r['ordered_qty'], $r['received_qty'], number_format($r['total_spend'], 2, '.', '')]);
                }
            } else {
                fputcsv($handle, ['Project Name', 'Client', 'PO Count', 'Total Spend (INR)']);
                foreach ($report['rows'] as $r) {
                    fputcsv($handle, [$r['name'], $r['secondary'], $r['po_count'], number_format($r['total_spend'], 2, '.', '')]);
                }
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportVendorOutstandingCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();

        $suppliers = $this->apService->getSupplierPayablesList();
        $filename = 'vendor_outstanding_aging_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($suppliers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Supplier ID',
                'Supplier Name',
                'Total Invoiced (INR)',
                'Total Paid (INR)',
                'Gross Balance (INR)',
                'Debit Notes (INR)',
                'Net Payable (INR)',
                'Aging 0-30 Days',
                'Aging 31-60 Days',
                'Aging 61+ Days',
                'Aging Status',
            ]);

            foreach ($suppliers as $s) {
                fputcsv($handle, [
                    $s['supplier_id'],
                    $s['supplier_name'],
                    number_format($s['total_ordered_volume'], 2, '.', ''),
                    number_format($s['total_paid_volume'], 2, '.', ''),
                    number_format($s['gross_payable_balance'] ?? $s['balance_payable'], 2, '.', ''),
                    number_format($s['debit_notes_total'] ?? 0.0, 2, '.', ''),
                    number_format($s['balance_payable'], 2, '.', ''),
                    number_format($s['aging_0_30'] ?? 0.0, 2, '.', ''),
                    number_format($s['aging_31_60'] ?? 0.0, 2, '.', ''),
                    number_format(($s['aging_61_90'] ?? 0.0) + ($s['aging_90_plus'] ?? 0.0), 2, '.', ''),
                    $s['aging_status'] ?? 'Current',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportProjectMaterialCostCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();

        $data = $this->getProjectMaterialCostReport($request);
        $filename = 'project_material_cost_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Project ID', 'Project Name', 'Client', 'Status', 'Estimated Material Budget (INR)', 'Warehouse Issued Cost (INR)', 'PO Procurement Spend (INR)', 'Actual Cost (INR)', 'Variance (INR)', 'Budget Health']);

            foreach ($data['rows'] as $r) {
                fputcsv($handle, [
                    $r['project']->id,
                    $r['name'],
                    $r['client_name'],
                    $r['project']->status,
                    number_format($r['budget'], 2, '.', ''),
                    number_format($r['issued_cost'], 2, '.', ''),
                    number_format($r['po_spend'], 2, '.', ''),
                    number_format($r['actual_cost'], 2, '.', ''),
                    number_format($r['variance'], 2, '.', ''),
                    $r['is_over_budget'] ? 'OVER BUDGET' : 'WITHIN BUDGET',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * GRN Report: Goods Receipt Notes with supplier, PO reference, item quantities & inward value.
     */
    protected function buildGrnQuery(Request $request)
    {
        $like = SearchHelper::likeOperator();
        $query = GoodsReceipt::with(['supplier', 'purchaseOrder', 'receivedBy', 'items'])
            ->orderByDesc('received_date')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term, $like) {
                $q->where('grn_number', $like, "%{$term}%")
                    ->orWhere('invoice_no', $like, "%{$term}%")
                    ->orWhere('delivery_note_no', $like, "%{$term}%")
                    ->orWhereHas('supplier', function ($sq) use ($term, $like) {
                        $sq->where('name', $like, "%{$term}%")
                            ->orWhere('company_name', $like, "%{$term}%");
                    })
                    ->orWhereHas('purchaseOrder', function ($pq) use ($term, $like) {
                        $pq->where('po_number', $like, "%{$term}%");
                    });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('inward_type')) {
            if ($request->inward_type === 'po') {
                $query->whereNotNull('purchase_order_id');
            } elseif ($request->inward_type === 'direct') {
                $query->whereNull('purchase_order_id');
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('received_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('received_date', '<=', $request->date_to);
        }

        return $query;
    }

    protected function getGrnReport(Request $request): array
    {
        $query = $this->buildGrnQuery($request);
        $all = (clone $query)->get();

        $totalGrns = $all->count();
        $totalQty = 0;
        $totalValue = 0.0;
        $poLinkedCount = 0;

        foreach ($all as $grn) {
            if ($grn->purchase_order_id) {
                $poLinkedCount++;
            }
            foreach ($grn->items as $item) {
                $qty = (int) $item->qty_received;
                $base = $qty * (float) $item->unit_cost;
                $tax = $base * ((float) ($item->tax_rate ?? 0) / 100);
                $totalQty += $qty;
                $totalValue += ($base + $tax);
            }
        }

        $directCount = $totalGrns - $poLinkedCount;
        $records = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::orderByRaw('COALESCE(company_name, name) ASC')->get(['id', 'name', 'company_name']);

        return compact('records', 'suppliers', 'totalGrns', 'totalQty', 'totalValue', 'poLinkedCount', 'directCount');
    }

    /**
     * PO Report: Purchase Orders with supplier, project, GST & payment breakdown.
     */
    protected function buildPoQuery(Request $request)
    {
        $like = SearchHelper::likeOperator();
        $query = PurchaseOrder::with(['supplier', 'project', 'items'])
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term, $like) {
                $q->where('po_number', $like, "%{$term}%")
                    ->orWhere('supplier_invoice_no', $like, "%{$term}%")
                    ->orWhereHas('supplier', function ($sq) use ($term, $like) {
                        $sq->where('name', $like, "%{$term}%")
                            ->orWhere('company_name', $like, "%{$term}%");
                    })
                    ->orWhereHas('project', function ($pq) use ($term, $like) {
                        $pq->where('title', $like, "%{$term}%")
                            ->orWhere('project_code', $like, "%{$term}%");
                    });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        return $query;
    }

    protected function getPoReport(Request $request): array
    {
        $query = $this->buildPoQuery($request);
        $all = (clone $query)->get();

        $totalPos = $all->count();
        $activePos = $all->whereNotIn('status', ['cancelled', 'rejected']);
        $totalValue = (float) $activePos->sum('total');
        $totalPaid = (float) $activePos->sum('amount_paid');
        $balancePayable = max($totalValue - $totalPaid, 0.0);

        $records = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::orderByRaw('COALESCE(company_name, name) ASC')->get(['id', 'name', 'company_name']);

        return compact('records', 'suppliers', 'totalPos', 'totalValue', 'totalPaid', 'balancePayable');
    }

    /**
     * Shared Query Builder for Delivery Challan (doc_type = challan) and Tax Invoice (doc_type = invoice).
     */
    protected function buildQuotationDocQuery(Request $request, string $docType)
    {
        $like = SearchHelper::likeOperator();
        $query = Quotation::with(['lead', 'items', 'creator'])
            ->where('doc_type', $docType)
            ->orderByDesc('quotation_date')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term, $like) {
                $q->where('quotation_no', $like, "%{$term}%")
                    ->orWhereHas('lead', function ($lq) use ($term, $like) {
                        $lq->where('customer_name', $like, "%{$term}%")
                            ->orWhere('phone', $like, "%{$term}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('quotation_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('quotation_date', '<=', $request->date_to);
        }

        return $query;
    }

    protected function getDcReport(Request $request): array
    {
        $query = $this->buildQuotationDocQuery($request, 'challan');
        $all = (clone $query)->get();

        $totalDcs = $all->count();
        $totalQty = $all->sum(fn ($dc) => $dc->items->sum('qty'));
        $totalValue = (float) $all->sum('total');
        $approvedCount = $all->whereIn('status', ['accepted', 'approved'])->count();

        $records = $query->paginate(20)->withQueryString();

        return compact('records', 'totalDcs', 'totalQty', 'totalValue', 'approvedCount');
    }

    protected function getInvoiceReport(Request $request): array
    {
        $query = $this->buildQuotationDocQuery($request, 'invoice');
        $all = (clone $query)->get();

        $totalInvoices = $all->count();
        $totalSubtotal = (float) $all->sum('subtotal');
        $totalGst = (float) $all->sum('tax_amount');
        $totalGrand = (float) $all->sum('total');

        $records = $query->paginate(20)->withQueryString();

        return compact('records', 'totalInvoices', 'totalSubtotal', 'totalGst', 'totalGrand');
    }

    public function exportGrnCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();
        $rows = $this->buildGrnQuery($request)->get();
        $filename = 'grn_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['GRN Number', 'Received Date', 'PO Reference', 'Supplier', 'Invoice No', 'DC No', 'Total Qty', 'Total Value (INR)', 'Received By']);

            foreach ($rows as $grn) {
                $qty = $grn->items->sum('qty_received');
                $val = $grn->items->sum(function ($item) {
                    $base = (int) $item->qty_received * (float) $item->unit_cost;
                    return $base + ($base * ((float) ($item->tax_rate ?? 0) / 100));
                });

                fputcsv($handle, [
                    $grn->grn_number,
                    optional($grn->received_date)->format('Y-m-d'),
                    $grn->purchaseOrder?->po_number ?? 'Direct Inward',
                    $grn->supplier?->company_name ?: ($grn->supplier?->name ?? '—'),
                    $grn->invoice_no ?? '—',
                    $grn->delivery_note_no ?? '—',
                    $qty,
                    number_format($val, 2, '.', ''),
                    $grn->receivedBy?->name ?? '—',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportPoCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();
        $rows = $this->buildPoQuery($request)->get();
        $filename = 'po_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['PO Number', 'Order Date', 'Supplier', 'Project', 'Status', 'Payment Status', 'Subtotal', 'GST', 'Grand Total', 'Amount Paid']);

            foreach ($rows as $po) {
                fputcsv($handle, [
                    $po->po_number,
                    optional($po->order_date)->format('Y-m-d'),
                    $po->supplier?->company_name ?: ($po->supplier?->name ?? '—'),
                    $po->project?->title ?? '—',
                    ucwords(str_replace('_', ' ', $po->status)),
                    ucwords(str_replace('_', ' ', $po->payment_status ?? 'unpaid')),
                    number_format((float) $po->subtotal, 2, '.', ''),
                    number_format((float) $po->tax_amount, 2, '.', ''),
                    number_format((float) $po->total, 2, '.', ''),
                    number_format((float) ($po->amount_paid ?? 0), 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportDcCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();
        $rows = $this->buildQuotationDocQuery($request, 'challan')->get();
        $filename = 'dc_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['DC Number', 'Date', 'Customer / Company', 'Phone', 'Items', 'Total Qty', 'Total Value (INR)', 'Status', 'Created By']);

            foreach ($rows as $dc) {
                fputcsv($handle, [
                    $dc->display_no ?: $dc->quotation_no,
                    optional($dc->quotation_date)->format('Y-m-d'),
                    $dc->lead?->company_name ?: ($dc->lead?->customer_name ?? '—'),
                    $dc->lead?->phone ?? '—',
                    $dc->items->count(),
                    $dc->items->sum('qty'),
                    number_format((float) $dc->total, 2, '.', ''),
                    ucfirst($dc->status),
                    $dc->creator?->name ?? '—',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportInvoiceCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();
        $rows = $this->buildQuotationDocQuery($request, 'invoice')->get();
        $filename = 'invoice_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice Number', 'Date', 'Customer / Company', 'Phone', 'Subtotal (INR)', 'GST (INR)', 'Grand Total (INR)', 'Status', 'Created By']);

            foreach ($rows as $inv) {
                fputcsv($handle, [
                    $inv->display_no ?: $inv->quotation_no,
                    optional($inv->quotation_date)->format('Y-m-d'),
                    $inv->lead?->company_name ?: ($inv->lead?->customer_name ?? '—'),
                    $inv->lead?->phone ?? '—',
                    number_format((float) $inv->subtotal, 2, '.', ''),
                    number_format((float) $inv->tax_amount, 2, '.', ''),
                    number_format((float) $inv->total, 2, '.', ''),
                    ucfirst($inv->status),
                    $inv->creator?->name ?? '—',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Build unified transaction rows across customer receipts, vendor payments, and petty cash.
     */
    protected function buildTransactionRows(Request $request): Collection
    {
        $typeFilter = $request->query('type');
        $search = trim((string) $request->query('search', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $rows = collect();

        if (!$typeFilter || $typeFilter === 'inflow') {
            $payments = Payment::with(['invoice.quotation.lead', 'quotation.lead', 'recordedBy'])
                ->when($dateFrom, fn ($q) => $q->whereDate('paid_on', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('paid_on', '<=', $dateTo))
                ->get();

            foreach ($payments as $p) {
                $lead = $p->getCustomerLead();
                $party = $lead?->company_name ?: ($lead?->customer_name ?? 'Customer');
                $rows->push([
                    'id'          => 'pay-' . $p->id,
                    'date'        => $p->paid_on ? $p->paid_on->format('Y-m-d') : optional($p->created_at)->format('Y-m-d'),
                    'sort_ts'     => optional($p->paid_on ?? $p->created_at)->timestamp ?? 0,
                    'reference'   => $p->receipt_no ?: ('REC-' . $p->id),
                    'type'        => 'inflow',
                    'type_label'  => 'Customer Receipt',
                    'party'       => $party,
                    'method'      => $p->formatted_method,
                    'ext_ref'     => $p->reference_no ?: '—',
                    'amount'      => (float) $p->amount,
                    'status'      => ucfirst($p->payment_status ?: 'completed'),
                    'recorded_by' => $p->recordedBy?->name ?? '—',
                    'url'         => $p->invoice ? route('invoices.show', $p->invoice) : ($p->quotation ? route('quotations.show', $p->quotation) : null),
                ]);
            }
        }

        if (!$typeFilter || $typeFilter === 'outflow') {
            $vendorPayments = VendorPayment::with(['supplier', 'recordedBy'])
                ->when($dateFrom, fn ($q) => $q->whereDate('payment_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('payment_date', '<=', $dateTo))
                ->get();

            foreach ($vendorPayments as $vp) {
                $party = $vp->supplier?->company_name ?: ($vp->supplier?->name ?? 'Supplier');
                $rows->push([
                    'id'          => 'vpay-' . $vp->id,
                    'date'        => $vp->payment_date ? $vp->payment_date->format('Y-m-d') : optional($vp->created_at)->format('Y-m-d'),
                    'sort_ts'     => optional($vp->payment_date ?? $vp->created_at)->timestamp ?? 0,
                    'reference'   => $vp->display_no ?: ('VPAY-' . $vp->id),
                    'type'        => 'outflow',
                    'type_label'  => 'Vendor Payment',
                    'party'       => $party,
                    'method'      => VendorPayment::paymentMethodLabel($vp->payment_method),
                    'ext_ref'     => $vp->transaction_reference ?: '—',
                    'amount'      => (float) $vp->amount,
                    'status'      => $vp->kind === VendorPayment::KIND_ADVANCE ? 'Advance' : 'Against Bill',
                    'recorded_by' => $vp->recordedBy?->name ?? '—',
                    'url'         => $vp->supplier_id ? route('finance.payables.supplier', $vp->supplier_id) : null,
                ]);
            }
        }

        if (!$typeFilter || $typeFilter === 'petty_cash') {
            $pettyTxs = PettyCashTransaction::with(['account', 'user'])
                ->when($dateFrom, fn ($q) => $q->whereDate('transaction_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('transaction_date', '<=', $dateTo))
                ->get();

            foreach ($pettyTxs as $pt) {
                $party = $pt->vendor_payee_name ?: ($pt->account?->name ?? 'Petty Cash');
                $rows->push([
                    'id'          => 'pc-' . $pt->id,
                    'date'        => $pt->transaction_date ? $pt->transaction_date->format('Y-m-d') : optional($pt->created_at)->format('Y-m-d'),
                    'sort_ts'     => optional($pt->transaction_date ?? $pt->created_at)->timestamp ?? 0,
                    'reference'   => $pt->voucher_no ?: ('PC-' . $pt->id),
                    'type'        => 'petty_cash',
                    'type_label'  => 'Petty Cash',
                    'party'       => $party,
                    'method'      => ucfirst(str_replace('_', ' ', $pt->transaction_type ?? 'cash')),
                    'ext_ref'     => $pt->bill_receipt_no ?: '—',
                    'amount'      => (float) $pt->amount,
                    'status'      => ucfirst($pt->status ?: 'approved'),
                    'recorded_by' => $pt->user?->name ?? '—',
                    'url'         => $pt->petty_cash_account_id ? route('finance.petty_cash.ledger', $pt->petty_cash_account_id) : null,
                ]);
            }
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $rows = $rows->filter(function (array $row) use ($needle) {
                return str_contains(mb_strtolower($row['reference']), $needle)
                    || str_contains(mb_strtolower($row['party']), $needle)
                    || str_contains(mb_strtolower($row['ext_ref']), $needle)
                    || str_contains(mb_strtolower($row['method']), $needle);
            });
        }

        return $rows->sortByDesc('sort_ts')->values();
    }

    protected function getTransactionReport(Request $request): array
    {
        $all = $this->buildTransactionRows($request);

        $totalTransactions = $all->count();
        $totalInflow = (float) $all->where('type', 'inflow')->sum('amount');
        $totalOutflow = (float) $all->where('type', 'outflow')->sum('amount');
        $totalPettyCash = (float) $all->where('type', 'petty_cash')->sum('amount');

        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $records = new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $totalTransactions,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return compact('records', 'totalTransactions', 'totalInflow', 'totalOutflow', 'totalPettyCash');
    }

    public function exportTransactionCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();
        $rows = $this->buildTransactionRows($request);
        $filename = 'transaction_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Reference', 'Date', 'Type', 'Party / Account', 'Method', 'UTR / Bill Ref', 'Amount (INR)', 'Status', 'Recorded By']);

            foreach ($rows as $tx) {
                fputcsv($handle, [
                    $tx['reference'],
                    $tx['date'],
                    $tx['type_label'],
                    $tx['party'],
                    $tx['method'],
                    $tx['ext_ref'],
                    number_format((float) $tx['amount'], 2, '.', ''),
                    $tx['status'],
                    $tx['recorded_by'],
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    protected function authorizeOffice(): void
    {
        $user = auth()->user();
        if (!$user || !$user->isOffice()) {
            abort(403, 'Unauthorized access to procurement reports.');
        }
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'CSV exports are strictly restricted to Administrators.');
        }
    }
}
