<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\InstallationJob;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    use \App\Http\Controllers\Concerns\ListsRecords;

    public function index(Request $request)
    {
        $query = Invoice::with('quotation.lead');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('invoice_no', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhereHas('quotation.lead', function($l) use ($search) {
                      $l->where('customer_name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('phone', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('site_address', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $this->applyListSort($query, $request, [
            'date_desc'  => ['invoice_date', 'desc'],
            'date_asc'   => ['invoice_date', 'asc'],
            'due_asc'    => ['due_date', 'asc'],
            'total_desc' => ['total', 'desc'],
        ]);
        $invoices = $query->paginate($this->listPerPage($request))->withQueryString();
        return view('invoices.index', compact('invoices'));
    }

    public function create(InstallationJob $job)
    {
        if ($job->invoice) {
            return redirect()->route('invoices.show', $job->invoice)
                ->with('status', 'An invoice already exists for this job.');
        }

        if ($job->status !== 'completed') {
            return back()->with('status', 'Only completed jobs can be invoiced.');
        }

        $job->load('quotation.items', 'quotation.lead');

        return view('invoices.create', compact('job'));
    }

    public function store(StoreInvoiceRequest $request, InstallationJob $job)
    {
        if ($job->invoice) {
            return redirect()->route('invoices.show', $job->invoice);
        }

        $validated = $request->validated();
        $quotation = $job->quotation;

        $subtotal = (float) $quotation->subtotal;
        $discount = min((float) ($validated['discount'] ?? 0.0), $subtotal);
        $taxPercent = (float) ($validated['tax_percent'] ?? $quotation->tax_percent);
        $taxableAmount = $subtotal - $discount;
        $taxAmount = $taxableAmount * ($taxPercent / 100.0);
        $total = $taxableAmount + $taxAmount;

        $lead = $quotation->lead;
        $companySettings = \App\Models\GatewaySetting::getSettings();
        $companyStateCode = $companySettings->company_state_code ?: '33';
        
        $customerGstin = trim((string) ($lead?->gstin ?? ''));
        $posState = $lead?->state ?: ($companySettings->company_state ?: 'Tamil Nadu');
        $posCode  = $lead?->state_code ?: $companyStateCode;
        $isIntraState = ($posCode === $companyStateCode);
        $isB2b = !empty($customerGstin);

        $cgst = $isIntraState ? round($taxAmount / 2.0, 2) : 0.00;
        $sgst = $isIntraState ? round($taxAmount - $cgst, 2) : 0.00;
        $igst = !$isIntraState ? round($taxAmount, 2) : 0.00;

        $invoice = Invoice::create([
            'installation_job_id'   => $job->id,
            'quotation_id'          => $quotation->id,
            'invoice_no'            => 'INV-' . now()->format('Ymd') . '-' . str_pad((string) (Invoice::count() + 1), 4, '0', STR_PAD_LEFT),
            'invoice_date'          => $validated['invoice_date'],
            'due_date'              => $validated['due_date'] ?? null,
            'subtotal'              => $subtotal,
            'discount'              => $discount,
            'tax_percent'           => $taxPercent,
            'tax_amount'            => $taxAmount,
            'place_of_supply'       => $posState,
            'place_of_supply_code'  => $posCode,
            'is_b2b'                => $isB2b,
            'is_reverse_charge'     => false,
            'cgst_amount'           => $cgst,
            'sgst_amount'           => $sgst,
            'igst_amount'           => $igst,
            'total'                 => $total,
            'status'                => 'unpaid',
            'notes'                 => $validated['notes'] ?? null,
        ]);

        return redirect()->route('invoices.show', $invoice)->with('status', 'Invoice created with GST computation.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('installationJob.quotation.lead', 'quotation.items', 'payments.recordedBy');
        return view('invoices.show', compact('invoice'));
    }

    public function storePayment(
        StorePaymentRequest $request,
        Invoice $invoice,
        \App\Services\PaymentReceiptService $receiptService
    ) {
        $validated = $request->validated();
        $receiptNo = Payment::generateReceiptNumber();
        $payment = null;

        DB::transaction(function () use ($validated, $invoice, $receiptNo, &$payment) {
            $payment = $invoice->payments()->create([
                ...$validated,
                'receipt_no'   => $receiptNo,
                'quotation_id' => $invoice->quotation_id,
                'recorded_by'  => auth()->id(),
            ]);

            $invoice->recalculatePaymentStatus();
        });

        if ($payment) {
            $receiptService->sendReceiptNotifications($payment);
        }

        return back()->with('status', "Payment of â‚¹{$payment->amount} recorded (Receipt #{$receiptNo}). Receipt dispatched to customer!");
    }

    public function destroyPayment(Payment $payment)
    {
        $invoice = $payment->invoice;
        $payment->delete();
        $invoice->recalculatePaymentStatus();

        return back()->with('status', 'Payment removed.');
    }
}
