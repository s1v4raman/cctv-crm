<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\GoodsReceiptSerial;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\PettyCashTransaction;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorBill;
use App\Models\VendorPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionReportController extends Controller
{
    public const SECTIONS = [
        'Transaction report' => [
            'sale'             => 'Sale',
            'purchase'         => 'Purchase',
            'day_book'         => 'Day book',
            'all_transactions' => 'All Transactions',
            'profit_loss'      => 'Profit And Loss',
            'bill_wise_profit' => 'Bill Wise Profit',
            'sale_aging'       => 'Sale Aging',
            'cash_flow'        => 'Cash flow',
            'trial_balance'    => 'Trial Balance Report',
            'balance_sheet'    => 'Balance Sheet',
        ],
        'Party report' => [
            'party_statement'     => 'Party Statement',
            'party_profit_loss'   => 'Party wise Profit & Loss',
            'all_parties'         => 'All parties',
            'party_by_item'       => 'Party Report By Item',
            'sale_purchase_party' => 'Sale Purchase By Party',
            'sale_purchase_group' => 'Sale Purchase By Party Group',
        ],
        'GST reports' => [
            'gstr1'       => 'GSTR 1',
            'gstr2'       => 'GSTR 2',
            'gstr3b'      => 'GSTR 3 B',
            'gstr9'       => 'GSTR 9',
            'hsn_summary' => 'Sale Summary By HSN',
            'sac_report'  => 'SAC Report',
        ],
        'Item/ Stock report' => [
            'stock_summary' => 'Stock summary',
            'item_serial'   => 'Item Serial Report',
            'item_by_party' => 'Item Report By Party',
        ],
    ];

    public function index(Request $request): View
    {
        $this->authorizeOffice();

        $section = $this->resolveSection($request->query('section', 'sale'));
        $sectionTitle = $this->findSectionTitle($section);
        $report = $this->buildReportData($request, $section);

        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $rows = collect($report['rows']);
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.transactions.index', [
            'sections'     => self::SECTIONS,
            'section'      => $section,
            'sectionTitle' => $sectionTitle,
            'kpis'         => $report['kpis'],
            'columns'      => $report['columns'],
            'rows'         => $paginator,
            'dateFrom'     => $report['dateFrom'],
            'dateTo'       => $report['dateTo'],
            'users'        => User::orderBy('name')->get(['id', 'name']),
            'companyName'  => Company::query()->value('name') ?: 'Precision IT Systems',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();

        $section = $this->resolveSection($request->query('section', 'sale'));
        $report = $this->buildReportData($request, $section);
        $filename = 'transaction_report_' . $section . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_map(fn ($col) => $col['label'], $report['columns']));
            foreach ($report['rows'] as $row) {
                $line = [];
                foreach ($report['columns'] as $col) {
                    $line[] = $row[$col['key']] ?? '';
                }
                fputcsv($handle, $line);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    protected function resolveSection(?string $section): string
    {
        foreach (self::SECTIONS as $items) {
            if ($section && array_key_exists($section, $items)) {
                return $section;
            }
        }
        return 'sale';
    }

    protected function findSectionTitle(string $section): string
    {
        foreach (self::SECTIONS as $items) {
            if (isset($items[$section])) {
                return $items[$section];
            }
        }
        return 'Sale';
    }

    protected function resolveDates(Request $request): array
    {
        $period = $request->query('period', 'this_year');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if (!$dateFrom && !$dateTo) {
            if ($period === 'this_month') {
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
            } elseif ($period === 'last_month') {
                $dateFrom = now()->subMonth()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->subMonth()->endOfMonth()->format('Y-m-d');
            } elseif ($period === 'this_quarter') {
                $dateFrom = now()->firstOfQuarter()->format('Y-m-d');
                $dateTo = now()->lastOfQuarter()->format('Y-m-d');
            }
        }

        return [$dateFrom, $dateTo];
    }

    protected function buildReportData(Request $request, string $section): array
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);
        $search = mb_strtolower(trim((string) $request->query('search', '')));
        $statusFilter = $request->query('status', '');
        $userRole = $request->query('user_role', '');
        $userId = $request->query('user_id');
        $firm = $request->query('firm', '');

        $filterUserIds = null;
        if ($userRole === 'admin') {
            $filterUserIds = User::where('role', 'admin')->pluck('id')->all();
        } elseif ($userRole === 'employee') {
            $filterUserIds = User::where('role', '!=', 'admin')->pluck('id')->all();
        } elseif ($userId) {
            $filterUserIds = [(int) $userId];
        }

        $result = match ($section) {
            'sale'                => $this->buildSaleReport($dateFrom, $dateTo, $statusFilter, $filterUserIds, $firm),
            'purchase'            => $this->buildPurchaseReport($dateFrom, $dateTo, $statusFilter, $filterUserIds, $firm),
            'day_book',
            'all_transactions'    => $this->buildAllTransactionsReport($dateFrom, $dateTo, $section, $filterUserIds, $firm),
            'profit_loss'         => $this->buildProfitLossReport($dateFrom, $dateTo),
            'bill_wise_profit'    => $this->buildBillWiseProfitReport($dateFrom, $dateTo),
            'sale_aging'          => $this->buildSaleAgingReport($dateFrom, $dateTo),
            'cash_flow'           => $this->buildCashFlowReport($dateFrom, $dateTo),
            'trial_balance'       => $this->buildTrialBalanceReport(),
            'balance_sheet'       => $this->buildBalanceSheetReport(),
            'party_statement',
            'all_parties',
            'party_profit_loss',
            'sale_purchase_party',
            'sale_purchase_group' => $this->buildPartyReport($section, $dateFrom, $dateTo),
            'party_by_item',
            'item_by_party'       => $this->buildPartyByItemReport($dateFrom, $dateTo),
            'gstr1'               => $this->buildGstReport('outward', $dateFrom, $dateTo),
            'gstr2'               => $this->buildGstReport('inward', $dateFrom, $dateTo),
            'gstr3b', 'gstr9'     => $this->buildGstSummaryReport($section, $dateFrom, $dateTo),
            'hsn_summary',
            'sac_report'          => $this->buildHsnSacReport($section, $dateFrom, $dateTo),
            'stock_summary'       => $this->buildStockSummaryReport(),
            'item_serial'         => $this->buildItemSerialReport(),
            default               => $this->buildSaleReport($dateFrom, $dateTo, $statusFilter),
        };

        $rows = collect($result['rows']);
        if ($search !== '') {
            $rows = $rows->filter(function (array $row) use ($search) {
                foreach ($row as $key => $val) {
                    if ($key === 'url' || $key === 'status_tone') {
                        continue;
                    }
                    if (str_contains(mb_strtolower((string) $val), $search)) {
                        return true;
                    }
                }
                return false;
            })->values();
        }

        return [
            'kpis'     => $result['kpis'],
            'columns'  => $result['columns'],
            'rows'     => $rows->all(),
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
        ];
    }

    protected function formatMoney(float $amount): string
    {
        return '₹ ' . number_format($amount, 2);
    }

    protected function formatVendorPaymentRef(VendorPayment $vp, string $format = '1'): string
    {
        return $vp->formatPaymentReference($format);
    }

    /**
     * Normalized sales documents from Quotation(doc_type=invoice) + Invoice.
     */
    protected function fetchSalesDocs(?string $dateFrom, ?string $dateTo, ?array $filterUserIds = null, string $firm = ''): Collection
    {
        $rows = collect();

        $qInvoices = Quotation::with(['lead', 'items.product'])
            ->where('doc_type', 'invoice')
            ->when($filterUserIds !== null, fn ($q) => $q->whereIn('created_by', $filterUserIds ?: [-1]))
            ->when($firm === 'linpix', fn ($q) => $q->where('pdf_format', '3'))
            ->when($firm === 'np_solutions', function ($q) {
                $q->whereHas('lead', fn ($lq) => $lq->where('company_name', 'like', '%NP%')->orWhere('customer_name', 'like', '%NP%'));
            })
            ->when($dateFrom, fn ($q) => $q->whereDate('quotation_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('quotation_date', '<=', $dateTo))
            ->orderByDesc('quotation_date')
            ->orderByDesc('id')
            ->get();

        $paymentsByQuote = Payment::all()->groupBy('quotation_id');

        foreach ($qInvoices as $qi) {
            $total = (float) $qi->total;
            $qPays = $paymentsByQuote->get($qi->id, collect());
            $paid = (float) $qPays->sum('amount');
            if ($paid <= 0 && in_array($qi->status, ['accepted', 'approved', 'paid'], true)) {
                $paid = $qi->status === 'paid' ? $total : 0.0;
            }
            $balance = max(0.0, $total - $paid);
            $dueDate = $qi->valid_until ? Carbon::parse($qi->valid_until) : null;
            $isOverdue = $balance > 0 && $dueDate && $dueDate->isPast();
            $status = $balance <= 0.01 ? 'Paid' : ($isOverdue ? 'Overdue' : 'Unpaid');

            $rows->push([
                'sort_ts'      => optional($qi->quotation_date ?? $qi->created_at)->timestamp ?? 0,
                'date_obj'     => $qi->quotation_date ? Carbon::parse($qi->quotation_date) : $qi->created_at,
                'due_obj'      => $dueDate,
                'date'         => $qi->quotation_date ? Carbon::parse($qi->quotation_date)->format('d/m/Y') : '—',
                'ref_no'       => $qi->display_no ?: ($qi->quotation_no ?: ('INV-' . $qi->id)),
                'party_name'   => $qi->lead?->company_name ?: ($qi->lead?->customer_name ?? 'Customer'),
                'payment_type' => $qPays->first()?->formatted_method ?? ucfirst($qi->status),
                'subtotal'     => (float) $qi->subtotal,
                'tax_amount'   => (float) $qi->tax_amount,
                'total'        => $total,
                'paid'         => $paid,
                'balance'      => $balance,
                'is_overdue'   => $isOverdue,
                'due_date'     => $dueDate ? $dueDate->format('d/m/Y') : '—',
                'status'       => $status,
                'status_tone'  => $status === 'Paid' ? 'emerald' : ($status === 'Overdue' ? 'rose' : 'amber'),
                'url'          => route('quotations.show', $qi),
                'pdf_url'      => route('quotations.pdf', $qi),
                'items'        => $qi->items,
            ]);
        }

        $invoices = Invoice::with(['quotation.lead', 'quotation.items.product', 'payments'])
            ->when($filterUserIds !== null, fn ($q) => $q->whereHas('quotation', fn ($qq) => $qq->whereIn('created_by', $filterUserIds ?: [-1])))
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->orderByDesc('invoice_date')
            ->get();

        foreach ($invoices as $inv) {
            $total = (float) $inv->total;
            $paid = (float) ($inv->amount_paid ?? $inv->payments->sum('amount'));
            $balance = max(0.0, $total - $paid);
            $isOverdue = $balance > 0 && $inv->due_date && $inv->due_date->isPast();
            $status = $balance <= 0.01 ? 'Paid' : ($isOverdue ? 'Overdue' : 'Unpaid');
            $lead = $inv->quotation?->lead;

            $rows->push([
                'sort_ts'      => optional($inv->invoice_date ?? $inv->created_at)->timestamp ?? 0,
                'date_obj'     => $inv->invoice_date ?? $inv->created_at,
                'due_obj'      => $inv->due_date,
                'date'         => optional($inv->invoice_date)->format('d/m/Y') ?? '—',
                'ref_no'       => $inv->display_no ?: ($inv->invoice_no ?: ('INV-' . $inv->id)),
                'party_name'   => $lead?->company_name ?: ($lead?->customer_name ?? 'Customer'),
                'payment_type' => $inv->payments->sortByDesc('paid_on')->first()?->formatted_method ?? '—',
                'subtotal'     => (float) $inv->subtotal,
                'tax_amount'   => (float) $inv->tax_amount,
                'total'        => $total,
                'paid'         => $paid,
                'balance'      => $balance,
                'is_overdue'   => $isOverdue,
                'due_date'     => optional($inv->due_date)->format('d/m/Y') ?? '—',
                'status'       => $status,
                'status_tone'  => $status === 'Paid' ? 'emerald' : ($status === 'Overdue' ? 'rose' : 'amber'),
                'url'          => route('invoices.show', $inv),
                'items'        => $inv->quotation?->items ?? collect(),
            ]);
        }

        return $rows->sortByDesc('sort_ts')->values();
    }

    /**
     * Normalized purchase documents from PurchaseOrder + VendorBill.
     */
    protected function fetchPurchaseDocs(?string $dateFrom, ?string $dateTo, ?array $filterUserIds = null, string $firm = ''): Collection
    {
        $rows = collect();

        $pos = PurchaseOrder::with(['supplier'])
            ->when($filterUserIds !== null, fn ($q) => $q->whereIn('created_by', $filterUserIds ?: [-1]))
            ->when($firm === 'np_solutions', function ($q) {
                $q->whereHas('supplier', fn ($sq) => $sq->where('company_name', 'like', '%NP%')->orWhere('name', 'like', '%NP%'));
            })
            ->when($dateFrom, fn ($q) => $q->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('order_date', '<=', $dateTo))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $vendorPaysByPo = VendorPayment::all()->groupBy('purchase_order_id');

        foreach ($pos as $po) {
            $poPays = $vendorPaysByPo->get($po->id, collect());
            $total = (float) $po->total;
            $paid = (float) ($po->amount_paid ?: $poPays->sum('amount'));
            $balance = max(0.0, $total - $paid);
            $dueDate = $po->due_date ? Carbon::parse($po->due_date) : null;
            $isOverdue = $balance > 0 && $dueDate && $dueDate->isPast();
            $status = $balance <= 0.01 ? 'Paid' : ($isOverdue ? 'Overdue' : ($paid > 0 ? 'Partial' : 'Unpaid'));
            $lastPay = $poPays->sortByDesc('payment_date')->first();

            $rows->push([
                'sort_ts'      => optional($po->order_date ?? $po->created_at)->timestamp ?? 0,
                'date'         => optional($po->order_date)->format('d/m/Y') ?? '—',
                'ref_no'       => $po->po_number ?: ('PO-' . $po->id),
                'party_name'   => $po->supplier?->company_name ?: ($po->supplier?->name ?? 'Supplier'),
                'payment_type' => $lastPay ? VendorPayment::paymentMethodLabel($lastPay->payment_method) : ucfirst(str_replace('_', ' ', $po->status)),
                'subtotal'     => (float) $po->subtotal,
                'cgst'         => (float) $po->cgst_amount,
                'sgst'         => (float) $po->sgst_amount,
                'igst'         => (float) $po->igst_amount,
                'tax_amount'   => (float) $po->tax_amount,
                'total'        => $total,
                'paid'         => $paid,
                'balance'      => $balance,
                'is_overdue'   => $isOverdue,
                'due_date'     => $dueDate ? $dueDate->format('d/m/Y') : '—',
                'status'       => $status,
                'status_tone'  => $status === 'Paid' ? 'emerald' : ($status === 'Overdue' ? 'rose' : 'amber'),
                'url'          => route('purchase-orders.show', $po),
                'pdf_url'      => route('purchase-orders.pdf', $po),
            ]);
        }

        $bills = VendorBill::with(['supplier', 'paymentAllocations.vendorPayment'])
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->get();

        foreach ($bills as $bill) {
            $total = (float) $bill->total;
            $paid = (float) $bill->amount_paid;
            $balance = max(0.0, $total - $paid);
            $isOverdue = $balance > 0 && $bill->due_date && $bill->due_date->isPast();
            $status = $balance <= 0.01 ? 'Paid' : ($isOverdue ? 'Overdue' : 'Unpaid');
            $firstAlloc = $bill->paymentAllocations->first();

            $rows->push([
                'sort_ts'      => optional($bill->invoice_date ?? $bill->created_at)->timestamp ?? 0,
                'date'         => optional($bill->invoice_date)->format('d/m/Y') ?? '—',
                'ref_no'       => $bill->vendor_invoice_no ?: ($bill->bill_number ?: ('BILL-' . $bill->id)),
                'party_name'   => $bill->supplier?->company_name ?: ($bill->supplier?->name ?? 'Supplier'),
                'payment_type' => $firstAlloc?->vendorPayment ? VendorPayment::paymentMethodLabel($firstAlloc->vendorPayment->payment_method) : '—',
                'subtotal'     => (float) $bill->subtotal,
                'cgst'         => (float) $bill->cgst,
                'sgst'         => (float) $bill->sgst,
                'igst'         => (float) $bill->igst,
                'tax_amount'   => (float) $bill->cgst + (float) $bill->sgst + (float) $bill->igst,
                'total'        => $total,
                'paid'         => $paid,
                'balance'      => $balance,
                'is_overdue'   => $isOverdue,
                'due_date'     => optional($bill->due_date)->format('d/m/Y') ?? '—',
                'status'       => $status,
                'status_tone'  => $status === 'Paid' ? 'emerald' : ($status === 'Overdue' ? 'rose' : 'amber'),
                'url'          => $bill->supplier_id ? route('finance.payables.supplier', $bill->supplier_id) : null,
            ]);
        }

        return $rows->sortByDesc('sort_ts')->values();
    }

    protected function buildSaleReport(?string $dateFrom, ?string $dateTo, string $statusFilter, ?array $filterUserIds = null, string $firm = ''): array
    {
        $docs = $this->fetchSalesDocs($dateFrom, $dateTo, $filterUserIds, $firm);

        if ($statusFilter !== '') {
            $docs = $docs->filter(fn ($d) => strtolower($d['status']) === strtolower($statusFilter))->values();
        }

        $totalSales = (float) $docs->sum('total');
        $totalPaid = (float) $docs->sum('paid');
        $totalOverdue = (float) $docs->where('is_overdue', true)->sum('balance');

        $rows = $docs->map(fn ($d) => [
            'date'         => $d['date'],
            'ref_no'       => $d['ref_no'],
            'party_name'   => $d['party_name'],
            'tx_type'      => 'Sale',
            'payment_type' => $d['payment_type'],
            'amount'       => $this->formatMoney($d['total']),
            'balance'      => $this->formatMoney($d['balance']),
            'due_date'     => $d['due_date'],
            'status'       => $d['status'],
            'status_tone'  => $d['status_tone'],
            'url'          => $d['url'],
            'pdf_url'      => $d['pdf_url'] ?? null,
        ])->all();

        return [
            'kpis' => [
                ['label' => 'Total Sales Amount', 'value' => $this->formatMoney($totalSales), 'tone' => 'slate'],
                ['label' => 'Paid / Received', 'value' => $this->formatMoney($totalPaid), 'tone' => 'emerald'],
                ['label' => 'Unpaid / Balance', 'value' => $this->formatMoney(max(0, $totalSales - $totalPaid)), 'tone' => 'blue'],
                ['label' => 'Overdue', 'value' => $this->formatMoney($totalOverdue), 'tone' => 'amber'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'ref_no', 'label' => 'Invoice No'],
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'tx_type', 'label' => 'Transaction'],
                ['key' => 'payment_type', 'label' => 'Payment Type'],
                ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Balance', 'align' => 'right'],
                ['key' => 'due_date', 'label' => 'Due Date'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildPurchaseReport(?string $dateFrom, ?string $dateTo, string $statusFilter, ?array $filterUserIds = null, string $firm = ''): array
    {
        $docs = $this->fetchPurchaseDocs($dateFrom, $dateTo, $filterUserIds, $firm);

        if ($statusFilter !== '') {
            $docs = $docs->filter(fn ($d) => strtolower($d['status']) === strtolower($statusFilter))->values();
        }

        $totalBills = (float) $docs->sum('total');
        $totalPaid = (float) $docs->sum('paid');
        $totalOverdue = (float) $docs->where('is_overdue', true)->sum('balance');

        $rows = $docs->map(fn ($d) => [
            'date'         => $d['date'],
            'ref_no'       => $d['ref_no'],
            'party_name'   => $d['party_name'],
            'tx_type'      => 'Purchase',
            'payment_type' => $d['payment_type'],
            'amount'       => $this->formatMoney($d['total']),
            'balance'      => $this->formatMoney($d['balance']),
            'due_date'     => $d['due_date'],
            'status'       => $d['status'],
            'status_tone'  => $d['status_tone'],
            'url'          => $d['url'],
            'pdf_url'      => $d['pdf_url'] ?? null,
        ])->all();

        return [
            'kpis' => [
                ['label' => 'Paid', 'value' => $this->formatMoney($totalPaid), 'tone' => 'emerald'],
                ['label' => 'Unpaid', 'value' => $this->formatMoney(max(0, $totalBills - $totalPaid)), 'tone' => 'blue'],
                ['label' => 'Overdue', 'value' => $this->formatMoney($totalOverdue), 'tone' => 'rose'],
                ['label' => 'Total Purchase', 'value' => $this->formatMoney($totalBills), 'tone' => 'amber'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'ref_no', 'label' => 'PO / Bill No.'],
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'tx_type', 'label' => 'Transaction'],
                ['key' => 'payment_type', 'label' => 'Payment Type'],
                ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Balance Due', 'align' => 'right'],
                ['key' => 'due_date', 'label' => 'Due Date'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildAllTransactionsReport(?string $dateFrom, ?string $dateTo, string $section, ?array $filterUserIds = null, string $firm = ''): array
    {
        $entries = collect();

        foreach ($this->fetchSalesDocs($dateFrom, $dateTo, $filterUserIds, $firm) as $s) {
            $entries->push([
                'sort_ts'     => $s['sort_ts'],
                'date'        => $s['date'],
                'ref_no'      => $s['ref_no'],
                'party_name'  => $s['party_name'],
                'tx_type'     => 'Sale',
                'total'       => $this->formatMoney($s['total']),
                'settled'     => $this->formatMoney($s['paid']),
                'balance'     => $this->formatMoney($s['balance']),
                'status'      => $s['status'],
                'status_tone' => $s['status_tone'],
                'url'         => $s['url'],
                'pdf_url'     => $s['pdf_url'] ?? null,
            ]);
        }

        $challans = Quotation::with(['lead'])
            ->where('doc_type', 'challan')
            ->when($dateFrom, fn ($q) => $q->whereDate('quotation_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('quotation_date', '<=', $dateTo))
            ->get();

        foreach ($challans as $dc) {
            $entries->push([
                'sort_ts'     => optional($dc->quotation_date ?? $dc->created_at)->timestamp ?? 0,
                'date'        => $dc->quotation_date ? Carbon::parse($dc->quotation_date)->format('d/m/Y') : '—',
                'ref_no'      => $dc->display_no ?: ($dc->quotation_no ?: ('DC-' . $dc->id)),
                'party_name'  => $dc->lead?->company_name ?: ($dc->lead?->customer_name ?? 'Customer'),
                'tx_type'     => 'Delivery Challan',
                'total'       => $this->formatMoney((float) $dc->total),
                'settled'     => $this->formatMoney(0),
                'balance'     => $this->formatMoney(0),
                'status'      => ucfirst($dc->status),
                'status_tone' => 'blue',
                'url'         => route('quotations.show', $dc),
            ]);
        }

        foreach ($this->fetchPurchaseDocs($dateFrom, $dateTo, $filterUserIds, $firm) as $p) {
            $entries->push([
                'sort_ts'     => $p['sort_ts'],
                'date'        => $p['date'],
                'ref_no'      => $p['ref_no'],
                'party_name'  => $p['party_name'],
                'tx_type'     => 'Purchase Order',
                'total'       => $this->formatMoney($p['total']),
                'settled'     => $this->formatMoney($p['paid']),
                'balance'     => $this->formatMoney($p['balance']),
                'status'      => $p['status'],
                'status_tone' => $p['status_tone'],
                'url'         => $p['url'],
                'pdf_url'     => $p['pdf_url'] ?? null,
            ]);
        }

        $vendorPays = VendorPayment::with(['supplier'])
            ->when($dateFrom, fn ($q) => $q->whereDate('payment_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('payment_date', '<=', $dateTo))
            ->get();

        foreach ($vendorPays as $vp) {
            $amt = (float) $vp->amount;
            $entries->push([
                'sort_ts'     => optional($vp->payment_date ?? $vp->created_at)->timestamp ?? 0,
                'date'        => optional($vp->payment_date)->format('d/m/Y') ?? '—',
                'ref_no'      => $this->formatVendorPaymentRef($vp),
                'party_name'  => $vp->supplier?->company_name ?: ($vp->supplier?->name ?? 'Supplier'),
                'tx_type'     => 'Payment-Out',
                'total'       => $this->formatMoney($amt),
                'settled'     => $this->formatMoney($amt),
                'balance'     => $this->formatMoney(0),
                'status'      => 'Paid',
                'status_tone' => 'emerald',
                'url'         => $vp->supplier_id ? route('finance.payables.supplier', $vp->supplier_id) : null,
            ]);
        }

        $sorted = $entries->sortByDesc('sort_ts')->values();

        return [
            'kpis' => [
                ['label' => $section === 'day_book' ? 'Day Book Entries' : 'Total Transactions', 'value' => number_format($sorted->count()), 'tone' => 'slate'],
                ['label' => 'Sales & Challans', 'value' => number_format($sorted->whereIn('tx_type', ['Sale', 'Delivery Challan'])->count()), 'tone' => 'emerald'],
                ['label' => 'Purchase Orders', 'value' => number_format($sorted->where('tx_type', 'Purchase Order')->count()), 'tone' => 'amber'],
                ['label' => 'Payments-Out', 'value' => number_format($vendorPays->count()), 'tone' => 'blue'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'ref_no', 'label' => 'Ref No.'],
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'tx_type', 'label' => 'Type'],
                ['key' => 'total', 'label' => 'Total', 'align' => 'right'],
                ['key' => 'settled', 'label' => 'Received / Paid', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Balance', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center'],
            ],
            'rows' => $sorted->all(),
        ];
    }

    protected function buildProfitLossReport(?string $dateFrom, ?string $dateTo): array
    {
        $sales = (float) $this->fetchSalesDocs($dateFrom, $dateTo)->sum('total');
        $purchases = (float) $this->fetchPurchaseDocs($dateFrom, $dateTo)->sum('total');
        $pettyExpenses = (float) PettyCashTransaction::where('transaction_type', 'direct_expense')
            ->when($dateFrom, fn ($q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('transaction_date', '<=', $dateTo))
            ->sum('amount');
        $netProfit = $sales - $purchases - $pettyExpenses;

        return [
            'kpis' => [
                ['label' => 'Total Sales Revenue', 'value' => $this->formatMoney($sales), 'tone' => 'emerald'],
                ['label' => 'Total Purchases', 'value' => $this->formatMoney($purchases), 'tone' => 'amber'],
                ['label' => 'Direct Expenses', 'value' => $this->formatMoney($pettyExpenses), 'tone' => 'rose'],
                ['label' => 'Net Profit / (Loss)', 'value' => $this->formatMoney($netProfit), 'tone' => $netProfit >= 0 ? 'blue' : 'rose'],
            ],
            'columns' => [
                ['key' => 'particulars', 'label' => 'Particulars'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Impact', 'align' => 'center'],
            ],
            'rows' => [
                ['particulars' => 'Sales Invoices (Gross)', 'category' => 'Income', 'amount' => $this->formatMoney($sales), 'status' => 'Credit (+)', 'status_tone' => 'emerald', 'url' => null],
                ['particulars' => 'Purchase Orders & Bills', 'category' => 'Direct Cost', 'amount' => $this->formatMoney($purchases), 'status' => 'Debit (-)', 'status_tone' => 'rose', 'url' => null],
                ['particulars' => 'Petty Cash Expenses', 'category' => 'Operating Expense', 'amount' => $this->formatMoney($pettyExpenses), 'status' => 'Debit (-)', 'status_tone' => 'amber', 'url' => null],
                ['particulars' => 'Net Profit / Loss', 'category' => 'Summary', 'amount' => $this->formatMoney($netProfit), 'status' => $netProfit >= 0 ? 'Profit' : 'Loss', 'status_tone' => $netProfit >= 0 ? 'emerald' : 'rose', 'url' => null],
            ],
        ];
    }

    protected function buildBillWiseProfitReport(?string $dateFrom, ?string $dateTo): array
    {
        $sales = $this->fetchSalesDocs($dateFrom, $dateTo);
        $totalRev = 0.0;
        $totalCost = 0.0;
        $rows = [];

        foreach ($sales as $s) {
            $rev = (float) $s['total'];
            $cost = (float) $s['items']->sum(fn ($it) => (float) ($it->product?->cost_price ?? 0) * (float) $it->qty);
            $profit = $rev - $cost;
            $totalRev += $rev;
            $totalCost += $cost;

            $rows[] = [
                'date'        => $s['date'],
                'ref_no'      => $s['ref_no'],
                'party_name'  => $s['party_name'],
                'revenue'     => $this->formatMoney($rev),
                'cost'        => $this->formatMoney($cost),
                'profit'      => $this->formatMoney($profit),
                'status'      => $profit >= 0 ? 'Profit' : 'Loss',
                'status_tone' => $profit >= 0 ? 'emerald' : 'rose',
                'url'         => $s['url'],
            ];
        }

        return [
            'kpis' => [
                ['label' => 'Bills Analyzed', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => 'Total Billed', 'value' => $this->formatMoney($totalRev), 'tone' => 'blue'],
                ['label' => 'Est. Material Cost', 'value' => $this->formatMoney($totalCost), 'tone' => 'amber'],
                ['label' => 'Est. Gross Profit', 'value' => $this->formatMoney($totalRev - $totalCost), 'tone' => 'emerald'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'ref_no', 'label' => 'Invoice No'],
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'revenue', 'label' => 'Invoice Total', 'align' => 'right'],
                ['key' => 'cost', 'label' => 'Est. Cost', 'align' => 'right'],
                ['key' => 'profit', 'label' => 'Profit / Margin', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Result', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildSaleAgingReport(?string $dateFrom, ?string $dateTo): array
    {
        $sales = $this->fetchSalesDocs($dateFrom, $dateTo);
        $b0_30 = 0.0;
        $b31_60 = 0.0;
        $b61_plus = 0.0;
        $rows = [];

        foreach ($sales as $s) {
            $balance = (float) $s['balance'];
            if ($balance <= 0.01) {
                continue;
            }
            $refDate = $s['due_obj'] ?? $s['date_obj'];
            $days = $refDate ? (int) max(0, Carbon::parse($refDate)->diffInDays(now(), false)) : 0;

            if ($days <= 30) {
                $bucket = '0–30 Days';
                $b0_30 += $balance;
                $tone = 'blue';
            } elseif ($days <= 60) {
                $bucket = '31–60 Days';
                $b31_60 += $balance;
                $tone = 'amber';
            } else {
                $bucket = '61+ Days';
                $b61_plus += $balance;
                $tone = 'rose';
            }

            $rows[] = [
                'date'        => $s['date'],
                'ref_no'      => $s['ref_no'],
                'party_name'  => $s['party_name'],
                'due_date'    => $s['due_date'],
                'days'        => $days . ' days',
                'balance'     => $this->formatMoney($balance),
                'status'      => $bucket,
                'status_tone' => $tone,
                'url'         => $s['url'],
            ];
        }

        return [
            'kpis' => [
                ['label' => 'Pending Invoices', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => '0–30 Days', 'value' => $this->formatMoney($b0_30), 'tone' => 'blue'],
                ['label' => '31–60 Days', 'value' => $this->formatMoney($b31_60), 'tone' => 'amber'],
                ['label' => '61+ Days Overdue', 'value' => $this->formatMoney($b61_plus), 'tone' => 'rose'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Invoice Date'],
                ['key' => 'ref_no', 'label' => 'Invoice No'],
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'due_date', 'label' => 'Due Date'],
                ['key' => 'days', 'label' => 'Age'],
                ['key' => 'balance', 'label' => 'Balance Due', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Bucket', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildCashFlowReport(?string $dateFrom, ?string $dateTo): array
    {
        $inflows = Payment::with(['invoice.quotation.lead', 'quotation.lead'])
            ->when($dateFrom, fn ($q) => $q->whereDate('paid_on', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('paid_on', '<=', $dateTo))
            ->get();
        $outflows = VendorPayment::with(['supplier'])
            ->when($dateFrom, fn ($q) => $q->whereDate('payment_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('payment_date', '<=', $dateTo))
            ->get();

        $totalIn = (float) $inflows->sum('amount');
        $totalOut = (float) $outflows->sum('amount');
        $rows = collect();

        foreach ($inflows as $in) {
            $lead = $in->getCustomerLead();
            $rows->push([
                'sort_ts'     => optional($in->paid_on)->timestamp ?? 0,
                'date'        => optional($in->paid_on)->format('d/m/Y') ?? '—',
                'ref_no'      => $in->receipt_no ?: ('REC-' . $in->id),
                'party_name'  => $lead?->company_name ?: ($lead?->customer_name ?? 'Customer'),
                'method'      => $in->formatted_method,
                'amount'      => $this->formatMoney((float) $in->amount),
                'status'      => 'Cash In (+)',
                'status_tone' => 'emerald',
                'url'         => $in->quotation_id ? route('quotations.show', $in->quotation_id) : null,
            ]);
        }

        foreach ($outflows as $out) {
            $rows->push([
                'sort_ts'     => optional($out->payment_date)->timestamp ?? 0,
                'date'        => optional($out->payment_date)->format('d/m/Y') ?? '—',
                'ref_no'      => $this->formatVendorPaymentRef($out),
                'party_name'  => $out->supplier?->company_name ?: ($out->supplier?->name ?? 'Supplier'),
                'method'      => VendorPayment::paymentMethodLabel($out->payment_method),
                'amount'      => $this->formatMoney((float) $out->amount),
                'status'      => 'Cash Out (-)',
                'status_tone' => 'rose',
                'url'         => $out->supplier_id ? route('finance.payables.supplier', $out->supplier_id) : null,
            ]);
        }

        return [
            'kpis' => [
                ['label' => 'Total Cash In', 'value' => $this->formatMoney($totalIn), 'tone' => 'emerald'],
                ['label' => 'Total Cash Out', 'value' => $this->formatMoney($totalOut), 'tone' => 'rose'],
                ['label' => 'Net Cash Flow', 'value' => $this->formatMoney($totalIn - $totalOut), 'tone' => 'blue'],
                ['label' => 'Cash Entries', 'value' => number_format($rows->count()), 'tone' => 'slate'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'ref_no', 'label' => 'Reference'],
                ['key' => 'party_name', 'label' => 'Party'],
                ['key' => 'method', 'label' => 'Mode'],
                ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Flow', 'align' => 'center'],
            ],
            'rows' => $rows->sortByDesc('sort_ts')->values()->all(),
        ];
    }

    protected function buildTrialBalanceReport(): array
    {
        $salesDocs = $this->fetchSalesDocs(null, null);
        $purchDocs = $this->fetchPurchaseDocs(null, null);

        $sales = (float) $salesDocs->sum('total');
        $received = (float) $salesDocs->sum('paid');
        $purchases = (float) $purchDocs->sum('total');
        $paidOut = (float) VendorPayment::sum('amount');
        $receivable = max(0.0, $sales - $received);
        $payable = max(0.0, $purchases - $paidOut);

        return [
            'kpis' => [
                ['label' => 'Accounts Receivable', 'value' => $this->formatMoney($receivable), 'tone' => 'blue'],
                ['label' => 'Accounts Payable', 'value' => $this->formatMoney($payable), 'tone' => 'rose'],
                ['label' => 'Total Sales Credit', 'value' => $this->formatMoney($sales), 'tone' => 'emerald'],
                ['label' => 'Total Purchase Debit', 'value' => $this->formatMoney($purchases), 'tone' => 'amber'],
            ],
            'columns' => [
                ['key' => 'account', 'label' => 'Ledger Account'],
                ['key' => 'group', 'label' => 'Group'],
                ['key' => 'debit', 'label' => 'Debit (₹)', 'align' => 'right'],
                ['key' => 'credit', 'label' => 'Credit (₹)', 'align' => 'right'],
            ],
            'rows' => [
                ['account' => 'Sundry Debtors (Receivables)', 'group' => 'Current Assets', 'debit' => $this->formatMoney($receivable), 'credit' => '—', 'url' => null],
                ['account' => 'Sundry Creditors (Payables)', 'group' => 'Current Liabilities', 'debit' => '—', 'credit' => $this->formatMoney($payable), 'url' => null],
                ['account' => 'Sales Account', 'group' => 'Direct Income', 'debit' => '—', 'credit' => $this->formatMoney($sales), 'url' => null],
                ['account' => 'Purchase Account', 'group' => 'Direct Expenses', 'debit' => $this->formatMoney($purchases), 'credit' => '—', 'url' => null],
            ],
        ];
    }

    protected function buildBalanceSheetReport(): array
    {
        $salesDocs = $this->fetchSalesDocs(null, null);
        $purchDocs = $this->fetchPurchaseDocs(null, null);

        $receivables = (float) $salesDocs->sum('balance');
        $payables = max(0.0, (float) $purchDocs->sum('total') - (float) VendorPayment::sum('amount'));
        $stockValue = (float) Product::get()->sum(fn ($p) => (float) $p->stock_quantity * (float) $p->cost_price);
        $cashNet = (float) Payment::sum('amount') - (float) VendorPayment::sum('amount');
        $totalAssets = $receivables + $stockValue + max(0.0, $cashNet);

        return [
            'kpis' => [
                ['label' => 'Total Assets', 'value' => $this->formatMoney($totalAssets), 'tone' => 'emerald'],
                ['label' => 'Inventory Value', 'value' => $this->formatMoney($stockValue), 'tone' => 'blue'],
                ['label' => 'Receivables', 'value' => $this->formatMoney($receivables), 'tone' => 'slate'],
                ['label' => 'Payables (Liability)', 'value' => $this->formatMoney($payables), 'tone' => 'rose'],
            ],
            'columns' => [
                ['key' => 'head', 'label' => 'Balance Sheet Head'],
                ['key' => 'side', 'label' => 'Classification'],
                ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
            ],
            'rows' => [
                ['head' => 'Closing Inventory Valuation', 'side' => 'Asset', 'amount' => $this->formatMoney($stockValue), 'url' => null],
                ['head' => 'Accounts Receivable (Customers)', 'side' => 'Asset', 'amount' => $this->formatMoney($receivables), 'url' => null],
                ['head' => 'Net Cash & Bank', 'side' => 'Asset', 'amount' => $this->formatMoney($cashNet), 'url' => null],
                ['head' => 'Accounts Payable (Suppliers)', 'side' => 'Liability', 'amount' => $this->formatMoney($payables), 'url' => null],
            ],
        ];
    }

    protected function buildPartyReport(string $section, ?string $dateFrom, ?string $dateTo): array
    {
        $leads = Lead::with(['quotations'])->get();
        $suppliers = Supplier::with(['purchaseOrders'])->get();
        $vendorPaysBySupplier = VendorPayment::all()->groupBy('supplier_id');

        $rows = [];
        $totalReceivable = 0.0;
        $totalPayable = 0.0;

        foreach ($leads as $lead) {
            $invoices = $lead->quotations->where('doc_type', 'invoice');
            if ($dateFrom) {
                $invoices = $invoices->filter(fn ($i) => $i->quotation_date && Carbon::parse($i->quotation_date)->format('Y-m-d') >= $dateFrom);
            }
            if ($dateTo) {
                $invoices = $invoices->filter(fn ($i) => $i->quotation_date && Carbon::parse($i->quotation_date)->format('Y-m-d') <= $dateTo);
            }
            $billed = (float) $invoices->sum('total');
            $paid = (float) Payment::whereIn('quotation_id', $invoices->pluck('id'))->sum('amount');
            $bal = max(0.0, $billed - $paid);
            $totalReceivable += $bal;

            $rows[] = [
                'party_name'  => $lead->company_name ?: $lead->customer_name,
                'group'       => 'Customer',
                'phone'       => $lead->phone ?? '—',
                'total_sale'  => $this->formatMoney($billed),
                'total_purch' => $this->formatMoney(0),
                'balance'     => $this->formatMoney($bal),
                'status'      => $bal > 0 ? 'Receivable' : 'Settled',
                'status_tone' => $bal > 0 ? 'blue' : 'emerald',
                'url'         => route('leads.show', $lead),
            ];
        }

        foreach ($suppliers as $sup) {
            $pos = $sup->purchaseOrders;
            if ($dateFrom) {
                $pos = $pos->filter(fn ($p) => $p->order_date && $p->order_date->format('Y-m-d') >= $dateFrom);
            }
            if ($dateTo) {
                $pos = $pos->filter(fn ($p) => $p->order_date && $p->order_date->format('Y-m-d') <= $dateTo);
            }
            $billed = (float) $pos->sum('total');
            $paid = (float) $vendorPaysBySupplier->get($sup->id, collect())->sum('amount');
            $bal = max(0.0, $billed - $paid);
            $totalPayable += $bal;

            $rows[] = [
                'party_name'  => $sup->company_name ?: $sup->name,
                'group'       => 'Supplier',
                'phone'       => $sup->phone ?? '—',
                'total_sale'  => $this->formatMoney(0),
                'total_purch' => $this->formatMoney($billed),
                'balance'     => $this->formatMoney($bal),
                'status'      => $bal > 0 ? 'Payable' : 'Settled',
                'status_tone' => $bal > 0 ? 'rose' : 'emerald',
                'url'         => route('finance.payables.supplier', $sup),
            ];
        }

        return [
            'kpis' => [
                ['label' => 'Total Parties', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => 'Customers', 'value' => number_format($leads->count()), 'tone' => 'blue'],
                ['label' => 'Suppliers', 'value' => number_format($suppliers->count()), 'tone' => 'amber'],
                ['label' => 'Net Receivable / Payable', 'value' => $this->formatMoney($totalReceivable - $totalPayable), 'tone' => 'emerald'],
            ],
            'columns' => [
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'group', 'label' => 'Party Group'],
                ['key' => 'phone', 'label' => 'Phone'],
                ['key' => 'total_sale', 'label' => 'Sale Amount', 'align' => 'right'],
                ['key' => 'total_purch', 'label' => 'Purchase Amount', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Balance', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildPartyByItemReport(?string $dateFrom, ?string $dateTo): array
    {
        $quotations = Quotation::with(['lead', 'items.product'])
            ->whereIn('doc_type', ['invoice', 'challan'])
            ->when($dateFrom, fn ($q) => $q->whereDate('quotation_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('quotation_date', '<=', $dateTo))
            ->get();

        $grouped = [];
        foreach ($quotations as $qt) {
            $party = $qt->lead?->company_name ?: ($qt->lead?->customer_name ?? 'Customer');
            foreach ($qt->items as $item) {
                $itemName = $item->product?->name ?: ($item->description ?: 'Item');
                $key = $party . '::' . $itemName;
                if (!isset($grouped[$key])) {
                    $grouped[$key] = ['party_name' => $party, 'item_name' => $itemName, 'qty' => 0, 'amount' => 0.0];
                }
                $grouped[$key]['qty'] += (float) $item->qty;
                $grouped[$key]['amount'] += (float) $item->total;
            }
        }

        $rows = array_map(fn ($r) => [
            'party_name' => $r['party_name'],
            'item_name'  => $r['item_name'],
            'qty'        => number_format($r['qty'], 0),
            'amount'     => $this->formatMoney($r['amount']),
            'url'        => null,
        ], array_values($grouped));

        return [
            'kpis' => [
                ['label' => 'Party–Item Pairs', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => 'Documents Scanned', 'value' => number_format($quotations->count()), 'tone' => 'blue'],
                ['label' => 'Total Quantity', 'value' => number_format(collect($grouped)->sum('qty')), 'tone' => 'amber'],
                ['label' => 'Total Value', 'value' => $this->formatMoney(collect($grouped)->sum('amount')), 'tone' => 'emerald'],
            ],
            'columns' => [
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'item_name', 'label' => 'Item Name'],
                ['key' => 'qty', 'label' => 'Qty', 'align' => 'right'],
                ['key' => 'amount', 'label' => 'Total Amount', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildGstReport(string $direction, ?string $dateFrom, ?string $dateTo): array
    {
        $rows = [];
        $totalTaxable = 0.0;
        $totalTax = 0.0;
        $totalGross = 0.0;

        if ($direction === 'outward') {
            $docs = $this->fetchSalesDocs($dateFrom, $dateTo);
            foreach ($docs as $d) {
                $sub = (float) $d['subtotal'];
                $tax = (float) $d['tax_amount'];
                $tot = (float) $d['total'];
                $totalTaxable += $sub;
                $totalTax += $tax;
                $totalGross += $tot;

                $rows[] = [
                    'date'       => $d['date'],
                    'ref_no'     => $d['ref_no'],
                    'party_name' => $d['party_name'],
                    'taxable'    => $this->formatMoney($sub),
                    'cgst'       => $this->formatMoney($tax / 2),
                    'sgst'       => $this->formatMoney($tax / 2),
                    'igst'       => $this->formatMoney(0),
                    'total'      => $this->formatMoney($tot),
                    'url'        => $d['url'],
                ];
            }
        } else {
            $docs = $this->fetchPurchaseDocs($dateFrom, $dateTo);
            foreach ($docs as $d) {
                $sub = (float) $d['subtotal'];
                $tax = (float) $d['tax_amount'];
                $tot = (float) $d['total'];
                $totalTaxable += $sub;
                $totalTax += $tax;
                $totalGross += $tot;

                $rows[] = [
                    'date'       => $d['date'],
                    'ref_no'     => $d['ref_no'],
                    'party_name' => $d['party_name'],
                    'taxable'    => $this->formatMoney($sub),
                    'cgst'       => $this->formatMoney($d['cgst']),
                    'sgst'       => $this->formatMoney($d['sgst']),
                    'igst'       => $this->formatMoney($d['igst']),
                    'total'      => $this->formatMoney($tot),
                    'url'        => $d['url'],
                ];
            }
        }

        return [
            'kpis' => [
                ['label' => 'Documents', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => 'Taxable Value', 'value' => $this->formatMoney($totalTaxable), 'tone' => 'blue'],
                ['label' => 'Total GST', 'value' => $this->formatMoney($totalTax), 'tone' => 'amber'],
                ['label' => 'Gross Value', 'value' => $this->formatMoney($totalGross), 'tone' => 'emerald'],
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'ref_no', 'label' => 'Invoice / PO No'],
                ['key' => 'party_name', 'label' => 'Party Name'],
                ['key' => 'taxable', 'label' => 'Taxable', 'align' => 'right'],
                ['key' => 'cgst', 'label' => 'CGST', 'align' => 'right'],
                ['key' => 'sgst', 'label' => 'SGST', 'align' => 'right'],
                ['key' => 'igst', 'label' => 'IGST', 'align' => 'right'],
                ['key' => 'total', 'label' => 'Total', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildGstSummaryReport(string $section, ?string $dateFrom, ?string $dateTo): array
    {
        $outTax = (float) $this->fetchSalesDocs($dateFrom, $dateTo)->sum('tax_amount');
        $inTax = (float) $this->fetchPurchaseDocs($dateFrom, $dateTo)->sum('tax_amount');
        $netGst = $outTax - $inTax;

        return [
            'kpis' => [
                ['label' => 'Return Form', 'value' => strtoupper($section), 'tone' => 'slate'],
                ['label' => 'Output GST (Sales)', 'value' => $this->formatMoney($outTax), 'tone' => 'blue'],
                ['label' => 'Input Tax Credit (ITC)', 'value' => $this->formatMoney($inTax), 'tone' => 'emerald'],
                ['label' => 'Net GST Payable', 'value' => $this->formatMoney($netGst), 'tone' => $netGst > 0 ? 'rose' : 'emerald'],
            ],
            'columns' => [
                ['key' => 'particulars', 'label' => 'GST Return Component'],
                ['key' => 'tax_amount', 'label' => 'Tax Amount', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Classification', 'align' => 'center'],
            ],
            'rows' => [
                ['particulars' => 'Outward Taxable Supplies (Output GST)', 'tax_amount' => $this->formatMoney($outTax), 'status' => 'Liability', 'status_tone' => 'amber', 'url' => null],
                ['particulars' => 'Eligible Input Tax Credit (Inward Purchases)', 'tax_amount' => $this->formatMoney($inTax), 'status' => 'ITC Credit', 'status_tone' => 'emerald', 'url' => null],
                ['particulars' => 'Net GST Payable / (Credit Carryforward)', 'tax_amount' => $this->formatMoney($netGst), 'status' => $netGst > 0 ? 'Payable' : 'ITC Surplus', 'status_tone' => $netGst > 0 ? 'rose' : 'emerald', 'url' => null],
            ],
        ];
    }

    protected function buildHsnSacReport(string $section, ?string $dateFrom, ?string $dateTo): array
    {
        $sales = $this->fetchSalesDocs($dateFrom, $dateTo);

        $buckets = [];
        foreach ($sales as $s) {
            foreach ($s['items'] as $item) {
                $code = $item->product?->hsn_code ?: ($section === 'sac_report' ? '998529' : '852580');
                $desc = $item->product?->name ?: ($item->description ?: 'Item');
                if (!isset($buckets[$code])) {
                    $buckets[$code] = ['code' => $code, 'desc' => $desc, 'qty' => 0, 'total' => 0.0];
                }
                $buckets[$code]['qty'] += (float) $item->qty;
                $buckets[$code]['total'] += (float) $item->total;
            }
        }

        $rows = array_map(fn ($b) => [
            'code'  => $b['code'],
            'desc'  => $b['desc'],
            'qty'   => number_format($b['qty'], 0),
            'total' => $this->formatMoney($b['total']),
            'url'   => null,
        ], array_values($buckets));

        return [
            'kpis' => [
                ['label' => $section === 'sac_report' ? 'SAC Codes' : 'HSN Codes', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => 'Invoices Included', 'value' => number_format($sales->count()), 'tone' => 'blue'],
                ['label' => 'Total Quantity', 'value' => number_format(collect($buckets)->sum('qty')), 'tone' => 'amber'],
                ['label' => 'Total Value', 'value' => $this->formatMoney(collect($buckets)->sum('total')), 'tone' => 'emerald'],
            ],
            'columns' => [
                ['key' => 'code', 'label' => $section === 'sac_report' ? 'SAC Code' : 'HSN Code'],
                ['key' => 'desc', 'label' => 'Description'],
                ['key' => 'qty', 'label' => 'Total Qty', 'align' => 'right'],
                ['key' => 'total', 'label' => 'Total Value', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildStockSummaryReport(): array
    {
        $products = Product::orderBy('name')->get();
        $totalVal = (float) $products->sum(fn ($p) => (float) $p->stock_quantity * (float) $p->cost_price);
        $lowStock = $products->filter(fn ($p) => $p->stock_quantity <= ($p->min_stock_alert ?? 5))->count();

        $rows = $products->map(function (Product $p) {
            $val = (float) $p->stock_quantity * (float) $p->cost_price;
            $isLow = $p->stock_quantity <= ($p->min_stock_alert ?? 5);
            return [
                'sku'         => $p->sku ?: '—',
                'name'        => $p->name,
                'category'    => $p->category ?? 'General',
                'qty'         => number_format((float) $p->stock_quantity, 0),
                'cost'        => $this->formatMoney((float) $p->cost_price),
                'valuation'   => $this->formatMoney($val),
                'status'      => $isLow ? 'Low Stock' : 'In Stock',
                'status_tone' => $isLow ? 'rose' : 'emerald',
                'url'         => null,
            ];
        })->all();

        return [
            'kpis' => [
                ['label' => 'Total SKUs', 'value' => number_format($products->count()), 'tone' => 'slate'],
                ['label' => 'Total Units', 'value' => number_format($products->sum('stock_quantity')), 'tone' => 'blue'],
                ['label' => 'Low Stock Items', 'value' => number_format($lowStock), 'tone' => 'rose'],
                ['label' => 'Stock Valuation', 'value' => $this->formatMoney($totalVal), 'tone' => 'emerald'],
            ],
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU'],
                ['key' => 'name', 'label' => 'Item Name'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'qty', 'label' => 'Stock Qty', 'align' => 'right'],
                ['key' => 'cost', 'label' => 'Unit Cost', 'align' => 'right'],
                ['key' => 'valuation', 'label' => 'Stock Value', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function buildItemSerialReport(): array
    {
        $serials = GoodsReceiptSerial::with(['product', 'goodsReceipt'])
            ->orderByDesc('id')
            ->get();

        if ($serials->isNotEmpty()) {
            $rows = $serials->map(fn ($s) => [
                'serial'      => $s->serial_number,
                'item'        => $s->product?->name ?? 'Product',
                'grn'         => $s->goodsReceipt?->grn_number ?? '—',
                'date'        => optional($s->created_at)->format('d/m/Y') ?? '—',
                'status'      => ucfirst($s->status ?? 'in_stock'),
                'status_tone' => ($s->status ?? 'in_stock') === 'in_stock' ? 'emerald' : 'blue',
                'url'         => null,
            ])->all();

            return [
                'kpis' => [
                    ['label' => 'Tracked Serials', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                    ['label' => 'In Stock', 'value' => number_format($serials->where('status', 'in_stock')->count()), 'tone' => 'emerald'],
                    ['label' => 'Issued / Installed', 'value' => number_format($serials->where('status', '!=', 'in_stock')->count()), 'tone' => 'blue'],
                    ['label' => 'Distinct Products', 'value' => number_format($serials->pluck('product_id')->unique()->count()), 'tone' => 'amber'],
                ],
                'columns' => [
                    ['key' => 'serial', 'label' => 'Serial Number'],
                    ['key' => 'item', 'label' => 'Item Name'],
                    ['key' => 'grn', 'label' => 'GRN Ref'],
                    ['key' => 'date', 'label' => 'Recorded Date'],
                    ['key' => 'status', 'label' => 'Status', 'align' => 'center'],
                ],
                'rows' => $rows,
            ];
        }

        // Fallback to received GRN line items when individual serial rows haven't been scanned
        $grnItems = GoodsReceiptItem::with(['product', 'goodsReceipt'])
            ->orderByDesc('id')
            ->get();

        $rows = $grnItems->map(fn ($it) => [
            'serial'      => $it->product?->sku ?: ('GRN-ITEM-' . $it->id),
            'item'        => $it->product?->name ?? 'Product',
            'grn'         => $it->goodsReceipt?->grn_number ?? '—',
            'date'        => optional($it->goodsReceipt?->received_date ?? $it->created_at)->format('d/m/Y') ?? '—',
            'status'      => 'Qty: ' . number_format((float) $it->received_qty, 0),
            'status_tone' => 'emerald',
            'url'         => $it->goodsReceipt ? route('goods-receipts.show', $it->goodsReceipt) : null,
        ])->all();

        return [
            'kpis' => [
                ['label' => 'GRN Line Items', 'value' => number_format(count($rows)), 'tone' => 'slate'],
                ['label' => 'Total Received Qty', 'value' => number_format($grnItems->sum('received_qty')), 'tone' => 'emerald'],
                ['label' => 'Total GRNs', 'value' => number_format(GoodsReceipt::count()), 'tone' => 'blue'],
                ['label' => 'Distinct Products', 'value' => number_format($grnItems->pluck('product_id')->unique()->count()), 'tone' => 'amber'],
            ],
            'columns' => [
                ['key' => 'serial', 'label' => 'SKU / Item Ref'],
                ['key' => 'item', 'label' => 'Item Name'],
                ['key' => 'grn', 'label' => 'GRN Ref'],
                ['key' => 'date', 'label' => 'Received Date'],
                ['key' => 'status', 'label' => 'Qty / Status', 'align' => 'center'],
            ],
            'rows' => $rows,
        ];
    }

    protected function authorizeOffice(): void
    {
        $user = auth()->user();
        if (!$user || !$user->isOffice()) {
            abort(403, 'Unauthorized access to transaction reports.');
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
