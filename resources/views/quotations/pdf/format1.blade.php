<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $logoPath = public_path('images/precision-quotation-logo.png');
    if (!file_exists($logoPath)) {
        $logoPath = public_path('logo.png');
    }
    $logoBase64 = (extension_loaded('gd') && file_exists($logoPath)) ? base64_encode(file_get_contents($logoPath)) : '';
    $precisionSvgPath = public_path('images/precision-quotation-logo.svg');
    $precisionSvgBase64 = file_exists($precisionSvgPath) ? base64_encode(file_get_contents($precisionSvgPath)) : '';

    $refNo = method_exists($quotation, 'getFormattedReferenceNo')
        ? $quotation->getFormattedReferenceNo('1')
        : ($quotation->quotation_no ?? 'PITS/QUOT/26-21/58');

    $quoteDate = $quotation->quotation_date ?? $quotation->created_at ?? now();
    $formattedDate = $quoteDate instanceof \Carbon\Carbon ? $quoteDate->format('j-M-y') : date('j-M-y', strtotime($quoteDate));

    $lead = $quotation->lead ?? null;
    $customerName = $lead?->customer_name ?? 'TRUE WAVES ASSOCIATES';
    $companyName = $lead?->company_name ?? '';
    $customerGstin = trim((string) ($lead?->gstin ?? ''));
    $placeOfSupply = (!empty($lead?->state_code) && !empty($lead?->state))
        ? trim((string) $lead->state_code) . '-' . trim((string) $lead->state)
        : '33-Tamil Nadu';
    $address = $lead?->site_address ?? '';

    $addressLines = [];
    if (!empty($address)) {
        $rawLines = preg_split('/\r\n|\r|\n/', $address);
        foreach ($rawLines as $l) {
            $l = trim($l);
            if ($l !== '') $addressLines[] = $l;
        }
    }
    if (empty($addressLines)) {
        if (!empty($companyName) && strcasecmp($companyName, $customerName) !== 0) {
            $addressLines[] = $companyName;
        }
        $addressLines[] = '27/5, Easwaran Koil Street, Vellai Thottam, West';
        $addressLines[] = 'Mambalam, Chennai, Greater Chennai, Tamil Nadu';
        $addressLines[] = '600033';
    }

    $subtotal = (float) ($quotation->subtotal ?? 0);
    $discount = (float) ($quotation->discount ?? 0);
    $taxableSubtotal = max(0.0, round($subtotal - $discount, 2));
    $taxPercent = (float) ($quotation->tax_percent ?? 18);
    $taxPercentStr = rtrim(rtrim(number_format($taxPercent, 2, '.', ''), '0'), '.');
    $halfTaxPercentStr = rtrim(rtrim(number_format($taxPercent / 2, 2, '.', ''), '0'), '.');
    $taxAmount = (float) ($quotation->tax_amount ?? round($taxableSubtotal * ($taxPercent / 100), 2));
    $grandTotal = (float) ($quotation->total ?? round($taxableSubtotal + $taxAmount, 2));
    $roundedTotal = round($grandTotal);
    $roundOff = round($roundedTotal - $grandTotal, 2);

    $items = $quotation->items ?? collect();
    $isAboveTen = count($items) > 10;

    $docType = $docType ?? $quotation->doc_type ?? 'quotation';
    $isInvoice = ($docType === 'invoice');
    $isTurnkey = $isInvoice
        ? (($quotation->pricing_mode ?? 'itemized') === 'total_only')
        : ((($quotation->pricing_mode ?? 'itemized') === 'total_only') || $isAboveTen);

    $invoiceNo = method_exists($quotation, 'getFormattedInvoiceNo')
        ? $quotation->getFormattedInvoiceNo('1')
        : '2026-27/122';
    $dueDate = ($quoteDate instanceof \Carbon\Carbon ? $quoteDate->copy()->addDays(45) : now()->addDays(45));
    $dueDateFormatted = $dueDate->format('d-m-Y');
    $invoiceDateFormatted = $quoteDate instanceof \Carbon\Carbon ? $quoteDate->format('d-m-Y') : date('d-m-Y', strtotime($quoteDate));

    // Precompute Tax Invoice rows & HSN/SAC breakdown cleanly
    $invItemsData = [];
    $invHsnGroups = [];
    $invTotalQty = 0.0;
    $invTaxableSum = 0.0;
    $invGstSum = 0.0;
    $invLineAmountSum = 0.0;

    if ($isInvoice) {
        if ($isTurnkey) {
            $invTotalQty = 1;
            $invTaxableSum = $taxableSubtotal;
            $invGstSum = $taxAmount;
            $invLineAmountSum = round($invTaxableSum + $invGstSum, 2);
            $half = round($invGstSum / 2, 2);
            $invHsnGroups['8525'] = [
                'hsn' => '8525',
                'taxable' => $invTaxableSum,
                'cgst' => $half,
                'sgst' => round($invGstSum - $half, 2),
                'total' => $invGstSum,
            ];
        } else {
            foreach ($items as $it) {
                $q = (float) ($it->quantity ?? 1);
                $rate = (float) ($it->unit_price ?? 0);
                $lineTaxable = (float) ($it->total ?? round($rate * $q, 2));
                $itemTaxPercent = $it->tax_percent !== null ? (float) $it->tax_percent : $taxPercent;
                $lineGst = round($lineTaxable * ($itemTaxPercent / 100), 2);
                $lineAmt = round($lineTaxable + $lineGst, 2);
                $itemHsn = trim((string) ($it->hsn_code ?: ($it->product?->hsn_code ?? '')));

                $invItemsData[] = [
                    'item_name' => $it->item_name ?? '',
                    'description' => $it->description ?? '',
                    'hsn_code' => $itemHsn,
                    'quantity' => $q,
                    'unit' => strtoupper((string) ($it->unit ?? 'NOS')),
                    'unit_price' => $rate,
                    'taxable' => $lineTaxable,
                    'gst' => $lineGst,
                    'amount' => $lineAmt,
                ];

                $invTotalQty += $q;
                $invTaxableSum += $lineTaxable;
                $invGstSum += $lineGst;
                $invLineAmountSum += $lineAmt;

                if (!isset($invHsnGroups[$itemHsn])) {
                    $invHsnGroups[$itemHsn] = ['hsn' => $itemHsn, 'taxable' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'total' => 0.0];
                }
                $half = round($lineGst / 2, 2);
                $invHsnGroups[$itemHsn]['taxable'] += $lineTaxable;
                $invHsnGroups[$itemHsn]['cgst'] += $half;
                $invHsnGroups[$itemHsn]['sgst'] += ($lineGst - $half);
                $invHsnGroups[$itemHsn]['total'] += $lineGst;
            }
            if (empty($invItemsData)) {
                $invTaxableSum = $taxableSubtotal;
                $invGstSum = $taxAmount;
                $invLineAmountSum = $grandTotal;
            }
        }
    }

    $invTaxableSum = round($invTaxableSum, 2);
    $invGstSum = round($invGstSum, 2);
    $invLineAmountSum = round($invLineAmountSum, 2);
    $invSubTotal = $isInvoice ? ($discount > 0 ? round($grandTotal, 2) : $invLineAmountSum) : $grandTotal;
    $invRoundedTotal = round($invSubTotal);
    $invRoundOff = round($invRoundedTotal - $invSubTotal, 2);
    $invSumCgst = round(array_sum(array_column($invHsnGroups, 'cgst')), 2);
    $invSumSgst = round($invGstSum - $invSumCgst, 2);
    $amountInWords = \App\Models\Quotation::indianRupeesWords($isInvoice ? $invRoundedTotal : $roundedTotal);

    $invCount = $isTurnkey ? 1 : max(1, count($invItemsData));
    $isDenseInv = $invCount >= 10 || ($invCount + count($invHsnGroups)) >= 11;
    $invPageMargin = $isDenseInv ? '7mm 9mm 6mm 9mm' : '8mm 10mm 7mm 10mm';
    $invRowPad = $isDenseInv ? '2.8px 5px' : '4.5px 5px';
    $invItemFont = $isDenseInv ? '7pt' : '7.4pt';
    $invSealSpace = $isDenseInv ? '50px' : (count($invHsnGroups) > 2 ? '66px' : '80px');

    $fmtInvInr = static function (float $amount): string {
        return '&#8377; ' . number_format(abs($amount), 2, '.', '');
    };
    $fmtInvQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) == 0.0
            ? number_format($val, 0)
            : rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
    };
