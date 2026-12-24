<?php

namespace App\Http\Controllers;

use App\Helpers\GstHelper;
use App\Http\Requests\StoreQuotationRequest;
use App\Models\GatewaySetting;
use App\Models\Lead;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Supplier;
use App\Services\DocumentSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\Process\Process;

class QuotationController extends Controller
{
    public function create(Request $request, Lead $lead): View
    {
        $suppliers = \App\Models\Supplier::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'company_name', 'phone', 'categories', 'brands_supplied']);
        $leads = Lead::orderBy('customer_name')->get(['id', 'customer_name', 'phone', 'gstin', 'site_address']);
        $docType = in_array($request->query('doc_type'), ['quotation', 'challan', 'invoice'], true)
            ? $request->query('doc_type')
            : 'quotation';
        if (Auth::user()?->isTechnician() && $docType === 'invoice') {
            abort(403, 'Technicians can only create Quotations and Delivery Challans.');
        }
        $nextFormatNumbers = [
            '1' => Quotation::nextUniqueNumber($docType, '1'),
            '2' => Quotation::nextUniqueNumber($docType, '2'),
            '3' => Quotation::nextUniqueNumber($docType, '3'),
        ];

        $prefillMergedItems = [];
        $mergedDcNumbers = null;
        $mergeDcIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('merge_dc_ids', '')))));
        if (!empty($mergeDcIds)) {
            $mergedDcs = Quotation::with(['lead', 'items.product'])
                ->where('doc_type', 'challan')
                ->whereNull('invoiced_by_id')
                ->whereIn('id', $mergeDcIds)
                ->orderBy('id')
                ->get();

            if ($mergedDcs->isNotEmpty()) {
                $lead = $mergedDcs->first()->lead ?? $lead;
                $mergedDcNumbers = $mergedDcs->map(fn ($dc) => $dc->getFormattedChallanNo($dc->pdf_format ?? '1'))->implode(', ');

                $grouped = [];
                foreach ($mergedDcs as $dc) {
                    foreach ($dc->items as $it) {
                        $pid = $it->product_id ?: '';
                        $name = trim((string) ($it->item_name ?? ''));
                        $price = (float) ($it->unit_price ?? 0);
                        $tax = (float) ($it->tax_percent ?? 18);
                        $key = strtolower($pid . '|' . $name . '|' . $price . '|' . $tax);
                        if (!isset($grouped[$key])) {
                            $grouped[$key] = [
                                'product_id'  => $it->product_id,
                                'item_name'   => $name,
                                'description' => $it->description ?? '',
                                'hsn_code'    => $it->hsn_code ?: ($it->product?->hsn_code ?? ''),
                                'quantity'    => (float) $it->quantity,
                                'unit'        => $it->unit ?: ($it->product?->unit ?? 'Nos'),
                                'unit_price'  => $price,
                                'tax_percent' => $tax,
                            ];
                        } else {
                            $grouped[$key]['quantity'] += (float) $it->quantity;
                        }
                    }
                }
                $prefillMergedItems = array_values($grouped);
            }
        }

        return view('quotations.create', compact('lead', 'leads', 'suppliers', 'docType', 'nextFormatNumbers', 'prefillMergedItems', 'mergedDcNumbers'));
    }

    public function createGeneral(Request $request): View
    {
        $lead = null;
        $leads = Lead::orderBy('customer_name')->get(['id', 'customer_name', 'phone', 'gstin', 'site_address']);
        $suppliers = \App\Models\Supplier::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'company_name', 'phone', 'categories', 'brands_supplied']);
        $docType = in_array($request->query('doc_type'), ['quotation', 'challan', 'invoice'], true)
            ? $request->query('doc_type')
            : 'quotation';
        if (Auth::user()?->isTechnician() && $docType === 'invoice') {
            abort(403, 'Technicians can only create Quotations and Delivery Challans.');
        }
        $nextFormatNumbers = [
            '1' => Quotation::nextUniqueNumber($docType, '1'),
            '2' => Quotation::nextUniqueNumber($docType, '2'),
            '3' => Quotation::nextUniqueNumber($docType, '3'),
        ];

        $prefillMergedItems = [];
        $mergedDcNumbers = null;
        $mergeDcIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('merge_dc_ids', '')))));
        if (!empty($mergeDcIds)) {
            $mergedDcs = Quotation::with(['lead', 'items.product'])
                ->where('doc_type', 'challan')
                ->whereNull('invoiced_by_id')
                ->whereIn('id', $mergeDcIds)
                ->orderBy('id')
                ->get();

            if ($mergedDcs->isNotEmpty()) {
                $lead = $mergedDcs->first()->lead ?? $lead;
                $mergedDcNumbers = $mergedDcs->map(fn ($dc) => $dc->getFormattedChallanNo($dc->pdf_format ?? '1'))->implode(', ');

                $grouped = [];
                foreach ($mergedDcs as $dc) {
                    foreach ($dc->items as $it) {
                        $pid = $it->product_id ?: '';
                        $name = trim((string) ($it->item_name ?? ''));
                        $price = (float) ($it->unit_price ?? 0);
                        $tax = (float) ($it->tax_percent ?? 18);
                        $key = strtolower($pid . '|' . $name . '|' . $price . '|' . $tax);
                        if (!isset($grouped[$key])) {
                            $grouped[$key] = [
                                'product_id'  => $it->product_id,
                                'item_name'   => $name,
                                'description' => $it->description ?? '',
                                'hsn_code'    => $it->hsn_code ?: ($it->product?->hsn_code ?? ''),
                                'quantity'    => (float) $it->quantity,
                                'unit'        => $it->unit ?: ($it->product?->unit ?? 'Nos'),
                                'unit_price'  => $price,
                                'tax_percent' => $tax,
                            ];
                        } else {
                            $grouped[$key]['quantity'] += (float) $it->quantity;
                        }
                    }
                }
                $prefillMergedItems = array_values($grouped);
            }
        }

        return view('quotations.create', compact('lead', 'leads', 'suppliers', 'docType', 'nextFormatNumbers', 'prefillMergedItems', 'mergedDcNumbers'));
    }

    public function store(StoreQuotationRequest $request, Lead $lead): RedirectResponse
    {
        $data = $request->validated();
        $isTech = Auth::user()?->isTechnician();

        $quotation = DB::transaction(function () use ($data, $lead, $isTech) {
            $subtotal = 0;

            // Fetch catalog product prices if technician or employee submitted items without price or missing product_id
            $processedItems = [];
            foreach ($data['items'] as $item) {
                $qty = (float) $item['quantity'];
                $price = isset($item['unit_price']) && is_numeric($item['unit_price']) ? (float) $item['unit_price'] : 0;
                
                $catalogProduct = null;
                if (!empty($item['product_id'])) {
                    $catalogProduct = \App\Models\Product::find($item['product_id']);
                }
                if (!$catalogProduct && !empty($item['item_name'])) {
                    $like = \App\Support\SearchHelper::likeOperator();
                    $catalogProduct = \App\Models\Product::where('name', $like, trim($item['item_name']))
                        ->orWhere('sku', $like, trim($item['item_name']))
                        ->first();
                    if ($catalogProduct) {
                        $item['product_id'] = $catalogProduct->id;
                    }
                }

                if ($price <= 0 && $catalogProduct && (float) $catalogProduct->unit_price > 0) {
                    $price = (float) $catalogProduct->unit_price;
                }
                $item['unit_price'] = $price;
                $lineTotal = $qty * $price;
                $subtotal += $lineTotal;

                $processedItems[] = [
                    'item' => $item,
                    'line_total' => $lineTotal,
                ];
            }

            $requestedDiscount = (float) ($data['discount'] ?? 0);
            $discount = min($requestedDiscount, $subtotal);

            $taxPercent = (float) ($data['tax_percent'] ?? 18);
            $taxableAmount = max(0.0, $subtotal - $discount);
            $discountRatio = $subtotal > 0 ? ($taxableAmount / $subtotal) : 1.0;
            $taxAmount = 0.0;
            foreach ($processedItems as &$entryRef) {
                $rawItemTax = $entryRef['item']['tax_percent'] ?? null;
                $itemTaxPercent = ($rawItemTax !== null && $rawItemTax !== '' && is_numeric($rawItemTax))
                    ? (float) $rawItemTax
                    : $taxPercent;
                $entryRef['tax_percent'] = $itemTaxPercent;
                $taxAmount += ((float) $entryRef['line_total'] * $discountRatio) * ($itemTaxPercent / 100);
            }
            unset($entryRef);
            $taxAmount = round($taxAmount, 2);
            $grandTotal = (float) round($taxableAmount + $taxAmount, 0, PHP_ROUND_HALF_UP);

            // Technicians and employees create immediate usable quotations without blocking approval gates
            $status = 'draft';

            $docType = in_array($data['doc_type'] ?? 'quotation', ['quotation', 'challan', 'invoice'], true)
                ? ($data['doc_type'] ?? 'quotation')
                : 'quotation';
            if ($isTech && $docType === 'invoice') {
                abort(403, 'Technicians cannot create Tax Invoices.');
            }
            $pdfFormat = in_array($data['pdf_format'] ?? '1', ['1', '2', '3', '4']) ? ($data['pdf_format'] ?? '1') : '1';
            $quoteDateStr = (string) ($data['quotation_date'] ?? now()->toDateString());

            // Prevent accidental double-click / duplicate submission within 15 seconds
            $recentDuplicate = Quotation::where('lead_id', $lead->id)
                ->where('doc_type', $docType)
                ->where('total', $grandTotal)
                ->whereDate('quotation_date', $quoteDateStr)
                ->where('created_at', '>=', now()->subSeconds(15))
                ->first();
            if ($recentDuplicate) {
                return redirect()
                    ->route('quotations.show', $recentDuplicate)
                    ->with('status', "Duplicate submission prevented — opened existing {$recentDuplicate->display_no}.");
            }

            $generatedNo = DocumentSequenceService::nextQuotationDocumentNumber($docType, $pdfFormat, $quoteDateStr);

            $quotation = Quotation::create([
                'lead_id' => $lead->id,
                'created_by' => Auth::id(),
                'quotation_no' => $generatedNo,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'total' => $grandTotal,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'pdf_format' => $pdfFormat,
                'pricing_mode' => $data['pricing_mode'] ?? 'itemized',
                'doc_type' => $docType,
            ]);

            if ($docType === 'invoice' && $request->filled('merge_dc_ids')) {
                $mergeDcIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->input('merge_dc_ids', '')))));
                if (!empty($mergeDcIds)) {
                    Quotation::where('doc_type', 'challan')
                        ->whereNull('invoiced_by_id')
                        ->whereIn('id', $mergeDcIds)
                        ->update(['invoiced_by_id' => $quotation->id]);
                }
            }

            foreach ($processedItems as $entry) {
                $item = $entry['item'];
                $itemHsn = null;
                if (Auth::user()->isAdmin() && array_key_exists('hsn_code', $item)) {
                    $itemHsn = !empty($item['hsn_code']) ? trim($item['hsn_code']) : null;
                    if (!empty($item['product_id'])) {
                        \App\Models\Product::where('id', $item['product_id'])->update(['hsn_code' => $itemHsn]);
                    }
                } elseif (!empty($item['product_id'])) {
                    $prodForHsn = \App\Models\Product::find($item['product_id']);
                    if ($prodForHsn && !empty($prodForHsn->hsn_code)) {
                        $itemHsn = trim($prodForHsn->hsn_code);
                    }
                }

                $enteredPrice = (float) ($item['unit_price'] ?? 0);
                if (!empty($item['product_id']) && $enteredPrice > 0) {
                    \App\Models\Product::where('id', $item['product_id'])
                        ->where(function ($q) {
                            $q->whereNull('unit_price')->orWhere('unit_price', '<=', 0);
                        })
                        ->update(['unit_price' => $enteredPrice]);
                }

                $quotation->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => (float) $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price' => (float) $item['unit_price'],
                    'tax_percent' => $entry['tax_percent'] ?? $taxPercent,
                    'total' => $entry['line_total'],
                    'hsn_code' => $itemHsn,
                ]);
            }

            $lead->update([
                'status' => 'quoted',
            ]);

            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => null,
                'to_status' => $status,
                'notes' => $isTech
                    ? 'Field technician ' . Auth::user()->name . ' created quotation with ' . count($processedItems) . ' items with on-site pricing (Grand Total: ' . \App\Support\Inr::money($grandTotal) . ').'
                    : 'Quotation created by ' . Auth::user()->name . '.',
            ]);

            return $quotation;
        });

        // Notify Admin whenever a field technician or employee creates a quotation
        if ($isTech || Auth::user()?->isStaff()) {
            \App\Services\HeaderNotificationService::notifyAdminOfFieldQuotation($quotation, Auth::user());
        }

        if ($isTech) {
            return redirect()
                ->route('technician.dashboard')
                ->with('status', "Quotation #{$quotation->quotation_no} created! On-site pricing recorded (Grand Total: " . \App\Support\Inr::money($quotation->total) . "). Admin has been alerted to preview the quotation format.");
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', "Quotation #{$quotation->quotation_no} created successfully.");
    }

    public function show(Quotation $quotation): View
    {
        $quotation->load([
            'lead',
            'items.product',
            'installationJob',
            'statusHistories.changedBy',
        ]);

        $whatsappMonthlyCount = \App\Models\NotificationLog::where('channel', 'whatsapp')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $quotedShortageItems = collect();
        if (($quotation->doc_type ?? 'quotation') === 'quotation' && Auth::user()?->isOffice()) {
            foreach ($quotation->items as $item) {
                if ($item->isService()) {
                    continue;
                }
                $product = $item->product;
                if ($product && $product->isService()) {
                    continue;
                }
                $stock = $product ? (float) $product->stock_quantity : 0.0;
                $required = (float) $item->quantity;
                if ($stock <= 0 || $stock < $required) {
                    $shortfall = max(0.0, $required - max(0.0, $stock));
                    $quotedShortageItems->push([
                        'product_id' => $item->product_id,
                        'item_name' => $item->item_name,
                        'unit' => $item->unit ?: ($product?->unit ?: 'nos'),
                        'in_stock' => $stock,
                        'quoted_qty' => $required,
                        'net_diff' => $stock - $required,
                        'shortfall' => $shortfall,
                        'is_out' => $stock <= 0,
                    ]);
                }
            }
        }

        return view('quotations.show', compact('quotation', 'whatsappMonthlyCount', 'quotedShortageItems'));
    }

    public function previewPage(Request $request, Quotation $quotation, ?string $format = null): View
    {
        $quotation->load([
            'lead',
            'items.product',
        ]);

        if (!$format || !in_array($format, ['1', '2', '3'])) {
            $format = in_array($quotation->pdf_format ?? '1', ['1', '2', '3']) ? $quotation->pdf_format : '1';
        }

        $pricingMode = $request->query('pricing_mode', $quotation->pricing_mode ?? 'itemized');
        if (!in_array($pricingMode, ['itemized', 'total_only'])) {
            $pricingMode = 'itemized';
        }

        $docType = $request->query('doc_type', $quotation->doc_type ?? 'quotation');
        if (!in_array($docType, ['quotation', 'challan', 'invoice'])) {
            $docType = 'quotation';
        }
        if (Auth::user()?->isTechnician() && $docType === 'invoice') {
            abort(403, 'Technicians cannot generate Tax Invoice format.');
        }

        $quotation->pricing_mode = $pricingMode;
        $quotation->doc_type = $docType;

        return view('quotations.preview', compact('quotation', 'format', 'pricingMode', 'docType'));
    }

    public function downloadPdf(Request $request, Quotation $quotation, ?string $format = null)
    {
        $quotation->load(['lead', 'items']);

        if (!$format || !in_array($format, ['1', '2', '3', '4'])) {
            $format = in_array($quotation->pdf_format ?? '1', ['1', '2', '3', '4']) ? $quotation->pdf_format : '1';
        }

        $pricingMode = $request->query('pricing_mode', $quotation->pricing_mode ?? 'itemized');
        if (in_array($pricingMode, ['itemized', 'total_only'])) {
            $quotation->pricing_mode = $pricingMode;
        }

        $docType = $request->query('doc_type', $quotation->doc_type ?? 'quotation');
        if (!in_array($docType, ['quotation', 'challan', 'invoice'])) {
            $docType = 'quotation';
        }
        if (Auth::user()?->isTechnician() && $docType === 'invoice') {
            abort(403, 'Technicians cannot generate Tax Invoice format.');
        }
        $quotation->doc_type = $docType;

        $viewName = $docType === 'challan'
            ? 'quotations.pdf.challan_format' . (in_array((string) $format, ['1', '2', '3']) ? $format : '1')
            : 'quotations.pdf.format' . $format;
        $pdf = Pdf::loadView($viewName, compact('quotation', 'docType'));

        $safeCustomer = \Illuminate\Support\Str::slug($quotation->lead?->customer_name ?? 'customer', '_');
        $prefix = match ($docType) {
            'challan' => 'Delivery_Challan_',
            'invoice' => 'Tax_Invoice_',
            default   => 'Quotation_',
        };
        $refNum = match ($docType) {
            'challan' => $quotation->getFormattedChallanNo($format),
            'invoice' => $quotation->getFormattedInvoiceNo($format),
            default   => $quotation->quotation_no,
        };
        $cleanRef = preg_replace('/[^A-Za-z0-9_\-]/', '_', $refNum);
        $filename = $prefix . $cleanRef . ($safeCustomer ? '_' . $safeCustomer : '') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Build the Quotation PDF, HTML body, and RFC-822 (.eml) draft payload.
     */
    private function buildEmlDraft(Request $request, Quotation $quotation): array
    {
        $quotation->loadMissing(['lead', 'items.product']);

        $format = $request->input('pdf_format', $quotation->pdf_format ?? '1');
        if (!in_array((string) $format, ['1', '2', '3', '4'])) {
            $format = '1';
        }

        $pricingMode = $request->input('pricing_mode', $quotation->pricing_mode ?? 'itemized');
        if (!in_array((string) $pricingMode, ['itemized', 'total_only'])) {
            $pricingMode = 'itemized';
        }

        $quotation->pricing_mode = $pricingMode;

        // Compile Quotation PDF
        $pdf = Pdf::loadView('quotations.pdf.format' . $format, compact('quotation'));
        $pdfContent = $pdf->output();

        $recipientEmail = trim((string) $request->input('email', ''));
        if ($recipientEmail === '') {
            $recipientEmail = trim((string) ($quotation->lead?->email ?? $quotation->customer_email ?? ''));
        }
        $customerName = trim((string) ($quotation->lead?->customer_name ?? $quotation->customer_name ?? 'Customer'));
        if ($customerName === '') {
            $customerName = 'Customer';
        }
        $subject        = trim((string) $request->input('subject', "Official Quotation #{$quotation->quotation_no} - CCTV Installation & Security Proposal"));
        $customNote     = trim((string) $request->input('custom_note', ''));

        $safeCustomer = \Illuminate\Support\Str::slug($customerName, '_');
        $pdfFilename = "Quotation_{$quotation->quotation_no}" . ($safeCustomer ? "_{$safeCustomer}" : '') . ".pdf";
        $emlFilename = "Draft_Quotation_{$quotation->quotation_no}" . ($safeCustomer ? "_{$safeCustomer}" : '') . ".eml";

        $dateFormatted = $quotation->quotation_date ? $quotation->quotation_date->format('d M Y') : now()->format('d M Y');
        $validUntilFormatted = $quotation->valid_until ? $quotation->valid_until->format('d M Y') : now()->addDays(15)->format('d M Y');
        $pricingModeLabel = $pricingMode === 'total_only' ? 'Turnkey Total Cost' : 'Itemized with Product Costs';

        // Plain text body - strictly proposal summary & notice that PDF is attached. NO download links!
        $plainBody = "Dear {$customerName},\r\n\r\n"
            . "Thank you for contacting Precision IT Systems regarding your CCTV surveillance and security requirements.\r\n"
            . "Please find attached your official quotation proposal and pricing schedule:\r\n\r\n"
            . "Quotation Number : #{$quotation->quotation_no}\r\n"
            . "Date             : {$dateFormatted}\r\n"
            . "Valid Until      : {$validUntilFormatted}\r\n"
            . "Pricing Format   : {$pricingModeLabel}\r\n"
            . "Grand Total      : " . \App\Support\Inr::money($quotation->total) . "\r\n\r\n";

        if ($customNote !== '') {
            $plainBody .= "Special Note from Engineering Team:\r\n{$customNote}\r\n\r\n";
        }

        $plainBody .= "The official signed PDF document ({$pdfFilename}) has been automatically attached to this email for your review and records.\r\n\r\n"
            . "Please feel free to reply directly to this email or contact us if you have any questions.\r\n\r\n"
            . "Best Regards,\r\n"
            . "Engineering & Sales Team\r\n"
            . "Precision IT Systems";

        // HTML version
        $htmlBody = "<div style=\"font-family: Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.6;\">"
            . "<p>Dear <strong>" . e($customerName) . "</strong>,</p>"
            . "<p>Thank you for contacting <strong>Precision IT Systems</strong> regarding your CCTV surveillance and security requirements. Please find attached your official quotation proposal and pricing schedule:</p>"
            . "<table style=\"border-collapse: collapse; margin: 16px 0; font-size: 13px;\">"
            . "<tr><td style=\"padding: 4px 12px 4px 0; color: #64748b;\">Quotation Number:</td><td><strong>#" . e($quotation->quotation_no) . "</strong></td></tr>"
            . "<tr><td style=\"padding: 4px 12px 4px 0; color: #64748b;\">Date:</td><td>" . e($dateFormatted) . "</td></tr>"
            . "<tr><td style=\"padding: 4px 12px 4px 0; color: #64748b;\">Valid Until:</td><td>" . e($validUntilFormatted) . "</td></tr>"
            . "<tr><td style=\"padding: 4px 12px 4px 0; color: #64748b;\">Grand Total:</td><td><strong style=\"color: #2563eb; font-size: 15px;\">" . \App\Support\Inr::money($quotation->total) . "</strong></td></tr>"
            . "</table>";

        if ($customNote !== '') {
            $htmlBody .= "<div style=\"background-color: #f8fafc; border-left: 4px solid #3b82f6; padding: 10px 14px; margin: 16px 0;\">"
                . "<strong>Special Note:</strong><br>" . nl2br(e($customNote)) . "</div>";
        }

        $htmlBody .= "<p style=\"background: #ecfdf5; border: 1px solid #a7f3d0; padding: 10px 14px; border-radius: 6px; color: #065f46; font-weight: bold;\">"
            . "📎 The signed proposal document (<strong>" . e($pdfFilename) . "</strong>) is attached to this email."
            . "</p>"
            . "<p>Please feel free to reply directly to this email or call us if you have any questions.</p>"
            . "<p>Best Regards,<br><strong>Engineering &amp; Sales Team</strong><br>Precision IT Systems</p>"
            . "</div>";

        $boundaryMixed = '=_MixedBoundary_' . md5(uniqid((string) time(), true));
        $boundaryAlt   = '=_AltBoundary_' . md5(uniqid((string) (time() + 1), true));

        $fromAddress = config('mail.from.address', 'sales@cctvcrm.com');
        $fromName    = config('mail.from.name', 'Precision IT Systems');

        $eml = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$fromAddress}>\r\n";
        if ($recipientEmail !== '') {
            if ($customerName !== 'Customer') {
                $eml .= "To: =?UTF-8?B?" . base64_encode($customerName) . "?= <{$recipientEmail}>\r\n";
            } else {
                $eml .= "To: <{$recipientEmail}>\r\n";
            }
        }
        $eml .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $eml .= "Date: " . date('r') . "\r\n";
        $eml .= "MIME-Version: 1.0\r\n";
        $eml .= "X-Unsent: 1\r\n"; // Informs Outlook / Windows Mail to open as an unsent draft in compose mode!
        $eml .= "Content-Type: multipart/mixed; boundary=\"{$boundaryMixed}\"\r\n\r\n";

        // Body section (multipart/alternative)
        $eml .= "--{$boundaryMixed}\r\n";
        $eml .= "Content-Type: multipart/alternative; boundary=\"{$boundaryAlt}\"\r\n\r\n";

        // Plain text part
        $eml .= "--{$boundaryAlt}\r\n";
        $eml .= "Content-Type: text/plain; charset=UTF-8; format=flowed\r\n";
        $eml .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $eml .= $plainBody . "\r\n\r\n";

        // HTML part
        $eml .= "--{$boundaryAlt}\r\n";
        $eml .= "Content-Type: text/html; charset=UTF-8\r\n";
        $eml .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $eml .= $htmlBody . "\r\n\r\n";
        $eml .= "--{$boundaryAlt}--\r\n\r\n";

        // Attachment part
        $eml .= "--{$boundaryMixed}\r\n";
        $eml .= "Content-Type: application/pdf; name=\"{$pdfFilename}\"\r\n";
        $eml .= "Content-Disposition: attachment; filename=\"{$pdfFilename}\"\r\n";
        $eml .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $eml .= chunk_split(base64_encode($pdfContent)) . "\r\n";
        $eml .= "--{$boundaryMixed}--\r\n";

        return [
            'eml' => $eml,
            'emlFilename' => $emlFilename,
            'pdfContent' => $pdfContent,
            'pdfFilename' => $pdfFilename,
            'recipientEmail' => $recipientEmail,
            'customerName' => $customerName,
            'subject' => $subject,
            'htmlBody' => $htmlBody,
        ];
    }

    /**
     * Generate and stream a standard RFC-822 (.eml) draft file with embedded Base64 PDF attachment.
     * When opened in Windows, Outlook immediately opens the message in Compose mode with the PDF attached!
     */
    public function downloadEml(Request $request, Quotation $quotation)
    {
        $draft = $this->buildEmlDraft($request, $quotation);

        return response($draft['eml'], 200, [
            'Content-Type'        => 'message/rfc822',
            'Content-Disposition' => 'attachment; filename="' . $draft['emlFilename'] . '"',
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Automatically launch Microsoft Outlook on local Windows with the Quotation PDF attached,
     * eliminating manual file downloads and manual attachment steps.
     */
    public function openOutlook(Request $request, Quotation $quotation): JsonResponse
    {
        $isLocalhost = in_array($request->ip(), ['127.0.0.1', '::1'], true)
            || in_array($request->getHost(), ['127.0.0.1', 'localhost'], true);

        if (PHP_OS_FAMILY !== 'Windows' || !$isLocalhost) {
            return response()->json([
                'launched' => false,
                'fallback' => 'download_eml',
            ]);
        }

        $draft = $this->buildEmlDraft($request, $quotation);

        $baseTempDir = storage_path('app/temp/outlook');
        File::ensureDirectoryExists($baseTempDir);

        // Clean up temp folders older than 1 hour so disk space stays tidy
        foreach (File::directories($baseTempDir) as $oldDir) {
            if (@filemtime($oldDir) < time() - 3600) {
                File::deleteDirectory($oldDir);
            }
        }

        $runDir = $baseTempDir . DIRECTORY_SEPARATOR . uniqid('draft_', true);
        File::ensureDirectoryExists($runDir);

        $pdfPath = $runDir . DIRECTORY_SEPARATOR . $draft['pdfFilename'];
        $emlPath = $runDir . DIRECTORY_SEPARATOR . $draft['emlFilename'];
        $payloadPath = $runDir . DIRECTORY_SEPARATOR . 'payload.json';
        $ps1Path = $runDir . DIRECTORY_SEPARATOR . 'launch_outlook.ps1';

        File::put($pdfPath, $draft['pdfContent']);
        File::put($emlPath, $draft['eml']);
        File::put($payloadPath, json_encode([
            'to' => $draft['recipientEmail'],
            'subject' => $draft['subject'],
            'htmlBody' => $draft['htmlBody'],
            'pdfPath' => $pdfPath,
            'emlPath' => $emlPath,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $psScript = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
$payload = Get-Content -LiteralPath $args[0] -Raw -Encoding UTF8 | ConvertFrom-Json

try {
    $outlook = New-Object -ComObject Outlook.Application
    $mail = $outlook.CreateItem(0)
    if ($payload.to) { $mail.To = $payload.to }
    if ($payload.subject) { $mail.Subject = $payload.subject }
    $mail.HTMLBody = $payload.htmlBody
    [void]$mail.Attachments.Add($payload.pdfPath)
    $mail.Display()
    Write-Output "COM_OK"
    exit 0
} catch {
    # Classic Outlook COM not available; fall back to New Outlook (olk.exe) or default .eml handler
}

$olk = Get-Command "olk.exe" -ErrorAction SilentlyContinue
if ($olk) {
    Start-Process -FilePath $olk.Source -ArgumentList "`"$($payload.emlPath)`""
    Write-Output "OLK_OK"
    exit 0
}

Start-Process -FilePath $payload.emlPath
Write-Output "SHELL_OK"
exit 0
POWERSHELL;

        File::put($ps1Path, $psScript);

        $process = new Process([
            'powershell',
            '-NoProfile',
            '-NonInteractive',
            '-ExecutionPolicy',
            'Bypass',
            '-File',
            $ps1Path,
            $payloadPath,
        ]);
        $process->setTimeout(20);
        $process->run();

        if (!$process->isSuccessful()) {
            return response()->json([
                'launched' => false,
                'fallback' => 'download_eml',
                'error' => trim($process->getErrorOutput()),
            ]);
        }

        return response()->json([
            'launched' => true,
            'mode' => trim($process->getOutput()),
            'filename' => $draft['pdfFilename'],
        ]);
    }

    public function publicPdf(Request $request, Quotation $quotation, ?string $format = '1')
    {
        $quotation->load(['lead', 'items']);

        if (!in_array($format, ['1', '2', '3', '4'])) {
            $format = in_array($quotation->pdf_format ?? '1', ['1', '2', '3', '4']) ? $quotation->pdf_format : '1';
        }

        if (!in_array($format, ['1', '2', '3', '4'])) {
            $format = '1';
        }

        $pricingMode = $request->query('pricing_mode', $quotation->pricing_mode ?? 'itemized');
        if (in_array($pricingMode, ['itemized', 'total_only'])) {
            $quotation->pricing_mode = $pricingMode;
        }

        $docType = $request->query('doc_type', $quotation->doc_type ?? 'quotation');
        if (!in_array($docType, ['quotation', 'challan', 'invoice'])) {
            $docType = 'quotation';
        }
        if (Auth::user()?->isTechnician() && $docType === 'invoice') {
            abort(403, 'Technicians cannot generate Tax Invoice format.');
        }
        $quotation->doc_type = $docType;

        $viewName = $docType === 'challan'
            ? 'quotations.pdf.challan_format' . (in_array((string) $format, ['1', '2', '3']) ? $format : '1')
            : 'quotations.pdf.format' . $format;
        $pdf = Pdf::loadView($viewName, compact('quotation', 'docType'));

        $safeCustomer = \Illuminate\Support\Str::slug($quotation->lead?->customer_name ?? 'customer', '_');
        $prefix = match ($docType) {
            'challan' => 'Delivery_Challan_',
            'invoice' => 'Tax_Invoice_',
            default   => 'Quotation_',
        };
        $refNum = match ($docType) {
            'challan' => $quotation->getFormattedChallanNo($format),
            'invoice' => $quotation->getFormattedInvoiceNo($format),
            default   => $quotation->quotation_no,
        };
        $cleanRef = preg_replace('/[^A-Za-z0-9_\-]/', '_', $refNum);
        $filename = $prefix . $cleanRef . ($safeCustomer ? '_' . $safeCustomer : '') . '_format' . $format . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Dispatch and automatically open WhatsApp with the customer's phone number and quotation summary.
     */
    public function sendWhatsApp(Request $request, Quotation $quotation)
    {
        $quotation->load(['lead', 'items.product']);

        $format = $request->input('format', '1');
        if (!in_array($format, ['1', '2', '3', '4'])) {
            $format = '1';
        }

        $pricingMode = $request->input('pricing_mode', $quotation->pricing_mode ?? 'itemized');
        if (!in_array($pricingMode, ['itemized', 'total_only'])) {
            $pricingMode = 'itemized';
        }

        $fmtUpdates = [];
        if ($quotation->pdf_format !== $format) $fmtUpdates['pdf_format'] = $format;
        if ($quotation->pricing_mode !== $pricingMode) $fmtUpdates['pricing_mode'] = $pricingMode;
        if (!empty($fmtUpdates)) {
            $quotation->update($fmtUpdates);
        }

        $customPhone = $request->input('phone');
        $customName = $request->input('customer_name');

        if ($quotation->lead) {
            $updates = [];
            if (!empty($customPhone) && $quotation->lead->phone !== $customPhone) {
                $updates['phone'] = $customPhone;
            }
            if (!empty($customName) && $quotation->lead->customer_name !== $customName) {
                $updates['customer_name'] = $customName;
            }
            if (!empty($updates)) {
                $quotation->lead->update($updates);
                $quotation->load('lead');
            }
        } elseif (!empty($customName) || !empty($customPhone)) {
            // Automatically add new customer to contacts (Lead model) if quotation had no lead
            $lead = \App\Models\Lead::create([
                'customer_name' => $customName ?: 'Customer',
                'phone'         => $customPhone ?: '',
                'source'        => 'quotation',
                'status'        => 'contacted',
                'created_by'    => Auth::id(),
            ]);
            $quotation->update(['lead_id' => $lead->id]);
            $quotation->load('lead');
        }

        $customMsg = $request->input('custom_message');
        $phone = $quotation->getWhatsAppPhone($customPhone);
        $message = $customMsg ?: $quotation->getWhatsAppFormattedMessage($format, $pricingMode, $docType);

        if (in_array($quotation->status, ['draft', 'approved'])) {
            $prevStatus = $quotation->status;
            $quotation->update([
                'status'  => 'sent',
                'sent_at' => now(),
            ]);

            $quotation->statusHistories()->create([
                'changed_by'  => Auth::id(),
                'from_status' => $prevStatus,
                'to_status'   => 'sent',
                'notes'       => "Quotation PDF (Format {$format}, {$pricingMode}) shared with customer via WhatsApp (" . ($phone ?: 'No Phone') . ").",
            ]);
        } else {
            $quotation->statusHistories()->create([
                'changed_by'  => Auth::id(),
                'from_status' => $quotation->status,
                'to_status'   => $quotation->status,
                'notes'       => "Quotation PDF (Format {$format}, {$pricingMode}) re-shared with customer via WhatsApp (" . ($phone ?: 'No Phone') . ").",
            ]);
        }

        // Record in Notification Log for full auditability
        try {
            \App\Models\NotificationLog::create([
                'channel'         => 'whatsapp',
                'event_type'      => 'quotation_sent',
                'recipient_type'  => 'customer',
                'recipient_name'  => $quotation->lead?->customer_name ?? 'Customer',
                'recipient_phone' => $phone,
                'recipient_email' => $quotation->lead?->email,
                'subject'         => "Quotation #{$quotation->quotation_no} (Format {$format})",
                'message_body'    => $message,
                'action_url'      => URL::signedRoute('quotations.public-pdf', ['quotation' => $quotation, 'format' => $format, 'pricing_mode' => $pricingMode]),
                'status'          => 'sent',
                'reference_type'  => get_class($quotation),
                'reference_id'    => $quotation->id,
                'sent_at'         => now(),
                'created_by'      => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Quotation WhatsApp NotificationLog write failed: " . $e->getMessage());
        }

        $whatsappUrl = $quotation->getWhatsAppUrl($format, $customPhone, $customMsg, $pricingMode);
        $webUrl = $quotation->getWhatsAppWebUrl($format, $customPhone, $customMsg, $pricingMode);
        $appUrl = $quotation->getWhatsAppAppUrl($format, $customPhone, $customMsg, $pricingMode);
        $smsUrl = $quotation->getSmsUrl($format, $customPhone, $customMsg);
        $pdfUrl = route('quotations.pdf', ['quotation' => $quotation, 'format' => $format, 'pricing_mode' => $pricingMode]);
        $vcardUrl = route('quotations.vcard', $quotation);

        if ($request->expectsJson() || $request->ajax()) {
            $monthlyCount = \App\Models\NotificationLog::where('channel', 'whatsapp')
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count();

            return response()->json([
                'success'        => true,
                'whatsapp_url'   => $whatsappUrl,
                'web_url'        => $webUrl,
                'app_url'        => $appUrl,
                'sms_url'        => $smsUrl,
                'pdf_url'        => $pdfUrl,
                'vcard_url'      => $vcardUrl,
                'format'         => $format,
                'phone'          => $phone,
                'customer_name'  => $quotation->lead?->customer_name ?? 'Customer',
                'message'        => $message,
                'is_saved'       => !empty($phone),
                'monthly_count'  => $monthlyCount,
            ]);
        }

        return redirect()->away($whatsappUrl);
    }

    /**
     * Dispatch Quotation PDF Document directly into customer WhatsApp chat via Cloud API.
     * Meta Policy: First 1,000 non-template messages inside 24h window are free (₹0).
     */
    public function sendWhatsAppDocument(Request $request, Quotation $quotation): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'phone'          => ['required', 'string'],
            'customer_name'  => ['nullable', 'string'],
            'format'         => ['nullable', 'in:1,2,3,4'],
            'pricing_mode'   => ['nullable', 'in:itemized,total_only'],
            'custom_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $phone = $validated['phone'];
        $format = $validated['format'] ?? $quotation->pdf_format ?? '1';
        $pricingMode = $validated['pricing_mode'] ?? $quotation->pricing_mode ?? 'itemized';
        $caption = $validated['custom_message'] ?? null;

        // Auto-save phone to customer profile if provided/updated
        if ($quotation->lead && !empty($phone)) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            if ($quotation->lead->phone !== $cleanPhone && $quotation->lead->phone !== $phone) {
                $quotation->lead->update(['phone' => $phone]);
            }
            if (!empty($validated['customer_name']) && $quotation->lead->customer_name !== $validated['customer_name']) {
                $quotation->lead->update(['customer_name' => $validated['customer_name']]);
            }
        }

        $result = \App\Services\WhatsAppCloudService::sendQuotationDocument($quotation, $phone, $caption, $format, $pricingMode);

        $monthlyCount = \App\Models\NotificationLog::where('channel', 'whatsapp')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return response()->json([
            'success'        => $result['success'],
            'error'          => $result['error'],
            'message_id'     => $result['message_id'],
            'requires_setup' => $result['requires_setup'],
            'rate_used'      => 'First 1,000 non-template messages per business number each month are free',
            'cost'           => '₹0',
            'window'         => 'Inside 24-hour window (after customer messaged first)',
            'monthly_count'  => $monthlyCount,
        ]);
    }

    /**
     * Dispatch Quotation Email with automatic PDF attachment.
     *
     * @return array{success: bool, error: ?string}
     */
    public function dispatchQuotationEmail(
        Quotation $quotation,
        string $recipientEmail,
        ?string $subject = null,
        ?string $customMessage = null,
        ?string $pdfFormat = null,
        ?string $pricingMode = null
    ): array {
        $pdfFormat = $pdfFormat ?: ($quotation->pdf_format ?? '1');
        $pricingMode = $pricingMode ?: ($quotation->pricing_mode ?? 'itemized');

        // Persist any updated format or pricing mode selected
        if ($quotation->pdf_format !== $pdfFormat || $quotation->pricing_mode !== $pricingMode) {
            $quotation->update([
                'pdf_format'   => $pdfFormat,
                'pricing_mode' => $pricingMode,
            ]);
        }

        // 1. Synchronize & persist customer email to Lead record if empty or updated
        if ($quotation->lead && ($quotation->lead->email !== $recipientEmail)) {
            $quotation->lead->update(['email' => $recipientEmail]);
        }

        // 2. Apply Dynamic SMTP Configuration & Dispatch Email with Attached PDF
        \App\Services\MailConfigService::applyDynamicMailConfig();

        $isLiveSmtp = \App\Services\MailConfigService::isSmtpConfigured();

        if (!$isLiveSmtp) {
            // Write to log for local file audit/troubleshooting
            try {
                \Illuminate\Support\Facades\Mail::to($recipientEmail)
                    ->send(new \App\Mail\QuotationEmailWithPdf($quotation, $customMessage, $subject, $pdfFormat, $pricingMode));
            } catch (\Throwable $e) {
                // ignore local log driver errors
            }

            // Record in Notification Log as 'logged_only'
            \App\Models\NotificationLog::create([
                'channel'         => 'email',
                'event_type'      => 'quotation_sent',
                'recipient_type'  => 'customer',
                'recipient_name'  => $quotation->lead?->customer_name ?? 'Customer',
                'recipient_phone' => $quotation->lead?->phone,
                'recipient_email' => $recipientEmail,
                'subject'         => $subject ?: "Official Quotation #{$quotation->quotation_no}",
                'message_body'    => $customMessage ?: "Quotation #{$quotation->quotation_no} with PDF attached.",
                'action_url'      => URL::signedRoute('quotations.public-pdf', ['quotation' => $quotation, 'format' => $pdfFormat]),
                'status'          => 'failed',
                'error_message'   => 'Live SMTP server is not configured in Settings. Email was saved to local log instead of customer inbox.',
                'reference_type'  => get_class($quotation),
                'reference_id'    => $quotation->id,
                'sent_at'         => now(),
                'created_by'      => Auth::id(),
            ]);

            return [
                'success'     => false,
                'is_log_mode' => true,
                'error'       => 'Live SMTP is not configured in CRM Settings. Please configure SMTP in Settings > Alert Gateways, or use Gmail Web to dispatch directly from your browser.',
            ];
        }

        $emailStatus = 'sent';
        $errorMessage = null;

        try {
            \Illuminate\Support\Facades\Mail::to($recipientEmail)
                ->send(new \App\Mail\QuotationEmailWithPdf($quotation, $customMessage, $subject, $pdfFormat, $pricingMode));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Quotation email dispatch failed to {$recipientEmail}: " . $e->getMessage());
            $emailStatus = 'failed';
            $errorMessage = $e->getMessage();
        }

        // 3. Record in Notification Log for full auditability
        \App\Models\NotificationLog::create([
            'channel'         => 'email',
            'event_type'      => 'quotation_sent',
            'recipient_type'  => 'customer',
            'recipient_name'  => $quotation->lead?->customer_name ?? 'Customer',
            'recipient_phone' => $quotation->lead?->phone,
            'recipient_email' => $recipientEmail,
            'subject'         => $subject ?: "Official Quotation #{$quotation->quotation_no}",
            'message_body'    => $customMessage ?: "Quotation #{$quotation->quotation_no} with PDF attached emailed to customer.",
            'action_url'      => URL::signedRoute('quotations.public-pdf', ['quotation' => $quotation, 'format' => $pdfFormat]),
            'status'          => $emailStatus,
            'error_message'   => $errorMessage,
            'reference_type'  => get_class($quotation),
            'reference_id'    => $quotation->id,
            'sent_at'         => now(),
            'created_by'      => Auth::id(),
        ]);

        if ($emailStatus === 'sent') {
            // Update status to 'sent' if currently 'draft' or 'approved'
            if (in_array($quotation->status, ['draft', 'approved'])) {
                $prevStatus = $quotation->status;
                $quotation->update([
                    'status'  => 'sent',
                    'sent_at' => now(),
                ]);

                $quotation->statusHistories()->create([
                    'changed_by'  => Auth::id(),
                    'from_status' => $prevStatus,
                    'to_status'   => 'sent',
                    'notes'       => "Quotation PDF automatically emailed to customer ({$recipientEmail}).",
                ]);
            } else {
                $quotation->statusHistories()->create([
                    'changed_by'  => Auth::id(),
                    'from_status' => $quotation->status,
                    'to_status'   => $quotation->status,
                    'notes'       => "Quotation PDF re-emailed to customer ({$recipientEmail}).",
                ]);
            }

            return ['success' => true, 'error' => null];
        }

        return ['success' => false, 'error' => $errorMessage];
    }

    /**
     * Send Quotation to customer via email with PDF document attached.
     */
    public function sendEmail(Request $request, Quotation $quotation): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'email'          => ['required', 'email'],
            'subject'        => ['nullable', 'string', 'max:255'],
            'custom_message' => ['nullable', 'string', 'max:2000'],
            'pdf_format'     => ['nullable', 'in:1,2,3,4'],
            'pricing_mode'   => ['nullable', 'in:itemized,total_only'],
            'smtp_username'  => ['nullable', 'string', 'max:255'],
            'smtp_password'  => ['nullable', 'string', 'max:255'],
            'smtp_host'      => ['nullable', 'string', 'max:255'],
            'smtp_port'      => ['nullable', 'integer'],
            'smtp_encryption'=> ['nullable', 'string', 'max:10'],
        ]);

        // Save on-the-fly SMTP credentials if supplied from the Quick Setup drawer
        if ($request->filled('smtp_username') && $request->filled('smtp_password')) {
            $settings = \App\Models\GatewaySetting::getSettings();
            $smtpUser = trim((string) $request->input('smtp_username'));
            $isGmail = str_contains(strtolower($smtpUser), '@gmail.com');
            $rawPass = trim((string) $request->input('smtp_password'));
            if (preg_match('/^[a-zA-Z]{4}\s+[a-zA-Z]{4}\s+[a-zA-Z]{4}\s+[a-zA-Z]{4}$/', $rawPass)) {
                $rawPass = str_replace(' ', '', $rawPass);
            }
            $settings->update([
                'smtp_mailer'       => 'smtp',
                'smtp_host'         => $request->input('smtp_host') ?: ($isGmail ? 'smtp.gmail.com' : 'smtp.gmail.com'),
                'smtp_port'         => (int) ($request->input('smtp_port') ?: ($isGmail ? 465 : 587)),
                'smtp_encryption'   => $request->input('smtp_encryption') ?: ($isGmail ? 'ssl' : 'tls'),
                'smtp_username'     => $smtpUser,
                'smtp_password'     => $rawPass,
                'smtp_from_address' => $smtpUser,
                'smtp_from_name'    => $settings->smtp_from_name ?: config('app.name', 'Precision IT Systems'),
            ]);
            \App\Services\MailConfigService::applyDynamicMailConfig();
        }

        $recipientEmail = $validated['email'];
        $subject        = $validated['subject'] ?? null;
        $customMessage  = $validated['custom_message'] ?? null;
        $pdfFormat      = $validated['pdf_format'] ?? $quotation->pdf_format ?? '1';
        $pricingMode    = $validated['pricing_mode'] ?? $quotation->pricing_mode ?? 'itemized';

        $result = $this->dispatchQuotationEmail(
            $quotation,
            $recipientEmail,
            $subject,
            $customMessage,
            $pdfFormat,
            $pricingMode
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'     => $result['success'],
                'is_log_mode' => $result['is_log_mode'] ?? false,
                'message'     => $result['success']
                    ? "Official Quotation #{$quotation->quotation_no} with attached PDF has been successfully dispatched to {$recipientEmail}!"
                    : ($result['error'] ?? 'SMTP delivery error'),
                'error'       => $result['error'],
            ]);
        }

        if (!$result['success']) {
            return back()->with('error', "Failed to send email to {$recipientEmail}: {$result['error']}. Please check your SMTP mail settings in .env.");
        }

        $mailer = config('mail.default', 'log');
        $note = $mailer === 'log' ? ' (Note: MAIL_MAILER=log in .env, email was written to log file. Configure SMTP in .env to deliver real emails to inbox).' : '';

        return back()->with('status', "Official Quotation #{$quotation->quotation_no} with attached PDF has been successfully emailed to {$recipientEmail}!{$note}");
    }

    /**
     * Admin & Office review and approval of field quotation pricing & product details.
     */
    public function approve(Request $request, Quotation $quotation): RedirectResponse
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isOffice()) {
            abort(403, 'Unauthorized action.');
        }

        if (!in_array($quotation->status, ['pending_approval', 'draft'])) {
            return back()->with('status', 'Quotation is already approved or processed.');
        }

        $oldStatus = $quotation->status;
        $chosenFormat = $request->input('pdf_format', $quotation->pdf_format ?? '1');
        if (!in_array($chosenFormat, ['1', '2', '3', '4'])) {
            $chosenFormat = '1';
        }
        $chosenPricingMode = $request->input('pricing_mode', $quotation->pricing_mode ?? 'itemized');
        if (!in_array($chosenPricingMode, ['itemized', 'total_only'])) {
            $chosenPricingMode = 'itemized';
        }

        DB::transaction(function () use ($quotation, $oldStatus, $chosenFormat, $chosenPricingMode) {
            $quotation->update([
                'status'       => 'approved',
                'pdf_format'   => $chosenFormat,
                'pricing_mode' => $chosenPricingMode,
                'approved_by'  => Auth::id(),
                'approved_at'  => now(),
            ]);

            $formatName = Quotation::FORMATS[$chosenFormat] ?? 'Format ' . $chosenFormat;
            $modeName = Quotation::PRICING_MODES[$chosenPricingMode] ?? 'With Product Cost & Total';

            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => $oldStatus,
                'to_status' => 'approved',
                'notes' => 'Pricing, scope, ' . $formatName . ' format (' . $modeName . ') approved by ' . Auth::user()->name . '. Ready for client dispatch.',
            ]);

            // Notify technician that their quotation has been approved
            if ($quotation->created_by && $quotation->creator) {
                try {
                    \App\Models\NotificationLog::create([
                        'channel' => 'email',
                        'event_type' => 'quotation_approved',
                        'recipient_type' => 'technician',
                        'recipient_name' => $quotation->creator->name,
                        'recipient_email' => $quotation->creator->email,
                        'recipient_phone' => $quotation->creator->phone,
                        'subject' => "Quotation #{$quotation->quotation_no} Approved",
                        'message_body' => "Admin " . Auth::user()->name . " approved quotation #{$quotation->quotation_no} for " . ($quotation->lead?->customer_name ?? 'Client') . ". You can now share it via WhatsApp & Email.",
                        'action_url' => route('quotations.show', $quotation),
                        'status' => 'delivered',
                        'reference_type' => get_class($quotation),
                        'reference_id' => $quotation->id,
                        'sent_at' => now(),
                        'created_by' => Auth::id(),
                    ]);
                } catch (\Throwable $e) {}
            }
        });

        \Illuminate\Support\Facades\Cache::flush();

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', "Quotation #{$quotation->quotation_no} approved successfully! The technician can now share it with the customer.");
    }

    public function markAccepted(Quotation $quotation): RedirectResponse
    {
        if (!in_array($quotation->status, ['draft', 'approved', 'sent'])) {
            return back()->with(
                'status',
                'Only draft, approved, or sent quotations can be accepted.'
            );
        }

        $oldStatus = $quotation->status;

        DB::transaction(function () use ($quotation, $oldStatus) {
            $quotation->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            $quotation->lead->update([
                'status' => 'won',
            ]);

            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => $oldStatus,
                'to_status' => 'accepted',
                'notes' => 'Customer accepted the quotation.',
            ]);
        });

        $quotation->load(['items.product', 'lead']);

        // Check whether any quoted hardware product has zero stock or insufficient stock (shortage)
        $hasShortage = false;
        foreach ($quotation->items as $item) {
            if ($item->isService()) {
                continue;
            }

            $product = $item->product;
            if ($product && !$product->isService()) {
                $stock = (float) $product->stock_quantity;
                $required = (float) $item->quantity;
                if ($stock <= 0 || $stock < $required) {
                    $hasShortage = true;
                    break;
                }
            }
        }

        if ($hasShortage && Auth::user()->isOffice()) {
            return redirect()
                ->route('quotations.procurement-check', $quotation)
                ->with('status', '✓ Quotation accepted! Warehouse stock analysis detected zero or low stock for quoted items. Review deficit and purchase orders below.');
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', 'Customer response recorded: Quotation accepted successfully.');
    }

    /**
     * Dedicated procurement shortage review page: displays ONLY low-stock and zero-stock
     * products from this accepted quotation for analysis by Admins and Employees.
     */
    public function procurementCheck(Quotation $quotation): View|RedirectResponse
    {
        if (!Auth::user()->isOffice()) {
            abort(403, 'Unauthorized. Only Office management and staff can view procurement deficit analysis.');
        }

        $quotation->load(['items.product', 'lead']);

        $suppliers = Supplier::where('is_active', true)
            ->orderBy('name')
            ->get();

        $shortageItems = [];
        $totalEstimatedCost = 0.0;
        $totalUnitsToOrder = 0;

        foreach ($quotation->items as $item) {
            // Exclude service, installation, labor, and testing items — POs are strictly for physical hardware procurement
            if ($item->isService()) {
                continue;
            }

            $product = $item->product;
            if ($product && $product->isService()) {
                continue;
            }

            $stock = $product ? (float) $product->stock_quantity : 0.0;
            $required = (float) $item->quantity;

            $isZeroStock = ($stock <= 0);
            $isLowStock = ($stock > 0 && $stock < $required);

            // ONLY include products that have zero stock or low stock (insufficient to fulfill the quote)
            if ($isZeroStock || $isLowStock) {
                $deficit = max(0, $required - max(0, $stock));
                if ($deficit <= 0) {
                    $deficit = $required;
                }

                $unitCost = (float) ($product?->cost_price ?: ($product?->unit_price ?: (float) $item->unit_price));
                $lineCost = round($deficit * $unitCost, 2);
                $totalEstimatedCost += $lineCost;
                $totalUnitsToOrder += $deficit;

                // Match suggested supplier based on product category if available
                $suggestedSupplierId = $suppliers->first()?->id;
                if ($product && $product->category) {
                    $matchingSupplier = $suppliers->first(function ($s) use ($product) {
                        return is_array($s->categories)
                            ? in_array($product->category, $s->categories)
                            : str_contains((string) $s->categories, (string) $product->category);
                    });
                    if ($matchingSupplier) {
                        $suggestedSupplierId = $matchingSupplier->id;
                    }
                }

                $shortageItems[] = [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'item_name' => $item->item_name,
                    'sku' => $product?->sku ?? 'CUSTOM',
                    'category' => $product?->category ?? 'General Hardware',
                    'unit' => $item->unit ?: 'Nos',
                    'quoted_quantity' => $required,
                    'stock_on_hand' => $stock,
                    'is_zero_stock' => $isZeroStock,
                    'is_low_stock' => $isLowStock,
                    'order_quantity' => $deficit,
                    'unit_cost' => $unitCost,
                    'tax_rate' => (float) ($product?->tax_rate ?: 18.0),
                    'total_cost' => $lineCost,
                    'suggested_supplier_id' => $suggestedSupplierId,
                ];
            }
        }

        return view('quotations.procurement_shortage', compact(
            'quotation',
            'shortageItems',
            'suppliers',
            'totalEstimatedCost',
            'totalUnitsToOrder'
        ));
    }

    /**
     * Generate Purchase Order(s) from analyzed quotation shortage items. Admin only.
     */
    public function generatePoFromShortage(Request $request, Quotation $quotation): RedirectResponse
    {
        // Only Admin can view and purchase the orders
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized action. Only Administrators can generate and execute purchase orders.');
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:quotation_items,id'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.supplier_id' => ['required', 'exists:suppliers,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'expected_delivery_date' => ['nullable', 'date'],
        ]);

        $settings = GatewaySetting::first();
        $companyStateCode = $settings?->company_state_code ?: '33';
        $seqService = app(DocumentSequenceService::class);

        // Group by supplier (excluding service items)
        $grouped = [];
        foreach ($validated['items'] as $itemData) {
            $qItem = QuotationItem::with('product')->find($itemData['item_id']);
            if ($qItem && $qItem->isService()) {
                continue;
            }
            $grouped[$itemData['supplier_id']][] = $itemData;
        }

        $createdPOs = [];

        DB::transaction(function () use ($grouped, $quotation, $validated, $companyStateCode, $seqService, &$createdPOs) {
            foreach ($grouped as $supplierId => $items) {
                $supplier = Supplier::findOrFail($supplierId);
                $vendorStateCode = $supplier->gst_number ? GstHelper::extractStateCode($supplier->gst_number) : null;
                $poNumber = $seqService->nextPurchaseOrderNumber();

                $subtotal = 0.0;
                $cgstTotal = 0.0;
                $sgstTotal = 0.0;
                $igstTotal = 0.0;

                foreach ($items as $it) {
                    $qItem = QuotationItem::with('product')->find($it['item_id']);
                    if ($qItem && $qItem->isService()) {
                        continue;
                    }
                    $qty = (int) $it['quantity'];
                    $cost = (float) $it['unit_cost'];
                    $taxRate = (float) ($it['tax_rate'] ?? 18.0);
                    $lineSubtotal = round($qty * $cost, 2);
                    $subtotal += $lineSubtotal;

                    $taxSplit = GstHelper::calculateTaxSplit($lineSubtotal, $taxRate, $vendorStateCode, $companyStateCode);
                    $cgstTotal += $taxSplit['cgst_amount'];
                    $sgstTotal += $taxSplit['sgst_amount'];
                    $igstTotal += $taxSplit['igst_amount'];
                }

                $taxAmount = round($cgstTotal + $sgstTotal + $igstTotal, 2);
                $grandTotal = round($subtotal + $taxAmount, 2);

                $po = PurchaseOrder::create([
                    'supplier_id' => $supplierId,
                    'project_id' => null,
                    'po_number' => $poNumber,
                    'order_date' => now()->toDateString(),
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?? now()->addDays(5)->toDateString(),
                    'status' => PurchaseOrder::STATUS_DRAFT,
                    'subtotal' => $subtotal,
                    'tax_percent' => 18.00,
                    'tax_amount' => $taxAmount,
                    'cgst_amount' => $cgstTotal,
                    'sgst_amount' => $sgstTotal,
                    'igst_amount' => $igstTotal,
                    'total' => $grandTotal,
                    'payment_status' => 'unpaid',
                    'amount_paid' => 0.00,
                    'notes' => "Quotation #{$quotation->quotation_no} Shortage Order for {$quotation->lead->customer_name}. " . ($validated['notes'] ?? ''),
                    'created_by' => Auth::id(),
                ]);

                foreach ($items as $it) {
                    $qItem = QuotationItem::with('product')->findOrFail($it['item_id']);
                    if ($qItem->isService()) {
                        continue;
                    }
                    $qty = (int) $it['quantity'];
                    $cost = (float) $it['unit_cost'];
                    $taxRate = (float) ($it['tax_rate'] ?? 18.0);
                    $lineSubtotal = round($qty * $cost, 2);
                    $taxSplit = GstHelper::calculateTaxSplit($lineSubtotal, $taxRate, $vendorStateCode, $companyStateCode);

                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'product_id' => $it['product_id'] ?? $qItem->product_id,
                        'item_name' => $qItem->item_name,
                        'sku' => $qItem->product?->sku ?? 'CUSTOM',
                        'unit_cost' => $cost,
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'total_cost' => $lineSubtotal,
                        'tax_rate' => $taxRate,
                        'cgst_rate' => $taxSplit['cgst_rate'],
                        'cgst_amount' => $taxSplit['cgst_amount'],
                        'sgst_rate' => $taxSplit['sgst_rate'],
                        'sgst_amount' => $taxSplit['sgst_amount'],
                        'igst_rate' => $taxSplit['igst_rate'],
                        'igst_amount' => $taxSplit['igst_amount'],
                    ]);
                }

                $createdPOs[] = $po;
            }
        });

        $firstPo = $createdPOs[0] ?? null;
        if ($firstPo) {
            return redirect()
                ->route('purchase-orders.show', $firstPo)
                ->with('status', "✓ Purchase Order {$firstPo->po_number} generated for quoted stock shortage! You can now analyze and download the PO PDF immediately for purchasing.")
                ->with('show_pdf_ready', true);
        }

        return redirect()->route('purchase-orders.index')->with('status', 'Purchase order created.');
    }

    public function markRejected(Request $request, Quotation $quotation): RedirectResponse 
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        if (!in_array($quotation->status, ['draft', 'sent', 'approved'])) {
            return back()->with(
                'status',
                'Only draft, sent, or approved quotations can be rejected.'
            );
        }

        $oldStatus = $quotation->status;

        DB::transaction(function () use ($quotation, $data, $oldStatus) {
            $quotation->update([
                'status' => 'rejected',
                'rejected_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
            ]);

            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => $oldStatus,
                'to_status' => 'rejected',
                'notes' => $data['rejection_reason'],
            ]);

            $hasActiveQuotation = Quotation::query()
                ->where('lead_id', $quotation->lead_id)
                ->whereIn('status', [
                    'draft',
                    'sent',
                    'accepted',
                ])
                ->exists();

            if (! $hasActiveQuotation) {
                $quotation->lead->update([
                    'status' => 'lost',
                ]);
            }
        });

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', 'Customer response recorded: Quotation marked as rejected successfully.');
    }

    public function markSent(Quotation $quotation): RedirectResponse
    {
        if (!in_array($quotation->status, ['draft', 'approved'])) {
            return back()->with(
                'status',
                'Only draft or approved quotations can be marked as sent.'
            );
        }

        $oldStatus = $quotation->status;

        DB::transaction(function () use ($quotation, $oldStatus) {
            $quotation->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => $oldStatus,
                'to_status' => 'sent',
                'notes' => 'Quotation marked as sent to customer.',
            ]);
        });

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', 'Quotation marked as sent to customer successfully.');
    }

    public function edit(Quotation $quotation): View|RedirectResponse
    {
        if (!in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted'])) {
            return redirect()
                ->route('quotations.show', $quotation)
                ->with('status', 'This quotation cannot be edited.');
        }

        $quotation->load([
            'items.product',
            'lead',
        ]);

        $suppliers = \App\Models\Supplier::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'company_name', 'phone', 'categories', 'brands_supplied']);

        return view('quotations.edit', compact('quotation', 'suppliers'));
    }

    public function update(
        StoreQuotationRequest $request,
        Quotation $quotation
    ): RedirectResponse {
        if (!in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted'])) {
            return redirect()
                ->route('quotations.show', $quotation)
                ->with('status', 'This quotation cannot be edited.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $quotation) {
            $format = $validated['pdf_format'] ?? $quotation->pdf_format ?? '1';

            $quotation->update([
                'quotation_date' => $validated['quotation_date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'tax_percent' => (float) ($validated['tax_percent'] ?? 0),
                'discount' => (float) ($validated['discount'] ?? 0),
                'notes' => $validated['notes'] ?? null,
                'pdf_format' => $format,
            ]);

            $quotation->items()->delete();

            foreach ($validated['items'] as $item) {
                $price = isset($item['unit_price']) && is_numeric($item['unit_price']) ? (float) $item['unit_price'] : 0;
                $catalogProduct = null;
                if (!empty($item['product_id'])) {
                    $catalogProduct = \App\Models\Product::find($item['product_id']);
                }
                if (!$catalogProduct && !empty($item['item_name'])) {
                    $like = \App\Support\SearchHelper::likeOperator();
                    $catalogProduct = \App\Models\Product::where('name', $like, trim($item['item_name']))
                        ->orWhere('sku', $like, trim($item['item_name']))
                        ->first();
                    if ($catalogProduct) {
                        $item['product_id'] = $catalogProduct->id;
                    }
                }

                if ($price <= 0 && $catalogProduct && (float) $catalogProduct->unit_price > 0) {
                    $price = (float) $catalogProduct->unit_price;
                }
                $lineTotal = (float) $item['quantity'] * $price;

                $itemHsn = null;
                if (Auth::user()->isAdmin() && array_key_exists('hsn_code', $item)) {
                    $itemHsn = !empty($item['hsn_code']) ? trim($item['hsn_code']) : null;
                    if ($catalogProduct) {
                        $catalogProduct->update(['hsn_code' => $itemHsn]);
                    }
                } elseif ($catalogProduct && !empty($catalogProduct->hsn_code)) {
                    $itemHsn = trim($catalogProduct->hsn_code);
                }

                $enteredPrice = (float) $price;
                if (!empty($item['product_id']) && $enteredPrice > 0) {
                    \App\Models\Product::where('id', $item['product_id'])
                        ->where(function ($q) {
                            $q->whereNull('unit_price')->orWhere('unit_price', '<=', 0);
                        })
                        ->update(['unit_price' => $enteredPrice]);
                }

                $defaultTaxPercent = (float) ($validated['tax_percent'] ?? $quotation->tax_percent ?? 18);
                $itemTaxPercent = (isset($item['tax_percent']) && $item['tax_percent'] !== '' && is_numeric($item['tax_percent']))
                    ? (float) $item['tax_percent']
                    : $defaultTaxPercent;

                $quotation->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => (float) $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price' => $price,
                    'tax_percent' => $itemTaxPercent,
                    'total' => $lineTotal,
                    'hsn_code' => $itemHsn,
                ]);
            }

            $quotation->recalculateTotals();

            $formatName = Quotation::FORMATS[$format] ?? 'Format ' . $format;
            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => $quotation->status,
                'to_status' => $quotation->status,
                'notes' => Auth::user()->name . " updated quotation items, pricing & format ({$formatName}). Grand Total: " . \App\Support\Inr::money($quotation->total),
            ]);
        });

        // Flush notification cache for creator
        if ($quotation->created_by) {
            \App\Services\HeaderNotificationService::clearCacheForUser($quotation->created_by);
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', 'Quotation items, pricing, and format updated successfully.');
    }

    /**
     * Direct endpoint to quickly update item pricing and quantities from show view.
     */
    public function updatePricing(Request $request, Quotation $quotation): RedirectResponse
    {
        if (!Auth::user()->isOffice()) {
            abort(403, 'Unauthorized action.');
        }

        if (!in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted'])) {
            return back()->with('error', 'Cannot update pricing on this quotation in its current status.');
        }

        $validationRules = [
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:quotation_items,id'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*._delete' => ['nullable', 'boolean'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['required_without:items.*._delete', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.quantity' => ['required_without:items.*._delete', 'numeric', 'gt:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'pdf_format' => ['nullable', 'string', 'in:1,2,3,4'],
        ];

        if (Auth::user()->isAdmin()) {
            $validationRules['items.*.hsn_code'] = ['nullable', 'string', 'regex:/^[0-9]{2,8}$/'];
        }

        $request->validate($validationRules, [
            'items.*.hsn_code.regex' => 'The HSN/SAC code must be numeric and between 2 to 8 digits maximum (no 9+ numbers allowed).',
        ]);

        DB::transaction(function () use ($request, $quotation) {
            foreach ($request->input('items', []) as $itemData) {
                if (!empty($itemData['_delete'])) {
                    if (!empty($itemData['id'])) {
                        $qItem = $quotation->items()->find($itemData['id']);
                        if ($qItem) {
                            $qItem->delete();
                        }
                    }
                    continue;
                }

                $qty = (float) ($itemData['quantity'] ?? 1);
                $price = (float) ($itemData['unit_price'] ?? 0);

                $itemUpdate = [
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total' => $qty * $price,
                ];

                if (array_key_exists('item_name', $itemData) && trim((string) $itemData['item_name']) !== '') {
                    $itemUpdate['item_name'] = trim((string) $itemData['item_name']);
                }
                if (array_key_exists('description', $itemData)) {
                    $itemUpdate['description'] = $itemData['description'] !== '' ? $itemData['description'] : null;
                }
                if (array_key_exists('unit', $itemData) && trim((string) $itemData['unit']) !== '') {
                    $itemUpdate['unit'] = trim((string) $itemData['unit']);
                }
                if (array_key_exists('product_id', $itemData) && !empty($itemData['product_id'])) {
                    $itemUpdate['product_id'] = (int) $itemData['product_id'];
                }

                if (array_key_exists('tax_percent', $itemData) && $itemData['tax_percent'] !== '' && is_numeric($itemData['tax_percent'])) {
                    $itemUpdate['tax_percent'] = (float) $itemData['tax_percent'];
                }

                if (Auth::user()->isAdmin() && array_key_exists('hsn_code', $itemData)) {
                    $itemUpdate['hsn_code'] = !empty($itemData['hsn_code']) ? trim($itemData['hsn_code']) : null;
                }

                if (!empty($itemData['id'])) {
                    $qItem = $quotation->items()->find($itemData['id']);
                    if ($qItem) {
                        $qItem->update($itemUpdate);
                        $effectiveProductId = $qItem->product_id;
                        if (Auth::user()->isAdmin() && array_key_exists('hsn_code', $itemData) && $effectiveProductId) {
                            \App\Models\Product::where('id', $effectiveProductId)->update(['hsn_code' => $itemUpdate['hsn_code']]);
                        }
                        if ($effectiveProductId && $price > 0) {
                            \App\Models\Product::where('id', $effectiveProductId)
                                ->where(function ($q) {
                                    $q->whereNull('unit_price')->orWhere('unit_price', '<=', 0);
                                })
                                ->update(['unit_price' => $price]);
                        }
                    }
                } elseif (!empty($itemData['item_name'])) {
                    $defaultTaxPercent = (float) ($request->input('tax_percent') ?? $quotation->tax_percent ?? 18);
                    $catalogProduct = null;
                    if (!empty($itemData['product_id'])) {
                        $catalogProduct = \App\Models\Product::find($itemData['product_id']);
                    }
                    if (!$catalogProduct) {
                        $catalogProduct = \App\Models\Product::where('name', trim($itemData['item_name']))
                            ->orWhere('sku', trim($itemData['item_name']))
                            ->first();
                    }

                    $resolvedProductId = $catalogProduct?->id ?? ($itemData['product_id'] ?? null);
                    if ($price <= 0 && $catalogProduct && (float) $catalogProduct->unit_price > 0) {
                        $price = (float) $catalogProduct->unit_price;
                    }

                    $createData = [
                        'product_id' => $resolvedProductId,
                        'item_name' => trim($itemData['item_name']),
                        'description' => $itemData['description'] ?? null,
                        'quantity' => $qty,
                        'unit' => !empty($itemData['unit']) ? trim($itemData['unit']) : ($catalogProduct?->unit ?? 'Nos'),
                        'unit_price' => $price,
                        'tax_percent' => (isset($itemData['tax_percent']) && $itemData['tax_percent'] !== '' && is_numeric($itemData['tax_percent']))
                            ? (float) $itemData['tax_percent']
                            : $defaultTaxPercent,
                        'total' => $qty * $price,
                    ];
                    if (Auth::user()->isAdmin() && array_key_exists('hsn_code', $itemData)) {
                        $createData['hsn_code'] = !empty($itemData['hsn_code']) ? trim($itemData['hsn_code']) : null;
                    } elseif ($catalogProduct && !empty($catalogProduct->hsn_code)) {
                        $createData['hsn_code'] = trim($catalogProduct->hsn_code);
                    }
                    $quotation->items()->create($createData);
                    if (Auth::user()->isAdmin() && !empty($createData['hsn_code']) && !empty($createData['product_id'])) {
                        \App\Models\Product::where('id', $createData['product_id'])->update(['hsn_code' => $createData['hsn_code']]);
                    }
                    if (!empty($createData['product_id']) && $price > 0) {
                        \App\Models\Product::where('id', $createData['product_id'])
                            ->where(function ($q) {
                                $q->whereNull('unit_price')->orWhere('unit_price', '<=', 0);
                            })
                            ->update(['unit_price' => $price]);
                    }
                }
            }

            $updates = [];
            if ($request->has('tax_percent')) {
                $updates['tax_percent'] = (float) $request->input('tax_percent');
            }
            if ($request->has('discount')) {
                $updates['discount'] = (float) $request->input('discount');
            }
            if ($request->filled('pdf_format')) {
                $updates['pdf_format'] = $request->input('pdf_format');
            }
            if (!empty($updates)) {
                $quotation->update($updates);
            }

            $quotation->recalculateTotals();

            $quotation->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => $quotation->status,
                'to_status' => $quotation->status,
                'notes' => Auth::user()->name . ' updated item prices & quantities. Grand Total: ' . \App\Support\Inr::money($quotation->total),
            ]);
        });

        // Flush caches
        if ($quotation->created_by) {
            \App\Services\HeaderNotificationService::clearCacheForUser($quotation->created_by);
        }

        return back()->with('status', 'Quotation pricing and product items updated successfully! All changes are now live.');
    }

    /**
     * Dedicated endpoint for both Admin and Technician to set/update Quotation Format.
     */
    public function updateFormat(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'pdf_format'   => ['nullable', 'string', 'in:1,2,3'],
            'pricing_mode' => ['nullable', 'string', 'in:itemized,total_only'],
        ]);

        $newFormat = $validated['pdf_format'] ?? $quotation->pdf_format ?? '1';
        $newPricingMode = $validated['pricing_mode'] ?? $quotation->pricing_mode ?? 'itemized';
        $lockedDocType = $quotation->doc_type ?? 'quotation';

        $quotation->update([
            'pdf_format'   => $newFormat,
            'pricing_mode' => $newPricingMode,
        ]);

        $formatName = Quotation::FORMATS[$newFormat] ?? 'Format ' . $newFormat;
        $modeName = Quotation::PRICING_MODES[$newPricingMode] ?? 'With Product Cost & Total';
        $docTypeName = Quotation::DOC_TYPES[$lockedDocType] ?? 'PR Quotation';
        $user = Auth::user();

        $quotation->statusHistories()->create([
            'changed_by' => $user->id,
            'from_status' => $quotation->status,
            'to_status' => $quotation->status,
            'notes' => "{$user->name} set format to '{$formatName}', mode to '{$modeName}' (document type '{$docTypeName}' locked).",
        ]);

        $message = $user->isTechnician()
            ? "Layout set to '{$formatName}' ({$modeName}). Forwarded to Admin for review & approval."
            : "Layout format updated to '{$formatName}' ({$modeName}).";

        return back()->with('status', $message);
    }

    /**
     * Non-destructive forward conversion:
     * Quotation -> Delivery Challan / Tax Invoice
     * Delivery Challan -> Tax Invoice
     * Always creates a NEW numbered record and preserves the source document intact.
     */
    public function convertDocument(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'string', 'in:challan,invoice'],
        ]);

        $sourceType = $quotation->doc_type ?? 'quotation';
        $targetType = $validated['target_type'];

        if (Auth::user()?->isTechnician() && $targetType === 'invoice') {
            abort(403, 'Technicians cannot create Tax Invoices.');
        }

        $allowed = [
            'quotation' => ['challan', 'invoice'],
            'challan'   => ['invoice'],
            'invoice'   => [],
        ];

        if (!in_array($targetType, $allowed[$sourceType] ?? [], true)) {
            return back()->with('error', 'This document type cannot be converted backward or changed in-place.');
        }

        $quotation->loadMissing('items');

        $newDoc = DB::transaction(function () use ($quotation, $targetType, $sourceType) {
            $format = (string) ($quotation->pdf_format ?? '1');
            $nextNo = DocumentSequenceService::nextQuotationDocumentNumber($targetType, $format);

            $clone = $quotation->replicate([
                'quotation_no',
                'challan_no',
                'invoice_no',
                'status',
                'sent_at',
                'accepted_at',
                'rejected_at',
                'approved_at',
                'approved_by',
                'paid_amount',
                'payment_status',
            ]);

            $clone->doc_type = $targetType;
            $clone->quotation_no = $nextNo;
            if ($targetType === 'challan') {
                $clone->challan_no = $nextNo;
                $clone->invoice_no = null;
            } elseif ($targetType === 'invoice') {
                $clone->invoice_no = $nextNo;
            }
            $clone->status = 'draft';
            $clone->created_by = Auth::id();
            $clone->save();

            foreach ($quotation->items as $item) {
                $newItem = $item->replicate(['quotation_id']);
                $newItem->quotation_id = $clone->id;
                $newItem->save();
            }

            $sourceLabel = $sourceType === 'challan' ? 'Delivery Challan' : 'Quotation';
            $targetLabel = $targetType === 'challan' ? 'Delivery Challan' : 'Tax Invoice';

            $clone->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => 'draft',
                'to_status' => 'draft',
                'notes' => "Created {$targetLabel} #{$nextNo} from {$sourceLabel} #{$quotation->display_no} (source preserved).",
            ]);

            return $clone;
        });

        $targetLabel = $targetType === 'challan' ? 'Delivery Challan' : 'Tax Invoice';
        return redirect()
            ->route('quotations.show', $newDoc)
            ->with('status', "{$targetLabel} #{$newDoc->display_no} created. Original document #{$quotation->display_no} was preserved.");
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        return back()->with('error', 'Document formats and numbers cannot be deleted. Use Edit or Clear Data to modify content.');
    }

    /**
     * Clear line items and totals while keeping the document number, format, and type intact.
     */
    public function clearData(Quotation $quotation): RedirectResponse
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isOffice() && Auth::id() !== $quotation->created_by) {
            abort(403);
        }

        if (in_array($quotation->status, ['accepted', 'paid'], true)) {
            return back()->with('error', 'Cannot clear data on an accepted or paid document.');
        }

        DB::transaction(function () use ($quotation) {
            $quotation->items()->delete();
            $quotation->update([
                'subtotal'   => 0,
                'discount'   => 0,
                'tax_amount' => 0,
                'total'      => 0,
                'notes'      => null,
                'status'     => 'draft',
            ]);

            $quotation->statusHistories()->create([
                'changed_by'  => Auth::id(),
                'from_status' => $quotation->status,
                'to_status'   => 'draft',
                'notes'       => 'Cleared document item data and totals while preserving document number & format.',
            ]);
        });

        return back()->with('status', "Data cleared for {$quotation->display_no}. Document format and number are preserved.");
    }

    /**
     * Remove a single line item from a quotation (draft, pending_approval, or approved).
     */
    public function destroyItem(QuotationItem $item): RedirectResponse
    {
        $quotation = $item->quotation;

        if (!in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted'])) {
            return back()->with('status', 'Cannot remove items from this quotation.');
        }

        $itemName = $item->item_name;
        $item->delete();
        $quotation->recalculateTotals();

        $quotation->statusHistories()->create([
            'changed_by' => Auth::id(),
            'from_status' => $quotation->status,
            'to_status' => $quotation->status,
            'notes' => Auth::user()->name . " deleted item '{$itemName}' from quotation.",
        ]);

        return back()->with('status', "Item '{$itemName}' removed successfully.");
    }

    /**
     * Admin-only endpoint to update HSN/SAC code for a quotation item and master product.
     */
    public function updateHsnCode(Request $request, QuotationItem $item): JsonResponse|RedirectResponse
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can update HSN/SAC codes.');
        }

        $validated = $request->validate([
            'hsn_code' => ['nullable', 'string', 'regex:/^[0-9]{2,8}$/'],
            'update_product' => ['nullable', 'boolean'],
        ], [
            'hsn_code.regex' => 'The HSN/SAC code must be numeric and between 2 to 8 digits maximum (no 9+ numbers allowed).',
        ]);

        $hsnCode = !empty($validated['hsn_code']) ? trim($validated['hsn_code']) : null;
        $item->update(['hsn_code' => $hsnCode]);

        $productUpdated = false;
        if ($item->product_id && $request->boolean('update_product', true)) {
            \App\Models\Product::where('id', $item->product_id)->update(['hsn_code' => $hsnCode]);
            $productUpdated = true;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $hsnCode ? "HSN/SAC code updated to {$hsnCode}." : 'HSN/SAC code removed.',
                'hsn_code' => $hsnCode,
                'item_id' => $item->id,
                'product_updated' => $productUpdated,
            ]);
        }

        return back()->with('status', $hsnCode ? "HSN/SAC code updated to {$hsnCode}." : 'HSN/SAC code removed.');
    }

    /**
     * Admin-only endpoint to delete / clear HSN/SAC code.
     */
    public function deleteHsnCode(Request $request, QuotationItem $item): JsonResponse|RedirectResponse
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can delete HSN/SAC codes.');
        }

        $item->update(['hsn_code' => null]);
        $productUpdated = false;
        if ($item->product_id && $request->boolean('delete_from_product', true)) {
            \App\Models\Product::where('id', $item->product_id)->update(['hsn_code' => null]);
            $productUpdated = true;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'HSN/SAC code deleted successfully.',
                'hsn_code' => null,
                'item_id' => $item->id,
                'product_updated' => $productUpdated,
            ]);
        }

        return back()->with('status', 'HSN/SAC code deleted successfully.');
    }

    /** Saved views shown in the view menu. */
    public const VIEWS = [
        'all'     => 'All Quotations',
        'pending' => 'Pending Review',
        'open'    => 'Open Deals',
        'won'     => 'Won Deals',
        'lost'    => 'Lost Deals',
    ];

    /** Quick filters in the filter panel's first section. */
    public const QUICK_FILTERS = [
        'recent'   => 'Created in last 7 days',
        'expiring' => 'Expiring in 7 days',
        'overdue'  => 'Past valid date, still open',
        'no_job'   => 'Accepted, no job yet',
        'has_job'  => 'Has an installation job',
    ];

    public const SORTS = [
        'date_desc'   => 'Newest first',
        'date_asc'    => 'Oldest first',
        'total_desc'  => 'Total, high to low',
        'total_asc'   => 'Total, low to high',
        'valid_asc'   => 'Valid until, soonest',
        'customer_asc' => 'Customer, A to Z',
    ];

    public function index(Request $request)
    {
        $docType = in_array($request->get('doc_type'), ['quotation', 'challan', 'invoice'], true)
            ? $request->get('doc_type')
            : 'quotation';
        $view = array_key_exists($request->get('view'), self::VIEWS) ? $request->get('view') : 'all';
        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'date_desc';
        $layout = $request->get('layout') === 'board' ? 'board' : 'list';
        $perPage = in_array((int) $request->get('per_page'), [10, 20, 50, 100], true) ? (int) $request->get('per_page') : 20;

        $query = $this->filteredQuery($request);
        $quotations = (clone $query)->paginate($perPage)->withQueryString();

        // The board is the deals pipeline: everything that matches (up to 200) by status
        $board = $layout === 'board'
            ? (clone $query)->limit(200)->get()->groupBy('status')
            : collect();

        $statusCountQuery = Quotation::query();
        if ($docType === 'quotation') {
            $statusCountQuery->where(fn ($q) => $q->where('doc_type', 'quotation')->orWhereNull('doc_type'));
        } else {
            $statusCountQuery->where('doc_type', $docType);
        }
        $statusCounts = $statusCountQuery->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');

        return view('quotations.index', compact('quotations', 'board', 'statusCounts', 'view', 'sort', 'layout', 'perPage', 'docType'));
    }

    /** The current list as a CSV file, with the same filters and order as the screen. */
    public function export(Request $request)
    {
        $quotations = $this->filteredQuery($request)->get();

        return response()->streamDownload(function () use ($quotations) {
            $out = fopen('php://output', 'w');
            \App\Support\CsvHelper::writeRow($out, ['Quotation no', 'Customer', 'Phone', 'Quotation date', 'Valid until', 'Subtotal', 'Tax', 'Total', 'Status']);
            foreach ($quotations as $q) {
                \App\Support\CsvHelper::writeRow($out, [
                    $q->display_no, $q->lead?->customer_name, $q->lead?->phone, $q->quotation_date?->format('Y-m-d'),
                    $q->valid_until?->format('Y-m-d'), $q->subtotal, $q->tax_amount, $q->total, ucfirst($q->status),
                ]);
            }
            fclose($out);
        }, 'quotations-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Ticked quotations: mark drafts as sent (with the same status history as the single
     * button), or, for admins, delete drafts. Other quotations in the selection are skipped.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids'    => 'required|array|min:1|max:500',
            'ids.*'  => 'integer|exists:quotations,id',
            'action' => 'required|in:sent',
        ]);

        $drafts = Quotation::whereIn('id', $data['ids'])->where('status', 'draft')->get();
        $skipped = count($data['ids']) - $drafts->count();
        $note = $skipped > 0 ? " {$skipped} skipped (only drafts can be marked sent)." : '';

        DB::transaction(function () use ($drafts) {
            foreach ($drafts as $quotation) {
                $quotation->update(['status' => 'sent', 'sent_at' => now()]);
                $quotation->statusHistories()->create([
                    'changed_by' => Auth::id(),
                    'from_status' => 'draft',
                    'to_status' => 'sent',
                    'notes' => 'Quotation marked as sent to customer.',
                ]);
            }
        });

        return back()->with('status', $drafts->count() . ' ' . str('quotation')->plural($drafts->count()) . ' marked sent.' . $note);
    }

    /** Search, view, quick filters, field filters, customer letter and sort, shared by list and export. */
    private function filteredQuery(Request $request)
    {
        $query = Quotation::with('lead');
        $docType = in_array($request->get('doc_type'), ['quotation', 'challan', 'invoice'], true)
            ? $request->get('doc_type')
            : 'quotation';
        if ($docType === 'quotation') {
            $query->where(fn ($q) => $q->where('doc_type', 'quotation')->orWhereNull('doc_type'));
        } else {
            $query->where('doc_type', $docType);
        }

        $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $today = now()->toDateString();

        if ($request->filled('search')) {
            \App\Support\SearchHelper::whereContains($query, [
                'quotation_no',
                'lead.customer_name',
                'lead.phone',
                'lead.email',
                'lead.site_address',
            ], (string) $request->search);
        }

        match ($request->get('view')) {
            'pending' => $query->where('status', 'pending_approval'),
            'open'    => $query->whereIn('status', ['draft', 'approved', 'sent']),
            'won'     => $query->where('status', 'accepted'),
            'lost'    => $query->whereIn('status', ['rejected', 'expired']),
            default   => null,
        };

        foreach ((array) $request->get('only', []) as $quick) {
            match ($quick) {
                'recent'   => $query->where('created_at', '>=', now()->subDays(7)),
                'expiring' => $query->whereIn('status', ['draft', 'sent'])->whereBetween('valid_until', [$today, now()->addDays(7)->toDateString()]),
                'overdue'  => $query->whereIn('status', ['draft', 'sent'])->whereDate('valid_until', '<', $today),
                'no_job'   => $query->where('status', 'accepted')->doesntHave('installationJob'),
                'has_job'  => $query->has('installationJob'),
                default    => null,
            };
        }

        if ($request->filled('status')) {
            $query->whereIn('status', (array) $request->status);
        }
        if (is_numeric($request->get('min_total'))) {
            $query->where('total', '>=', (float) $request->get('min_total'));
        }
        if (is_numeric($request->get('max_total'))) {
            $query->where('total', '<=', (float) $request->get('max_total'));
        }
        if (preg_match('/^[A-Z]$/', (string) $request->get('letter'))) {
            $query->whereHas('lead', fn ($l) => $l->where('customer_name', $like, $request->get('letter') . '%'));
        }

        match ($request->get('sort')) {
            'date_asc'     => $query->orderBy('created_at'),
            'total_desc'   => $query->orderByDesc('total'),
            'total_asc'    => $query->orderBy('total'),
            'valid_asc'    => $query->orderByRaw('valid_until is null')->orderBy('valid_until'),
            'customer_asc' => $query->orderBy(Lead::select('customer_name')->whereColumn('leads.id', 'quotations.lead_id')),
            default        => $query->orderByDesc('created_at'),
        };

        return $query->orderByDesc('id');
    }

    /**
     * Download customer contact as vCard (.vcf) directly from Quotation screen.
     */
    public function downloadVcard(Request $request, Quotation $quotation, \App\Services\VcardExportService $vcardService)
    {
        $lead = $quotation->lead;
        if (!$lead) {
            abort(404, 'Associated customer lead not found.');
        }

        $overridePhone = $request->query('phone') ?: $quotation->getWhatsAppPhone();
        $overrideName  = $request->query('name');
        $disposition   = $request->query('mode', 'attachment');

        return $vcardService->downloadResponse($lead, $overridePhone, $overrideName, $disposition);
    }

    /**
     * Record a full or partial customer payment directly against a Tax Invoice (Quotation doc_type=invoice).
     */
    public function storePayment(Request $request, Quotation $quotation): RedirectResponse
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isOffice()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'paid_on'      => ['required', 'date'],
            'method'       => ['required', 'string', 'max:50'],
            'reference_no' => ['nullable', 'string', 'max:120'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $alreadyPaid = (float) $quotation->payments()->sum('amount');
        $remaining = max(0.0, (float) $quotation->total - $alreadyPaid);
        $amount = (float) $validated['amount'];

        if ($remaining > 0 && $amount > $remaining + 0.01) {
            return back()->withErrors([
                'amount' => 'Payment amount cannot exceed the remaining balance of ₹' . number_format($remaining, 2) . '.',
            ])->withInput();
        }

        // Prevent duplicate payment submission within 15 seconds
        $recentPayment = \App\Models\Payment::where('quotation_id', $quotation->id)
            ->where('amount', $amount)
            ->where('method', $validated['method'])
            ->whereDate('paid_on', $validated['paid_on'])
            ->where('created_at', '>=', now()->subSeconds(15))
            ->first();
        if ($recentPayment) {
            return back()->with('status', "Duplicate payment prevented — receipt {$recentPayment->receipt_no} already recorded.");
        }

        DB::transaction(function () use ($quotation, $validated, $amount, $alreadyPaid) {
            \App\Models\Payment::create([
                'receipt_no'     => \App\Models\Payment::generateReceiptNumber(),
                'quotation_id'   => $quotation->id,
                'amount'         => $amount,
                'paid_on'        => $validated['paid_on'],
                'method'         => $validated['method'],
                'reference_no'   => $validated['reference_no'] ?? null,
                'payment_status' => 'completed',
                'notes'          => $validated['notes'] ?? null,
                'recorded_by'    => Auth::id(),
            ]);

            $newPaid = $alreadyPaid + $amount;
            $total = (float) $quotation->total;
            if ($newPaid >= $total - 0.01) {
                $quotation->update(['status' => 'paid']);
            } elseif ($newPaid > 0) {
                $quotation->update(['status' => 'partially_paid']);
            }
        });

        return back()->with('status', 'Payment of ₹' . number_format($amount, 2) . ' recorded successfully.');
    }
}