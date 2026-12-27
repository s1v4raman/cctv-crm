<?php

use App\Http\Controllers\InstallationJobController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuotationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\AmcContractController;
use App\Http\Controllers\Technician\TechnicianPortalController;
use App\Http\Controllers\SiteSurveyController;
use App\Http\Controllers\ServiceTicketController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InstalledEquipmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\StockLedgerController;
use App\Http\Controllers\VendorBillController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ProcurementReportController;
use App\Http\Controllers\TransactionReportController;
use App\Http\Controllers\JobCompletionReportController;
use App\Http\Controllers\RmaClaimController;
use App\Http\Controllers\AlertNotificationController;
use App\Http\Controllers\ExecutiveAnalyticsController;
use App\Http\Controllers\InboundEmailSupportController;
use App\Http\Controllers\Api\EquipmentLookupController;
use App\Http\Controllers\Api\GlobalSearchController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\MobileScannerSyncController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ExpenseClaimController;
use App\Http\Controllers\GstComplianceController;
use App\Http\Controllers\JobCostingController;
use App\Http\Controllers\AccountsReceivableController;
use App\Http\Controllers\AccountsPayableController;
use App\Http\Controllers\PettyCashController;
use App\Http\Controllers\ModuleHubController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectBomPurchaseOrderController;
use App\Http\Controllers\ProjectMaterialIssueController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\WorkerAttendanceController;
use App\Http\Controllers\WorkDayController;
use App\Http\Controllers\IpDeviceController;
use App\Http\Controllers\WageController;
use App\Http\Controllers\ProjectDocumentController;
use App\Http\Controllers\ProjectTaskController;

// Production Health Check (DB + Redis)
Route::get('/health', function () {
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        \Illuminate\Support\Facades\Redis::ping();
        return response()->json(['status' => 'ok', 'db' => 'up', 'redis' => 'up']);
    } catch (\Throwable $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 503);
    }
});

// Mobile Phone Remote Barcode Scanner Companion & Live Sync (Workstation endpoints require auth; paired phone uses 40-char pairing token)
Route::middleware(['auth', 'internal'])->group(function () {
    Route::post('/scanner/pairings', [MobileScannerSyncController::class, 'createPairing'])->name('scanner.pairings.store');
    Route::get('/scanner/targets', [MobileScannerSyncController::class, 'searchTargets'])->name('scanner.targets');
    Route::get('/api/mobile-scanner/poll/{token}', [MobileScannerSyncController::class, 'poll'])->middleware('throttle:60,1')->name('api.mobile-scanner.poll');
    Route::get('/api/mobile-scanner/lan-info', [MobileScannerSyncController::class, 'getLanInfo'])->name('api.mobile-scanner.lan-info');
});

Route::get('/mobile-scanner/{token?}', [MobileScannerSyncController::class, 'show'])->name('mobile.scanner');
Route::post('/api/mobile-scanner/push', [MobileScannerSyncController::class, 'push'])->middleware('throttle:60,1')->name('api.mobile-scanner.push');
Route::post('/api/mobile-scanner/analyze-image', [MobileScannerSyncController::class, 'analyzeImage'])->middleware('throttle:60,1')->name('api.mobile-scanner.analyze-image');
Route::post('/api/mobile-scanner/heartbeat/{token}', [MobileScannerSyncController::class, 'heartbeat'])->middleware('throttle:60,1')->name('api.mobile-scanner.heartbeat');

// Universal Global Omnisearch API: returns customer names, phones and addresses, so internal users only
Route::get('/api/global-search', [GlobalSearchController::class, 'search'])->middleware(['auth', 'internal'])->name('api.global-search');

// Site survey photos, worker ID photos and punch selfies (from disk, or from the database copy on Render).
// Internal users see all of them, a worker only their own; anything sent outside the app needs a
// URL::temporarySignedRoute link. See App\Http\Middleware\PrivatePhotoAccess.
Route::middleware('photo.access')->group(function () {
    Route::get('/site-surveys/photos/{photo}', [SiteSurveyController::class, 'showPhoto'])->name('site-surveys.photos.show');
    Route::get('/attendance-photos/{attendance}', [WorkerAttendanceController::class, 'streamPhoto'])->name('workers.attendance.photo');
    Route::get('/worker-photos/{worker}', [WorkerController::class, 'streamPhoto'])->withTrashed()->name('workers.photo');

    // Old /storage/... photo links. The web server sends these folders here instead of serving
    // the files itself (docker/nginx.conf, public/.htaccess). A plain file name only: no "/" or "%".
    Route::get('/storage/attendance_photos/{filename}', [WorkerAttendanceController::class, 'serveStoragePhoto'])->where('filename', '[A-Za-z0-9_-][A-Za-z0-9_.-]*');
    Route::get('/storage/worker_photos/{filename}', [WorkerController::class, 'serveStoragePhoto'])->where('filename', '[A-Za-z0-9_-][A-Za-z0-9_.-]*');
    Route::get('/storage/avatars/{filename}', [ProfileController::class, 'serveStorageAvatar'])->where('filename', '[A-Za-z0-9_-][A-Za-z0-9_.-]*');
    Route::get('/storage/site-surveys/{filename}', [SiteSurveyController::class, 'serveStoragePhoto'])->where('filename', '[A-Za-z0-9_-][A-Za-z0-9_.-]*');
});

// Public Amazon-style CCTV Storefront Homepage & Inquiry Engine
Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::post('/public/inquire', [StorefrontController::class, 'inquire'])->name('public.inquire');

// 1-Click Interactive Demo Access for Projects Module
Route::get('/demo/projects', [ProjectController::class, 'demoAccess'])->name('projects.demo-access');

// Inbound Email Webhook (Handles customer emails from Mailgun, SendGrid, Postmark, AWS SES, or custom webhook)
Route::post('/api/inbound-email', [InboundEmailSupportController::class, 'webhook'])
    ->name('api.inbound-email');
Route::post('/webhook/support-email', [InboundEmailSupportController::class, 'webhook'])
    ->name('webhook.support-email');

// Customer-facing links below need no sign-in, so they only open with a signed URL
// (URL::signedRoute). A plain /view-quotation/5 cannot be guessed or walked through.
// Customers do not pay on this site: staff record each payment on the invoice page.