@endphp
    <title>{{ $isInvoice ? ('Tax Invoice ' . $invoiceNo) : ('Quotation ' . ($quotation->quotation_no ?? 'PITS/QUOT/26-21/58')) }}</title>
@if($isInvoice)
    <style>
        @page {
            size: A4 portrait;
            margin: {{ $invPageMargin }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 7.4pt;
            color: #000000;
            line-height: 1.28;
            margin: 0;
            padding: 0;
        }
        .f1-inv-title-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
        }
        .f1-inv-title-center {
            font-size: 10.8pt;
            font-weight: bold;
            color: #000000;
            text-align: center;
        }
        .f1-inv-title-right {
            font-size: 7.6pt;
            font-weight: normal;
            color: #333333;
            text-align: right;
            letter-spacing: 0.3px;
        }
        .f1-inv-box-table {
            width: 100%;
            border-collapse: collapse;
            border-top: 1px solid #000000;
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            border-bottom: none;
        }
        .f1-inv-meta-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .f1-inv-meta-grid td {
            padding: 4px 6px;
            vertical-align: top;
            color: #000000;
        }
        .f1-inv-meta-label {
            font-size: 7pt;
            color: #000000;
        }
        .f1-inv-meta-val {
            font-size: 8pt;
            font-weight: bold;
            color: #000000;
            margin-top: 2px;
        }
        .f1-inv-items-table {
            width: 100%;
            border-collapse: collapse;
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-top: none;
            font-size: {{ $invItemFont }};
            color: #000000;
        }
        .f1-inv-items-table thead {
            display: table-header-group;
        }
        .f1-inv-items-table th {
            background-color: #ffffff;
            color: #000000;
            font-weight: bold;
            padding: 4.5px 4px;
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-right: 1px solid #000000;
            vertical-align: middle;
            font-size: 7.4pt;
        }
        .f1-inv-items-table th:last-child,
        .f1-inv-items-table td:last-child {
            border-right: none;
        }
        .f1-inv-items-table td {
            padding: {{ $invRowPad }};
            border-bottom: 1px solid #000000;
            border-right: 1px solid #000000;
            vertical-align: middle;
            color: #000000;
            font-size: {{ $invItemFont }};
            line-height: 1.25;
        }
        .f1-inv-items-table tr.total-row td {
            font-weight: bold;
            background-color: #ffffff;
            border-bottom: none;
            padding: 4.5px 4px;
            white-space: nowrap;
        }
        .nowrap {
            white-space: nowrap;
        }
        .f1-inv-words-amounts-table {
            width: 100%;
            border-collapse: collapse;
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            border-bottom: none;
            border-top: none;
            page-break-inside: avoid;
        }
        .f1-inv-inner-amounts {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.4pt;
            color: #000000;
        }
        .f1-inv-inner-amounts td {
            padding: 2.5px 8px;
            color: #000000;
        }
        .f1-inv-inner-amounts tr.amt-total td {
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            font-weight: bold;
            font-size: 7.8pt;
            padding: 3.5px 8px;
            color: #000000;
        }
        .f1-inv-hsn-table {
            width: 100%;
            border-collapse: collapse;
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-top: none;
            font-size: 7.2pt;
            color: #000000;
            page-break-inside: avoid;
        }
        .f1-inv-hsn-table th,
        .f1-inv-hsn-table td {
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            padding: 3.5px 6px;
            color: #000000;
        }
        .f1-inv-hsn-table th {
            font-weight: bold;
            text-align: center;
            background-color: #ffffff;
        }
        .f1-inv-hsn-table thead tr:first-child th {
            border-top: 1px solid #000000;
        }
        .f1-inv-hsn-table tbody tr:first-child td {
            border-top: 1px solid #000000;
        }
        .f1-inv-hsn-table tbody tr:last-child td {
            border-bottom: none;
        }
        .f1-inv-hsn-table th.no-right,
        .f1-inv-hsn-table td.no-right {
            border-right: none;
        }
        .f1-inv-footer-3col {
            width: 100%;
            border-collapse: collapse;
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-top: none;
            font-size: 7.1pt;
            color: #000000;
            page-break-inside: avoid;
        }
        .f1-inv-footer-3col td {
            vertical-align: top;
            padding: 6px 8px;
            color: #000000;
        }
        .f1-inv-footer-heading {
            font-size: 7.4pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 4px;
        }
        .f1-inv-bank-lines {
            font-size: 7.0pt;
            line-height: 1.58;
            color: #000000;
        }
        .f1-inv-terms-lines {
            font-size: 6.95pt;
            line-height: 1.38;
            color: #000000;
        }
        .f1-inv-terms-lines div {
            margin-bottom: 1.5px;
        }
    </style>
