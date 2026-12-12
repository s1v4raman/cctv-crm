<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Goods Receipt Note - {{ $goodsReceipt->grn_number }}</title>
    <style>
        @page {
            margin: 12mm 12mm 14mm 12mm;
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
            font-size: 14px;
            font-weight: 800;
            color: #111827;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 0 0 10px 0;
            border-bottom: 1.5px solid #111827;
            padding-bottom: 4px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            table-layout: fixed;
        }
        .meta-table td {
            vertical-align: top;
            font-size: 8px;
            line-height: 1.35;
            color: #1f2937;
            padding: 0 4px;
        }
        .meta-heading {
            font-size: 8.5px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 3px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 2px;
        }
        .party-name {
            font-weight: 800;
            color: #000000;
            margin-bottom: 2px;
        }
        .detail-row {
            margin-bottom: 2px;
        }

        .po-outer {
            width: 100%;
            background-color: #ffffff;
        }
        .box-lr {
            border-left: 1px solid #111827;
            border-right: 1px solid #111827;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        .items-table th {
            background-color: #e5e7eb;
            color: #111827;
            font-weight: bold;
            font-size: 7.5px;
            padding: 5px 5px;
            border: 1px solid #111827;
        }
        .items-table td {
            padding: 4.5px 5px;
            font-size: 7.5px;
            vertical-align: top;
            border: 1px solid #111827;
        }
        .items-table tr.total-row td {
            font-weight: bold;
            background-color: #f3f4f6;
            border: 1px solid #111827;
            padding: 5px 5px;
        }

        .summary-left {
            width: 55%;
            vertical-align: top;
            padding: 6px 8px;
            border-right: 1px solid #111827;
            border-bottom: 1px solid #111827;
        }
        .summary-right {
            width: 45%;
            vertical-align: top;
            padding: 0;
            border-bottom: 1px solid #111827;
        }
        .box-heading {
            font-size: 8px;
            color: #111827;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .words-value {
            font-weight: bold;
            font-size: 8px;
            color: #111827;
        }
        .amounts-heading {
            padding: 4px 8px;
            font-weight: bold;
            font-size: 8px;
            color: #111827;
            border-bottom: 1px solid #111827;
        }
        .amounts-table {
            width: 100%;
            border-collapse: collapse;
        }
        .amounts-table td {
            padding: 3px 8px;
            font-size: 8px;
            color: #111827;
        }
        .amounts-divider td {
            border-top: 1px solid #111827;
            padding-top: 4px;
            padding-bottom: 4px;
        }

        .hsn-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        .hsn-table th {
            background-color: #e5e7eb;
            color: #111827;
            font-weight: bold;
            font-size: 7.5px;
            padding: 4px 5px;
            border: 1px solid #111827;
        }
        .hsn-table td {
            padding: 4px 5px;
            font-size: 7.5px;
            border: 1px solid #111827;
        }
        .hsn-table tr.total-row td {
            font-weight: bold;
            background-color: #f3f4f6;
            border: 1px solid #111827;
        }

        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .nowrap { white-space: nowrap; }

        .serial-tag {
            display: inline-block;
            font-family: monospace;
            font-size: 6.5px;
            background-color: #f3f4f6;
            border: 0.5px solid #d1d5db;
            padding: 1px 3px;
            margin: 1px;
            border-radius: 2px;
        }

        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
        }
        .sign-table td {
            width: 50%;
            vertical-align: top;
            font-size: 8px;
        }
        .sign-box {
            border-top: 1px solid #374151;
            padding-top: 4px;
            margin-top: 32px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    @php
        $supplier = $goodsReceipt->supplier;
        $supplierName = $supplier?->company_name ?: ($supplier?->name ?? 'Vendor');
        $totalAccepted = $goodsReceipt->totalReceivedQty();
        $totalRejected = $goodsReceipt->totalRejectedQty();

        $poTaxRate = (float) ($goodsReceipt->purchaseOrder?->tax_percent > 0 ? $goodsReceipt->purchaseOrder->tax_percent : 18.0);
        $displaySubtotal = 0.0;
        $displayTaxAmount = 0.0;
        $itemsTotalInclGst = 0.0;
        $hsnGroups = [];

        foreach ($goodsReceipt->items as $it) {
            $qty = (int) $it->qty_received;
            $unitPrice = (float) $it->unit_cost;
            $rate = (float) ($it->tax_rate ?? $it->purchaseOrderItem?->tax_rate ?? $it->product?->tax_rate ?? $poTaxRate);
            $hsn = trim((string) ($it->hsn_code ?: ($it->purchaseOrderItem?->hsn_code ?: ($it->product?->hsn_code ?: '—'))));
            $lineTaxable = round($qty * $unitPrice, 2);
            $lineTax = round($lineTaxable * ($rate / 100.0), 2);
            $lineAmount = round($lineTaxable + $lineTax, 2);

            $displaySubtotal += $lineTaxable;
            $displayTaxAmount += $lineTax;
            $itemsTotalInclGst += $lineAmount;

            $key = $hsn . '::' . $rate;
            $lineCgst = round($lineTax / 2, 2);
            $lineSgst = round($lineTax - $lineCgst, 2);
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

        $displayGrandTotal = round($itemsTotalInclGst);
        $roundOff = round($displayGrandTotal - $itemsTotalInclGst, 2);
        $advancePaid = (float) ($goodsReceipt->purchaseOrder?->amount_paid ?? 0.0);
        $balanceDue = max(0.0, round($displayGrandTotal - $advancePaid, 2));
        $cgstAmount = round(collect($hsnGroups)->sum('cgst'), 2);
        $sgstAmount = round(collect($hsnGroups)->sum('sgst'), 2);

        try {
            $f = new \NumberFormatter("en_IN", \NumberFormatter::SPELLOUT);
            $amountInWords = ucwords($f->format((int) round($displayGrandTotal))) . ' Rupees only';
        } catch (\Throwable $e) {
            $amountInWords = 'Rupees ' . number_format($displayGrandTotal, 2) . ' only';
        }

        $fmt = fn (float $v): string => number_format($v, 2, '.', '');
        $fmtRate = fn (float $r): string => fmod($r, 1.0) == 0.0 ? (string) (int) $r : rtrim(rtrim(number_format($r, 2, '.', ''), '0'), '.');
    @endphp

    {{-- Document Title --}}
    <div class="doc-title">Goods Receipt Note (GRN)</div>

    {{-- 3-Column Metadata --}}
    <table class="meta-table">
        <tr>
            <td style="width: 36%;">
                <div class="meta-heading">Receipt Details</div>
                <div class="detail-row">GRN No. : <strong>{{ $goodsReceipt->grn_number }}</strong></div>
                <div class="detail-row">Received Date : <strong>{{ $goodsReceipt->received_date?->format('d-m-Y') }}</strong></div>
                <div class="detail-row">PO Reference : <strong>{{ $goodsReceipt->purchaseOrder?->po_number ?? '-' }}</strong></div>
                <div class="detail-row">DC No : <strong>{{ $goodsReceipt->delivery_note_no ?: 'None' }}</strong></div>
            </td>

            <td style="width: 36%;">
                <div class="meta-heading">Vendor / Supplier</div>
                <div class="party-name">{{ strtoupper($supplierName) }}</div>
                <div>
                    @if($supplier?->address)
                        {!! nl2br(e(strtoupper($supplier->address))) !!}<br>
                    @endif
                    @if($supplier?->phone)
                        <strong>Phone:</strong> {{ $supplier->phone }}<br>
                    @endif
                    @if($supplier?->gst_number)
                        <strong>GSTIN:</strong> {{ $supplier->gst_number }}<br>
                    @endif
                    <strong>State:</strong> {{ $supplier?->state ?: 'Tamil Nadu' }}
                </div>
            </td>

            <td style="width: 28%;">
                <div class="meta-heading">Verification Summary</div>
                <div class="detail-row">Invoice No. : <strong>{{ $goodsReceipt->invoice_no ?: '—' }}</strong></div>
                <div class="detail-row">Invoice Date : <strong>{{ $goodsReceipt->invoice_date?->format('d-m-Y') ?: '—' }}</strong></div>
                <div class="detail-row">Received By : <strong>{{ $goodsReceipt->receivedBy?->name ?? 'Storekeeper' }}</strong></div>
                @if($goodsReceipt->notes)
                    <div class="detail-row" style="margin-top: 4px;">
                        <strong>Remarks:</strong> {{ $goodsReceipt->notes }}
                    </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- PO-Format Middle Box --}}
    <div class="po-outer">
        {{-- Line Items Table --}}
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
                @foreach($goodsReceipt->items as $idx => $item)
                    @php
                        $qty = (int) $item->qty_received;
                        $unitPrice = (float) $item->unit_cost;
                        $rate = (float) ($item->tax_rate ?? $item->purchaseOrderItem?->tax_rate ?? $item->product?->tax_rate ?? $poTaxRate);
                        $hsn = trim((string) ($item->hsn_code ?: ($item->purchaseOrderItem?->hsn_code ?: ($item->product?->hsn_code ?: '—'))));
                        $unit = strtoupper((string) ($item->unit ?: ($item->purchaseOrderItem?->unit ?: ($item->product?->unit ?: 'NOS'))));
                        $itemName = $item->item_name ?: ($item->product?->name ?: ($item->purchaseOrderItem?->item_name ?? 'Item'));
                        $itemSku = $item->sku ?: ($item->product?->sku ?: $item->purchaseOrderItem?->sku);
                        $lineTaxable = round($qty * $unitPrice, 2);
                        $lineTax = round($lineTaxable * ($rate / 100.0), 2);
                        $lineAmount = round($lineTaxable + $lineTax, 2);
                    @endphp
                    <tr>
                        <td class="text-left">{{ $idx + 1 }}</td>
                        <td class="text-left">
                            <span class="font-bold">{{ $itemName }}</span>
                            @if($itemSku)
                                <div style="font-size: 6.5px; color: #4b5563;">{{ $itemSku }}</div>
                            @endif
                            @if($item->qty_rejected > 0 && $item->reject_reason)
                                <div style="font-size: 6.5px; color: #dc2626;">Rejected ({{ $item->qty_rejected }}): {{ $item->reject_reason }}</div>
                            @endif
                            @if($item->serials->isNotEmpty())
                                <div style="margin-top: 2px;">
                                    <span style="font-size: 6.5px; font-weight: bold; color: #374151;">Serials:</span>
                                    @foreach($item->serials as $s)
                                        <span class="serial-tag">{{ $s->serial_no }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="text-left">{{ $hsn }}</td>
                        <td class="text-right">{{ $qty }}</td>
                        <td class="text-center">{{ $unit }}</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($unitPrice) }}</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($lineTax) }} ({{ $fmtRate($rate) }}%)</td>
                        <td class="text-right nowrap">&#8377; {{ $fmt($lineAmount) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td style="height: 12px;">&nbsp;</td>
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
                    <td class="text-right">{{ $totalAccepted }}</td>
                    <td></td>
                    <td></td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($displayTaxAmount) }}</td>
                    <td class="text-right nowrap">&#8377; {{ $fmt($itemsTotalInclGst) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Order Amount in Words & Amounts --}}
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

        {{-- HSN / SAC Tax Summary Table --}}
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
                    <th rowspan="2" class="text-left">HSN/ SAC</th>
                    <th rowspan="2" class="text-right">Taxable amount</th>
                    <th colspan="2" class="text-center">CGST</th>
                    <th colspan="2" class="text-center">SGST</th>
                    <th rowspan="2" class="text-right">Total Tax Amount</th>
                </tr>
                <tr>
                    <th class="text-center">Rate</th>
                    <th class="text-right">Amount</th>
                    <th class="text-center">Rate</th>
                    <th class="text-right">Amount</th>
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
    </div>

    {{-- Signatures --}}
    <table class="sign-table">
        <tr>
            <td style="padding-right: 20px;">
                <div class="sign-box">Received &amp; Inspected By (Storekeeper)</div>
            </td>
            <td style="padding-left: 20px; text-align: right;">
                <div class="sign-box">Verified &amp; Authorized By (Store In-Charge)</div>
            </td>
        </tr>
    </table>

</body>
</html>
