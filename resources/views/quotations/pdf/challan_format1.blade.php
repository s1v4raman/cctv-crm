<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    @php
        $challanNo = method_exists($quotation, 'getFormattedChallanNo') ? $quotation->getFormattedChallanNo('1') : ($quotation->quotation_no ?? '2026-27/DC/01');
        $challanDate = $quotation->quotation_date ? $quotation->quotation_date->format('d-m-Y') : ($quotation->created_at ? $quotation->created_at->format('d-m-Y') : now()->format('d-m-Y'));
        $lead = $quotation->lead;
        $customerName = $lead?->customer_name ?? 'Customer';
        $customerAddress = $lead?->site_address ?: ($lead?->address ?? '');
        $customerGstin = trim((string) ($lead?->gstin ?: ($lead?->gst_number ?? '')));
        $placeOfSupply = '33-Tamil Nadu';
        $logoPath = public_path('logo.png');
        $logoBase64 = (extension_loaded('gd') && file_exists($logoPath)) ? base64_encode(file_get_contents($logoPath)) : '';
        $precisionSvgPath = public_path('images/precision-quotation-logo.svg');
        $precisionSvgBase64 = file_exists($precisionSvgPath) ? base64_encode(file_get_contents($precisionSvgPath)) : '';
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
            font-size: 8pt;
            color: #000000;
            line-height: 1.28;
            margin: 0;
            padding: 0;
        }
        .doc-title {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            margin: 0 0 8px 0;
            color: #000000;
        }
        .header-grid {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #333333;
        }
        .header-grid > tbody > tr > td {
            vertical-align: top;
        }
        .company-cell {
            width: 55%;
            padding: 9px 10px 9px 10px;
            border-right: 1px solid #333333;
            border-bottom: 1px solid #333333;
            vertical-align: middle !important;
        }
        .company-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-td {
            width: 44%;
            vertical-align: middle;
            text-align: center;
            padding-right: 10px;
        }
        .logo-img {
            width: 148px;
            height: auto;
            display: inline-block;
        }
        .addr-td {
            width: 56%;
            vertical-align: middle;
            font-size: 8pt;
            line-height: 1.32;
        }
        .company-name {
            font-size: 10.5pt;
            font-weight: bold;
            margin-bottom: 2px;
            color: #000000;
        }
        .meta-container {
            width: 45%;
            padding: 0;
            border-bottom: 1px solid #333333;
            vertical-align: top;
        }
        .meta-subtable {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-subtable td {
            width: 50%;
            padding: 6px 8px 8px 8px;
            border-bottom: 1px solid #333333;
            vertical-align: top;
            font-size: 8pt;
            line-height: 1.3;
        }
        .meta-subtable td:first-child {
            border-right: 1px solid #333333;
        }
        .meta-label {
            color: #222222;
            margin-bottom: 2px;
        }
        .meta-val {
            font-weight: bold;
            color: #000000;
        }
        .party-row td {
            padding: 7px 10px 10px 10px;
            border-bottom: 1px solid #333333;
            vertical-align: top;
            font-size: 8pt;
            line-height: 1.34;
        }
        .party-left {
            width: 55%;
            border-right: 1px solid #333333;
        }
        .party-right {
            width: 45%;
        }
        .party-label {
            margin-bottom: 3px;
            color: #111111;
        }
        .party-name {
            font-weight: bold;
            margin-bottom: 3px;
            color: #000000;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border-left: 1px solid #333333;
            border-right: 1px solid #333333;
        }
        .items-table th {
            background-color: #d9d9d9;
            border-bottom: 1px solid #333333;
            border-right: 1px solid #333333;
            padding: 6px 8px;
            font-size: 8pt;
            font-weight: bold;
            text-align: left;
            color: #000000;
        }
        .items-table th:last-child,
        .items-table td:last-child {
            border-right: none;
        }
        .items-table td {
            border-bottom: 1px solid #333333;
            border-right: 1px solid #333333;
            padding: 6px 8px;
            font-size: 8pt;
            line-height: 1.3;
            vertical-align: top;
        }
        .items-table tr.total-row td {
            background-color: #e9e9e9;
            font-weight: bold;
        }
        .num { text-align: right; }
        .center { text-align: center; }
        .terms-box {
            border-left: 1px solid #333333;
            border-right: 1px solid #333333;
            border-bottom: 1px solid #333333;
            padding: 8px 10px 12px 10px;
            font-size: 8pt;
            line-height: 1.35;
        }
        .terms-title {
            font-weight: bold;
            margin-bottom: 3px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            border-left: 1px solid #333333;
            border-right: 1px solid #333333;
            border-bottom: 1px solid #333333;
        }
        .sign-table td {
            width: 33.333%;
            vertical-align: top;
            padding: 8px 10px;
            border-right: 1px solid #333333;
            font-size: 8pt;
        }
        .sign-table td:last-child {
            border-right: none;
            text-align: center;
        }
        .sign-heading {
            font-weight: bold;
            margin-bottom: 8px;
        }
        .sign-line {
            margin-bottom: 10px;
        }
        .auth-spacer {
            height: 68px;
        }
        .auth-bottom {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="doc-title">Delivery Challan</div>

    <table class="header-grid">
        <tr>
            <td class="company-cell">
                <table class="company-inner">
                    <tr>
                        <td class="logo-td">
                            @if($logoBase64)
                                <img class="logo-img" src="data:image/png;base64,{{ $logoBase64 }}" alt="Precision IT Systems" />
                            @else
                                <img class="logo-img" src="data:image/svg+xml;base64,{{ $precisionSvgBase64 }}" alt="Precision IT Systems" />
                            @endif
                        </td>
                        <td class="addr-td">
                            <div class="company-name">Precision IT Systems</div>
                            Plot No 553 LIG I, 27th Street,<br />
                            Tamil Nadu Housing Board,<br />
                            Avadi, Chennai 600 054<br />
                            Phone no.: 8939883299<br />
                            Email: support@precisionitsystems.com<br />
                            GSTIN: 33AHLPJ3531N1Z8<br />
                            State: 33-Tamil Nadu
                        </td>
                    </tr>
                </table>
            </td>
            <td class="meta-container">
                <table class="meta-subtable">
                    <tr>
                        <td>
                            <div class="meta-label">Challan No.</div>
                            <div class="meta-val">{{ $challanNo }}</div>
                        </td>
                        <td>
                            <div class="meta-label">Date</div>
                            <div class="meta-val">{{ $challanDate }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="meta-label">Place of supply</div>
                            <div class="meta-val">{{ $placeOfSupply }}</div>
                        </td>
                        <td>&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr class="party-row">
            <td class="party-left">
                <div class="party-label">Delivery Challan For</div>
                <div class="party-name">{{ $customerName }}</div>
                @if($customerAddress)
                    {!! nl2br(e($customerAddress)) !!}<br />
                @endif
                @if($customerGstin)
                    <div style="margin-top: 5px;">GSTIN : {{ $customerGstin }}</div>
                @endif
                <div style="margin-top: 3px;">State: {{ $placeOfSupply }}</div>
            </td>
            <td class="party-right">
                <div class="party-label">Ship To</div>
                @if($customerAddress)
                    {!! nl2br(e($customerAddress)) !!}
                @else
                    {{ $customerName }}
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 59%;">Item name</th>
                <th style="width: 14%;">HSN/ SAC</th>
                <th style="width: 12%; text-align: right;">Quantity</th>
                <th style="width: 10%; text-align: center;">Unit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $idx => $item)
                @php
                    $qty = (float) ($item->quantity ?? 0);
                    $totalQty += $qty;
                    $hsn = $item->hsn_code ?: ($item->product?->hsn_code ?? '');
                    $unit = strtoupper((string) ($item->unit ?: ($item->product?->unit ?? 'NOS')));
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

    <div class="terms-box">
        <div class="terms-title">Terms and conditions</div>
        Thanks for doing business with us!
    </div>

    <table class="sign-table">
        <tr>
            <td>
                <div class="sign-heading">Received By</div>
                <div class="sign-line">Name:</div>
                <div class="sign-line">Comment:</div>
                <div class="sign-line">Date:</div>
                <div>Signature:</div>
            </td>
            <td>
                <div class="sign-heading">Delivered By:</div>
                <div class="sign-line">Name:</div>
                <div class="sign-line">Comment:</div>
                <div class="sign-line">Date:</div>
                <div>Signature:</div>
            </td>
            <td>
                <div>For : Precision IT Systems</div>
                <div class="auth-spacer"></div>
                <div class="auth-bottom">Authorized Signatory</div>
            </td>
        </tr>
    </table>
</body>
</html>