@else
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 10mm 6mm 10mm;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 8pt;
            color: #000000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }
        .header-logo-cell {
            width: 48%;
            vertical-align: top;
            padding: 0;
        }
        .header-logo-img {
            width: 235px;
            height: auto;
            display: block;
        }
        .header-address-cell {
            width: 52%;
            text-align: right;
            vertical-align: top;
            font-size: 7.8pt;
            line-height: 1.28;
            padding: 0;
        }
        .company-name {
            font-size: 10.5pt;
            font-weight: bold;
            margin-bottom: 1px;
        }
        .quotation-title {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            margin-top: 4px;
            margin-bottom: 6px;
            color: #000000;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .meta-ref {
            text-align: left;
            width: 55%;
        }
        .meta-date {
            text-align: right;
            width: 45%;
        }
        .to-section {
            font-size: 8pt;
            line-height: 1.3;
            margin-bottom: 8px;
        }
        .to-label {
            font-weight: bold;
        }
        .to-customer {
            font-weight: bold;
            text-transform: uppercase;
        }
        .salutation {
            font-size: 8pt;
            line-height: 1.35;
            margin-bottom: 6px;
        }
        .section-heading {
            font-size: 8.5pt;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            font-size: 7.6pt;
        }
        .items-table th {
            background-color: #002060;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            border: 1px solid #000000;
            padding: 3px 2px;
            vertical-align: middle;
            line-height: 1.15;
            font-size: 7.5pt;
        }
        .items-table td {
            border: 1px solid #000000;
            padding: 2.2px 4px;
            vertical-align: top;
            font-size: 7.6pt;
            line-height: 1.2;
        }
        .col-no {
            width: 4.5%;
            text-align: center;
        }
        .col-desc {
            width: 40.5%;
            text-align: left;
        }
        .col-qty {
            width: 6%;
            text-align: center;
        }
        .col-quoted {
            width: 16%;
            text-align: right;
        }
        .col-discount {
            width: 16%;
            text-align: right;
        }
        .col-total {
            width: 17%;
            text-align: right;
        }
        .currency-symbol {
            float: left;
            padding-left: 1px;
        }
        .summary-label {
            text-align: right;
            padding-right: 6px;
            border: 1px solid #000000;
            font-weight: normal;
        }
        .summary-value {
            text-align: right;
            padding-right: 6px;
            border: 1px solid #000000;
        }
        .total-row {
            background-color: #002060;
            color: #ffffff;
            font-weight: bold;
        }
        .total-row td.summary-label {
            background-color: #002060;
            color: #ffffff;
            font-weight: bold;
        }
        .total-row td.summary-value {
            background-color: #002060;
            color: #ffffff;
            font-weight: bold;
        }
        .terms-section {
            margin-top: 5px;
            font-size: 7.4pt;
            line-height: 1.3;
            page-break-inside: avoid;
        }
        .terms-title {
            font-weight: bold;
            margin-bottom: 2px;
        }
        .footer-section {
            margin-top: 6px;
            font-size: 7.5pt;
            line-height: 1.25;
            page-break-inside: avoid;
        }
        .footer-company {
            font-weight: bold;
            margin-top: 2px;
        }
    </style>
