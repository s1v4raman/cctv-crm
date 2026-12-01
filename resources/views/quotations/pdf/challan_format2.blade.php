<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    @php
        $challanNo = method_exists($quotation, 'getFormattedChallanNo') ? $quotation->getFormattedChallanNo('2') : 'NP/26-27/DC-001';
        $challanDate = $quotation->quotation_date ? $quotation->quotation_date->format('d-m-Y') : ($quotation->created_at ? $quotation->created_at->format('d-m-Y') : now()->format('d-m-Y'));
        $lead = $quotation->lead;
        $customerName = $lead?->customer_name ?? 'Customer';
        $customerAddress = $lead?->site_address ?: ($lead?->address ?? '');
        $customerGstin = $lead?->gst_number ?? '';
        $placeOfSupply = '33-Tamil Nadu';
        $totalQty = 0;
    @endphp
    <title>Delivery Challan {{ $challanNo }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 10mm 10mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 7.6pt;
            color: #111111;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        .company-header {
            margin-top: 2px;
            font-size: 7.4pt;
            line-height: 1.32;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1.5px solid #555555;
        }
        .company-title {
            font-size: 10pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 2px;
        }
        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            color: #4b5563;
            margin: 4px 0 12px 0;
            letter-spacing: 0.4px;
        }
        .address-grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.4pt;
            line-height: 1.35;
            margin-bottom: 12px;
        }
        .address-grid td {
            vertical-align: top;
            padding: 0;
        }
        .col-bill {
            width: 62%;
            padding-right: 16px;
        }
        .col-meta {
            width: 38%;
            text-align: right;
        }
        .grid-header {
            font-weight: bold;
            color: #000000;
            margin-bottom: 3px;
        }
        .customer-name {
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.2pt;
            margin-bottom: 10px;
        }
        .items-table th {
            background-color: #595959;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 6px;
            text-align: left;
            border: none;
        }
        .items-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            line-height: 1.3;
        }
        .items-table tr.total-row td {
            border-top: 1.5px solid #555555;
            border-bottom: 1.5px solid #555555;
            font-weight: bold;
            padding: 6px 6px;
            background-color: #ffffff;
        }
        .num { text-align: right; }
        .center { text-align: center; }
        .footer-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 7.4pt;
            line-height: 1.35;
        }
        .footer-left {
            width: 62%;
            vertical-align: top;
        }
        .footer-right {
            width: 38%;
            vertical-align: top;
            text-align: right;
        }
        .section-heading {
            font-weight: bold;
            color: #000000;
            margin-bottom: 3px;
        }
        .sign-block {
            margin-top: 14px;
        }
        .sign-line {
            margin-top: 6px;
        }
        .auth-spacer {
            height: 68px;
        }
    </style>
</head>
<body>
    <div class="company-header">
        <div class="company-title">NP SOLUTIONS</div>
        NO 12 1ST MAIN ROAD SUBRAMANIYAPURAM, CHENNAI - 77<br />
        Phone no.: 9884664108<br />
        Email : npsolutions.in@gmail.com<br />
        GSTIN : 33DNAPA0957C1ZQ<br />
        State: 33-Tamil Nadu
    </div>

    <div class="doc-title">Delivery Challan</div>

    <table class="address-grid">
        <tr>
            <td class="col-bill">
                <div class="grid-header">Delivery Challan For</div>
                <div class="customer-name">{{ $customerName }}</div>
                @if($customerAddress)
                    {!! nl2br(e($customerAddress)) !!}<br />
                @endif
                @if($customerGstin)
                    GSTIN : {{ $customerGstin }}<br />
                @endif
                State: {{ $placeOfSupply }}
            </td>
            <td class="col-meta">
                <div class="grid-header">Challan Details</div>
                Challan No. : {{ $challanNo }}<br />
                Date : {{ $challanDate }}<br />
                Place of supply: {{ $placeOfSupply }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 55%;">Item name</th>
                <th style="width: 16%;">HSN/ SAC</th>
                <th style="width: 12%; text-align: right;">Quantity</th>
                <th style="width: 12%; text-align: center;">Unit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $idx => $item)
                @php
                    $qty = (float) ($item->quantity ?? 0);
                    $totalQty += $qty;
                    $hsn = $item->hsn_code ?: ($item->product?->hsn_code ?? '');
                    $unit = ucfirst(strtolower((string) ($item->unit ?: ($item->product?->unit ?? 'Nos'))));
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $item->item_name ?? $item->product?->name ?? 'Item' }}</strong></td>
                    <td>{{ $hsn }}</td>
                    <td class="num">{{ fmod($qty, 1) == 0.0 ? number_format($qty, 0) : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') }}</td>
                    <td class="center">{{ $unit }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td></td>
                <td>Total</td>
                <td></td>
                <td class="num">{{ fmod($totalQty, 1) == 0.0 ? number_format($totalQty, 0) : rtrim(rtrim(number_format($totalQty, 2, '.', ''), '0'), '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table class="footer-grid">
        <tr>
            <td class="footer-left">
                <div class="section-heading">Terms and Conditions</div>
                <div>Thanks for doing business with us!</div>

                <div class="sign-block">
                    <div class="section-heading">Received By</div>
                    <div class="sign-line">Name:</div>
                    <div class="sign-line">Comment:</div>
                    <div class="sign-line">Date:</div>
                    <div class="sign-line">Signature:</div>
                </div>

                <div class="sign-block">
                    <div class="section-heading">Delivered By</div>
                    <div class="sign-line">Name:</div>
                    <div class="sign-line">Comment:</div>
                    <div class="sign-line">Date:</div>
                    <div class="sign-line">Signature:</div>
                </div>
            </td>
            <td class="footer-right">
                <div style="padding-top: 8px;">For : NP SOLUTIONS</div>
                <div class="auth-spacer"></div>
                <div class="section-heading">Authorized Signatory</div>
            </td>
        </tr>
    </table>
</body>
</html>
