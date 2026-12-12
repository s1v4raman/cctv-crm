<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Purchase Order - {{ $purchaseOrder->po_number }}</title>
    <style>
        @page {
            margin: 12mm 11mm 12mm 11mm;
            size: a4 portrait;
        }
        @media screen {
            body {
                padding: 22px 26px !important;
                background-color: #ffffff;
            }
        }
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            color: #111827;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .doc-title {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            color: #1f2937;
            margin: 0 0 10px 0;
            letter-spacing: 0.3px;
        }
        .po-outer {
            width: 100%;
            background-color: #ffffff;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        .box-lr {
            border-left: 1px solid #4b5563;
            border-right: 1px solid #4b5563;
        }
        .box-tlr {
            border-top: 1px solid #4b5563;
            border-left: 1px solid #4b5563;
            border-right: 1px solid #4b5563;
        }
        .box-lrb {
            border-left: 1px solid #4b5563;
            border-right: 1px solid #4b5563;
            border-bottom: 1px solid #4b5563;
        }
        .bt { border-top: 1px solid #4b5563; }
        .bb { border-bottom: 1px solid #4b5563; }
        .bl { border-left: 1px solid #4b5563; }
        .br { border-right: 1px solid #4b5563; }

        .header-left {
            width: 58%;
            vertical-align: top;
            padding: 8px 10px;
        }
        .header-right {
            width: 42%;
            vertical-align: top;
            padding: 0;
            border-left: 1px solid #4b5563;
        }
        .logo-cell {
            width: 44%;
            vertical-align: middle;
            padding-right: 8px;
        }
        .logo-img {
            width: 155px;
            max-width: 100%;
            height: auto;
            display: block;
        }
        .company-info-cell {
            width: 56%;
            vertical-align: top;
            font-size: 8px;
            line-height: 1.4;
        }
        .company-name {
            font-size: 10.5px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 2px;
        }
        .meta-cell {
            width: 50%;
            padding: 7px 9px;
            vertical-align: top;
            text-align: left;
            font-size: 8px;
            line-height: 1.4;
        }
        .meta-label {
            color: #374151;
            font-size: 8px;
        }
        .meta-value {
            font-weight: bold;
            color: #111827;
            font-size: 8.5px;
            margin-top: 2px;
        }
        .order-to-box {
            padding: 7px 10px;
            font-size: 8px;
            line-height: 1.45;
            border: 1px solid #4b5563;
        }
        .order-to-title {
            color: #374151;
            margin-bottom: 2px;
        }
        .order-to-name {
            font-size: 9px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 2px;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        table.items-table th {
            background-color: #f8fafc;
            font-weight: bold;
            font-size: 8px;
            color: #111827;
            padding: 5px 6px;
            border: 1px solid #4b5563;
        }
        table.items-table td {
            padding: 5px 6px;
            font-size: 8px;
            color: #111827;
            border: 1px solid #4b5563;
            vertical-align: middle;
        }
        table.items-table tr.total-row td {
            font-weight: bold;
            background-color: #ffffff;
            border: 1px solid #4b5563;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .nowrap { white-space: nowrap; }

        .summary-left {
            width: 50%;
            vertical-align: top;
            padding: 7px 10px;
            border-right: 1px solid #4b5563;
            border-bottom: 1px solid #4b5563;
        }
        .summary-right {
            width: 50%;
            vertical-align: top;
            padding: 0;
            border-bottom: 1px solid #4b5563;
        }
        .amounts-heading {
            font-weight: bold;
            font-size: 8.5px;
            color: #111827;
            padding: 6px 10px 3px 10px;
        }
        .box-heading {
            font-weight: bold;
            font-size: 8.5px;
            color: #111827;
            margin-bottom: 5px;
        }
        .words-value {
            font-size: 8.5px;
            color: #111827;
            line-height: 1.4;
        }
        table.amounts-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        table.amounts-table td {
            padding: 4px 10px;
            font-size: 8.2px;
            color: #111827;
        }
        table.amounts-table tr.amounts-divider td {
            border-top: 1px solid #4b5563;
        }
        table.hsn-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        table.hsn-table th {
            background-color: #f8fafc;
            font-weight: bold;
            font-size: 8px;
            color: #111827;
            padding: 4.5px 6px;
            border: 1px solid #4b5563;
        }
        table.hsn-table td {
            padding: 4.5px 6px;
            font-size: 8px;
            color: #111827;
            border: 1px solid #4b5563;
        }
        table.hsn-table tr.total-row td {
            font-weight: bold;
        }
        .footer-left {
            width: 50%;
            vertical-align: top;
            padding: 7px 10px 14px 10px;
            border-right: 1px solid #4b5563;
        }
        .footer-right {
            width: 50%;
            vertical-align: top;
            padding: 7px 10px;
            text-align: center;
        }
        .sign-spacer {
            height: 46px;
        }
    </style>
</head>
<body>
    @php
        $companyName = 'Precision IT Systems';
        $companyAddress = 'Plot No 553 LIG I, 27th Street, Tamil Nadu Housing Board, Avadi, Chennai 600 054';
        $companyPhone = '8939884299';
        $companyEmail = 'support@precisionitsystems.com';
        $companyGstin = '33AHLPI3531N1Z8';
        $companyStateCode = '33';
        $companyStateName = 'Tamil Nadu';

        // Resolve exact Precision IT Systems logo (SVG works even without PHP GD; PNG when GD is available)
        $logoBase64 = null;
        $logoMime = 'image/png';
        $svgLogoPath = public_path('images/precision-quotation-logo.svg');
        if (!extension_loaded('gd') && file_exists($svgLogoPath)) {
            $logoBase64 = base64_encode(file_get_contents($svgLogoPath));
            $logoMime = 'image/svg+xml';
        } else {
            foreach ([
                public_path('images/precision-quotation-logo.png'),
                public_path('images/precision-logo.png'),
                public_path('logo-precision.png'),
                public_path('logo.png'),
            ] as $candidatePath) {
                if (file_exists($candidatePath)) {
                    $logoBase64 = base64_encode(file_get_contents($candidatePath));
                    break;
                }
            }
            if (!$logoBase64 && file_exists($svgLogoPath)) {
                $logoBase64 = base64_encode(file_get_contents($svgLogoPath));
                $logoMime = 'image/svg+xml';
            }
        }

        $supplier = $purchaseOrder->supplier ?? null;
        $supplierName = $supplier?->company_name ?: ($supplier?->name ?? 'Vendor');
        $supplierAddress = trim(collect([$supplier?->address, $supplier?->city])->filter()->implode(', '));
        $supplierGstin = $supplier?->gst_number ?? '';
        $vendorStateCode = $supplierGstin ? \App\Helpers\GstHelper::extractStateCode($supplierGstin) : null;
        $supplierStateName = $supplier?->state ?: ($vendorStateCode ? \App\Helpers\GstHelper::getStateName($vendorStateCode) : 'Tamil Nadu');
        $supplierStateDisplay = ($vendorStateCode ?: $companyStateCode) . '-' . $supplierStateName;

        $orderDateStr = ($purchaseOrder->order_date ?? $purchaseOrder->created_at ?? now())->format('d-m-Y');
        $dueDateStr = ($purchaseOrder->due_date ?? $purchaseOrder->expected_delivery_date ?? $purchaseOrder->order_date ?? $purchaseOrder->created_at ?? now())->format('d-m-Y');
        $placeOfSupply = $purchaseOrder->place_of_supply ?: $supplierStateDisplay;

        $totalOrderedQty = (int) $purchaseOrder->items->sum('quantity_ordered');
        $displaySubtotal = (float) $purchaseOrder->subtotal;
        $displayTaxAmount = (float) $purchaseOrder->tax_amount;
        $displayShipping = (float) ($purchaseOrder->shipping_cost ?? 0.0);
        $roundOff = (float) ($purchaseOrder->round_off ?? 0.0);
        $itemsTotalInclGst = round($displaySubtotal + $displayTaxAmount + $displayShipping, 2);
        $displayGrandTotal = (float) $purchaseOrder->total;
        $advancePaid = (float) ($purchaseOrder->amount_paid ?? 0.0);
        $balanceDue = max(0.0, round($displayGrandTotal - $advancePaid, 2));

        $cgstAmount = (float) $purchaseOrder->cgst_amount;
        $sgstAmount = (float) $purchaseOrder->sgst_amount;
        $igstAmount = (float) $purchaseOrder->igst_amount;
        $poTaxRate = (float) ($purchaseOrder->tax_percent > 0 ? $purchaseOrder->tax_percent : 18.0);
        if ($displayTaxAmount > 0 && $cgstAmount == 0 && $sgstAmount == 0 && $igstAmount == 0) {
            $split = \App\Helpers\GstHelper::calculateTaxSplit($displaySubtotal, $poTaxRate, $vendorStateCode, $companyStateCode);
            $cgstAmount = $split['cgst_amount'];
            $sgstAmount = $split['sgst_amount'];
            $igstAmount = $split['igst_amount'];
        }

        // Group items by HSN/SAC and tax rate for the HSN summary table
        $hsnGroups = [];
        foreach ($purchaseOrder->items as $it) {
            $hsn = trim((string) ($it->hsn_code ?: '—'));
            $rate = (float) ($it->tax_rate ?? $poTaxRate);
            $key = $hsn . '::' . $rate;
            $lineTaxable = (float) $it->total_cost;
            $lineTax = round($lineTaxable * ($rate / 100.0), 2);
            $lineCgst = (float) ($it->cgst_amount > 0 ? $it->cgst_amount : round($lineTax / 2, 2));
            $lineSgst = (float) ($it->sgst_amount > 0 ? $it->sgst_amount : round($lineTax - $lineCgst, 2));
            if (!isset($hsnGroups[$key])) {
                $hsnGroups[$key] = [
                    'hsn' => $hsn,
                    'half_rate' => $rate / 2,
                    'taxable' => 0.0,
                    'cgst' => 0.0,
                    'sgst' => 0.0,
                    'total_tax' => 0.0,
                ];
            }
            $hsnGroups[$key]['taxable'] += $lineTaxable;
            $hsnGroups[$key]['cgst'] += $lineCgst;
            $hsnGroups[$key]['sgst'] += $lineSgst;
            $hsnGroups[$key]['total_tax'] += ($lineCgst + $lineSgst);
        }

        // Amount in words
        try {
            $f = new \NumberFormatter("en_IN", \NumberFormatter::SPELLOUT);
            $wordsStr = ucwords($f->format((int) round($displayGrandTotal)));
            $amountInWords = $wordsStr . ' Rupees only';
        } catch (\Throwable $e) {
            $amountInWords = 'Rupees ' . number_format($displayGrandTotal, 2) . ' only';
        }

        $termsText = trim((string) ($purchaseOrder->terms_and_conditions ?? '')) ?: 'Thanks for doing business with us!';
        $fmt = fn (float $v): string => number_format($v, 2, '.', '');
        $fmtRate = fn (float $r): string => fmod($r, 1.0) == 0.0 ? (string) (int) $r : rtrim(rtrim(number_format($r, 2, '.', ''), '0'), '.');
    @endphp

    <div class="doc-title">Purchase Order</div>

    <div class="po-outer">
        {{-- 1. TOP HEADER --}}
        <table class="grid box-tlr">
            <tr>
                <td class="header-left">
                    <table class="grid">
                        <tr>
                            @if($logoBase64)
                                <td class="logo-cell">
                                    <img src="data:{{ $logoMime }};base64,{{ $logoBase64 }}" class="logo-img" alt="{{ $companyName }}">
                                </td>
                            @endif
                            <td class="company-info-cell" @if(!$logoBase64) style="width: 100%;" @endif>
                                <div class="company-name">{{ $companyName }}</div>
                                <div>{{ $companyAddress }}</div>
                                <div>Phone no.: {{ $companyPhone }}</div>
                                <div>Email: {{ $companyEmail }}</div>
                                <div>GSTIN: {{ $companyGstin }}</div>
                                <div>State: {{ $companyStateCode }}-{{ $companyStateName }}</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="header-right">
                    <table class="grid">
                        <tr>
                            <td class="meta-cell br bb">
                                <div class="meta-label">Order No.</div>
                                <div class="meta-value">{{ $purchaseOrder->po_number }}</div>
                            </td>
                            <td class="meta-cell bb">
                                <div class="meta-label">Date</div>
                                <div class="meta-value">{{ $orderDateStr }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td class="meta-cell br bb">
                                <div class="meta-label">Due Date:</div>
                                <div class="meta-value">{{ $dueDateStr }}</div>
                            </td>
                            <td class="meta-cell bb">
                                <div class="meta-label">Place of supply</div>
                                <div class="meta-value">{{ $placeOfSupply }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="height: 22px;">&nbsp;</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- 2. ORDER TO --}}
        <div class="order-to-box">
            <div class="order-to-title">Order To</div>
            <div class="order-to-name">{{ strtoupper($supplierName) }}</div>
            @if($supplierAddress)
                <div>{{ strtoupper($supplierAddress) }}</div>
            @endif
            @if($supplierGstin)
                <div>GSTIN : {{ strtoupper($supplierGstin) }}</div>
            @endif
            <div>State: {{ $supplierStateDisplay }}</div>
        </div>

        {{-- 3. LINE ITEMS TABLE --}}
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 4%;">#</th>
                    <th class="text-left" style="width: 31%;">Item name</th>
                    <th class="text-left" style="width: 11%;">HSN/ SAC</th>
                    <th class="text-right" style="width: 9%;">Quantity</th>
                    <th class="text-center" style="width: 7%;">Unit</th>
                    <th class="text-right" style="width: 12%;">Price/ Unit</th>
                    <th class="text-right" style="width: 14%;">GST</th>
                    <th class="text-right" style="width: 12%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchaseOrder->items as $idx => $item)
                    @php
                        $rate = (float) ($item->tax_rate ?? $poTaxRate);
                        $lineTaxable = (float) $item->total_cost;
                        $lineTax = round($lineTaxable * ($rate / 100.0), 2);
                        $lineAmount = round($lineTaxable + $lineTax, 2);
                    @endphp
                    <tr>
                        <td class="text-left">{{ $idx + 1 }}</td>
                        <td class="text-left font-bold">
                            {{ $item->item_name }}
                            @if($item->sku)
                                <div style="font-weight: normal; font-size: 7px; color: #4b5563;">{{ $item->sku }}</div>
                            @endif
                        </td>
                        <td class="text-left">{{ $item->hsn_code ?: '—' }}</td>
                        <td class="text-right">{{ $item->quantity_ordered }}</td>
                        <td class="text-center">{{ strtoupper($item->unit ?: 'NOS') }}</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt((float) $item->unit_cost) }}</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($lineTax) }} ({{ $fmtRate($rate) }}%)</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($lineAmount) }}</td>
                    </tr>
                @endforeach
                {{-- Clean spacer row before Total --}}
                <tr>
                    <td style="height: 15px;">&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <tr class="total-row">
                    <td></td>
                    <td class="text-left">Total</td>
                    <td></td>
                    <td class="text-right">{{ $totalOrderedQty }}</td>
                    <td></td>
                    <td></td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($displayTaxAmount) }}</td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($itemsTotalInclGst) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- 4. ORDER AMOUNT IN WORDS & AMOUNTS --}}
        <table class="grid box-lr">
            <tr>
                <td class="summary-left">
                    <div class="box-heading">Order Amount in Words</div>
                    <div class="words-value">{{ $amountInWords }}</div>
                </td>
                <td class="summary-right">
                    <div class="amounts-heading">Amounts</div>
                    <table class="amounts-table">
                        <tr>
                            <td class="text-left">Sub Total</td>
                            <td class="text-right nowrap">&#8377; {{ $fmt($itemsTotalInclGst) }}</td>
                        </tr>
                        <tr>
                            <td class="text-left">Round off</td>
                            <td class="text-right nowrap">
                                {{ $roundOff < 0 ? '- ' : '' }}&#8377; {{ $fmt(abs($roundOff)) }}
                            </td>
                        </tr>
                        <tr class="amounts-divider">
                            <td class="text-left font-bold">Total</td>
                            <td class="text-right font-bold nowrap">&#8377; {{ $fmt($displayGrandTotal) }}</td>
                        </tr>
                        <tr>
                            <td class="text-left">Advance</td>
                            <td class="text-right nowrap">&#8377; {{ $fmt($advancePaid) }}</td>
                        </tr>
                        <tr class="amounts-divider">
                            <td class="text-left font-bold">Balance</td>
                            <td class="text-right font-bold nowrap">&#8377; {{ $fmt($balanceDue) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- 5. HSN / SAC TAX SUMMARY TABLE --}}
        <table class="hsn-table">
            <colgroup>
                <col style="width: 16%;">
                <col style="width: 20%;">
                <col style="width: 8%;">
                <col style="width: 14%;">
                <col style="width: 8%;">
                <col style="width: 14%;">
                <col style="width: 20%;">
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="2" class="text-left" style="width: 16%;">HSN/ SAC</th>
                    <th rowspan="2" class="text-right" style="width: 20%;">Taxable amount</th>
                    <th colspan="2" class="text-center" style="width: 22%;">CGST</th>
                    <th colspan="2" class="text-center" style="width: 22%;">SGST</th>
                    <th rowspan="2" class="text-right" style="width: 20%;">Total Tax Amount</th>
                </tr>
                <tr>
                    <th class="text-center" style="width: 8%;">Rate</th>
                    <th class="text-right" style="width: 14%;">Amount</th>
                    <th class="text-center" style="width: 8%;">Rate</th>
                    <th class="text-right" style="width: 14%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hsnGroups as $grp)
                    <tr>
                        <td class="text-left">{{ $grp['hsn'] }}</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($grp['taxable']) }}</td>
                        <td class="text-center">{{ $fmtRate($grp['half_rate']) }}%</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($grp['cgst']) }}</td>
                        <td class="text-center">{{ $fmtRate($grp['half_rate']) }}%</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($grp['sgst']) }}</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($grp['total_tax']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-left">—</td>
                        <td class="text-right">&#8377; 0.00</td>
                        <td class="text-center">0%</td>
                        <td class="text-right">&#8377; 0.00</td>
                        <td class="text-center">0%</td>
                        <td class="text-right">&#8377; 0.00</td>
                        <td class="text-right">&#8377; 0.00</td>
                    </tr>
                @endforelse
                <tr class="total-row">
                    <td class="text-center">Total</td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($displaySubtotal) }}</td>
                    <td></td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($cgstAmount) }}</td>
                    <td></td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($sgstAmount) }}</td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($displayTaxAmount) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- 6. TERMS & AUTHORIZED SIGNATORY FOOTER (No seal or signature) --}}
        <table class="grid box-lrb">
            <tr>
                <td class="footer-left">
                    <div class="box-heading">Terms and conditions</div>
                    <div style="font-size: 8px; color: #111827;">{!! nl2br(e($termsText)) !!}</div>
                </td>
                <td class="footer-right">
                    <div style="font-size: 8.5px; color: #111827; font-weight: bold;">For : {{ $companyName }}</div>
                    <div class="sign-spacer"></div>
                    <div style="font-size: 8.5px; color: #111827; font-weight: bold;">Authorized Signatory</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