@endif
</head>
<body>

@if($isInvoice)
    {{-- ======================================================== --}}
    {{-- PRECISION IT SYSTEMS TAX INVOICE FORMAT (2026-27)        --}}
    {{-- ======================================================== --}}
    <table class="f1-inv-title-bar">
        <tr>
            <td style="width: 25%;"></td>
            <td style="width: 50%;" class="f1-inv-title-center">Tax Invoice</td>
            <td style="width: 25%;" class="f1-inv-title-right">ORIGINAL FOR RECIPIENT</td>
        </tr>
    </table>

    {{-- Top Master Box: Company Info, Invoice Details, Bill To --}}
    <table class="f1-inv-box-table">
        <tr>
            <td style="width: 53%; vertical-align: top; border-right: 1px solid #000000; padding: 6px 7px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 184px; vertical-align: middle; padding-right: 10px;">
                            @if($logoBase64)
                                <img src="data:image/png;base64,{{ $logoBase64 }}" style="width: 180px; height: auto; display: block;" alt="Precision IT Systems">
                            @elseif($precisionSvgBase64)
                                <img src="data:image/svg+xml;base64,{{ $precisionSvgBase64 }}" style="width: 180px; height: auto; display: block;" alt="Precision IT Systems">
                            @endif
                        </td>
                        <td style="vertical-align: top; font-size: 6.95pt; line-height: 1.32; color: #000000;">
                            <div style="font-size: 9pt; font-weight: bold; color: #000000; margin-bottom: 2px;">Precision IT Systems</div>
                            <div>Plot No 553 LIG I, 27th Street,</div>
                            <div>Tamil Nadu Housing Board,</div>
                            <div>Avadi, Chennai 600 054</div>
                            <div>Phone no.: 893883299</div>
                            <div class="nowrap">Email: support@precisionitsystems.com</div>
                            <div>GSTIN: 33AHLPI3531N1Z8</div>
                            <div>State: 33-Tamil Nadu</div>
                        </td>
                    </tr>
                </table>
            </td>

            <td style="width: 47%; vertical-align: top; padding: 0;">
                <table class="f1-inv-meta-grid">
                    <tr>
                        <td style="width: 50%; border-right: 1px solid #000000; border-bottom: 1px solid #000000;">
                            <div class="f1-inv-meta-label">Invoice No.</div>
                            <div class="f1-inv-meta-val">{{ $invoiceNo }}</div>
                        </td>
                        <td style="width: 50%; border-bottom: 1px solid #000000;">
                            <div class="f1-inv-meta-label">Date</div>
                            <div class="f1-inv-meta-val">{{ $invoiceDateFormatted }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 50%; border-right: 1px solid #000000; border-bottom: 1px solid #000000;">
                            <div class="f1-inv-meta-label">Due Date:</div>
                            <div class="f1-inv-meta-val">{{ $dueDateFormatted }}</div>
                        </td>
                        <td style="width: 50%; border-bottom: 1px solid #000000;">
                            <div class="f1-inv-meta-label">Place of supply</div>
                            <div class="f1-inv-meta-val">{{ $placeOfSupply }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="height: 22px; border: none;">&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="border-top: 1px solid #000000; padding: 5px 8px; vertical-align: top; font-size: 7.4pt; line-height: 1.38; color: #000000;">
                <div style="font-size: 7.2pt; margin-bottom: 2px;">Bill To</div>
                <div style="font-size: 8pt; font-weight: bold; color: #000000; margin-bottom: 2px;">{{ $customerName }}</div>
                @foreach($addressLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
                <div>GSTIN :{{ $customerGstin !== '' ? ' ' . $customerGstin : '' }}</div>
                <div>State: {{ $placeOfSupply }}</div>
            </td>
        </tr>
    </table>

    {{-- Items Table --}}
    <table class="f1-inv-items-table">
        <thead>
            <tr>
                <th style="width: 3.5%; text-align: center;">#</th>
                <th style="width: 32.5%; text-align: left; padding-left: 6px;">Item name</th>
                <th style="width: 8%; text-align: center;">HSN/ SAC</th>
                <th style="width: 7.5%; text-align: right; padding-right: 5px;">Quantity</th>
                <th style="width: 5.5%; text-align: center;">Unit</th>
                <th style="width: 10.5%; text-align: right; padding-right: 5px;">Price/ Unit</th>
                <th style="width: 10.5%; text-align: right; padding-right: 5px;">Taxable<br>amount</th>
                <th style="width: 11.5%; text-align: right; padding-right: 5px;">GST</th>
                <th style="width: 10.5%; text-align: right; padding-right: 6px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @if($isTurnkey)
                <tr>
                    <td style="text-align: center;">1</td>
                    <td style="text-align: left; padding-left: 6px;">
                        <strong>Complete Turnkey CCTV Surveillance System &amp; Security Infrastructure Package</strong>
                        <div style="font-size: 6.6pt; color: #000000; margin-top: 1px;">
                            Supply, Installation, System Integration, Cabling, Setup, Testing &amp; Commissioning as per Site Specifications.
                            @if(!empty($quotation->notes))
                                <br>{{ $quotation->notes }}
                            @endif
                        </div>
                    </td>
                    <td style="text-align: center;">8525</td>
                    <td style="text-align: right; padding-right: 5px;" class="nowrap">1</td>
                    <td style="text-align: center;">SET</td>
                    <td style="text-align: right; padding-right: 5px;" class="nowrap">{!! $fmtInvInr($invTaxableSum) !!}</td>
                    <td style="text-align: right; padding-right: 5px;" class="nowrap">{!! $fmtInvInr($invTaxableSum) !!}</td>
                    <td style="text-align: right; padding-right: 5px;" class="nowrap">{!! $fmtInvInr($invGstSum) !!} ({{ $taxPercentStr }}%)</td>
                    <td style="text-align: right; padding-right: 6px;" class="nowrap">{!! $fmtInvInr($invLineAmountSum) !!}</td>
                </tr>
            @else
                @foreach($invItemsData as $idx => $item)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td style="text-align: left; padding-left: 6px;">
                            <strong>{{ $item['item_name'] }}</strong>
                            @if(!empty($item['description']))
                                <div style="font-size: 6.6pt; color: #000000; margin-top: 1px;">{!! nl2br(e($item['description'])) !!}</div>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ $item['hsn_code'] }}</td>
                        <td style="text-align: right; padding-right: 5px;" class="nowrap">{{ $fmtInvQty($item['quantity']) }}</td>
                        <td style="text-align: center;">{{ $item['unit'] }}</td>
                        <td style="text-align: right; padding-right: 5px;" class="nowrap">{!! $fmtInvInr($item['unit_price']) !!}</td>
                        <td style="text-align: right; padding-right: 5px;" class="nowrap">{!! $fmtInvInr($item['taxable']) !!}</td>
                        <td style="text-align: right; padding-right: 5px;" class="nowrap">{!! $fmtInvInr($item['gst']) !!} ({{ $taxPercentStr }}%)</td>
                        <td style="text-align: right; padding-right: 6px;" class="nowrap">{!! $fmtInvInr($item['amount']) !!}</td>
                    </tr>
                @endforeach
            @endif
            <tr class="total-row">
                <td>&nbsp;</td>
                <td style="text-align: left; padding-left: 6px;">Total</td>
                <td>&nbsp;</td>
                <td style="text-align: right; padding-right: 5px;">{{ $fmtInvQty($invTotalQty) }}</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td style="text-align: right; padding-right: 5px;">{!! $fmtInvInr($invTaxableSum) !!}</td>
                <td style="text-align: right; padding-right: 5px;">{!! $fmtInvInr($invGstSum) !!}</td>
                <td style="text-align: right; padding-right: 6px;">{!! $fmtInvInr($invLineAmountSum) !!}</td>
            </tr>
        </tbody>
    </table>

    {{-- Band A: Invoice Amount in Words | Amounts --}}
    <table class="f1-inv-words-amounts-table">
        <tr>
            <td style="width: 50%; vertical-align: top; border-right: 1px solid #000000; padding: 6px 8px;">
                <div style="font-size: 7.2pt; color: #000000; margin-bottom: 4px;">Invoice Amount in Words</div>
                <div style="font-size: 7.8pt; font-weight: bold; color: #000000; line-height: 1.35;">{{ $amountInWords }}</div>
            </td>
            <td style="width: 50%; vertical-align: top; padding: 0;">
                <table class="f1-inv-inner-amounts">
                    <tr>
                        <td colspan="2" style="font-weight: bold; font-size: 7.5pt; padding: 5px 8px 3px 8px;">Amounts</td>
                    </tr>
                    <tr>
                        <td>Sub Total</td>
                        <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($invSubTotal) !!}</td>
                    </tr>
                    @if(abs($invRoundOff) >= 0.01)
                        <tr>
                            <td>Round off</td>
                            <td style="text-align: right;" class="nowrap">{{ ($invRoundOff < 0 ? '- ' : '') }}{!! $fmtInvInr($invRoundOff) !!}</td>
                        </tr>
                    @endif
                    <tr class="amt-total">
                        <td>Total</td>
                        <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($invRoundedTotal) !!}</td>
                    </tr>
                    <tr>
                        <td style="padding-top: 3px;">Received</td>
                        <td style="text-align: right; padding-top: 3px;" class="nowrap">&#8377; 0.00</td>
                    </tr>
                    <tr>
                        <td style="padding-bottom: 5px;">Balance</td>
                        <td style="text-align: right; padding-bottom: 5px;" class="nowrap">{!! $fmtInvInr($invRoundedTotal) !!}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Band B: Full-Width HSN/SAC Tax Breakdown Table --}}
    <table class="f1-inv-hsn-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 16%;">HSN/ SAC</th>
                <th rowspan="2" style="width: 21%;">Taxable amount</th>
                <th colspan="2" style="width: 21%;">CGST</th>
                <th colspan="2" style="width: 21%;">SGST</th>
                <th rowspan="2" class="no-right" style="width: 21%;">Total Tax Amount</th>
            </tr>
            <tr>
                <th style="width: 7%;">Rate</th>
                <th style="width: 14%;">Amount</th>
                <th style="width: 7%;">Rate</th>
                <th style="width: 14%; border-right: 1px solid #000000;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invHsnGroups as $row)
                <tr>
                    <td style="text-align: center;">{{ $row['hsn'] }}</td>
                    <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($row['taxable']) !!}</td>
                    <td style="text-align: center;">{{ $halfTaxPercentStr }}%</td>
                    <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($row['cgst']) !!}</td>
                    <td style="text-align: center;">{{ $halfTaxPercentStr }}%</td>
                    <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($row['sgst']) !!}</td>
                    <td style="text-align: right;" class="nowrap no-right">{!! $fmtInvInr($row['total']) !!}</td>
                </tr>
            @empty
                <tr>
                    <td style="text-align: center;">&nbsp;</td>
                    <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($invTaxableSum) !!}</td>
                    <td style="text-align: center;">{{ $halfTaxPercentStr }}%</td>
                    <td style="text-align: right;" class="nowrap">{!! $fmtInvInr(round($invGstSum / 2, 2)) !!}</td>
                    <td style="text-align: center;">{{ $halfTaxPercentStr }}%</td>
                    <td style="text-align: right;" class="nowrap">{!! $fmtInvInr(round($invGstSum - round($invGstSum / 2, 2), 2)) !!}</td>
                    <td style="text-align: right;" class="nowrap no-right">{!! $fmtInvInr($invGstSum) !!}</td>
                </tr>
            @endforelse
            <tr style="font-weight: bold;">
                <td style="text-align: center;">Total</td>
                <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($invTaxableSum) !!}</td>
                <td>&nbsp;</td>
                <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($invSumCgst) !!}</td>
                <td>&nbsp;</td>
                <td style="text-align: right;" class="nowrap">{!! $fmtInvInr($invSumSgst) !!}</td>
                <td style="text-align: right;" class="nowrap no-right">{!! $fmtInvInr($invGstSum) !!}</td>
            </tr>
        </tbody>
    </table>

    {{-- Band C: Full-Width 3-Column Footer Box (No Seal) --}}
    <table class="f1-inv-footer-3col">
        <tr>
            <td style="width: 36%; border-right: 1px solid #000000;">
                <div class="f1-inv-footer-heading">Bank Details</div>
                <div class="f1-inv-bank-lines">
                    Name : HDFC BANK, AVADI, TIRUVALLUR<br>
                    Account No. : 50200037858853<br>
                    IFSC code : HDFC0001038<br>
                    <span class="nowrap">Account holder's name : PRECISION IT SYSTEMS</span>
                </div>
            </td>
            <td style="width: 35%; border-right: 1px solid #000000;">
                <div class="f1-inv-footer-heading">Terms and conditions</div>
                <div class="f1-inv-terms-lines">
                    <div>1. Goods once sold will not be taken back / return</div>
                    <div>2. Payment to be made by A/C payee's cheque / DD in favor of "PRECISION IT SYSTEMS"</div>
                    <div>3. Repairs / Replacement is subjected to manufacturer policy.</div>
                    <div>4. Warranty void if product is mishandled / burnt / physically damaged</div>
                    <div>5. This is computer generated Invoice subjected to Chennai Jurisdiction.</div>
                </div>
            </td>
            <td style="width: 29%; text-align: center;">
                <div style="font-size: 7.4pt; color: #000000;">For : Precision IT Systems</div>
                <div style="height: {{ $invSealSpace }};"></div>
                <div style="font-size: 7.5pt; font-weight: bold; color: #000000;">Authorized Signatory</div>
            </td>
        </tr>
    </table>

