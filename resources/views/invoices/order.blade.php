<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $is_proforma ?? false ? 'Proforma Invoice' : 'Invoice' }} - {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #1a1a1a;
            background: #ffffff;
        }

        /* ── TOP ACCENT BAR ── */
        .accent-bar {
            height: 6px;
            background: linear-gradient(to right, #F59E0B, #D97706, #F59E0B);
        }

        /* ── HEADER ── */
        .header {
            background: #0A0A0A;
            color: white;
            padding: 28px 36px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .company-logo-area {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .company-name {
            font-size: 26px;
            font-weight: bold;
            color: #F59E0B;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .company-tagline {
            font-size: 9px;
            color: #F59E0B;
            letter-spacing: 3px;
            text-transform: uppercase;
            opacity: 0.7;
        }

        .company-details {
            font-size: 10px;
            color: #aaaaaa;
            margin-top: 8px;
            line-height: 1.7;
        }

        .invoice-title-area {
            text-align: right;
        }

        .invoice-title {
            font-size: 32px;
            font-weight: bold;
            color: #F59E0B;
            letter-spacing: 4px;
            text-transform: uppercase;
        }

        .invoice-badge {
            display: inline-block;
            background: #F59E0B;
            color: #0A0A0A;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            padding: 3px 10px;
            border-radius: 2px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .invoice-meta {
            font-size: 11px;
            color: #cccccc;
            margin-top: 10px;
            line-height: 1.8;
        }

        .invoice-meta strong {
            color: #F59E0B;
            font-size: 13px;
        }

        /* ── DIVIDER ── */
        .divider {
            height: 3px;
            background: #F59E0B;
            margin: 0;
        }

        .divider-thin {
            height: 1px;
            background: #eeeeee;
            margin: 0 36px;
        }

        /* ── BODY ── */
        .body {
            padding: 28px 36px;
        }

        /* ── SECTION TITLE ── */
        .section-title {
            font-size: 9px;
            font-weight: bold;
            color: #F59E0B;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #F59E0B;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .section-title::before {
            content: '';
            display: inline-block;
            width: 4px;
            height: 14px;
            background: #F59E0B;
            border-radius: 2px;
        }

        /* ── BILL TO / ORDER DETAILS GRID ── */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 28px;
        }

        .info-card {
            background: #fafafa;
            border: 1px solid #f0f0f0;
            border-left: 4px solid #F59E0B;
            border-radius: 4px;
            padding: 14px 16px;
        }

        .info-label {
            font-size: 10px;
            color: #888888;
            margin-bottom: 1px;
        }

        .info-value {
            font-size: 13px;
            font-weight: bold;
            color: #0A0A0A;
            margin-bottom: 4px;
        }

        .info-sub {
            font-size: 10px;
            color: #555555;
            line-height: 1.6;
        }

        /* ── ORDER META ROWS ── */
        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            border-bottom: 1px dashed #eeeeee;
            font-size: 11px;
        }

        .meta-row:last-child { border-bottom: none; }
        .meta-label { color: #888888; }
        .meta-value { font-weight: bold; color: #1a1a1a; }

        /* ── STATUS BADGES ── */
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .status-paid     { background: #d1fae5; color: #065f46; }
        .status-unpaid   { background: #fee2e2; color: #991b1b; }
        .status-partial  { background: #fef3c7; color: #92400e; }
        .status-pending  { background: #e0f2fe; color: #0369a1; }

        /* ── ITEMS TABLE ── */
        .items-section { margin-bottom: 28px; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
            border-radius: 4px;
            overflow: hidden;
        }

        thead tr {
            background: #0A0A0A;
        }

        th {
            color: #F59E0B;
            padding: 11px 12px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        th:last-child, td:last-child { text-align: right; }
        th:nth-child(5), td:nth-child(5) { text-align: center; }

        tbody tr { border-bottom: 1px solid #f0f0f0; }

        td {
            padding: 10px 12px;
            font-size: 11px;
            color: #333333;
        }

        tbody tr:nth-child(even) { background: #fafafa; }
        tbody tr:last-child { border-bottom: 2px solid #F59E0B; }

        .product-name { font-weight: bold; color: #0A0A0A; }
        .sku-text { font-size: 10px; color: #888; margin-top: 2px; }

        /* ── TOTALS ── */
        .totals-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 28px;
        }

        .totals-box {
            width: 360px;
            border: 1px solid #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .totals-header {
            background: #0A0A0A;
            color: #F59E0B;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 9px 16px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 16px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 11px;
        }

        .total-row:last-child { border-bottom: none; }
        .total-label { color: #666666; }
        .total-amount { font-weight: bold; color: #1a1a1a; }
        .total-separator { color: #F59E0B; font-weight: bold; margin: 0 6px; }

        .total-final-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 13px 16px;
            background: #F59E0B;
        }

        .total-final-label {
            font-size: 11px;
            font-weight: bold;
            color: #0A0A0A;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .total-final-amount {
            font-size: 18px;
            font-weight: bold;
            color: #0A0A0A;
        }

        .total-final-sep {
            color: #0A0A0A;
            font-weight: bold;
            margin: 0 6px;
            opacity: 0.6;
        }

        .paid-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 16px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 11px;
            background: #f9fdf9;
        }

        .balance-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 16px;
            font-size: 11px;
            background: #fff9f9;
        }

        /* ── DELIVERY INFO ── */
        .delivery-card {
            background: #fafafa;
            border: 1px solid #f0f0f0;
            border-left: 4px solid #0A0A0A;
            border-radius: 4px;
            padding: 14px 16px;
            margin-bottom: 28px;
        }

        .delivery-detail {
            font-size: 11px;
            color: #444444;
            line-height: 1.8;
        }

        /* ── PROFORMA WATERMARK ── */
        .proforma-watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 90px;
            color: rgba(245, 158, 11, 0.06);
            font-weight: bold;
            z-index: -1;
            letter-spacing: 8px;
            text-transform: uppercase;
        }

        /* ── FOOTER ── */
        .footer {
            background: #0A0A0A;
            padding: 20px 36px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-left {
            font-size: 10px;
            color: #888888;
            line-height: 1.7;
        }

        .footer-left strong { color: #F59E0B; }

        .footer-right {
            text-align: right;
            font-size: 9px;
            color: #555555;
        }

        .footer-stamp {
            display: inline-block;
            border: 2px solid #F59E0B;
            color: #F59E0B;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 2px;
            padding: 4px 10px;
            border-radius: 3px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        /* ── BOTTOM ACCENT ── */
        .bottom-bar {
            height: 4px;
            background: linear-gradient(to right, #F59E0B, #D97706);
        }
    </style>
</head>
<body>

@if($is_proforma ?? false)
<div class="proforma-watermark">PROFORMA</div>
@endif

<!-- Top Accent -->
<div class="accent-bar"></div>

<!-- Header -->
<div class="header">
    <div class="company-logo-area">
        <div class="company-name">{{ $company['name'] }}</div>
        <div class="company-tagline">Quality Plastics · Since Excellence</div>
        <div class="company-details">
            {{ $company['address'] }}<br>
            Tel: {{ $company['phone'] }}<br>
            {{ $company['email'] }}<br>
            {{ $company['rc'] }}
        </div>
    </div>
    <div class="invoice-title-area">
        <div class="invoice-badge">
            {{ $is_proforma ?? false ? 'Proforma' : 'Tax Invoice' }}
        </div>
        <div class="invoice-title">
            {{ $is_proforma ?? false ? 'PROFORMA' : 'INVOICE' }}
        </div>
        <div class="invoice-meta">
            <strong>{{ $order->order_number }}</strong><br>
            Date: {{ $order->created_at->format('d M, Y') }}<br>
            Generated: {{ $generated_at }}
        </div>
    </div>
</div>
<div class="divider"></div>

<!-- Body -->
<div class="body">

    <!-- Bill To + Order Details -->
    <div class="info-grid">
        <div>
            <div class="section-title">Bill To</div>
            <div class="info-card">
                <div class="info-value">{{ $distributor->business_name }}</div>
                <div class="info-label">Distributor ID: {{ $distributor->distributor_id }}</div>
                <div class="info-sub" style="margin-top: 8px;">
                    {{ $distributor->business_address }}<br>
                    {{ $distributor->city }}, {{ $distributor->state }}<br>
                    {{ $distributor->contact_phone }}<br>
                    {{ $distributor->contact_email }}
                </div>
            </div>
        </div>
        <div>
            <div class="section-title">Order Details</div>
            <div class="info-card">
                <div class="meta-row">
                    <span class="meta-label">Order Number</span>
                    <span class="meta-value">{{ $order->order_number }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Order Date</span>
                    <span class="meta-value">{{ $order->created_at->format('d M, Y') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Delivery Type</span>
                    <span class="meta-value">{{ ucfirst($order->delivery_type) }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Payment Method</span>
                    <span class="meta-value">{{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Payment Status</span>
                    <span class="status-badge status-{{ $order->payment_status }}">
                        {{ strtoupper($order->payment_status) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="items-section">
        <div class="section-title">Order Items</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Color</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><div class="product-name">{{ $item->product_name }}</div></td>
                    <td><span class="sku-text">{{ $item->product_sku }}</span></td>
                    <td>{{ $item->color ?? 'N/A' }}</td>
                    <td style="text-align:center;">{{ number_format($item->quantity) }}</td>
                    <td style="text-align:right;">= &#8358;{{ number_format($item->unit_price, 2) }}</td>
                    <td style="text-align:right;">= &#8358;{{ number_format($item->subtotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Totals -->
    <div class="totals-wrapper">
        <div class="totals-box">
            <div class="totals-header">Payment Summary</div>

            <div class="total-row">
                <span class="total-label">Subtotal</span>
                <span class="total-amount">
                    <span class="total-separator">=</span> &#8358;{{ number_format($order->subtotal, 2) }}
                </span>
            </div>

            <div class="total-row">
                <span class="total-label">VAT (7.5%)</span>
                <span class="total-amount">
                    <span class="total-separator">=</span> &#8358;{{ number_format($order->vat_amount, 2) }}
                </span>
            </div>

            <div class="total-row">
                <span class="total-label">Delivery Fee</span>
                <span class="total-amount">
                    <span class="total-separator">=</span> &#8358;{{ number_format($order->delivery_fee, 2) }}
                </span>
            </div>

            @if($order->discount_amount > 0)
            <div class="total-row">
                <span class="total-label">Discount</span>
                <span class="total-amount" style="color: #065f46;">
                    <span class="total-separator">-</span> &#8358;{{ number_format($order->discount_amount, 2) }}
                </span>
            </div>
            @endif

            <div class="total-final-row">
                <span class="total-final-label">Total Due</span>
                <span class="total-final-amount">
                    <span class="total-final-sep">=</span> &#8358;{{ number_format($order->total_amount, 2) }}
                </span>
            </div>

            @if(!($is_proforma ?? false))
            <div class="paid-row">
                <span style="color: #065f46; font-weight: bold;">Amount Paid</span>
                <span style="color: #065f46; font-weight: bold;">
                    <span style="color: #F59E0B; margin-right: 6px;">=</span> &#8358;{{ number_format($order->amount_paid, 2) }}
                </span>
            </div>
            <div class="balance-row">
                <span style="color: #991b1b; font-weight: bold;">Balance Due</span>
                <span style="color: #991b1b; font-weight: bold;">
                    <span style="color: #F59E0B; margin-right: 6px;">=</span> &#8358;{{ number_format($order->total_amount - $order->amount_paid, 2) }}
                </span>
            </div>
            @endif
        </div>
    </div>

    <!-- Delivery Info -->
    @if($order->delivery_type === 'delivery')
    <div>
        <div class="section-title">Delivery Information</div>
        <div class="delivery-card">
            <div class="delivery-detail">
                <strong>Address:</strong> {{ $order->delivery_address }}, {{ $order->delivery_city }}, {{ $order->delivery_state }}
                @if($order->order_notes)
                <br><strong>Notes:</strong> {{ $order->order_notes }}
                @endif
            </div>
        </div>
    </div>
    @endif

</div>

<!-- Footer -->
<div class="divider"></div>
<div class="footer">
    <div class="footer-left">
        <strong>{{ $company['name'] }}</strong><br>
        {{ $company['phone'] }} &nbsp;|&nbsp; {{ $company['email'] }}<br>
        @if(isset($company['website'])){{ $company['website'] }}@endif
    </div>
    <div class="footer-right">
        <div class="footer-stamp">
            {{ $is_proforma ?? false ? 'Proforma Invoice' : 'Computer Generated Invoice' }}
        </div>
        <br>No signature required
    </div>
</div>
<div class="bottom-bar"></div>

</body>
</html>