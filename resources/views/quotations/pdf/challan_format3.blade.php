<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    @php
        $challanNo = method_exists($quotation, 'getFormattedChallanNo')
            ? $quotation->getFormattedChallanNo('3')
            : 'LP/26-27/DC-001';
        $quoteDate = $quotation->quotation_date ?? $quotation->created_at ?? now();
        $formattedDate = $quoteDate instanceof \Carbon\Carbon
            ? $quoteDate->format('d-m-Y')
            : date('d-m-Y', strtotime($quoteDate));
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
            color: #1e293b;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        .header-table {
            margin-top: 4px;
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }
        .header-left {
            width: 58%;
            vertical-align: top;
            font-size: 7.4pt;
            line-height: 1.25;
        }
        .company-name {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 1px;
            letter-spacing: 0.5px;
        }
        .header-right {
            width: 42%;
            text-align: right;
            vertical-align: top;
            padding-top: 1px;
        }
        .logo-img {
            width: 125px;
            height: auto;
            display: inline-block;
        }
        .header-divider {
            border: none;
            border-top: 1px solid #cbd5e1;
            margin: 4px 0 6px 0;
        }
        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            color: #3875c5;
            margin: 2px 0 8px 0;
            letter-spacing: 0.5px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 7.4pt;
            line-height: 1.3;
        }
        .meta-left {
            width: 58%;
            vertical-align: top;
            padding-right: 12px;
        }
        .meta-right {
            width: 42%;
            vertical-align: top;
            text-align: right;
        }
        .meta-heading {
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .client-name {
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.2pt;
            margin-bottom: 10px;
        }
        .items-table th {
            background-color: #3875c5;
            color: #ffffff;
            font-weight: bold;
            padding: 5px 4px;
            font-size: 7.2pt;
            vertical-align: middle;
            border: none;
            text-align: center;
        }
        .items-table th.th-left {
            text-align: left;
            padding-left: 6px;
        }
        .items-table td {
            padding: 4.5px 4px;
            vertical-align: top;
            border-bottom: 1px solid #e2e8f0;
            font-size: 7.2pt;
            line-height: 1.2;
            color: #1e293b;
        }
        .col-num {
            width: 6%;
            text-align: center;
        }
        .col-name {
            width: 56%;
            text-align: left;
            padding-left: 6px !important;
        }
        .col-hsn {
            width: 14%;
            text-align: center;
        }
        .col-qty {
            width: 12%;
            text-align: center;
            font-weight: bold;
        }
        .col-unit {
            width: 12%;
            text-align: center;
        }
        .total-row td {
            border-top: 1.2px solid #0f172a;
            border-bottom: 1.2px solid #0f172a;
            font-weight: bold;
            padding: 4.5px 4px;
            background-color: #ffffff;
            color: #0f172a;
        }
        .terms-block {
            margin-top: 8px;
            margin-bottom: 14px;
            font-size: 7.3pt;
            page-break-inside: avoid;
        }
        .section-title {
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
            font-size: 7.5pt;
        }
        .terms-val {
            font-size: 7.2pt;
            color: #334155;
            line-height: 1.25;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 7.3pt;
            page-break-inside: avoid;
        }
        .footer-left {
            width: 58%;
            vertical-align: top;
        }
        .footer-right {
            width: 42%;
            vertical-align: top;
            text-align: right;
        }
        .sign-block {
            margin-bottom: 14px;
        }
        .sign-line {
            margin-top: 4px;
            color: #334155;
        }
        .sign-box {
            float: right;
            width: 160px;
            text-align: center;
        }
        .sign-for-title {
            font-size: 7.5pt;
            color: #1e293b;
            text-align: center;
        }
        .sign-auth-title {
            font-size: 7.5pt;
            font-weight: bold;
            color: #0f172a;
            text-align: center;
        }
    </style>
</head>
<body>

@php
    $logoPath = public_path('images/linepix-logo-clean.png');
    $logoBase64 = (extension_loaded('gd') && file_exists($logoPath)) ? base64_encode(file_get_contents($logoPath)) : '';
    $linepixSvgPath = public_path('images/linepix-logo-clean.svg');
    $linepixSvgBase64 = file_exists($linepixSvgPath) ? base64_encode(file_get_contents($linepixSvgPath)) : '';

    $lead = $quotation->lead ?? null;
    $customerName = $lead?->customer_name ?? 'Customer';
    $address = $lead?->site_address ?: ($lead?->address ?? '');
    $customerGstin = $lead?->gst_number ?? '';

    $addressLines = [];
    if (!empty($address)) {
        $rawLines = preg_split('/\r\n|\r|\n/', $address);
        foreach ($rawLines as $l) {
            $l = trim($l);
            if ($l !== '') {
                $addressLines[] = $l;
            }
        }
    }

    $items = $quotation->items ?? collect();
    $totalQty = 0;
@endphp

    {{-- Top Header (Exact Linepix Format 3) --}}
    <table class="header-table">
        <tr>
            <td class="header-left">
                <div class="company-name">LINEPIX</div>
                <div>Plot No 553 LIG I, 27th Street,</div>
                <div>Tamil Nadu Housing Board, Avadi, Chennai - 54</div>
                <div>Phone no. : 8939884299</div>
                <div>Email : linepix.desk@gmail.com</div>
                <div>GSTIN : 33AHLPI3531N2Z7</div>
                <div>State: 33-Tamil Nadu</div>
            </td>
            <td class="header-right">
                @if($logoBase64)
                    <img src="data:image/png;base64,{{ $logoBase64 }}" class="logo-img" alt="Linepix">
                @else
                    <img src="data:image/svg+xml;base64,{{ $linepixSvgBase64 }}" class="logo-img" alt="Linepix">
                @endif
            </td>
        </tr>
    </table>

    <hr class="header-divider">

    {{-- Document Title --}}
    <div class="doc-title">Delivery Challan</div>

    {{-- Two Column Meta Table --}}
    <table class="meta-table">
        <tr>
            <td class="meta-left">
                <div class="meta-heading">Delivery Challan For</div>
                <div class="client-name">{{ $customerName }}</div>
                @foreach($addressLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
                @if(!empty($customerGstin))
                    <div style="margin-top: 2px;">GSTIN : {{ $customerGstin }}</div>
                @endif
                <div>State: 33-Tamil Nadu</div>
            </td>
            <td class="meta-right">
                <div class="meta-heading">Challan Details</div>
                <div>Challan No. : {{ $challanNo }}</div>
                <div>Date : {{ $formattedDate }}</div>
                <div>Place of supply: 33-Tamil Nadu</div>
            </td>
        </tr>
    </table>

    {{-- Items Table (Linepix Blue Header, Quantities Only) --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="col-num">#</th>
                <th class="col-name th-left">Item name</th>
                <th class="col-hsn">HSN/ SAC</th>
                <th class="col-qty">Quantity</th>
                <th class="col-unit">Unit</th>
            </tr>
        </thead>
        <tbody>
            @php $idx = 1; @endphp
            @forelse($items as $item)
                @php
                    $qty = (int) ($item->quantity ?? 1);
                    $totalQty += $qty;
                    $hsn = $item->hsn_code ?: '';
                    $unit = $item->unit ?? 'Nos';
                @endphp
                <tr>
                    <td class="col-num">{{ $idx++ }}</td>
                    <td class="col-name">
                        <div style="font-weight: bold;">{{ $item->item_name }}</div>
                        @if(!empty($item->description))
                            <div style="font-size: 6.9pt; color: #475569; margin-top: 1px;">{!! nl2br(e($item->description)) !!}</div>
                        @endif
                    </td>
                    <td class="col-hsn">{{ $hsn }}</td>
                    <td class="col-qty">{{ $qty }}</td>
                    <td class="col-unit">{{ $unit }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 10px; color: #64748b;">No items found in this delivery challan.</td>
                </tr>
            @endforelse

            {{-- Total Row --}}
            <tr class="total-row">
                <td colspan="3" style="text-align: left; padding-left: 6px;">Total</td>
                <td class="col-qty">{{ $totalQty }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    {{-- Terms & Signatory --}}
    <div class="terms-block">
        <div class="section-title">Terms and Conditions</div>
        <div class="terms-val">Thanks for doing business with us!</div>
    </div>

    <table class="footer-table">
        <tr>
            <td class="footer-left">
                <div class="sign-block">
                    <div class="section-title">Received By</div>
                    <div class="sign-line">Name:</div>
                    <div class="sign-line">Comment:</div>
                    <div class="sign-line">Date:</div>
                    <div class="sign-line">Signature:</div>
                </div>
                <div class="sign-block" style="margin-bottom: 0;">
                    <div class="section-title">Delivered By</div>
                    <div class="sign-line">Name:</div>
                    <div class="sign-line">Comment:</div>
                    <div class="sign-line">Date:</div>
                    <div class="sign-line">Signature:</div>
                </div>
            </td>
            <td class="footer-right">
                <div class="sign-box">
                    <div class="sign-for-title">For : LINEPIX</div>
                    <div style="height: 44px;"></div>
                    <div class="sign-auth-title">Authorized Signatory</div>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