@else
    {{-- ======================================================== --}}
    {{-- PRECISION IT SYSTEMS QUOTATION FORMAT (RESTORED DESIGN)  --}}
    {{-- ======================================================== --}}

    {{-- Header: Logo left, Company details right --}}
    <table class="header-table">
        <tr>
            <td class="header-logo-cell">
                @if($logoBase64)
                    <img src="data:image/png;base64,{{ $logoBase64 }}" class="header-logo-img" alt="Precision IT Systems">
                @else
                    <img src="data:image/svg+xml;base64,{{ $precisionSvgBase64 }}" class="header-logo-img" alt="Precision IT Systems">
                @endif
            </td>
            <td class="header-address-cell">
                <div class="company-name">PRECISION IT SYSTEMS</div>
                <div>Plot No.553, Lig-1, 27th Street, Tamil Nadu Housing Board,</div>
                <div>Avadi, Chennai-600054.</div>
                <div>Contact No: 8939883299,</div>
                <div>Email: precisionitsystem@gmail.com</div>
                <div>GSTIN: 33AHLPI3531N1Z8</div>
            </td>
        </tr>
    </table>

    <div class="quotation-title">Quotation</div>

    {{-- Meta: Ref No left, Date right --}}
    <table class="meta-table">
        <tr>
            <td class="meta-ref">Reference No: {{ $refNo }}</td>
            <td class="meta-date">Date: {{ $formattedDate }}</td>
        </tr>
    </table>

    {{-- To Customer Section --}}
    <div class="to-section">
        <div class="to-label">To</div>
        <div class="to-customer">{{ $customerName }}</div>
        @foreach($addressLines as $line)
            <div>{{ $line }}</div>
        @endforeach
        @if($customerGstin !== '')
            <div>GSTIN : {{ $customerGstin }}</div>
        @endif
    </div>

    {{-- Salutation --}}
    <div class="salutation">
        <div>Dear sir,</div>
        <div>with reference to your RFQ, please find our competitive offer below. We look forward to your order</div>
    </div>

    {{-- Section Heading --}}
    <div class="section-heading">Network</div>

    {{-- Items Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-desc">ITEM DESCRIPTION</th>
                <th class="col-qty">QTY</th>
                <th class="col-quoted">Quoted Rate Excl<br>of Tax (INR)</th>
                <th class="col-discount">Discount Rate<br>Excl of Tax (INR)</th>
                <th class="col-total">Total Price Excl<br>of Tax (INR)</th>
            </tr>
        </thead>
        <tbody>
            @if($isTurnkey)
                {{-- Single turnkey package row --}}
                <tr>
                    <td class="col-no">1</td>
                    <td class="col-desc">
                        <strong>Complete Turnkey CCTV Surveillance System & Security Infrastructure Package</strong>
                        <div style="font-size: 7.2pt; color: #333; margin-top: 1px;">Supply, Installation, System Integration, Cabling &amp; Setup (As per detailed specifications in Annexure)</div>
                    </td>
                    <td class="col-qty">1</td>
                    <td class="col-quoted"><span class="currency-symbol">&#8377;</span>{{ number_format($subtotal, 2) }}</td>
                    <td class="col-discount"><span class="currency-symbol">&#8377;</span>{{ number_format($subtotal, 2) }}</td>
                    <td class="col-total"><span class="currency-symbol">&#8377;</span>{{ number_format($subtotal, 2) }}</td>
                </tr>
            @else
                @php $itemIndex = 1; @endphp
                @foreach($items as $item)
                    @php
                        $qty = $item->quantity ?? 1;
                        $rate = (float)($item->unit_price ?? 0);
                        $itemTotal = (float)($item->total ?? ($rate * $qty));
                    @endphp
                    <tr>
                        <td class="col-no">{{ $itemIndex++ }}</td>
                        <td class="col-desc">
                            {{ $item->item_name }}
                            @if(!empty($item->description))
                                <div style="font-size: 7pt; color: #444; margin-top: 1px;">{!! nl2br(e($item->description)) !!}</div>
                            @endif
                        </td>
                        <td class="col-qty">{{ $qty }}</td>
                        <td class="col-quoted"><span class="currency-symbol">&#8377;</span>{{ number_format($rate, 2) }}</td>
                        <td class="col-discount"><span class="currency-symbol">&#8377;</span>{{ number_format($rate, 2) }}</td>
                        <td class="col-total"><span class="currency-symbol">&#8377;</span>{{ number_format($itemTotal, 2) }}</td>
                    </tr>
                @endforeach
            @endif

            {{-- 1 empty row for spacing --}}
            <tr style="height: 12px;">
                <td style="border: 1px solid #000000;">&nbsp;</td>
                <td style="border: 1px solid #000000;">&nbsp;</td>
                <td style="border: 1px solid #000000;">&nbsp;</td>
                <td style="border: 1px solid #000000;">&nbsp;</td>
                <td style="border: 1px solid #000000;">&nbsp;</td>
                <td style="border: 1px solid #000000;">&nbsp;</td>
            </tr>

            {{-- Sub Total --}}
            <tr>
                <td colspan="5" class="summary-label">Sub Total</td>
                <td class="summary-value">{{ number_format($subtotal, 2) }}</td>
            </tr>

            {{-- GST Tax --}}
            <tr>
                <td colspan="5" class="summary-label">GST Tax {{ $taxPercent }} %</td>
                <td class="summary-value">{{ number_format($taxAmount, 2) }}</td>
            </tr>

            @if($roundOff != 0)
            <tr>
                <td colspan="5" class="summary-label">Round Off</td>
                <td class="summary-value">{{ $roundOff > 0 ? '+' : '' }}{{ number_format($roundOff, 2) }}</td>
            </tr>
            @endif

            {{-- Total --}}
            <tr class="total-row">
                <td colspan="5" class="summary-label">Total</td>
                <td class="summary-value">&#8377;{{ number_format($roundedTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Terms & Conditions --}}
    <div class="terms-section">
        <div class="terms-title">Terms &amp; Condition</div>
        <div><strong>Taxes:</strong> As mentioned above Our GSTIN: 33AHLPI3531N1Z8</div>
        <div><strong>Delivery:</strong> 20 Days after Receving the Advance Payment &amp; PO</div>
        <div><strong>Payment :</strong> 50% in Advance along with PO.</div>
        <div><strong>validity:</strong> Price validity is 2 Days</div>
        <div><strong>warranty:</strong> One Year</div>
    </div>

    {{-- Footer: Thanking you on left, Signatory removed on right --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; page-break-inside: avoid;">
        <tr>
            <td style="vertical-align: top; width: 55%; font-size: 7.5pt; line-height: 1.35;">
                <div>Thanking you.</div>
                <div style="font-weight: bold; margin-top: 2px;">For Precision IT Systems</div>
                <div>ph.: +91-9677257774</div>
                <div>email: precisionitsystem@gmail.com</div>
            </td>
            <td style="vertical-align: top; width: 45%; text-align: right;">
                {{-- Authorized Signatory removed as instructed --}}
            </td>
        </tr>
    </table>

@endif

    {{-- Annexure if more than 10 products on Quotation --}}
    @if($isAboveTen && !$isInvoice)
        <div style="page-break-before: always; height: 10px;"></div>

        <table style="width: 100%; border-collapse: collapse; font-size: 8pt; font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th style="border: 1px solid #000; width: 6%; text-align: center; padding: 4px 2px;">#</th>
                    <th style="border: 1px solid #000; width: 48%; text-align: left; padding: 4px 6px;">ITEM DESCRIPTION</th>
                    <th style="border: 1px solid #000; width: 8%; text-align: center; padding: 4px 2px;">QTY</th>
                    <th style="border: 1px solid #000; width: 18%; text-align: right; padding: 4px 6px;">Rate (&#8377;)</th>
                    <th style="border: 1px solid #000; width: 20%; text-align: right; padding: 4px 6px;">Total Amount (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $idx => $it)
                    @php
                        $qty = $it->quantity ?? 1;
                        $rate = (float)($it->unit_price ?? 0);
                        $lTotal = (float)($it->total ?? ($rate * $qty));
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; text-align: center; padding: 3px 2px;">{{ $idx + 1 }}</td>
                        <td style="border: 1px solid #000; text-align: left; padding: 3px 6px;">
                            <strong>{{ $it->item_name }}</strong>
                            @if(!empty($it->description))
                                <div style="font-size: 7pt; color: #444; margin-top: 1px;">{!! nl2br(e($it->description)) !!}</div>
                            @endif
                        </td>
                        <td style="border: 1px solid #000; text-align: center; padding: 3px 2px;">{{ $qty }}</td>
                        <td style="border: 1px solid #000; text-align: right; padding: 3px 6px;">{{ number_format($rate, 2) }}</td>
                        <td style="border: 1px solid #000; text-align: right; padding: 3px 6px;">{{ number_format($lTotal, 2) }}</td>
                    </tr>
                @endforeach

                {{-- Summary rows matching Annexure --}}
                <tr>
                    <td colspan="3" style="border: 1px solid #000; border-right: none;"></td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">Total Amount:</td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">{{ number_format($subtotal, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="3" style="border: 1px solid #000; border-right: none;"></td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">GST &#64; {{ $taxPercent }}%:</td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">{{ number_format($taxAmount, 2) }}</td>
                </tr>
                @if($roundOff != 0)
                <tr>
                    <td colspan="3" style="border: 1px solid #000; border-right: none;"></td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">Round off:</td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">{{ $roundOff > 0 ? '+ ' : '- ' }}{{ number_format(abs($roundOff), 2) }}</td>
                </tr>
                @endif
                <tr style="background-color: #fafafa;">
                    <td colspan="3" style="border: 1px solid #000; border-right: none;"></td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">Net Amount:</td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; padding: 4px 6px;">{{ number_format($roundedTotal, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="5" style="border: 1px solid #000; padding: 6px 8px; font-weight: bold; font-size: 8.5pt;">
                        {{ \App\Models\Quotation::indianRupeesWords($roundedTotal) }}.
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

</body>
</html>