// Public Official Payment Receipt PDF (Downloaded via WhatsApp / Email links)
Route::get('/payments/{payment}/receipt', [PaymentReceiptController::class, 'download'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('payments.receipt.pdf');

// Public customer Quotation PDF viewer (accessible from WhatsApp links)
Route::get('/view-quotation/{quotation}/{format?}', [QuotationController::class, 'publicPdf'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('quotations.public-pdf');

// Direct Quotation PDF viewer & live previewer (accessible from WhatsApp & Email share modals)
Route::get('/quotations/{quotation}/public-pdf/{format?}', [QuotationController::class, 'publicPdf'])
    ->name('quotations.public-direct-pdf');
Route::get('/quotations/{quotation}/preview-pdf/{format?}', [QuotationController::class, 'publicPdf'])
    ->name('quotations.preview-pdf');

// Public customer JCR PDF viewer (accessible from WhatsApp links)
Route::get('/view-jcr/{jobCompletionReport}', [JobCompletionReportController::class, 'publicPdf'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('jcr.public-pdf');

// Public vendor Purchase Order PDF viewer (accessible from WhatsApp links)
Route::get('/view-po/{purchase_order}', [PurchaseOrderController::class, 'publicPdf'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('purchase-orders.public-pdf');

// Universal theme preference persistence (all authenticated users)
Route::middleware(['auth'])->group(function () {
    Route::post('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

Route::middleware(['auth', 'verified'])->group(function () {

    // Profile management (all authenticated users)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Record lists, "..." menu: each record still goes through its own delete or status action
    Route::middleware(['internal'])->prefix('list-actions/{list}')->name('list-actions.')->group(function () {
        Route::post('/delete', [\App\Http\Controllers\ListActionController::class, 'delete'])->name('delete');
        Route::post('/update', [\App\Http\Controllers\ListActionController::class, 'update'])->name('update');
        Route::post('/emails', [\App\Http\Controllers\ListActionController::class, 'emails'])->name('emails');
        Route::get('/export', [\App\Http\Controllers\ListActionController::class, 'export'])->name('export');
    });

    // Internal quick operations (Admin + Staff + Technician)
    Route::middleware(['internal'])->group(function () {
        Route::post('/products/quick-store', [ProductController::class, 'quickStore'])->name('products.quick-store');
        Route::post('/products/import', [ProductController::class, 'import'])->name('products.import');
        Route::post('/products/remove-duplicates', [ProductController::class, 'removeDuplicates'])->name('products.removeDuplicates');
    });

    // ================================================================
    // OFFICE (Admin + Staff): add and edit records in every module.
    // Admin-only actions are in the next group (see User::isOffice()).
    // ================================================================
    Route::middleware(['office'])->group(function () {
        // Leads Bulk Operations & Export
        Route::get('/leads/export', [LeadController::class, 'export'])->name('leads.export');
        Route::post('/leads/bulk', [LeadController::class, 'bulk'])->name('leads.bulk');
        Route::get('/quotations/export', [QuotationController::class, 'export'])->name('quotations.export');
        Route::post('/quotations/bulk', [QuotationController::class, 'bulk'])->name('quotations.bulk');
        Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
        Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
        Route::post('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');

        // Jobs Write
        Route::get('/jobs/create', [InstallationJobController::class, 'createGeneral'])->name('jobs.create-general');
        Route::post('/quotations/{quotation}/job', [InstallationJobController::class, 'store'])->name('jobs.store');
        Route::patch('/jobs/{job}', [InstallationJobController::class, 'update'])->name('jobs.update');

        // Products Management
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/approve', [ProductController::class, 'approve'])->name('products.approve');
        Route::post('/products/{product}/reject', [ProductController::class, 'reject'])->name('products.reject');

        // Inventory Stock Adjustments
        Route::post('/inventory/bulk-adjust', [InventoryController::class, 'bulkAdjustStock'])->name('inventory.bulk-adjust');
        Route::post('/inventory/{product}/adjust', [InventoryController::class, 'adjustStock'])->name('inventory.adjust');

        // Staff & Office Bio Data Management (Employee & Daily Worker Bio Data - No Salary Costs)
        Route::get('/staff/bio-data', [FinanceController::class, 'staffBioData'])->name('staff.bio-data.index');
        Route::post('/staff/bio-data/employee', [FinanceController::class, 'saveBioData'])->name('staff.bio-data.employee.store');
        Route::post('/staff/bio-data/worker', [WorkerController::class, 'storeBioData'])->name('staff.bio-data.worker.store');

        // Suppliers & Vendors
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/suggest', [SupplierController::class, 'suggest'])->name('suppliers.suggest');
        Route::get('/suppliers/external-search', [SupplierController::class, 'externalSearch'])->name('suppliers.external-search');
        Route::post('/suppliers/enrich-external', [SupplierController::class, 'enrichExternal'])->name('suppliers.enrich-external');
        Route::post('/suppliers/import-external', [SupplierController::class, 'importExternal'])->name('suppliers.import-external');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'recordPayment'])->name('suppliers.recordPayment');
        Route::post('/suppliers/{supplier}/share-whatsapp', [SupplierController::class, 'shareWhatsApp'])->name('suppliers.shareWhatsApp');
        Route::post('/suppliers/{supplier}/send-email', [SupplierController::class, 'sendEmail'])->name('suppliers.sendEmail');
        Route::post('/vendor-payments/{payment}/share-whatsapp', [SupplierController::class, 'sharePaymentWhatsApp'])->name('vendor-payments.shareWhatsApp');
        Route::get('/vendor-payments/{payment}/pdf', [SupplierController::class, 'downloadPaymentPdf'])->name('vendor-payments.pdf');
        Route::get('/vendor-payments/{payment}/stream-pdf', [SupplierController::class, 'streamPaymentPdf'])->name('vendor-payments.streamPdf');
        Route::post('/vendor-payments/{payment}/send-email', [SupplierController::class, 'sendPaymentEmail'])->name('vendor-payments.sendEmail');

        // Purchase Orders
        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::get('/purchase-orders/supplier-payments', [PurchaseOrderController::class, 'supplierPayments'])->name('purchase-orders.supplierPayments');
        Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
        Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::get('/purchase-orders/{purchase_order}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
        Route::get('/purchase-orders/{purchase_order}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
        Route::put('/purchase-orders/{purchase_order}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
        Route::post('/purchase-orders/{purchase_order}/update-items', [PurchaseOrderController::class, 'updateItems'])->name('purchase-orders.update-items');
        Route::delete('/purchase-order-items/{item}', [PurchaseOrderController::class, 'destroyItem'])->name('purchase-order-items.destroy');
        Route::post('/purchase-orders/{purchase_order}/submit', [PurchaseOrderController::class, 'submitForApproval'])->name('purchase-orders.submit');
        Route::post('/purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::post('/purchase-orders/{purchase_order}/reject', [PurchaseOrderController::class, 'reject'])->name('purchase-orders.reject');
        Route::post('/purchase-orders/{purchase_order}/mark-sent', [PurchaseOrderController::class, 'markSent'])->name('purchase-orders.mark-sent');
        Route::post('/purchase-orders/{purchase_order}/close', [PurchaseOrderController::class, 'close'])->name('purchase-orders.close');
        Route::post('/purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receiveItems'])->name('purchase-orders.receive');
        Route::patch('/purchase-orders/{purchase_order}/status', [PurchaseOrderController::class, 'updateStatus'])->name('purchase-orders.updateStatus');
        Route::patch('/purchase-orders/{purchase_order}/payment', [PurchaseOrderController::class, 'updatePayment'])->name('purchase-orders.updatePayment');
        Route::post('/purchase-orders/{purchase_order}/share-whatsapp', [PurchaseOrderController::class, 'shareWhatsApp'])->name('purchase-orders.shareWhatsApp');
        Route::post('/purchase-orders/{purchase_order}/send-email', [PurchaseOrderController::class, 'sendEmail'])->name('purchase-orders.sendEmail');
        Route::get('/purchase-orders/{purchase_order}/preview', [PurchaseOrderController::class, 'previewHtml'])->name('purchase-orders.preview');
        Route::get('/purchase-orders/{purchase_order}/pdf', [PurchaseOrderController::class, 'downloadPdf'])->name('purchase-orders.pdf');
        Route::get('/purchase-orders/{purchase_order}/stream-pdf', [PurchaseOrderController::class, 'streamPdf'])->name('purchase-orders.streamPdf');

        // Goods Receipts (GRN) Management
        Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods-receipts.index');
        Route::get('/goods-receipts/create', [GoodsReceiptController::class, 'create'])->name('goods-receipts.create');
        Route::post('/goods-receipts/preview-draft', [GoodsReceiptController::class, 'previewDraft'])->name('goods-receipts.preview-draft');
        Route::post('/goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods-receipts.store');
        Route::get('/goods-receipts/{goods_receipt}', [GoodsReceiptController::class, 'show'])->name('goods-receipts.show');
        Route::get('/goods-receipts/{goods_receipt}/edit', [GoodsReceiptController::class, 'edit'])->name('goods-receipts.edit');
        Route::patch('/goods-receipts/{goods_receipt}', [GoodsReceiptController::class, 'update'])->name('goods-receipts.update');
        Route::post('/goods-receipts/{goods_receipt}/update-items', [GoodsReceiptController::class, 'updateItems'])->name('goods-receipts.update-items');
        Route::delete('/goods-receipt-items/{item}', [GoodsReceiptController::class, 'destroyItem'])->name('goods-receipt-items.destroy');
        Route::get('/goods-receipts/{goods_receipt}/preview', [GoodsReceiptController::class, 'preview'])->name('goods-receipts.preview');
        Route::get('/goods-receipts/{goods_receipt}/pdf', [GoodsReceiptController::class, 'pdf'])->name('goods-receipts.pdf');
        Route::delete('/goods-receipts/{goods_receipt}', [GoodsReceiptController::class, 'destroy'])->middleware('admin')->name('goods-receipts.destroy');

        // Vendor Bills & 3-Way Matching Management
        Route::get('/vendor-bills', [VendorBillController::class, 'index'])->name('vendor-bills.index');
        Route::get('/vendor-bills/create', [VendorBillController::class, 'create'])->name('vendor-bills.create');
        Route::post('/vendor-bills', [VendorBillController::class, 'store'])->name('vendor-bills.store');
        Route::get('/vendor-bills/{vendor_bill}', [VendorBillController::class, 'show'])->name('vendor-bills.show');
        Route::post('/vendor-bills/{vendor_bill}/approve', [VendorBillController::class, 'approve'])->name('vendor-bills.approve');
        Route::post('/vendor-bills/{vendor_bill}/reverify-match', [VendorBillController::class, 'reverifyMatch'])->name('vendor-bills.reverify-match');
        Route::get('/vendor-bills/{vendor_bill}/invoice-file', [VendorBillController::class, 'downloadInvoiceFile'])->name('vendor-bills.invoice-file');
        Route::post('/vendor-bills/{vendor_bill}/payments', [VendorBillController::class, 'storePayment'])->name('vendor-bills.payments.store');

        // Purchase Returns & Supplier Debit Notes
        Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])->name('purchase-returns.index');
        Route::get('/purchase-returns/create', [PurchaseReturnController::class, 'create'])->name('purchase-returns.create');
        Route::post('/purchase-returns', [PurchaseReturnController::class, 'store'])->name('purchase-returns.store');
        Route::get('/purchase-returns/{purchase_return}', [PurchaseReturnController::class, 'show'])->name('purchase-returns.show');
        Route::post('/purchase-returns/{purchase_return}/confirm', [PurchaseReturnController::class, 'confirm'])->name('purchase-returns.confirm');

        // Procurement & Inventory Reports
        Route::get('/reports/procurement', [ProcurementReportController::class, 'index'])->name('reports.procurement.index');
        Route::get('/reports/procurement/stock-on-hand/csv', [ProcurementReportController::class, 'exportStockOnHandCsv'])->name('reports.procurement.stock-on-hand.csv');
        Route::get('/reports/procurement/purchases/csv', [ProcurementReportController::class, 'exportPurchasesCsv'])->name('reports.procurement.purchases.csv');
        Route::get('/reports/procurement/vendor-outstanding/csv', [ProcurementReportController::class, 'exportVendorOutstandingCsv'])->name('reports.procurement.vendor-outstanding.csv');
        Route::get('/reports/procurement/project-material-cost/csv', [ProcurementReportController::class, 'exportProjectMaterialCostCsv'])->name('reports.procurement.project-material-cost.csv');
        Route::get('/reports/procurement/grn/csv', [ProcurementReportController::class, 'exportGrnCsv'])->name('reports.procurement.grn.csv');
        Route::get('/reports/procurement/po/csv', [ProcurementReportController::class, 'exportPoCsv'])->name('reports.procurement.po.csv');
        Route::get('/reports/procurement/dc/csv', [ProcurementReportController::class, 'exportDcCsv'])->name('reports.procurement.dc.csv');
        Route::get('/reports/procurement/invoice/csv', [ProcurementReportController::class, 'exportInvoiceCsv'])->name('reports.procurement.invoice.csv');
        Route::get('/reports/procurement/transaction/csv', [ProcurementReportController::class, 'exportTransactionCsv'])->name('reports.procurement.transaction.csv');

        // Transaction Reports Workspace (Sale, Purchase, Day Book, Party, GST, Stock)
        Route::get('/reports/transactions', [TransactionReportController::class, 'index'])->name('reports.transactions.index');
        Route::get('/reports/transactions/csv', [TransactionReportController::class, 'exportCsv'])->name('reports.transactions.csv');

        // Attendance Admin Write (managing other employees' records)
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/quick-mark', [AttendanceController::class, 'quickMark'])->name('attendance.quick-mark');
        Route::post('/attendance/batch-store', [AttendanceController::class, 'batchStore'])->name('attendance.batch-store');
        Route::put('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');

        // Attendance Approvals (Admin & Employee)
        Route::post('/attendance/technicians/{attendance}/accept', [AttendanceController::class, 'acceptTechnicianAttendance'])->name('attendance.technicians.accept');
        Route::post('/attendance/technicians/{attendance}/reject', [AttendanceController::class, 'rejectTechnicianAttendance'])->name('attendance.technicians.reject');
        Route::post('/attendance/technicians/bulk-accept', [AttendanceController::class, 'bulkAcceptTechnicians'])->name('attendance.technicians.bulk-accept');
        Route::post('/attendance/workers/{attendance}/accept', [WorkerAttendanceController::class, 'acceptWorkerAttendance'])->name('attendance.workers.accept');
        Route::post('/attendance/workers/{attendance}/reject', [WorkerAttendanceController::class, 'rejectWorkerAttendance'])->name('attendance.workers.reject');
        Route::post('/attendance/workers/bulk-accept', [WorkerAttendanceController::class, 'bulkAcceptWorkers'])->name('attendance.workers.bulk-accept');

        // Leave Requests Admin Approvals
        Route::patch('/attendance/leaves/{leave}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
        Route::patch('/attendance/leaves/{leave}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');
        Route::get('/finance/analytics', [FinanceController::class, 'analytics'])->name('finance.analytics');

        // Expense & Travel Claims Admin Approvals, Updates & Payouts
        Route::put('/finance/expenses/{claim}', [ExpenseClaimController::class, 'update'])->name('finance.expenses.update');
        Route::delete('/finance/expenses/{claim}', [ExpenseClaimController::class, 'destroy'])->name('finance.expenses.destroy');
        Route::patch('/finance/expenses/{claim}/approve', [ExpenseClaimController::class, 'approve'])->name('finance.expenses.approve');
        Route::patch('/finance/expenses/{claim}/reject', [ExpenseClaimController::class, 'reject'])->name('finance.expenses.reject');
        Route::post('/finance/expenses/{claim}/pay', [ExpenseClaimController::class, 'markPaid'])->name('finance.expenses.pay');

        // GST & Tax Compliance Center
        Route::get('/finance/gst', [GstComplianceController::class, 'index'])->name('finance.gst.index');
        Route::post('/finance/gst/settings', [GstComplianceController::class, 'updateCompanyGst'])->name('finance.gst.settings.update');
        Route::post('/finance/gst/filing', [GstComplianceController::class, 'recordFiling'])->name('finance.gst.filing.record');
        Route::get('/finance/gst/export-json', [GstComplianceController::class, 'exportJson'])->name('finance.gst.export-json');
        Route::get('/finance/gst/export-csv', [GstComplianceController::class, 'exportGstr1Csv'])->name('finance.gst.export-csv');
        Route::get('/finance/gst/export-itc-csv', [GstComplianceController::class, 'exportItcCsv'])->name('finance.gst.export-itc-csv');
        Route::get('/finance/gst/export-pdf', [GstComplianceController::class, 'exportPdf'])->name('finance.gst.export-pdf');

        // Job Costing & Per-Project Profit & Loss
        Route::get('/finance/job-costing', [JobCostingController::class, 'index'])->name('finance.job-costing.index');
        Route::get('/finance/job-costing/export-csv', [JobCostingController::class, 'exportPortfolioCsv'])->name('finance.job-costing.export-csv');
        Route::get('/finance/job-costing/{job}', [JobCostingController::class, 'show'])->name('finance.job-costing.show');
        Route::post('/finance/job-costing/{job}', [JobCostingController::class, 'updateCosting'])->name('finance.job-costing.update');
        Route::get('/finance/job-costing/{job}/pdf', [JobCostingController::class, 'exportPdf'])->name('finance.job-costing.pdf');

        // Accounts Receivable & Debtors Aging
        Route::get('/finance/receivables', [AccountsReceivableController::class, 'index'])->name('finance.receivables.index');
        Route::get('/finance/receivables/export-csv', [AccountsReceivableController::class, 'exportAgingCsv'])->name('finance.receivables.export-csv');
        Route::get('/finance/receivables/export-pdf', [AccountsReceivableController::class, 'exportAgingPdf'])->name('finance.receivables.export-pdf');
        Route::post('/finance/receivables/sweep', [AccountsReceivableController::class, 'runBulkSweep'])->name('finance.receivables.sweep');
        Route::post('/finance/receivables/reminder/{invoice}', [AccountsReceivableController::class, 'sendReminder'])->name('finance.receivables.reminder');
        Route::get('/finance/receivables/customer/{lead}', [AccountsReceivableController::class, 'customerLedger'])->name('finance.receivables.customer');
        Route::get('/finance/receivables/customer/{lead}/pdf', [AccountsReceivableController::class, 'customerStatementPdf'])->name('finance.receivables.customer.pdf');

        // Vendor Accounts Payable & 3-Way Matching
        Route::get('/finance/payables', [AccountsPayableController::class, 'index'])->name('finance.payables.index');
        Route::post('/finance/payables/payment', [AccountsPayableController::class, 'recordPayment'])->name('finance.payables.payment');
        Route::get('/finance/payables/export-csv', [AccountsPayableController::class, 'exportApCsv'])->name('finance.payables.export-csv');
        Route::get('/finance/payables/export-three-way-csv', [AccountsPayableController::class, 'exportThreeWayMatchCsv'])->name('finance.payables.export-three-way-csv');
        Route::get('/finance/payables/export-pdf', [AccountsPayableController::class, 'exportApPdf'])->name('finance.payables.export-pdf');
        Route::get('/finance/payables/supplier/{supplier}', [AccountsPayableController::class, 'supplierLedger'])->name('finance.payables.supplier');
        Route::get('/finance/payables/supplier/{supplier}/pdf', [AccountsPayableController::class, 'supplierStatementPdf'])->name('finance.payables.supplier.pdf');

        // Petty Cash & Daily Field Cash Reconciliation
        Route::get('/finance/petty-cash', [PettyCashController::class, 'index'])->name('finance.petty_cash.index');
        Route::post('/finance/petty-cash/advance', [PettyCashController::class, 'issueAdvance'])->name('finance.petty_cash.advance');
        Route::post('/finance/petty-cash/collection', [PettyCashController::class, 'recordCollection'])->name('finance.petty_cash.collection');
        Route::post('/finance/petty-cash/expense', [PettyCashController::class, 'recordExpense'])->name('finance.petty_cash.expense');
        Route::post('/finance/petty-cash/handover', [PettyCashController::class, 'recordHandover'])->name('finance.petty_cash.handover');
        Route::get('/finance/petty-cash/reconcile/{account}', [PettyCashController::class, 'showReconcile'])->name('finance.petty_cash.reconcile');
        Route::post('/finance/petty-cash/reconcile/{account}', [PettyCashController::class, 'storeReconcile'])->name('finance.petty_cash.reconcile.store');
        Route::get('/finance/petty-cash/ledger/{account}', [PettyCashController::class, 'accountLedger'])->name('finance.petty_cash.ledger');
        Route::get('/finance/petty-cash/voucher/{transaction}/pdf', [PettyCashController::class, 'voucherPdf'])->name('finance.petty_cash.voucher.pdf');
        Route::get('/finance/petty-cash/export-pdf', [PettyCashController::class, 'exportPdf'])->name('finance.petty_cash.export-pdf');
        Route::get('/finance/petty-cash/export-csv', [PettyCashController::class, 'exportCsv'])->name('finance.petty_cash.export-csv');

        // Executive Business Analytics
        Route::get('/analytics', [ExecutiveAnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/api', [ExecutiveAnalyticsController::class, 'apiData'])->name('analytics.api');
        Route::get('/analytics/export-pdf', [ExecutiveAnalyticsController::class, 'exportPdf'])->name('analytics.export-pdf');
        Route::get('/analytics/cost-profit', [ExecutiveAnalyticsController::class, 'costProfit'])->name('analytics.cost-profit');
        Route::get('/analytics/api/cost-profit', [ExecutiveAnalyticsController::class, 'apiCostProfit'])->name('analytics.api.cost-profit');
        Route::get('/analytics/cost-profit/export-pdf', [ExecutiveAnalyticsController::class, 'exportCostProfitPdf'])->name('analytics.cost-profit.export-pdf');

        // Technician Performance Dashboard
        Route::get('/analytics/technicians', [ExecutiveAnalyticsController::class, 'technicians'])->name('analytics.technicians');
        Route::get('/analytics/technicians/export-pdf', [ExecutiveAnalyticsController::class, 'exportTechniciansPdf'])->name('analytics.technicians.export-pdf');
        Route::get('/analytics/api/technicians', [ExecutiveAnalyticsController::class, 'apiTechnicians'])->name('analytics.api.technicians');

        // Monthly Recurring Revenue & AMC Retention Report
        Route::get('/analytics/mrr-retention', [ExecutiveAnalyticsController::class, 'mrrRetention'])->name('analytics.mrr-retention');
        Route::get('/analytics/mrr-retention/export-pdf', [ExecutiveAnalyticsController::class, 'exportMrrRetentionPdf'])->name('analytics.mrr-retention.export-pdf');
        Route::get('/analytics/api/mrr-retention', [ExecutiveAnalyticsController::class, 'apiMrrRetention'])->name('analytics.api.mrr-retention');
    });

    // ================================================================
    // ADMIN ONLY: deleting records, user accounts, payroll & salaries
    // and system settings (alerts, SMS / WhatsApp / email gateways).
    // ================================================================
    Route::middleware(['admin'])->group(function () {
        // Deleting records (merging products removes the duplicate)
        Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
        Route::post('/products/{product}/merge', [ProductController::class, 'merge'])->name('products.merge');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::delete('/equipment/{equipment}', [InstalledEquipmentController::class, 'destroy'])->name('equipment.destroy');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        Route::delete('/purchase-orders/{purchase_order}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
        Route::post('/purchase-orders/{purchase_order}/clear-data', [PurchaseOrderController::class, 'clearData'])->name('purchase-orders.clear-data');

        // User Accounts CRUD
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        });

        // Automated Alerts & Notification Engine
        Route::get('/alerts', [AlertNotificationController::class, 'index'])->name('alerts.index');
        Route::get('/alerts/templates', [AlertNotificationController::class, 'templates'])->name('alerts.templates');
        Route::get('/alerts/gateways', [AlertNotificationController::class, 'gateways'])->name('alerts.gateways');
        Route::put('/alerts/templates/{template}', [AlertNotificationController::class, 'updateTemplate'])->name('alerts.templates.update');
        Route::put('/alerts/gateways', [AlertNotificationController::class, 'updateGateways'])->name('alerts.gateways.update');
        Route::post('/alerts/gateways/test-sms', [AlertNotificationController::class, 'testSmsGateway'])->name('alerts.gateways.test-sms');
        Route::post('/alerts/gateways/test-otp', [AlertNotificationController::class, 'testOtp'])->name('alerts.gateways.test-otp');
        Route::post('/alerts/gateways/test-email', [AlertNotificationController::class, 'testEmailGateway'])->name('alerts.gateways.test-email');
        Route::post('/alerts/broadcast', [AlertNotificationController::class, 'sendManualBroadcast'])->name('alerts.broadcast');
        Route::post('/alerts/run-sweep', [AlertNotificationController::class, 'runAutomatedSweep'])->name('alerts.run-sweep');

        // Finance & Salary
        Route::get('/finance/salaries', [FinanceController::class, 'salaries'])->name('finance.salaries.index');
        Route::post('/finance/salaries/bio-data', [FinanceController::class, 'saveBioData'])->name('finance.salaries.bio-data');
        Route::patch('/finance/salaries/{user}/approve-bio', [FinanceController::class, 'approveBioData'])->name('finance.salaries.approve-bio');
        Route::patch('/finance/salaries/{user}/reject-bio', [FinanceController::class, 'rejectBioData'])->name('finance.salaries.reject-bio');
        Route::post('/finance/salaries/{user}', [FinanceController::class, 'updateSalary'])->name('finance.salaries.update');
        Route::delete('/finance/salaries/{user}', [FinanceController::class, 'destroySalary'])->name('finance.salaries.destroy');
        Route::get('/finance/payroll', [FinanceController::class, 'payrollIndex'])->name('finance.payroll.index');
        Route::post('/finance/payroll/generate', [FinanceController::class, 'generatePayroll'])->name('finance.payroll.generate');
        Route::get('/finance/payroll/{payroll}', [FinanceController::class, 'showPayroll'])->name('finance.payroll.show');
        Route::get('/finance/payroll/{payroll}/pdf', [FinanceController::class, 'downloadPayslipPdf'])->name('finance.payroll.pdf');
        Route::get('/finance/payroll/{payroll}/view-pdf', [FinanceController::class, 'streamPayslipPdf'])->name('finance.payroll.viewPdf');
        Route::match(['get', 'post'], '/finance/payroll/{payroll}/send-whatsapp', [FinanceController::class, 'sendWhatsApp'])->name('finance.payroll.sendWhatsApp');
        Route::post('/finance/payroll/{payroll}/status', [FinanceController::class, 'updatePayrollStatus'])->name('finance.payroll.updateStatus');
        Route::put('/finance/payroll/{payroll}', [FinanceController::class, 'updatePayroll'])->name('finance.payroll.update');
        Route::delete('/finance/payroll/{payroll}', [FinanceController::class, 'destroyPayroll'])->name('finance.payroll.destroy');

        // Daily-Wage Workers Sunday Payday Console & Wage Disbursements (Admin Only)
        Route::get('/wages', [WageController::class, 'index'])->name('wages.index');
        Route::post('/wages/advance', [WageController::class, 'recordAdvance'])->name('wages.advance');
        Route::post('/wages/settle', [WageController::class, 'settlePayment'])->name('wages.settle');
        Route::post('/wages/attendances/{attendance}/pay', [WageController::class, 'payAttendanceShift'])->name('wages.attendances.pay');
        Route::get('/wages/signature-sheet', [WageController::class, 'printSignatureSheet'])->name('wages.signature-sheet');
        Route::get('/wages/export-csv', [WageController::class, 'exportCsv'])->name('wages.export-csv');
        Route::post('/projects/attendances/{attendance}/unlock', [WorkDayController::class, 'unlockAttendance'])->name('projects.attendances.unlock');
        Route::post('/projects/attendances/{attendance}/pay', [WorkDayController::class, 'payAttendance'])->name('projects.attendances.pay');
    });

    // ================================================================
    // ALL INTERNAL USERS (Admin + Staff + Technician)
    // Writes in here are checked in the controllers / policies (isOffice, isAdmin).
    // ================================================================
    Route::middleware(['internal'])->group(function () {

        // Dashboard & Category Hubs
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
        // Employee Workforce & Finance figures are for office users (admin + staff), not technicians
        Route::get('/employee-workforce', [ModuleHubController::class, 'employeeHub'])->middleware('office')->name('employee.hub');
        Route::get('/finance-accounting', [ModuleHubController::class, 'financeHub'])->middleware('office')->name('finance.hub');

        // Operations Calendar & Unified Tasks Hub
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
        Route::post('/calendar/tasks', [CalendarController::class, 'storeTask'])->name('calendar.tasks.store');
        Route::put('/calendar/tasks/{task}', [CalendarController::class, 'updateTask'])->name('calendar.tasks.update')->middleware('admin');
        Route::delete('/calendar/tasks/{task}', [CalendarController::class, 'destroyTask'])->name('calendar.tasks.destroy')->middleware('admin');
        Route::put('/calendar/tasks/{task}/assign', [CalendarController::class, 'assignTask'])->name('calendar.tasks.assign');
        Route::post('/calendar/tasks/{task}/accept', [CalendarController::class, 'acceptTask'])->name('calendar.tasks.accept');
        Route::post('/calendar/tasks/{task}/reject', [CalendarController::class, 'rejectTask'])->name('calendar.tasks.reject');

        // SecureVision Projects Module Redesign
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::get('/projects/create/wizard', [ProjectController::class, 'create'])->name('projects.create.wizard');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/export-csv', [ProjectController::class, 'exportCsv'])->name('projects.export-csv');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::patch('/projects/{project}/status', [ProjectController::class, 'updateStatus'])->name('projects.updateStatus');
        Route::post('/projects/{project}/assign-technician', [ProjectController::class, 'assignTechnician'])->name('projects.assign-technician');
        Route::post('/projects/{project}/approve', [ProjectController::class, 'approve'])->name('projects.approve');
        Route::post('/projects/{project}/reject', [ProjectController::class, 'reject'])->name('projects.reject');
        Route::post('/projects/{project}/materials', [ProjectController::class, 'addMaterial'])->name('projects.materials.store');
        Route::put('/projects/{project}/materials/{material}', [ProjectController::class, 'updateMaterial'])->name('projects.materials.update');
        Route::delete('/projects/{project}/materials/{material}', [ProjectController::class, 'deleteMaterial'])->name('projects.materials.destroy');
        Route::get('/projects/{project}/purchase-orders/bom-preview', [ProjectBomPurchaseOrderController::class, 'preview'])->name('projects.purchase-orders.bom-preview');
        Route::post('/projects/{project}/purchase-orders/from-bom', [ProjectBomPurchaseOrderController::class, 'generate'])->name('projects.purchase-orders.from-bom');
        Route::post('/projects/{project}/material-issues', [ProjectMaterialIssueController::class, 'store'])->name('projects.material-issues.store');
        Route::delete('/projects/{project}/material-issues/{issue}', [ProjectMaterialIssueController::class, 'destroy'])->name('projects.material-issues.destroy');

        // Project Tasks, Workflows & Checklists
        Route::get('/projects/{project}/tasks', [ProjectTaskController::class, 'index'])->name('projects.tasks.index');
        Route::post('/projects/{project}/tasks/apply-template', [ProjectTaskController::class, 'applyTemplate'])->name('projects.tasks.apply-template');
        Route::post('/projects/{project}/tasks', [ProjectTaskController::class, 'store'])->name('projects.tasks.store');
        Route::post('/projects/{project}/tasks/reorder', [ProjectTaskController::class, 'reorder'])->name('projects.tasks.reorder');
        Route::put('/projects/{project}/tasks/{task}', [ProjectTaskController::class, 'update'])->name('projects.tasks.update');
        Route::patch('/projects/{project}/tasks/{task}/status', [ProjectTaskController::class, 'updateStatus'])->name('projects.tasks.status');
        Route::post('/projects/{project}/tasks/{task}/flag-blocker', [ProjectTaskController::class, 'flagBlocker'])->name('projects.tasks.flag-blocker');
        Route::post('/projects/{project}/tasks/{task}/unblock', [ProjectTaskController::class, 'unblock'])->name('projects.tasks.unblock');
        Route::delete('/projects/{project}/tasks/{task}', [ProjectTaskController::class, 'destroy'])->middleware('admin')->name('projects.tasks.destroy');
        Route::post('/tasks/checklists/{checklist}/toggle', [ProjectTaskController::class, 'toggleChecklist'])->name('tasks.checklists.toggle');
        Route::post('/tasks/{task}/checklists', [ProjectTaskController::class, 'addChecklistItem'])->name('tasks.checklists.store');
        Route::delete('/tasks/checklists/{checklist}', [ProjectTaskController::class, 'deleteChecklistItem'])->name('tasks.checklists.destroy');

        // Task Material & Cable Consumption Tracking (BOM Integration)
        Route::post('/projects/{project}/tasks/{task}/materials', [ProjectTaskController::class, 'logMaterialConsumption'])->name('projects.tasks.materials.store');
        Route::post('/projects/{project}/material-consumptions', [ProjectTaskController::class, 'storeMaterialConsumption'])->name('projects.material-consumptions.store');
        Route::delete('/projects/{project}/material-consumptions/{consumption}', [ProjectTaskController::class, 'destroyMaterialConsumption'])->name('projects.material-consumptions.destroy');

        // Task Work Done Photos (Technician upload, Admin & Employee review)
        Route::post('/projects/{project}/tasks/{task}/photos', [ProjectTaskController::class, 'uploadPhotos'])->name('projects.tasks.photos.store');
        Route::get('/projects/task-photos/{photo}/view', [ProjectTaskController::class, 'viewPhoto'])->name('projects.tasks.photos.view');
        Route::delete('/projects/task-photos/{photo}', [ProjectTaskController::class, 'destroyPhoto'])->name('projects.tasks.photos.destroy');

        // Project Documents & Delivery Challans
        Route::post('/projects/{project}/documents', [ProjectDocumentController::class, 'store'])->name('projects.documents.store');
        Route::get('/projects/documents/{document}/download', [ProjectDocumentController::class, 'download'])->name('projects.documents.download');
        Route::get('/projects/documents/{document}/view', [ProjectDocumentController::class, 'view'])->name('projects.documents.view');
        Route::delete('/projects/documents/{document}', [ProjectDocumentController::class, 'destroy'])->name('projects.documents.destroy');
        Route::get('/documents/to-invoice', [ProjectDocumentController::class, 'toInvoice'])->name('documents.to-invoice');
        Route::post('/documents/mark-invoiced', [ProjectDocumentController::class, 'markInvoiced'])->name('documents.mark-invoiced');

        // Client Installation Sites
        Route::get('/sites/search', [SiteController::class, 'search'])->name('sites.search');
        Route::post('/sites/check-duplicate', [SiteController::class, 'checkDuplicate'])->name('sites.check-duplicate');
        Route::post('/sites/quick-create', [SiteController::class, 'quickCreateSiteProject'])->name('sites.quick-create');
        Route::resource('sites', SiteController::class)->middlewareFor('destroy', 'admin');

        // Daily-Wage Workers & Attendance Maintenance
        Route::get('/workers/overview', [WorkerController::class, 'overview'])->name('workers.overview');
        Route::get('/workers/attendance/export', [WorkerAttendanceController::class, 'export'])->name('workers.attendance.export');
        Route::get('/workers/attendance/check-date', [WorkerAttendanceController::class, 'checkDateAttendance'])->name('workers.attendance.check-date');
        Route::get('/workers/attendance', [WorkerAttendanceController::class, 'index'])->name('workers.attendance.index');
        Route::post('/workers/attendance', [WorkerAttendanceController::class, 'store'])->name('workers.attendance.store');
        Route::post('/workers/attendance/quick-mark', [WorkerAttendanceController::class, 'quickMark'])->name('workers.attendance.quick-mark');
        Route::post('/workers/attendance/batch-store', [WorkerAttendanceController::class, 'batchStore'])->name('workers.attendance.batch-store');
        Route::delete('/workers/attendance/{attendance}', [WorkerAttendanceController::class, 'destroy'])->name('workers.attendance.destroy');
        Route::get('/workers/work-output/check', [WorkerAttendanceController::class, 'checkWorkOutput'])->name('workers.work-output.check');
        Route::post('/workers/work-output', [WorkerAttendanceController::class, 'storeWorkOutput'])->name('workers.work-output.store');
        Route::post('/workers/quick-store', [WorkerController::class, 'quickStore'])->name('workers.quick-store');
        Route::post('/workers/quick-add', [WorkerController::class, 'quickStore'])->name('workers.quick-add');
        // Sign-up requests from the worker login page (admin only, checked in the controller)
        Route::patch('/workers/{worker}/approve', [WorkerController::class, 'approve'])->name('workers.approve');
        Route::delete('/workers/{worker}/reject', [WorkerController::class, 'reject'])->name('workers.reject');
        Route::resource('workers', WorkerController::class)->withTrashed(['show']);

        // Work Days & Attendance Logger
        Route::post('/projects/{project}/work-days', [WorkDayController::class, 'store'])->name('projects.work-days.store');
        Route::delete('/projects/{project}/work-days/{workDay}', [WorkDayController::class, 'destroy'])->name('projects.work-days.destroy');

        // IP Devices Registry & Configuration
        Route::post('/projects/{project}/devices', [IpDeviceController::class, 'store'])->name('projects.devices.store');
        Route::post('/projects/{project}/devices/bulk', [IpDeviceController::class, 'bulkStore'])->name('projects.devices.bulk');
        Route::post('/projects/{project}/devices/bulk-store', [IpDeviceController::class, 'bulkStore'])->name('projects.devices.bulk-store');
        Route::put('/projects/{project}/devices/{device}', [IpDeviceController::class, 'update'])->name('projects.devices.update');
        Route::delete('/projects/{project}/devices/{device}', [IpDeviceController::class, 'destroy'])->name('projects.devices.destroy');
        Route::post('/projects/{project}/devices/{device}/reveal', [IpDeviceController::class, 'revealPassword'])->name('projects.devices.reveal');
        Route::get('/projects/{project}/devices/export', [IpDeviceController::class, 'export'])->name('projects.devices.export');

        // Leads Management & Customer Registration (All Internal Users: Admin, Staff, Technician)
        Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
        Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
        Route::get('/leads/{lead}/vcard', [LeadController::class, 'downloadVcard'])->name('leads.vcard');

        // Quotations Operations
        Route::get('/leads/{lead}/quote', [QuotationController::class, 'create'])->name('quotations.create');
        Route::post('/leads/{lead}/quote', [QuotationController::class, 'store'])->name('quotations.store');
        Route::get('/quotations/create', [QuotationController::class, 'createGeneral'])->name('quotations.create-general');
        Route::get('/quotations/{quotation}/edit', [QuotationController::class, 'edit'])->name('quotations.edit');
        Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
        Route::delete('/quotations/{quotation}', [QuotationController::class, 'destroy'])->middleware('admin')->name('quotations.destroy');
        Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convertDocument'])->name('quotations.convert');
        Route::post('/quotations/{quotation}/clear-data', [QuotationController::class, 'clearData'])->name('quotations.clear-data');
        Route::post('/quotations/{quotation}/accept', [QuotationController::class, 'markAccepted'])->name('quotations.accept');
        Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->name('quotations.approve');
        Route::post('/quotations/{quotation}/set-format', [QuotationController::class, 'updateFormat'])->name('quotations.set-format');
        Route::post('/quotations/{quotation}/update-pricing', [QuotationController::class, 'updatePricing'])->name('quotations.update-pricing');
        Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'markRejected'])->name('quotations.reject');
        Route::match(['patch', 'post'], '/quotations/{quotation}/sent', [QuotationController::class, 'markSent'])->name('quotations.markSent');
        Route::post('/quotations/{quotation}/send-email', [QuotationController::class, 'sendEmail'])->name('quotations.send-email');
        Route::post('/quotations/{quotation}/payments', [QuotationController::class, 'storePayment'])->name('quotations.payments.store');
        Route::delete('/quotation-items/{item}', [QuotationController::class, 'destroyItem'])->name('quotation-items.destroy');
        Route::match(['post', 'patch'], '/quotation-items/{item}/hsn', [QuotationController::class, 'updateHsnCode'])->name('quotation-items.update-hsn');
        Route::delete('/quotation-items/{item}/hsn', [QuotationController::class, 'deleteHsnCode'])->name('quotation-items.delete-hsn');

        // Quotations Read-Only
        Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
        Route::get('/quotations/{quotation}/procurement-check', [QuotationController::class, 'procurementCheck'])->name('quotations.procurement-check');
        Route::post('/quotations/{quotation}/procurement-po', [QuotationController::class, 'generatePoFromShortage'])->name('quotations.procurement-po');
        Route::get('/quotations/{quotation}/preview/{format?}', [QuotationController::class, 'previewPage'])->name('quotations.preview');
        Route::get('/quotations/{quotation}/send-whatsapp', [QuotationController::class, 'sendWhatsApp'])->name('quotations.send-whatsapp');
        Route::post('/quotations/{quotation}/send-whatsapp-document', [QuotationController::class, 'sendWhatsAppDocument'])->name('quotations.send-whatsapp-document');
        Route::get('/quotations/{quotation}/pdf/{format?}', [QuotationController::class, 'downloadPdf'])->name('quotations.pdf');
        Route::get('/quotations/{quotation}/download-pdf/{format?}', [QuotationController::class, 'downloadPdf'])->name('quotations.download-pdf');
        Route::get('/quotations/{quotation}/download-eml', [QuotationController::class, 'downloadEml'])->name('quotations.download-eml');
        Route::post('/quotations/{quotation}/open-outlook', [QuotationController::class, 'openOutlook'])->name('quotations.open-outlook');
        Route::get('/quotations/{quotation}/vcard', [QuotationController::class, 'downloadVcard'])->name('quotations.vcard');

        // Invoices & Payments Write
        Route::get('/jobs/{job}/invoice/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/jobs/{job}/invoice', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->name('payments.store');
        Route::delete('/payments/{payment}', [InvoiceController::class, 'destroyPayment'])->middleware('admin')->name('payments.destroy');

        // AMC Contracts Write
        Route::get('/amcs/create', [AmcContractController::class, 'create'])->name('amcs.create');
        Route::post('/amcs', [AmcContractController::class, 'store'])->name('amcs.store');
        Route::patch('/amcs/{amc}/status', [AmcContractController::class, 'updateStatus'])->name('amcs.updateStatus');
        Route::delete('/amcs/{amc}', [AmcContractController::class, 'destroy'])->name('amcs.destroy');
        Route::post('/amc-visits/{visit}/assign', [AmcContractController::class, 'assignVisitTechnician'])->name('amc-visits.assign');
        Route::post('/amc-visits/{visit}/complete', [AmcContractController::class, 'completeVisit'])->name('amc-visits.complete');

        // Site Surveys Write
        Route::get('/site-surveys/create', [SiteSurveyController::class, 'create'])->name('site-surveys.create');
        Route::post('/site-surveys', [SiteSurveyController::class, 'store'])->name('site-surveys.store');
        Route::get('/site-surveys/{site_survey}/edit', [SiteSurveyController::class, 'edit'])->name('site-surveys.edit');
        Route::put('/site-surveys/{site_survey}', [SiteSurveyController::class, 'update'])->name('site-surveys.update');
        Route::delete('/site-surveys/{site_survey}', [SiteSurveyController::class, 'destroy'])->middleware('admin')->name('site-surveys.destroy');
        Route::post('/site-surveys/{site_survey}/photos', [SiteSurveyController::class, 'uploadPhotos'])->name('site-surveys.photos.upload');
        Route::delete('/site-surveys/photos/{photo}', [SiteSurveyController::class, 'destroyPhoto'])->name('site-surveys.photos.destroy');

        // Service Tickets Write
        Route::get('/service-tickets/create', [ServiceTicketController::class, 'create'])->name('service-tickets.create');
        Route::post('/service-tickets', [ServiceTicketController::class, 'store'])->name('service-tickets.store');
        Route::get('/service-tickets/{service_ticket}/edit', [ServiceTicketController::class, 'edit'])->name('service-tickets.edit');
        Route::put('/service-tickets/{service_ticket}', [ServiceTicketController::class, 'update'])->name('service-tickets.update');
        Route::delete('/service-tickets/{service_ticket}', [ServiceTicketController::class, 'destroy'])->middleware('admin')->name('service-tickets.destroy');
        Route::patch('/service-tickets/{service_ticket}/status', [ServiceTicketController::class, 'updateStatus'])->name('service-tickets.updateStatus');
        Route::post('/service-tickets/{service_ticket}/assign', [ServiceTicketController::class, 'assignTechnician'])->name('service-tickets.assign');
        Route::post('/service-tickets/{service_ticket}/accept', [ServiceTicketController::class, 'acceptRequest'])->name('service-tickets.accept');
        Route::post('/service-tickets/{service_ticket}/reject', [ServiceTicketController::class, 'rejectRequest'])->name('service-tickets.reject');
        Route::post('/service-tickets/simulate-email', [InboundEmailSupportController::class, 'simulate'])->name('service-tickets.simulate-email');

        // RMA & Warranty Claims Write
        Route::get('/rma/create', [RmaClaimController::class, 'create'])->name('rma.create');
        Route::post('/rma', [RmaClaimController::class, 'store'])->name('rma.store');
        Route::get('/rma/{rma}/edit', [RmaClaimController::class, 'edit'])->name('rma.edit');
        Route::put('/rma/{rma}', [RmaClaimController::class, 'update'])->name('rma.update');
        Route::delete('/rma/{rma}', [RmaClaimController::class, 'destroy'])->middleware('admin')->name('rma.destroy');
        Route::post('/rma/{rma}/dispatch', [RmaClaimController::class, 'dispatchToVendor'])->name('rma.dispatch');
        Route::post('/rma/{rma}/vendor-status', [RmaClaimController::class, 'updateVendorStatus'])->name('rma.vendor-status');
        Route::post('/rma/{rma}/resolution', [RmaClaimController::class, 'recordResolution'])->name('rma.resolution');

        // Jobs Read-Only
        Route::get('/jobs', [InstallationJobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{job}', [InstallationJobController::class, 'show'])->name('jobs.show');

        // Products Catalog & Autocomplete Search for Quotations (Admin & Staff & Technician)
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/search', [ProductController::class, 'search'])->name('products.search');

        // Admin Product Aliases Approval & Merge
        Route::middleware('admin')->prefix('admin/product-aliases')->name('admin.product-aliases.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ProductAliasController::class, 'index'])->name('index');
            Route::post('/{alias}/approve', [\App\Http\Controllers\ProductAliasController::class, 'approve'])->name('approve');
            Route::post('/{alias}/merge', [\App\Http\Controllers\ProductAliasController::class, 'merge'])->name('merge');
            Route::delete('/{alias}', [\App\Http\Controllers\ProductAliasController::class, 'destroy'])->name('destroy');
        });

        // Inventory Management Read-Only (Stock Overview & Audit Log)
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::get('/inventory/ledger', [StockLedgerController::class, 'index'])->name('inventory.ledger');

        // Installed Equipment & Warranty API
        Route::get('/api/equipment/lookup-serial', [EquipmentLookupController::class, 'lookup'])->middleware('internal')->name('equipment.lookup');
        Route::post('/api/equipment/lookup-serial', [EquipmentLookupController::class, 'lookup'])->middleware('internal')->name('equipment.lookup.post');

        // RMA & Warranty Claims Read-Only
        Route::get('/rma', [RmaClaimController::class, 'index'])->name('rma.index');
        Route::get('/rma/{rma}', [RmaClaimController::class, 'show'])->name('rma.show');
        Route::get('/rma/{rma}/dispatch-pdf', [RmaClaimController::class, 'downloadDispatchChallan'])->name('rma.dispatch-pdf');


        // Invoices Read-Only
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

        // AMC Contracts Read-Only
        Route::get('/amcs', [AmcContractController::class, 'index'])->name('amcs.index');
        Route::get('/amcs/{amc}', [AmcContractController::class, 'show'])->name('amcs.show');

        // Site Surveys Read-Only
        Route::get('/site-surveys', [SiteSurveyController::class, 'index'])->name('site-surveys.index');
        Route::get('/site-surveys/{site_survey}', [SiteSurveyController::class, 'show'])->name('site-surveys.show');

        // Service Tickets Read-Only
        Route::get('/service-tickets/export', [ServiceTicketController::class, 'exportCsv'])->name('service-tickets.export');
        Route::get('/service-tickets/export-pdf', [ServiceTicketController::class, 'exportPdf'])->name('service-tickets.export-pdf');
        Route::get('/service-tickets/lead-amc/{lead}', [ServiceTicketController::class, 'getLeadAmc'])->name('service-tickets.lead-amc');
        Route::get('/service-tickets', [ServiceTicketController::class, 'index'])->name('service-tickets.index');
        Route::get('/service-tickets/{service_ticket}', [ServiceTicketController::class, 'show'])->name('service-tickets.show');

        // Digital Job Completion Reports Read-Only
        Route::get('/jcr', [JobCompletionReportController::class, 'index'])->name('jcr.index');

        // Employee & Worker Attendance Overview (Sidebar Attendance landing page)
        Route::get('/attendance/overview', [AttendanceController::class, 'overview'])->name('attendance.overview');
        Route::get('/attendance/overview/export', [AttendanceController::class, 'exportOverview'])->name('attendance.overview.export');

        // Employee Attendance — Read-Only view (all internal users can see the dashboard)
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
        Route::get('/employee-works', [\App\Http\Controllers\EmployeeWorkController::class, 'index'])->name('employee.works.index');

        // Employee Leave Management & Requests (All internal workforce)
        Route::get('/attendance/leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
        Route::post('/attendance/leaves', [LeaveRequestController::class, 'store'])->name('leaves.store');
        Route::delete('/attendance/leaves/{leave}/cancel', [LeaveRequestController::class, 'cancel'])->name('leaves.cancel');

        // Expense & Travel Claims (All internal workforce: Staff & Technicians)
        Route::get('/finance/expenses', [ExpenseClaimController::class, 'index'])->name('finance.expenses.index');
        Route::post('/finance/expenses', [ExpenseClaimController::class, 'store'])->name('finance.expenses.store');
        Route::delete('/finance/expenses/{claim}/cancel', [ExpenseClaimController::class, 'cancel'])->name('finance.expenses.cancel');

        // Documentation & Architecture Data Flow PDF
        Route::get('/docs/data-flow-diagram', function () {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('docs.data_flow_pdf');
            return $pdf->stream('CCTV_CRM_Module_Data_Flow_Diagram.pdf');
        })->name('docs.data-flow-pdf');

        // Admin to Technician Workflow Guide PDF
        Route::get('/docs/admin-technician-workflow', function () {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('docs.admin_technician_workflow_pdf');
            $pdf->setPaper('a4', 'portrait');
            return $pdf->stream('Admin_to_Technician_Workflow_Guide.pdf');
        })->name('docs.admin-technician-workflow-pdf');
    });

    // JCR Sign-off Wizard & Report Views (Technicians + Internal Staff)
    Route::get('/jcr/{jobCompletionReport}', [JobCompletionReportController::class, 'show'])->name('jcr.show');
    Route::get('/jcr/{jobCompletionReport}/pdf', [JobCompletionReportController::class, 'downloadPdf'])->name('jcr.download-pdf');
    Route::get('/jobs/{job}/sign-off', [JobCompletionReportController::class, 'createForJob'])->name('jcr.create-job');
    Route::get('/service-tickets/{ticket}/sign-off', [JobCompletionReportController::class, 'createForTicket'])->name('jcr.create-ticket');
    Route::get('/amc-visits/{visit}/sign-off', [JobCompletionReportController::class, 'createForAmcVisit'])->name('jcr.create-visit');
    Route::post('/jcr', [JobCompletionReportController::class, 'store'])->name('jcr.store');

    // The equipment controller only blocks customers, so daily-wage workers need the internal check
    Route::middleware(['internal'])->group(function () {
        // Installed Equipment & Hardware Registry (Technicians + Internal Staff â€” except destroy)
        Route::resource('equipment', InstalledEquipmentController::class)->except(['destroy']);

        // Barcode & Serial Number Instant Lookup API
        Route::get('/api/equipment/lookup', [EquipmentLookupController::class, 'lookup'])->name('api.equipment.lookup-serial');
    });
});

Route::middleware(['auth', 'technician'])->prefix('technician')->name('technician.')->group(function () {
    Route::get('/dashboard', [TechnicianPortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/jobs/{job}/status', [TechnicianPortalController::class, 'updateJobStatus'])->name('jobs.updateStatus');
    Route::post('/amc-visits/{visit}/complete', [TechnicianPortalController::class, 'completeAmcVisit'])->name('amc-visits.complete');
    Route::post('/service-tickets/{ticket}/update', [TechnicianPortalController::class, 'updateServiceTicket'])->name('service-tickets.update');
    Route::get('/surveys/{siteSurvey}', [TechnicianPortalController::class, 'showSurvey'])->name('surveys.show');
    Route::post('/surveys/{siteSurvey}/complete', [TechnicianPortalController::class, 'completeSurvey'])->name('surveys.complete');
    Route::post('/tasks/{task}/log-time', [TechnicianPortalController::class, 'logTaskTime'])->name('tasks.log-time');
    Route::post('/tasks/{task}/status', [TechnicianPortalController::class, 'updateTaskStatus'])->name('tasks.updateStatus');
});

// PWA Admin & Employee Start URL Route (Direct entry for PIT ADMIN)
Route::get('/erp/start', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isTechnician()) {
            return redirect()->route('technician.dashboard');
        }
        return redirect()->route('dashboard');
    }

    // Guest users opening PIT ADMIN app: redirect to Admin & Employee login
    return redirect()->route('login', ['source' => 'app']);
})->name('erp.start');

// PWA Field Tasks Start URL Route (Direct entry for PIT FIELD)
Route::get('/field/tasks', function (\Illuminate\Http\Request $request) {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isTechnician()) {
            return redirect()->route('technician.dashboard');
        }
        return redirect()->route('dashboard');
    }

    // Guest users opening PIT FIELD app: redirect to Technician login
    $techLoginRoute = config('app.login_portal') === 'technician' ? 'login' : 'field.login';
    return redirect()->route($techLoginRoute, ['source' => 'app']);
})->name('field.tasks');

// PWA Root Web Manifest (public, no auth, application/manifest+json)
// When deployed on the dedicated Technician service (LOGIN_PORTAL=technician), serves PIT FIELD manifest.
Route::get('/manifest.json', function () {
    $path = config('app.login_portal') === 'technician'
        ? public_path('field/manifest.webmanifest')
        : public_path('manifest.json');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/manifest+json',
        'Cache-Control' => 'public, max-age=3600',
        'Access-Control-Allow-Origin' => '*',
    ]);
})->name('pwa.manifest');

// PWA Root Service Worker (public, no auth, application/javascript)
Route::get('/sw.js', function () {
    $path = public_path('sw.js');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Service-Worker-Allowed' => '/',
    ]);
})->name('pwa.sw');

// PWA Field Web Manifest (public, no auth, application/manifest+json)
Route::get('/field/manifest.webmanifest', function () {
    $path = public_path('field/manifest.webmanifest');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/manifest+json',
        'Cache-Control' => 'public, max-age=3600',
        'Access-Control-Allow-Origin' => '*',
    ]);
})->name('field.manifest');

// PWA Field Service Worker (public, no auth, application/javascript)
Route::get('/field/sw.js', function () {
    $path = public_path('field/sw.js');
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Service-Worker-Allowed' => '/field/',
    ]);
})->name('field.sw');

// Public PWA Icons (200 OK without auth)
Route::get('/icons/{filename}', function ($filename) {
    $path = public_path('icons/' . basename($filename));
    if (file_exists($path)) {
        return response(file_get_contents($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
    abort(404);
})->where('filename', '.*\.png$')->name('field.icons');

// PWA Offline Fallback Page
Route::get('/offline', function () {
    return view('offline');
})->name('offline');

// English / Tamil switch on the technician and field pages
Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

// Staff & Admin ERP Login Aliases
Route::get('/staff/login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'create'])->name('staff.login');
Route::post('/staff/login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])->name('staff.login.post');
Route::get('/admin/login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'create'])->name('admin.login');
Route::get('/customer/login', fn() => redirect()->route('login'))->name('customer.login');
Route::get('/staff', fn() => redirect('/staff/login'));

// Local-only Scanner Diagnostics & Live Test Harness
if (app()->environment('local')) {
    Route::get('/dev/scan-test', function () {
        return view('dev.scan-test');
    })->name('dev.scan-test');
}

require __DIR__ . '/auth.php';
