<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Remittance Advice - {{ $payment->payment_reference }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 2px solid #0f2952; padding-bottom: 12px; margin-bottom: 16px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: middle; width: 60%; }
        .header-right { display: table-cell; vertical-align: middle; text-align: right; width: 40%; }
        .company-name { font-size: 16px; font-weight: bold; color: #0f2952; }
        .doc-title { font-size: 15px; font-weight: bold; color: #0f2952; text-transform: uppercase; letter-spacing: 0.5px; }
        .doc-ref { font-size: 11px; color: #475569; margin-top: 2px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; background: #dcfce7; color: #166534; font-weight: bold; font-size: 10px; margin-top: 4px; }
        .grid { display: table; width: 100%; margin-bottom: 16px; }
        .col { display: table-cell; width: 50%; vertical-align: top; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; }
        .box-left { margin-right: 8px; }
        .box-right { margin-left: 8px; }
        .box-title { font-size: 9px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; font-weight: bold; margin-bottom: 4px; }
        table.details { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.details th, table.details td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        table.details th { background: #0f2952; color: #ffffff; font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; }
        .amount-box { margin-top: 16px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 12px 14px; text-align: right; }
        .amount-label { font-size: 10px; text-transform: uppercase; color: #1e40af; font-weight: bold; }
        .amount-value { font-size: 18px; font-weight: bold; color: #0f2952; margin-top: 2px; }
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    @php
        $supplier = $payment->supplier;
        $po = $payment->purchaseOrder;
        $company = \App\Models\Company::query()->where('is_active', true)->first();
        $companyName = $company?->trade_name ?: ($company?->name ?: config('app.name', 'Precision IT Systems'));
        $methodLabel = strtoupper(str_replace('_', ' / ', $payment->payment_method ?: 'bank_transfer'));
    @endphp

    <div class="header">
        <div class="header-left">
            <div class="company-name">{{ $companyName }}</div>
            <div style="font-size: 10px; color: #475569;">
                {{ $company?->address ?? 'Accounts & Vendor Remittance Department' }}<br>
                Phone: {{ $company?->phone ?? '+91 96772 57774' }}
                @if($company?->email) | Email: {{ $company->email }} @endif
            </div>
        </div>
        <div class="header-right">
            <div class="doc-title">Remittance Advice</div>
            <div class="doc-ref">Ref: <strong>{{ $payment->payment_reference }}</strong></div>
            <div class="badge">PAYMENT REMITTED</div>
        </div>
    </div>

    <div class="grid">
        <div class="col">
            <div class="box box-left">
                <div class="box-title">Paid To (Vendor / Supplier)</div>
                <strong>{{ $supplier?->company_name ?: ($supplier?->name ?? 'Vendor Partner') }}</strong><br>
                @if($supplier?->contact_person) Attn: {{ $supplier->contact_person }}<br> @endif
                @if($supplier?->phone) Phone: {{ $supplier->phone }}<br> @endif
                @if($supplier?->email) Email: {{ $supplier->email }}<br> @endif
                @if($supplier?->gst_number) GSTIN: {{ $supplier->gst_number }} @endif
            </div>
        </div>
        <div class="col">
            <div class="box box-right">
                <div class="box-title">Voucher Summary</div>
                <strong>Payment Date:</strong> {{ $payment->payment_date ? $payment->payment_date->format('d M Y') : now()->format('d M Y') }}<br>
                <strong>Payment Mode:</strong> {{ $methodLabel }}<br>
                <strong>UTR / Reference:</strong> {{ $payment->transaction_reference ?: '—' }}<br>
                @if($po)
                    <strong>Against PO:</strong> {{ $po->po_number }}
                @endif
            </div>
        </div>
    </div>

    <table class="details">
        <thead>
            <tr>
                <th>Payment Reference</th>
                <th>Purchase Order</th>
                <th>Payment Date</th>
                <th>Mode</th>
                <th>UTR / Transaction Ref</th>
                <th style="text-align: right;">Amount Paid (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ $payment->payment_reference }}</strong></td>
                <td>{{ $po?->po_number ?? 'On-Account / Ledger' }}</td>
                <td>{{ $payment->payment_date ? $payment->payment_date->format('d M Y') : now()->format('d M Y') }}</td>
                <td>{{ $methodLabel }}</td>
                <td>{{ $payment->transaction_reference ?: '—' }}</td>
                <td style="text-align: right;"><strong>₹{{ number_format((float) $payment->amount, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>

    @if($payment->notes)
        <div class="box" style="margin-top: 12px;">
            <div class="box-title">Remarks / Notes</div>
            {{ $payment->notes }}
        </div>
    @endif

    <div class="amount-box">
        <div class="amount-label">Total Remitted Amount</div>
        <div class="amount-value">₹{{ number_format((float) $payment->amount, 2) }}</div>
    </div>

    <div class="footer">
        This is a computer-generated Payment Remittance Advice from {{ $companyName }}. Kindly confirm receipt and reconcile your ledger.
    </div>
</body>
</html>
