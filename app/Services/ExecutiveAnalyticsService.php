<?php

namespace App\Services;

use App\Models\AmcContract;
use App\Models\EmployeeSalary;
use App\Models\InstallationJob;
use App\Models\Invoice;
use App\Models\JobCompletionReport;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Payroll;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectWorkerAttendance;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\ServiceTicket;
use App\Models\SiteSurvey;
use App\Models\User;
use App\Models\WagePayment;
use App\Models\WorkDay;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExecutiveAnalyticsService
{
    /**
     * Get complete executive overview for a specified date range.
     */
    public function getExecutiveOverview(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? Carbon::now()->startOfMonth();
        $endDate = $endDate ?? Carbon::now()->endOfMonth();

        return [
            'date_range'        => [
                'start' => $startDate->format('Y-m-d'),
                'end'   => $endDate->format('Y-m-d'),
                'label' => $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y'),
            ],
            'financials'        => $this->getFinancialMetrics($startDate, $endDate),
            'cost_profit'       => $this->getCostProfitAnalysis($startDate, $endDate),
            'amc'               => $this->getAmcMetrics($startDate, $endDate),
            'revenue_streams'   => $this->getRevenueStreamsBreakdown($startDate, $endDate),
            'monthly_trend'     => $this->getMonthlyFinancialsTrend(12),
            'lead_funnel'       => $this->getLeadFunnelMetrics($startDate, $endDate),
            'technicians'       => $this->getTechnicianScorecard($startDate, $endDate),
            'top_products'      => $this->getTopProductsByMargin(5),
            'rma_summary'       => $this->getRmaSummary($startDate, $endDate),
            'warehouse_stock'   => $this->getWarehouseStockMetrics(),
            'project_pnl'       => $this->getProjectProfitLossSummary(),
            'quotation_pipeline'=> $this->getQuotationPipelineSummary($startDate, $endDate),
        ];
    }

    /**
     * Current Warehouse / Storeroom inventory cost & retail value.
     */
    public function getWarehouseStockMetrics(): array
    {
        $row = Product::where('is_active', true)
            ->selectRaw('COUNT(*) as total_products, COALESCE(SUM(stock_quantity), 0) as total_units, COALESCE(SUM(stock_quantity * cost_price), 0) as stock_cost_value, COALESCE(SUM(stock_quantity * unit_price), 0) as stock_sale_value')
            ->first();

        $lowStockCount = Product::where('is_active', true)
            ->where('stock_quantity', '<=', 5)
            ->count();

        $stockCost = round((float) ($row->stock_cost_value ?? 0), 2);
        $stockSale = round((float) ($row->stock_sale_value ?? 0), 2);

        return [
            'total_products'           => (int) ($row->total_products ?? 0),
            'total_units_in_stock'     => (int) ($row->total_units ?? 0),
            'warehouse_stock_cost'     => $stockCost,
            'warehouse_stock_sale_value'=> $stockSale,
            'potential_stock_margin'   => round(max(0.0, $stockSale - $stockCost), 2),
            'low_stock_count'          => $lowStockCount,
        ];
    }

    /**
     * Project-level cost, worker spend, and profit/loss variance.
     */
    public function getProjectProfitLossSummary(): array
    {
        $projects = Project::with(['workDays.attendances'])
            ->orderByDesc('created_at')
            ->get();

        $rows = [];
        $totalBudget = 0.0;
        $totalActual = 0.0;
        $totalWorkerCost = 0.0;

        foreach ($projects as $proj) {
            $workerCost = 0.0;
            $cameras = 0;
            $cabling = 0.0;

            foreach ($proj->workDays as $wd) {
                $cameras += (int) ($wd->total_cameras_installed ?? 0);
                $cabling += (float) ($wd->total_cabling_metres ?? 0);
                foreach ($wd->attendances as $att) {
                    if ($att->approval_status === 'approved' || empty($att->approval_status)) {
                        $workerCost += (float) ($att->total_amount ?? $att->rate_applied ?? $att->daily_rate_snapshot ?? 0);
                    }
                }
            }

            $value = (float) ($proj->approved_value > 0 ? $proj->approved_value : ($proj->budget ?? 0));
            $actual = max((float) ($proj->actual_cost ?? 0), $workerCost);
            $pnl = round($value - $actual, 2);

            $totalBudget += $value;
            $totalActual += $actual;
            $totalWorkerCost += $workerCost;

            $rows[] = [
                'id'                => $proj->id,
                'project_code'      => $proj->project_code ?? ('PRJ #' . $proj->id),
                'title'             => $proj->title ?: ($proj->company_name ?: 'Project'),
                'company_name'      => $proj->company_name ?? '',
                'status'            => $proj->status ?? 'pending',
                'budget_value'      => round($value, 2),
                'worker_cost'       => round($workerCost, 2),
                'actual_cost'       => round($actual, 2),
                'profit_or_loss'    => $pnl,
                'is_over_budget'    => $value > 0 && $actual > $value,
                'cameras_installed' => $cameras,
                'cabling_metres'    => round($cabling, 2),
            ];
        }

        return [
            'projects'          => $rows,
            'total_count'       => count($rows),
            'total_budget_value'=> round($totalBudget, 2),
            'total_actual_cost' => round($totalActual, 2),
            'total_worker_cost' => round($totalWorkerCost, 2),
            'net_project_pnl'   => round($totalBudget - $totalActual, 2),
        ];
    }

    /**
     * Pipeline forecast: Accepted & Sent Quotations not yet converted to Tax Invoices.
     */
    public function getQuotationPipelineSummary(Carbon $startDate, Carbon $endDate): array
    {
        $accepted = Quotation::where('doc_type', 'quotation')
            ->where('status', 'accepted')
            ->get();

        $sent = Quotation::where('doc_type', 'quotation')
            ->where('status', 'sent')
            ->get();

        return [
            'accepted_count' => $accepted->count(),
            'accepted_total' => round((float) $accepted->sum('total'), 2),
            'sent_count'     => $sent->count(),
            'sent_total'     => round((float) $sent->sum('total'), 2),
            'pipeline_total' => round((float) $accepted->sum('total') + (float) $sent->sum('total'), 2),
        ];
    }

    /**
     * Fetch billable Quotation documents (Tax Invoices or paid Delivery Challans)
     * that are not already duplicated by a row in the legacy invoices table.
     */
    protected function getBillableQuotationsForPeriod(Carbon $startDate, Carbon $endDate, array $excludeQuotationIds = [])
    {
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        return Quotation::with(['items.product', 'lead', 'payments'])
            ->where(function ($q) {
                $q->where('doc_type', 'invoice')
                  ->orWhere(function ($cq) {
                      $cq->where('doc_type', 'challan')
                         ->where(function ($sub) {
                             $sub->where('status', 'paid')
                                 ->orWhereHas('payments');
                         });
                  });
            })
            ->when(!empty($excludeQuotationIds), fn ($q) => $q->whereNotIn('id', $excludeQuotationIds))
            ->where(function ($q) use ($startStr, $endStr, $startDate, $endDate) {
                $q->whereBetween('quotation_date', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startDate, $endDate) {
                      $sub->whereNull('quotation_date')
                          ->whereBetween('created_at', [$startDate, $endDate]);
                  });
            })
            ->get();
    }

    /**
     * Compute hardware COGS for a single Quotation (with 55% fallback when cost_price is missing).
     */
    protected function calculateQuotationCogs(Quotation $quotation, float $subtotal): float
    {
        $cogs = 0.0;
        if ($quotation->relationLoaded('items') && $quotation->items->isNotEmpty()) {
            foreach ($quotation->items as $item) {
                $costPrice = (float) ($item->product?->cost_price ?? 0);
                if ($costPrice <= 0) {
                    $costPrice = (float) $item->unit_price * 0.55;
                }
                $cogs += (float) $item->quantity * $costPrice;
            }
        }
        if ($cogs <= 0 && $subtotal > 0) {
            $cogs = round($subtotal * 0.55, 2);
        }

        return round($cogs, 2);
    }

    /**
     * Automatically calculate Daily Worker / Site Labor Costs for a given timeframe.
     */
    public function calculateWorkerCostsForPeriod(Carbon $startDate, Carbon $endDate): array
    {
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $attendances = ProjectWorkerAttendance::with(['worker', 'workDay.project'])
            ->where(function ($q) {
                $q->where('approval_status', 'approved')
                  ->orWhereNull('approval_status');
            })
            ->whereHas('workDay', function ($q) use ($startStr, $endStr) {
                $q->whereNull('deleted_at')
                  ->whereBetween('work_date', [$startStr, $endStr]);
            })
            ->get();

        $wagePayments = WagePayment::with('worker')
            ->whereBetween('payment_date', [$startStr, $endStr])
            ->get();

        $paidByWorker = [];
        foreach ($wagePayments as $wp) {
            $paidByWorker[$wp->worker_id] = ($paidByWorker[$wp->worker_id] ?? 0.0) + (float) $wp->amount;
        }

        $workerMap = [];
        $projectMap = [];
        $totalEarned = 0.0;
        $totalCabling = 0.0;
        $totalCameras = 0;

        foreach ($attendances as $att) {
            $wId = (int) $att->worker_id;
            $w = $att->worker;
            $earned = (float) ($att->total_amount ?? 0);
            if ($earned <= 0) {
                $earned = (float) ($att->rate_applied ?? $att->daily_rate_snapshot ?? $w?->daily_rate ?? 0);
            }

            $totalEarned += $earned;
            $totalCabling += (float) ($att->cabling_metres ?? 0);
            $totalCameras += (int) ($att->cameras_installed ?? 0);

            if (!isset($workerMap[$wId])) {
                $workerMap[$wId] = [
                    'worker_id'         => $wId,
                    'name'              => $w?->name ?? 'Worker #' . $wId,
                    'designation'       => $w?->designation ?? 'Field Worker',
                    'daily_rate'        => (float) ($w?->daily_rate ?? $att->daily_rate_snapshot ?? 0),
                    'shifts_count'      => 0,
                    'cabling_metres'    => 0.0,
                    'cameras_installed' => 0,
                    'earned_amount'     => 0.0,
                    'paid_amount'       => round($paidByWorker[$wId] ?? 0.0, 2),
                    'pending_amount'    => 0.0,
                ];
            }

            $workerMap[$wId]['shifts_count']++;
            $workerMap[$wId]['cabling_metres'] += (float) ($att->cabling_metres ?? 0);
            $workerMap[$wId]['cameras_installed'] += (int) ($att->cameras_installed ?? 0);
            $workerMap[$wId]['earned_amount'] += $earned;

            $project = $att->workDay?->project;
            if ($project) {
                $pId = (int) $project->id;
                if (!isset($projectMap[$pId])) {
                    $projectMap[$pId] = [
                        'project_id'   => $pId,
                        'project_code' => $project->project_code ?? ('PRJ #' . $pId),
                        'shifts_count' => 0,
                        'total_cost'   => 0.0,
                    ];
                }
                $projectMap[$pId]['shifts_count']++;
                $projectMap[$pId]['total_cost'] += $earned;
            }
        }

        // Include any workers who received wage payments in this period even without new attendances
        foreach ($wagePayments as $wp) {
            $wId = (int) $wp->worker_id;
            if (!isset($workerMap[$wId])) {
                $w = $wp->worker;
                $workerMap[$wId] = [
                    'worker_id'         => $wId,
                    'name'              => $w?->name ?? 'Worker #' . $wId,
                    'designation'       => $w?->designation ?? 'Field Worker',
                    'daily_rate'        => (float) ($w?->daily_rate ?? 0),
                    'shifts_count'      => 0,
                    'cabling_metres'    => 0.0,
                    'cameras_installed' => 0,
                    'earned_amount'     => 0.0,
                    'paid_amount'       => round($paidByWorker[$wId] ?? 0.0, 2),
                    'pending_amount'    => 0.0,
                ];
            }
        }

        foreach ($workerMap as &$row) {
            $row['earned_amount'] = round($row['earned_amount'], 2);
            $row['cabling_metres'] = round($row['cabling_metres'], 2);
            $row['pending_amount'] = round(max(0.0, $row['earned_amount'] - $row['paid_amount']), 2);
        }
        unset($row);

        $details = array_values($workerMap);
        usort($details, fn ($a, $b) => $b['earned_amount'] <=> $a['earned_amount']);

        $projectBreakdown = array_values($projectMap);
        usort($projectBreakdown, fn ($a, $b) => $b['total_cost'] <=> $a['total_cost']);

        $totalPaid = round((float) $wagePayments->sum('amount'), 2);
        $totalEarned = round($totalEarned, 2);

        return [
            'total_worker_cost'       => $totalEarned,
            'worker_paid_cost'        => $totalPaid,
            'worker_pending_cost'     => round(max(0.0, $totalEarned - $totalPaid), 2),
            'total_shifts'            => $attendances->count(),
            'active_workers_count'    => count($details),
            'total_workers_registered'=> Worker::where('is_active', true)->count(),
            'total_cabling_metres'    => round($totalCabling, 2),
            'total_cameras_installed' => $totalCameras,
            'cost_per_camera'         => $totalCameras > 0 ? round($totalEarned / $totalCameras, 2) : 0.0,
            'cost_per_metre'          => $totalCabling > 0 ? round($totalEarned / $totalCabling, 2) : 0.0,
            'details'                 => $details,
            'project_breakdown'       => $projectBreakdown,
        ];
    }

    /**
     * Financial profitability, gross margin, cashflow, without-tax profit, salary & worker cost deduction & receivables aging.
     */
    public function getFinancialMetrics(Carbon $startDate, Carbon $endDate): array
    {
        // 1. Invoices Revenue Breakdown (Legacy Invoices + Quotation Tax Invoices / Paid Challans)
        $invoices = Invoice::whereBetween('invoice_date', [$startDate, $endDate])->get();
        $excludeQuotationIds = $invoices->whereNotNull('quotation_id')->pluck('quotation_id')->all();
        $billableQuotations = $this->getBillableQuotationsForPeriod($startDate, $endDate, $excludeQuotationIds);

        $invoicedRevenueWithTax = (float) $invoices->sum('total') + (float) $billableQuotations->sum('total');
        $invoicedRevenueWithoutTax = (float) $invoices->sum('subtotal') + (float) $billableQuotations->sum('subtotal');
        $taxCollectedSales = (float) $invoices->sum('tax_amount') + (float) $billableQuotations->sum('tax_amount');

        // Fallback if subtotal was 0 in any legacy seed data
        if ($invoicedRevenueWithoutTax <= 0 && $invoicedRevenueWithTax > 0) {
            $invoicedRevenueWithoutTax = round($invoicedRevenueWithTax / 1.18, 2);
            $taxCollectedSales = round($invoicedRevenueWithTax - $invoicedRevenueWithoutTax, 2);
        }

        // 2. Payments Realized (Cash Inflow)
        $cashCollected = (float) Payment::whereBetween('paid_on', [$startDate, $endDate])->sum('amount');

        // 3. Product Buy Cost (Hardware COGS from Quotation Items for invoiced jobs)
        $quotationIds = $invoices->whereNotNull('quotation_id')->pluck('quotation_id');

        $invoiceCogs = (float) QuotationItem::whereIn('quotation_id', $quotationIds)
            ->join('products', 'quotation_items.product_id', '=', 'products.id')
            ->selectRaw('SUM(quotation_items.quantity * products.cost_price) as total_cogs')
            ->value('total_cogs') ?? 0.0;

        $quotationCogs = 0.0;
        foreach ($billableQuotations as $bq) {
            $sub = (float) ($bq->subtotal > 0 ? $bq->subtotal : round($bq->total / 1.18, 2));
            $quotationCogs += $this->calculateQuotationCogs($bq, $sub);
        }

        $cogs = round($invoiceCogs + $quotationCogs, 2);

        // If no products joined, estimate hardware cost as 55% of without-tax revenue
        if ($cogs <= 0 && $invoicedRevenueWithoutTax > 0) {
            $cogs = round($invoicedRevenueWithoutTax * 0.55, 2);
        }

        // 4. Gross Profit Without Tax = Invoiced Revenue Without Tax - Product Buy Cost
        $grossProfitWithoutTax = max(0, round($invoicedRevenueWithoutTax - $cogs, 2));
        $grossMarginPercent = $invoicedRevenueWithoutTax > 0
            ? round(($grossProfitWithoutTax / $invoicedRevenueWithoutTax) * 100, 1)
            : 0.0;

        // 5. Automatically Calculate Employee Salary & Daily Worker Costs for Period
        $salaryData = $this->calculateEmployeeSalariesForPeriod($startDate, $endDate);
        $totalEmployeeSalary = $salaryData['total_salary'];
        $salaryCreditedCost = $salaryData['salary_credited_cost'];

        $workerData = $this->calculateWorkerCostsForPeriod($startDate, $endDate);
        $workerCost = $workerData['total_worker_cost'];

        // 6. Procurement & Tax Paid on Purchase Orders
        $procurementData = $this->getProcurementAndTaxMetrics($startDate, $endDate);
        $taxPaidCost = $procurementData['po_tax_paid_cost'];
        $poProductBuyCost = $procurementData['po_product_buy_cost'];

        // 7. NET OPERATING PROFIT WITHOUT TAX = Gross Profit Without Tax - Employee Salaries - Worker Cost
        $netProfitWithoutTax = round($grossProfitWithoutTax - $totalEmployeeSalary - $workerCost, 2);
        $netMarginPercent = $invoicedRevenueWithoutTax > 0
            ? round(($netProfitWithoutTax / $invoicedRevenueWithoutTax) * 100, 1)
            : 0.0;

        // 8. Total Outstanding Receivables (Unpaid/partially paid Invoices + Quotation Tax Invoices)
        $allInvoices = Invoice::with('payments')->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->get();
        $totalReceivables = 0.0;
        $agingBuckets = [
            'current' => 0.0,
            '1_30'    => 0.0,
            '31_60'   => 0.0,
            '60_plus' => 0.0,
        ];

        $today = Carbon::today();
        foreach ($allInvoices as $inv) {
            /** @var \App\Models\Invoice $inv */
            $due = $inv->balanceDue();
            $totalReceivables += $due;

            if (!$inv->due_date || $inv->due_date->isFuture() || $inv->due_date->isToday()) {
                $agingBuckets['current'] += $due;
            } else {
                $daysOverdue = (int) $inv->due_date->diffInDays($today);
                if ($daysOverdue <= 30) {
                    $agingBuckets['1_30'] += $due;
                } elseif ($daysOverdue <= 60) {
                    $agingBuckets['31_60'] += $due;
                } else {
                    $agingBuckets['60_plus'] += $due;
                }
            }
        }

        $linkedQuotationIds = Invoice::whereNotNull('quotation_id')->pluck('quotation_id')->all();
        $openQuotationInvoices = Quotation::with('payments')
            ->where('doc_type', 'invoice')
            ->whereNotIn('id', $linkedQuotationIds)
            ->whereNotIn('status', ['paid', 'cancelled', 'rejected'])
            ->get();

        foreach ($openQuotationInvoices as $qInv) {
            $paid = (float) $qInv->payments->sum('amount');
            $due = max(0.0, round((float) $qInv->total - $paid, 2));
            if ($due <= 0.01) {
                continue;
            }
            $totalReceivables += $due;
            $baseDate = $qInv->quotation_date ? Carbon::parse($qInv->quotation_date) : $qInv->created_at;
            $dueDate = $baseDate ? $baseDate->copy()->addDays(45) : null;

            if (!$dueDate || $dueDate->isFuture() || $dueDate->isToday()) {
                $agingBuckets['current'] += $due;
            } else {
                $daysOverdue = (int) $dueDate->diffInDays($today);
                if ($daysOverdue <= 30) {
                    $agingBuckets['1_30'] += $due;
                } elseif ($daysOverdue <= 60) {
                    $agingBuckets['31_60'] += $due;
                } else {
                    $agingBuckets['60_plus'] += $due;
                }
            }
        }

        $legacyGrossProfit = max(0, $invoicedRevenueWithTax - $cogs);
        $legacyGrossMargin = $invoicedRevenueWithTax > 0 ? round(($legacyGrossProfit / $invoicedRevenueWithTax) * 100, 1) : 0.0;
        $warehouseStock = $this->getWarehouseStockMetrics();
        $poPending = (float) ($procurementData['po_amount_pending'] ?? 0);
        $roundedReceivables = round($totalReceivables, 2);

        return [
            // Backward-compatible keys
            'invoiced_revenue'          => $invoicedRevenueWithTax,
            'cogs'                      => $cogs,
            'gross_profit'              => $legacyGrossProfit,
            'gross_margin_percent'      => $legacyGrossMargin,
            'cash_collected'            => $cashCollected,
            'total_receivables'         => $roundedReceivables,
            'aging_buckets'             => $agingBuckets,

            // Core Pre-Tax & Cost-Profit Analysis Metrics
            'revenue_with_tax'          => $invoicedRevenueWithTax,
            'revenue_without_tax'       => $invoicedRevenueWithoutTax,
            'tax_collected_cost'        => $taxCollectedSales,
            'product_buy_cost'          => $cogs,
            'gross_profit_without_tax'  => $grossProfitWithoutTax,
            'gross_margin_without_tax_percent' => $grossMarginPercent,
            'salary_credited_cost'      => $salaryCreditedCost,
            'employee_salary_cost'      => $totalEmployeeSalary,
            'worker_cost'               => $workerCost,
            'worker_paid_cost'          => $workerData['worker_paid_cost'],
            'worker_pending_cost'       => $workerData['worker_pending_cost'],
            'worker_shifts_count'       => $workerData['total_shifts'],
            'total_staff_and_worker_cost'=> round($totalEmployeeSalary + $workerCost, 2),
            'net_profit_without_tax'    => $netProfitWithoutTax,
            'profit_or_loss_label'      => $netProfitWithoutTax >= 0 ? 'Profit' : 'Loss',
            'profit_or_loss_amount'     => abs($netProfitWithoutTax),
            'net_margin_percent'        => $netMarginPercent,
            'tax_paid_cost'             => $taxPaidCost,
            'itc_credit_available'      => (float) ($procurementData['itc_credit_available'] ?? 0),
            'po_product_buy_cost'       => $poProductBuyCost,
            'po_total_procurement_cost' => $procurementData['po_total_procurement_cost'],
            'po_amount_paid'            => (float) ($procurementData['po_amount_paid'] ?? 0),
            'po_amount_pending'         => $poPending,
            'net_cash_position'         => round($roundedReceivables - $poPending, 2),
            'warehouse_stock_cost'      => $warehouseStock['warehouse_stock_cost'],
            'warehouse_stock_sale_value'=> $warehouseStock['warehouse_stock_sale_value'],
            'warehouse_total_units'     => $warehouseStock['total_units_in_stock'],
            'salary_breakdown'          => $salaryData['role_breakdown'],
            'salary_details'            => $salaryData['details'],
            'worker_details'            => $workerData['details'],
        ];
    }

    /**
     * AMC metrics stub (zeroed out as module is removed).
     */
    public function getAmcMetrics(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'active_contracts' => 0,
            'arr'              => 0.0,
            'mrr'              => 0.0,
            'visits_scheduled' => 0,
            'visits_completed' => 0,
            'delivery_rate'    => 100.0,
        ];
    }

    /**
     * Split revenue across Project Installations, Hardware Catalog Sales, and Field Engineering Surveys.
     */
    public function getRevenueStreamsBreakdown(Carbon $startDate, Carbon $endDate): array
    {
        // 1. Projects / Installations (Invoices linked to InstallationJob or Projects, plus Quotation invoices/paid challans linked to a project/survey)
        $invoices = Invoice::whereBetween('invoice_date', [$startDate, $endDate])->get();
        $excludeQuotationIds = $invoices->whereNotNull('quotation_id')->pluck('quotation_id')->all();
        $billableQuotations = $this->getBillableQuotationsForPeriod($startDate, $endDate, $excludeQuotationIds);

        $projectRevenue = (float) $invoices->whereNotNull('installation_job_id')->sum('total');
        $hardwareRevenue = (float) $invoices->whereNull('installation_job_id')->sum('total');

        foreach ($billableQuotations as $bq) {
            if ($bq->doc_type === 'challan' || ($bq->pricing_mode ?? '') === 'total_only') {
                $projectRevenue += (float) $bq->total;
            } else {
                $hardwareRevenue += (float) $bq->total;
            }
        }

        // 3. Field Surveys & Engineering
        $surveysCount = SiteSurvey::whereBetween('created_at', [$startDate, $endDate])->count();
        $surveysRevenue = (float) ($surveysCount * 750.0);

        $totalStreams = $projectRevenue + $hardwareRevenue + $surveysRevenue;

        return [
            'projects' => $projectRevenue,
            'hardware' => $hardwareRevenue,
            'surveys'  => $surveysRevenue,
            'amc'      => 0.0,
            'service'  => 0.0,
            'total'    => $totalStreams,
            'percentages' => [
                'projects' => $totalStreams > 0 ? round(($projectRevenue / $totalStreams) * 100, 1) : 0,
                'hardware' => $totalStreams > 0 ? round(($hardwareRevenue / $totalStreams) * 100, 1) : 0,
                'surveys'  => $totalStreams > 0 ? round(($surveysRevenue / $totalStreams) * 100, 1) : 0,
                'amc'      => 0,
                'service'  => 0,
            ]
        ];
    }

    /**
     * 12-Month Financial Performance & Profitability Trend.
     */
    public function getMonthlyFinancialsTrend(int $monthsCount = 12): array
    {
        $months = collect(range($monthsCount - 1, 0))
            ->map(fn($offset) => Carbon::now()->subMonths($offset)->startOfMonth());

        $labels = [];
        $revenue = [];
        $revenueWithoutTax = [];
        $cogs = [];
        $salary = [];
        $workerCostArr = [];
        $profit = [];
        $collections = [];

        foreach ($months as $month) {
            $mStart = $month->copy()->startOfMonth();
            $mEnd = $month->copy()->endOfMonth();

            $labels[] = $month->format('M Y');

            $mInvoices = Invoice::whereBetween('invoice_date', [$mStart, $mEnd])->get();
            $mExcludeIds = $mInvoices->whereNotNull('quotation_id')->pluck('quotation_id')->all();
            $mQuotations = $this->getBillableQuotationsForPeriod($mStart, $mEnd, $mExcludeIds);

            $mRev = (float) $mInvoices->sum('total') + (float) $mQuotations->sum('total');
            $mSubtotal = (float) $mInvoices->sum('subtotal') + (float) $mQuotations->sum('subtotal');
            if ($mSubtotal <= 0 && $mRev > 0) {
                $mSubtotal = round($mRev / 1.18, 2);
            }

            $mCash = (float) Payment::whereBetween('paid_on', [$mStart, $mEnd])->sum('amount');
            $mCost = 0.0;
            foreach ($mQuotations as $mq) {
                $sub = (float) ($mq->subtotal > 0 ? $mq->subtotal : round($mq->total / 1.18, 2));
                $mCost += $this->calculateQuotationCogs($mq, $sub);
            }
            if ($mCost <= 0 && $mSubtotal > 0) {
                $mCost = round($mSubtotal * 0.55, 2);
            }

            // Auto calculate salary & worker cost for that month
            $mSalary = $this->calculateEmployeeSalariesForPeriod($mStart, $mEnd)['total_salary'];
            $mWorkerCost = $this->calculateWorkerCostsForPeriod($mStart, $mEnd)['total_worker_cost'];
            $mNetProfit = round($mSubtotal - $mCost - $mSalary - $mWorkerCost, 2);

            $revenue[] = round($mRev, 2);
            $revenueWithoutTax[] = round($mSubtotal, 2);
            $cogs[] = round($mCost, 2);
            $salary[] = $mSalary;
            $workerCostArr[] = $mWorkerCost;
            $profit[] = $mNetProfit;
            $collections[] = $mCash;
        }

        return [
            'labels'                 => $labels,
            'revenue'                => $revenue,
            'revenue_without_tax'    => $revenueWithoutTax,
            'cogs'                   => $cogs,
            'product_buy_cost'       => $cogs,
            'salary'                 => $salary,
            'salary_cost'            => $salary,
            'worker_cost'            => $workerCostArr,
            'profit'                 => $profit,
            'net_profit_without_tax' => $profit,
            'collections'            => $collections,
        ];
    }

    /**
     * Automatically Calculate Employee Salaries for any given timeframe.
     */
    public function calculateEmployeeSalariesForPeriod(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $daysCount = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);

        $employees = User::whereIn('role', ['admin', 'staff', 'technician'])
            ->with(['salaryStructure'])
            ->orderBy('name')
            ->get();

        // Only count manually recorded / generated Payroll entries in this period (no auto-deducted estimates)
        $payrollsInPeriod = Payroll::where(function ($q) use ($start, $end) {
                $q->whereBetween('period_start', [$start->toDateString(), $end->toDateString()])
                  ->orWhereBetween('period_end', [$start->toDateString(), $end->toDateString()]);
            })
            ->get();

        $paidPayrolls = $payrollsInPeriod->where('status', 'paid');
        $salaryCreditedCost = (float) $paidPayrolls->sum('net_salary');

        $totalRecordedSalary = 0.0;
        $roleBreakdown = [
            'admin'      => ['count' => 0, 'salary' => 0.0, 'credited' => 0.0],
            'staff'      => ['count' => 0, 'salary' => 0.0, 'credited' => 0.0],
            'technician' => ['count' => 0, 'salary' => 0.0, 'credited' => 0.0],
        ];

        $employeeDetails = [];

        foreach ($employees as $emp) {
            $role = in_array($emp->role, ['admin', 'staff', 'technician']) ? $emp->role : 'staff';
            $roleBreakdown[$role]['count']++;

            $empPayrolls = $payrollsInPeriod->where('user_id', $emp->id);
            $paidEmpPayrolls = $empPayrolls->where('status', 'paid');
            $isCredited = $paidEmpPayrolls->isNotEmpty();
            $creditedAmount = (float) $paidEmpPayrolls->sum('net_salary');
            $roleBreakdown[$role]['credited'] += $creditedAmount;

            $salaryStruct = $emp->salaryStructure;
            $computedCost = (float) $empPayrolls->sum('net_salary');

            $totalRecordedSalary += $computedCost;
            $roleBreakdown[$role]['salary'] += $computedCost;

            $employeeDetails[] = [
                'user_id'         => $emp->id,
                'name'            => $emp->name,
                'role'            => $emp->role,
                'has_structure'   => $salaryStruct && $salaryStruct->base_salary_monthly > 0,
                'monthly_base'    => (float) ($salaryStruct?->base_salary_monthly ?? 0),
                'computed_salary' => round($computedCost, 2),
                'credited_salary' => round($creditedAmount, 2),
                'is_credited'     => $isCredited,
            ];
        }

        $effectiveSalaryCost = max($totalRecordedSalary, $salaryCreditedCost);

        return [
            'total_salary'          => round($effectiveSalaryCost, 2),
            'salary_credited_cost'  => round($salaryCreditedCost, 2),
            'estimated_salary_cost' => round($totalRecordedSalary, 2),
            'employee_count'        => $employees->count(),
            'role_breakdown'        => $roleBreakdown,
            'details'               => $employeeDetails,
            'days_in_period'        => $daysCount,
        ];
    }

    /**
     * Get Procurement & Tax Reconciliations (Product Buy Cost on POs and Taxes).
     */
    public function getProcurementAndTaxMetrics(Carbon $startDate, Carbon $endDate): array
    {
        // 1. Purchase Orders (Procurement / Buying hardware from suppliers)
        $pos = PurchaseOrder::whereBetween('order_date', [$startDate, $endDate])->get();
        $poProductBuyCost = (float) $pos->sum('subtotal');
        $poTaxPaidCost    = (float) $pos->sum('tax_amount');
        $poShippingCost   = (float) $pos->sum('shipping_cost');
        $poTotalCost      = (float) $pos->sum('total');
        $poAmountPaid     = (float) $pos->sum('amount_paid');

        // 2. Sales Invoices (Tax billed to customers — Invoices + Quotation Tax Invoices / Paid Challans)
        $invoices = Invoice::whereBetween('invoice_date', [$startDate, $endDate])->get();
        $excludeQuotationIds = $invoices->whereNotNull('quotation_id')->pluck('quotation_id')->all();
        $billableQuotations = $this->getBillableQuotationsForPeriod($startDate, $endDate, $excludeQuotationIds);

        $salesTaxBilled   = (float) $invoices->sum('tax_amount') + (float) $billableQuotations->sum('tax_amount');
        $salesSubtotal    = (float) $invoices->sum('subtotal') + (float) $billableQuotations->sum('subtotal');
        $salesTotal       = (float) $invoices->sum('total') + (float) $billableQuotations->sum('total');

        if ($salesSubtotal <= 0 && $salesTotal > 0) {
            $salesSubtotal = round($salesTotal / 1.18, 2);
            $salesTaxBilled = round($salesTotal - $salesSubtotal, 2);
        }

        // 3. Invoiced Jobs COGS (Hardware purchase cost of items sold)
        $quotationIds = $invoices->whereNotNull('quotation_id')->pluck('quotation_id');
        $invoiceCogs = (float) QuotationItem::whereIn('quotation_id', $quotationIds)
            ->join('products', 'quotation_items.product_id', '=', 'products.id')
            ->selectRaw('SUM(quotation_items.quantity * products.cost_price) as total_cogs')
            ->value('total_cogs') ?? 0.0;

        $quotationCogs = 0.0;
        foreach ($billableQuotations as $bq) {
            $sub = (float) ($bq->subtotal > 0 ? $bq->subtotal : round($bq->total / 1.18, 2));
            $quotationCogs += $this->calculateQuotationCogs($bq, $sub);
        }

        $cogs = round($invoiceCogs + $quotationCogs, 2);
        if ($cogs <= 0 && $salesSubtotal > 0) {
            $cogs = round($salesSubtotal * 0.55, 2);
        }

        return [
            'product_buy_cost'          => $cogs,
            'po_count'                  => $pos->count(),
            'po_product_buy_cost'       => $poProductBuyCost,
            'po_tax_paid_cost'          => $poTaxPaidCost,
            'po_total_procurement_cost' => $poTotalCost,
            'po_amount_paid'            => $poAmountPaid,
            'po_amount_pending'         => round(max(0.0, $poTotalCost - $poAmountPaid), 2),
            'sales_tax_billed'          => $salesTaxBilled,
            'sales_subtotal'            => $salesSubtotal,
            'sales_total'               => $salesTotal,
            'net_tax_liability'         => max(0, $salesTaxBilled - $poTaxPaidCost),
            'itc_credit_available'      => round(max(0.0, $poTaxPaidCost - $salesTaxBilled), 2),
        ];
    }

    /**
     * Dedicated Deep-Dive Cost & Profit Analysis Ledger.
     */
    public function getCostProfitAnalysis(Carbon $startDate, Carbon $endDate): array
    {
        $financials = $this->getFinancialMetrics($startDate, $endDate);
        $salaryData = $this->calculateEmployeeSalariesForPeriod($startDate, $endDate);
        $workerData = $this->calculateWorkerCostsForPeriod($startDate, $endDate);
        $procurement = $this->getProcurementAndTaxMetrics($startDate, $endDate);

        // Recent Invoices in Range with Profit breakdown per invoice (Legacy Invoices + Quotation Tax Invoices / Paid Challans)
        $legacyInvoices = Invoice::with(['quotation.items.product', 'quotation.lead', 'installationJob'])
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->orderByDesc('invoice_date')
            ->get();

        $excludeQuotationIds = $legacyInvoices->whereNotNull('quotation_id')->pluck('quotation_id')->all();
        $billableQuotations = $this->getBillableQuotationsForPeriod($startDate, $endDate, $excludeQuotationIds);

        $mappedLegacy = $legacyInvoices->map(function ($inv) {
            $subtotal = (float) ($inv->subtotal > 0 ? $inv->subtotal : round($inv->total / 1.18, 2));
            $cogs = 0.0;
            if ($inv->quotation && $inv->quotation->items) {
                foreach ($inv->quotation->items as $item) {
                    $costPrice = (float) ($item->product?->cost_price ?? 0);
                    if ($costPrice <= 0) {
                        $costPrice = (float) $item->unit_price * 0.55;
                    }
                    $cogs += (float) $item->quantity * $costPrice;
                }
            }
            if ($cogs <= 0 && $subtotal > 0) {
                $cogs = round($subtotal * 0.55, 2);
            }
            $profitWithoutTax = max(0, $subtotal - $cogs);
            $marginPercent = $subtotal > 0 ? round(($profitWithoutTax / $subtotal) * 100, 1) : 0;

            return [
                'id'                 => $inv->id,
                'invoice_no'         => $inv->invoice_no,
                'client_name'        => $inv->quotation?->lead?->customer_name ?? 'Client',
                'date'               => $inv->invoice_date->format('d M Y'),
                'sort_date'          => $inv->invoice_date->format('Y-m-d'),
                'subtotal'           => $subtotal,
                'tax_amount'         => (float) $inv->tax_amount,
                'total'              => (float) $inv->total,
                'product_buy_cost'   => round($cogs, 2),
                'profit_without_tax' => round($profitWithoutTax, 2),
                'margin_percent'     => $marginPercent,
                'status'             => $inv->status,
            ];
        });

        $mappedQuotations = $billableQuotations->map(function ($q) {
            $subtotal = (float) ($q->subtotal > 0 ? $q->subtotal : round($q->total / 1.18, 2));
            $cogs = $this->calculateQuotationCogs($q, $subtotal);
            $profitWithoutTax = max(0, $subtotal - $cogs);
            $marginPercent = $subtotal > 0 ? round(($profitWithoutTax / $subtotal) * 100, 1) : 0;
            $docDate = $q->quotation_date ? Carbon::parse($q->quotation_date) : $q->created_at;

            return [
                'id'                 => $q->id,
                'invoice_no'         => $q->display_no ?? $q->quotation_no,
                'client_name'        => $q->lead?->customer_name ?? 'Client',
                'date'               => $docDate->format('d M Y'),
                'sort_date'          => $docDate->format('Y-m-d'),
                'subtotal'           => $subtotal,
                'tax_amount'         => (float) $q->tax_amount,
                'total'              => (float) $q->total,
                'product_buy_cost'   => round($cogs, 2),
                'profit_without_tax' => round($profitWithoutTax, 2),
                'margin_percent'     => $marginPercent,
                'status'             => $q->status,
            ];
        });

        $invoices = $mappedLegacy->concat($mappedQuotations)
            ->sortByDesc('sort_date')
            ->take(15)
            ->values();

        // Purchase Orders in range
        $purchaseOrders = PurchaseOrder::with('supplier')
            ->whereBetween('order_date', [$startDate, $endDate])
            ->orderByDesc('order_date')
            ->take(10)
            ->get();

        return [
            'date_range'        => [
                'start' => $startDate->format('Y-m-d'),
                'end'   => $endDate->format('Y-m-d'),
                'label' => $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y'),
            ],
            'financials'        => $financials,
            'salary'            => $salaryData,
            'worker_cost'       => $workerData,
            'procurement'       => $procurement,
            'warehouse_stock'   => $this->getWarehouseStockMetrics(),
            'project_pnl'       => $this->getProjectProfitLossSummary(),
            'quotation_pipeline'=> $this->getQuotationPipelineSummary($startDate, $endDate),
            'recent_invoices'   => $invoices,
            'purchase_orders'   => $purchaseOrders,
        ];
    }

    /**
     * Sales & Lead Funnel Pipeline.
     */
    public function getLeadFunnelMetrics(Carbon $startDate, Carbon $endDate): array
    {
        $totalLeads = Lead::whereBetween('created_at', [$startDate, $endDate])->count();
        $surveys = SiteSurvey::whereBetween('created_at', [$startDate, $endDate])->count();
        $quotations = Quotation::whereBetween('created_at', [$startDate, $endDate])->count();
        $wonProjects = Lead::where('status', 'won')->whereBetween('updated_at', [$startDate, $endDate])->count();

        $conversionRate = $totalLeads > 0 ? round(($wonProjects / $totalLeads) * 100, 1) : 0.0;

        return [
            'total_leads'     => $totalLeads,
            'surveys'         => $surveys,
            'quotations'      => $quotations,
            'won_projects'    => $wonProjects,
            'conversion_rate' => $conversionRate,
        ];
    }

    /**
     * Field Engineering & Technician Performance Leaderboard.
     */
    public function getTechnicianScorecard(Carbon $startDate, Carbon $endDate): array
    {
        $technicians = User::whereIn('role', ['technician', 'admin'])
            ->orderBy('name')
            ->get();

        $scorecard = [];

        foreach ($technicians as $tech) {
            $jobsCompleted = InstallationJob::where('assigned_technician_id', $tech->id)
                ->where('status', 'completed')
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->count();

            $surveysCompleted = SiteSurvey::where('surveyed_by', $tech->id)
                ->where('status', 'completed')
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->count();

            $projectsCount = Project::where('lead_technician_id', $tech->id)->count();

            $workDays = WorkDay::where('logged_by', $tech->id)
                ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();
            $workDaysCount = $workDays->count();
            $camerasInstalled = (int) $workDays->sum('total_cameras_installed');
            $cablingMetres = round((float) $workDays->sum('total_cabling_metres'), 2);

            $resolvedTickets = ServiceTicket::where('assigned_technician_id', $tech->id)
                ->whereIn('status', ['resolved', 'closed'])
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->get();
            $resolvedTicketsCount = $resolvedTickets->count();

            $jcrSignoffs = JobCompletionReport::where('technician_id', $tech->id)
                ->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('completion_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                      ->orWhereBetween('created_at', [$startDate, $endDate]);
                })
                ->count();

            $avgRating = (float) (JobCompletionReport::where('technician_id', $tech->id)
                ->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('completion_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                      ->orWhereBetween('created_at', [$startDate, $endDate]);
                })
                ->avg('customer_rating') ?? 5.0);

            $scorecard[] = [
                'technician_id'     => $tech->id,
                'name'              => $tech->name,
                'role'              => $tech->role,
                'jobs_completed'    => $jobsCompleted,
                'surveys_completed' => $surveysCompleted,
                'projects_count'    => $projectsCount,
                'work_days_logged'  => $workDaysCount,
                'cameras_installed' => $camerasInstalled,
                'cabling_metres'    => $cablingMetres,
                'tickets_resolved'  => $resolvedTicketsCount,
                'total_tasks'       => $jobsCompleted + $surveysCompleted + $resolvedTicketsCount + $workDaysCount + $projectsCount,
                'jcr_signoffs'      => $jcrSignoffs,
                'average_rating'    => $avgRating,
            ];
        }

        usort($scorecard, fn($a, $b) => $b['total_tasks'] <=> $a['total_tasks']);

        return $scorecard;
    }

    /**
     * Top selling products & gross margin contribution.
     */
    public function getTopProductsByMargin(int $limit = 5): array
    {
        $products = Product::where('is_active', true)
            ->where('unit_price', '>', 0)
            ->get();

        $ranked = $products->map(function ($prod) {
            $cost = (float) $prod->cost_price;
            $price = (float) $prod->unit_price;
            $marginAmt = max(0, $price - $cost);
            $marginPct = $price > 0 ? round(($marginAmt / $price) * 100, 1) : 0;

            return [
                'id'            => $prod->id,
                'name'          => $prod->name,
                'model_no'      => $prod->model_no ?: 'N/A',
                'unit_price'    => $price,
                'cost_price'    => $cost,
                'margin_amount' => $marginAmt,
                'margin_percent'=> $marginPct,
                'stock'         => $prod->stock_quantity,
            ];
        })->sortByDesc('margin_percent')->values()->take($limit)->all();

        return $ranked;
    }

    /**
     * RMA & Hardware defect metrics (stub).
     */
    public function getRmaSummary(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'total_claims' => 0,
            'replaced'     => 0,
            'repaired'     => 0,
            'in_process'   => 0,
        ];
    }

    /**
     * Detailed Technician Performance Dashboard metrics.
     */
    public function getTechnicianPerformanceDetails(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? Carbon::now()->startOfMonth();
        $endDate = $endDate ?? Carbon::now()->endOfMonth();

        $technicians = User::whereIn('role', ['technician', 'admin'])
            ->orderBy('name')
            ->get();

        $technicianData = [];
        $totalJobsCompletedTeam = 0;
        $totalSurveysCompletedTeam = 0;
        $totalProjectsTeam = 0;
        $totalWorkDaysTeam = 0;
        $totalCamerasTeam = 0;
        $totalCablingTeam = 0.0;
        $totalResolvedTeam = 0;
        $totalFirstTimeFixTeam = 0;
        $totalResolutionHoursTeam = 0.0;
        $totalRatingsTeam = [];

        foreach ($technicians as $tech) {
            // 1. Completed Installation Jobs
            $completedJobs = InstallationJob::where('assigned_technician_id', $tech->id)
                ->where('status', 'completed')
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->count();

            $totalAssignedJobs = InstallationJob::where('assigned_technician_id', $tech->id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            // 2. Completed Surveys
            $completedSurveyModels = SiteSurvey::where('surveyed_by', $tech->id)
                ->where('status', 'completed')
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->get();
            $completedSurveys = $completedSurveyModels->count();

            $projectsCount = Project::where('lead_technician_id', $tech->id)->count();

            // 2b. Field Work Days & Output
            $workDays = WorkDay::where('logged_by', $tech->id)
                ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();
            $workDaysCount = $workDays->count();
            $camerasInstalled = (int) $workDays->sum('total_cameras_installed');
            $cablingMetres = round((float) $workDays->sum('total_cabling_metres'), 2);

            // 3. Service Tickets
            $resolvedTickets = ServiceTicket::where('assigned_technician_id', $tech->id)
                ->whereIn('status', ['resolved', 'closed'])
                ->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('resolved_at', [$startDate, $endDate])
                      ->orWhereBetween('updated_at', [$startDate, $endDate]);
                })
                ->get();
            $ticketsResolvedCount = $resolvedTickets->count();

            $totalAssignedTickets = ServiceTicket::where('assigned_technician_id', $tech->id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            // First-Time Fix Rate & Resolution Hours
            $firstTimeFixCount = 0;
            $resolutionHoursSum = 0;

            foreach ($resolvedTickets as $ticket) {
                $resolvedTime = $ticket->resolved_at ?? $ticket->updated_at;
                $thirtyDaysLater = $resolvedTime->copy()->addDays(30);

                $repeatTicketExists = ServiceTicket::where('id', '!=', $ticket->id)
                    ->where('lead_id', $ticket->lead_id)
                    ->whereBetween('created_at', [$resolvedTime, $thirtyDaysLater])
                    ->exists();

                if (!$repeatTicketExists) {
                    $firstTimeFixCount++;
                }

                $startTime = $ticket->scheduled_date ? Carbon::parse($ticket->scheduled_date)->startOfDay() : $ticket->created_at;
                $hoursTaken = max(0.5, round($startTime->floatDiffInHours($resolvedTime), 1));
                $resolutionHoursSum += $hoursTaken;
            }

            $ftfr = $ticketsResolvedCount > 0 ? round(($firstTimeFixCount / $ticketsResolvedCount) * 100, 1) : 100.0;
            $avgResolutionHours = $ticketsResolvedCount > 0 ? round($resolutionHoursSum / $ticketsResolvedCount, 1) : 0.0;

            // Fallback MTTR to Site Survey turnaround hours when no service tickets exist
            if ($ticketsResolvedCount === 0 && $completedSurveys > 0) {
                $surveyHours = 0.0;
                foreach ($completedSurveyModels as $sv) {
                    $surveyHours += max(0.2, round($sv->created_at->floatDiffInHours($sv->updated_at), 1));
                }
                $avgResolutionHours = round($surveyHours / $completedSurveys, 1);
            }

            // JCR & CSAT
            $jcrSignoffs = JobCompletionReport::where('technician_id', $tech->id)
                ->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('completion_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                      ->orWhereBetween('created_at', [$startDate, $endDate]);
                })
                ->count();

            $avgRating = (float) (JobCompletionReport::where('technician_id', $tech->id)
                ->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('completion_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                      ->orWhereBetween('created_at', [$startDate, $endDate]);
                })
                ->avg('customer_rating') ?? 5.0);

            $openBacklog = max(0, $totalAssignedJobs - $completedJobs) + max(0, $totalAssignedTickets - $ticketsResolvedCount);

            $totalJobsCompletedTeam += $completedJobs;
            $totalSurveysCompletedTeam += $completedSurveys;
            $totalProjectsTeam += $projectsCount;
            $totalWorkDaysTeam += $workDaysCount;
            $totalCamerasTeam += $camerasInstalled;
            $totalCablingTeam += $cablingMetres;
            $totalResolvedTeam += $ticketsResolvedCount;
            $totalFirstTimeFixTeam += $firstTimeFixCount;
            $totalResolutionHoursTeam += $resolutionHoursSum;
            if ($jcrSignoffs > 0) {
                $totalRatingsTeam[] = $avgRating;
            }

            $technicianData[] = [
                'technician_id'           => $tech->id,
                'name'                    => $tech->name,
                'email'                   => $tech->email,
                'role'                    => $tech->role,
                'jobs_completed'          => $completedJobs,
                'jobs_total'              => $totalAssignedJobs,
                'surveys_completed'       => $completedSurveys,
                'projects_count'          => $projectsCount,
                'work_days_logged'        => $workDaysCount,
                'cameras_installed'       => $camerasInstalled,
                'cabling_metres'          => $cablingMetres,
                'tickets_resolved'        => $ticketsResolvedCount,
                'tickets_total'           => $totalAssignedTickets,
                'first_time_fix_count'    => $firstTimeFixCount,
                'first_time_fix_rate'     => $ftfr,
                'avg_resolution_hours'    => $avgResolutionHours,
                'avg_resolution_formatted'=> $avgResolutionHours < 24 ? "{$avgResolutionHours} hrs" : round($avgResolutionHours / 24, 1) . ' days',
                'open_backlog'            => $openBacklog,
                'jcr_signoffs'            => $jcrSignoffs,
                'average_rating'          => $avgRating,
                'total_activity_score'    => ($completedJobs * 2) + $completedSurveys + $ticketsResolvedCount + $workDaysCount + $projectsCount,
            ];
        }

        // Sort by total activity score descending
        usort($technicianData, fn($a, $b) => $b['total_activity_score'] <=> $a['total_activity_score']);

        $teamAvgFtfr = $totalResolvedTeam > 0
            ? round(($totalFirstTimeFixTeam / $totalResolvedTeam) * 100, 1)
            : 100.0;

        $mttrValues = array_filter(array_column($technicianData, 'avg_resolution_hours'), fn ($v) => $v > 0);
        $teamAvgResolutionHours = $totalResolvedTeam > 0
            ? round($totalResolutionHoursTeam / $totalResolvedTeam, 1)
            : (!empty($mttrValues) ? round(array_sum($mttrValues) / count($mttrValues), 1) : 0.0);

        $teamAvgResolutionFormatted = $teamAvgResolutionHours < 24
            ? "{$teamAvgResolutionHours} hrs"
            : round($teamAvgResolutionHours / 24, 1) . ' days';

        $teamAvgRating = !empty($totalRatingsTeam)
            ? round(array_sum($totalRatingsTeam) / count($totalRatingsTeam), 1)
            : 5.0;

        $chartLabels = array_column($technicianData, 'name');
        $chartFtfr = array_column($technicianData, 'first_time_fix_rate');
        $chartMttr = array_column($technicianData, 'avg_resolution_hours');
        $chartJobs = array_column($technicianData, 'jobs_completed');
        $chartSurveys = array_column($technicianData, 'surveys_completed');
        $chartProjects = array_column($technicianData, 'projects_count');
        $chartTickets = array_column($technicianData, 'tickets_resolved');

        return [
            'date_range' => [
                'start' => $startDate->format('Y-m-d'),
                'end'   => $endDate->format('Y-m-d'),
                'label' => $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y'),
            ],
            'technicians' => $technicianData,
            'summary'     => [
                'team_avg_ftfr'              => $teamAvgFtfr,
                'team_avg_resolution_hours'  => $teamAvgResolutionHours,
                'team_avg_resolution_format' => $teamAvgResolutionFormatted,
                'total_jobs_completed'       => $totalJobsCompletedTeam,
                'total_surveys_completed'    => $totalSurveysCompletedTeam,
                'total_projects'             => $totalProjectsTeam,
                'total_work_days'            => $totalWorkDaysTeam,
                'total_cameras_installed'    => $totalCamerasTeam,
                'total_cabling_metres'       => round($totalCablingTeam, 2),
                'total_tickets_resolved'     => $totalResolvedTeam,
                'team_avg_csat'              => $teamAvgRating,
                'total_engineers'            => count($technicianData),
            ],
            'chart_data'  => [
                'labels'   => $chartLabels,
                'ftfr'     => $chartFtfr,
                'mttr'     => $chartMttr,
                'jobs'     => $chartJobs,
                'surveys'  => $chartSurveys,
                'projects' => $chartProjects,
                'tickets'  => $chartTickets,
            ]
        ];
    }

    /**
     * Monthly Recurring Revenue & AMC Retention Report metrics.
     */
    public function getMrrAndRetentionMetrics(?Carbon $startDate = null, ?Carbon $endDate = null, int $monthsCount = 12): array
    {
        $startDate = $startDate ?? Carbon::now()->startOfMonth();
        $endDate = $endDate ?? Carbon::now()->endOfMonth();

        // 1. Current AMC Portfolio Snapshot
        $activeAmcs = AmcContract::where('status', 'active')->get();
        $totalActiveContracts = $activeAmcs->count();

        $activeArr = 0.0;
        $activeMrr = 0.0;
        $frequencyCounts = ['monthly' => 0, 'quarterly' => 0, 'semi_annually' => 0, 'annually' => 0];
        $frequencyMrr = ['monthly' => 0.0, 'quarterly' => 0.0, 'semi_annually' => 0.0, 'annually' => 0.0];

        foreach ($activeAmcs as $amc) {
            $val = (float) $amc->value;
            $freq = $amc->frequency ?: 'annually';

            $monthlyVal = match ($freq) {
                'monthly' => $val,
                'quarterly' => round($val / 3, 2),
                'semi_annually' => round($val / 6, 2),
                'annually' => round($val / 12, 2),
                default => round($val / 12, 2),
            };

            $annualVal = $monthlyVal * 12;
            $activeArr += $annualVal;
            $activeMrr += $monthlyVal;

            if (isset($frequencyCounts[$freq])) {
                $frequencyCounts[$freq]++;
                $frequencyMrr[$freq] += $monthlyVal;
            } else {
                $frequencyCounts['annually']++;
                $frequencyMrr['annually'] += $monthlyVal;
            }
        }

        $avgContractValue = $totalActiveContracts > 0 ? round($activeArr / $totalActiveContracts, 2) : 0.0;

        // 2. Retention & Churn Rates
        $expiredContracts = AmcContract::where('status', 'expired')->count();
        $cancelledContracts = AmcContract::where('status', 'cancelled')->count();

        $retentionRate = ($totalActiveContracts + $expiredContracts) > 0
            ? round(($totalActiveContracts / ($totalActiveContracts + $expiredContracts)) * 100, 1)
            : 100.0;

        $churnRate = round(max(0, 100 - $retentionRate), 1);

        // 3. 12-Month MRR & ARR Timeline Trend
        $months = collect(range($monthsCount - 1, 0))
            ->map(fn($offset) => Carbon::now()->subMonths($offset)->startOfMonth());

        $mrrTimelineLabels = [];
        $mrrValues = [];
        $arrValues = [];
        $newAmcCounts = [];

        foreach ($months as $month) {
            $mStart = $month->copy()->startOfMonth();
            $mEnd = $month->copy()->endOfMonth();

            $mrrTimelineLabels[] = $month->format('M Y');

            $contractsInMonth = AmcContract::where('start_date', '<=', $mEnd)
                ->where(function ($q) use ($mStart) {
                    $q->whereNull('end_date')->orWhere('end_date', '>=', $mStart);
                })
                ->where('status', '!=', 'cancelled')
                ->get();

            $monthMrr = 0.0;
            foreach ($contractsInMonth as $c) {
                $v = (float) $c->value;
                $f = $c->frequency ?: 'annually';
                $mVal = match ($f) {
                    'monthly' => $v,
                    'quarterly' => $v / 3,
                    'semi_annually' => $v / 6,
                    'annually' => $v / 12,
                    default => $v / 12,
                };
                $monthMrr += $mVal;
            }

            $mrrValues[] = round($monthMrr, 2);
            $arrValues[] = round($monthMrr * 12, 2);
            $newAmcCounts[] = AmcContract::whereBetween('created_at', [$mStart, $mEnd])->count();
        }

        // 4. 12-Month Lead -> Quotation -> Accepted Won Conversion Trend
        $funnelMonths = [];
        $funnelLeads = [];
        $funnelQuotes = [];
        $funnelAccepted = [];
        $funnelQuotedAmounts = [];
        $funnelAcceptedAmounts = [];
        $funnelConversionRates = [];

        foreach ($months as $month) {
            $mStart = $month->copy()->startOfMonth();
            $mEnd = $month->copy()->endOfMonth();

            $funnelMonths[] = $month->format('M Y');

            $mLeads = Lead::whereBetween('created_at', [$mStart, $mEnd])->count();
            $mQuotes = Quotation::whereBetween('created_at', [$mStart, $mEnd])->count();
            $mAccepted = Quotation::whereBetween('created_at', [$mStart, $mEnd])
                ->where('status', 'accepted')
                ->count();

            $mQuotedVal = (float) Quotation::whereBetween('created_at', [$mStart, $mEnd])->sum('total');
            $mAcceptedVal = (float) Quotation::whereBetween('created_at', [$mStart, $mEnd])
                ->where('status', 'accepted')
                ->sum('total');

            $mConversionRate = $mLeads > 0 ? round(($mAccepted / $mLeads) * 100, 1) : ($mQuotes > 0 ? round(($mAccepted / $mQuotes) * 100, 1) : 0.0);

            $funnelLeads[] = $mLeads;
            $funnelQuotes[] = $mQuotes;
            $funnelAccepted[] = $mAccepted;
            $funnelQuotedAmounts[] = round($mQuotedVal, 2);
            $funnelAcceptedAmounts[] = round($mAcceptedVal, 2);
            $funnelConversionRates[] = $mConversionRate;
        }

        // 5. Conversion Rate Metrics for Selected Date Range
        $rangeLeads = Lead::whereBetween('created_at', [$startDate, $endDate])->count();
        $rangeQuotes = Quotation::whereBetween('created_at', [$startDate, $endDate])->count();
        $rangeAcceptedQuotes = Quotation::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'accepted')
            ->count();
        $rangeRejectedQuotes = Quotation::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'rejected')
            ->count();

        $rangeQuotedTotal = (float) Quotation::whereBetween('created_at', [$startDate, $endDate])->sum('total');
        $rangeAcceptedTotal = (float) Quotation::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'accepted')
            ->sum('total');

        $leadToQuoteRate = $rangeLeads > 0 ? round(($rangeQuotes / $rangeLeads) * 100, 1) : 0.0;
        $quoteToAcceptedRate = $rangeQuotes > 0 ? round(($rangeAcceptedQuotes / $rangeQuotes) * 100, 1) : 0.0;
        $leadToWonRate = $rangeLeads > 0 ? round(($rangeAcceptedQuotes / $rangeLeads) * 100, 1) : 0.0;

        // Average Turnaround Time from Quote creation to acceptance
        $acceptedQuotations = Quotation::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'accepted')
            ->whereNotNull('accepted_at')
            ->get();

        $totalDaysToAccept = 0;
        foreach ($acceptedQuotations as $aq) {
            $totalDaysToAccept += max(1, $aq->created_at->diffInDays($aq->accepted_at));
        }
        $avgTurnaroundDays = $acceptedQuotations->count() > 0
            ? round($totalDaysToAccept / $acceptedQuotations->count(), 1)
            : 2.5;

        return [
            'date_range' => [
                'start' => $startDate->format('Y-m-d'),
                'end'   => $endDate->format('Y-m-d'),
                'label' => $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y'),
            ],
            'snapshot'   => [
                'active_contracts'    => $totalActiveContracts,
                'active_arr'          => round($activeArr, 2),
                'active_mrr'          => round($activeMrr, 2),
                'avg_contract_value'  => $avgContractValue,
                'expired_contracts'   => $expiredContracts,
                'cancelled_contracts' => $cancelledContracts,
                'retention_rate'      => $retentionRate,
                'churn_rate'          => $churnRate,
                'frequency_counts'    => $frequencyCounts,
                'frequency_mrr'       => $frequencyMrr,
            ],
            'timeline'   => [
                'labels'        => $mrrTimelineLabels,
                'mrr'           => $mrrValues,
                'arr'           => $arrValues,
                'new_contracts' => $newAmcCounts,
            ],
            'conversion' => [
                'range_leads'            => $rangeLeads,
                'range_quotes'           => $rangeQuotes,
                'range_accepted_quotes'  => $rangeAcceptedQuotes,
                'range_rejected_quotes'  => $rangeRejectedQuotes,
                'range_quoted_total'     => $rangeQuotedTotal,
                'range_accepted_total'   => $rangeAcceptedTotal,
                'lead_to_quote_rate'     => $leadToQuoteRate,
                'quote_to_accepted_rate' => $quoteToAcceptedRate,
                'lead_to_won_rate'       => $leadToWonRate,
                'avg_turnaround_days'    => $avgTurnaroundDays,
                'monthly_trend'          => [
                    'labels'            => $funnelMonths,
                    'leads'             => $funnelLeads,
                    'quotations'        => $funnelQuotes,
                    'accepted'          => $funnelAccepted,
                    'quoted_amounts'    => $funnelQuotedAmounts,
                    'accepted_amounts'  => $funnelAcceptedAmounts,
                    'conversion_rates'  => $funnelConversionRates,
                ]
            ]
        ];
    }
}
