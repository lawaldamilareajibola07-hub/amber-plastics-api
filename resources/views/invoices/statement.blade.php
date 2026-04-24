<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Statement of Account - {{ $distributor->distributor_id }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #1a1a1a;
            background: #ffffff;
        }

        /* ── ACCENT BARS ── */
        .accent-bar-top {
            height: 6px;
            background: linear-gradient(to right, #F59E0B, #D97706, #F59E0B);
        }

        .accent-bar-bottom {
            height: 4px;
            background: linear-gradient(to right, #F59E0B, #D97706);
        }

        /* ── HEADER ── */
        .header {
            background: #0A0A0A;
            padding: 28px 36px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .header-left {}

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
            opacity: 0.6;
            margin-top: 3px;
        }

        .company-details {
            font-size: 10px;
            color: #aaaaaa;
            margin-top: 10px;
            line-height: 1.8;
        }

        .header-right {
            text-align: right;
        }

        .doc-badge {
            display: inline-block;
            background: #F59E0B;
            color: #0A0A0A;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            padding: 3px 12px;
            border-radius: 2px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .doc-title {
            font-size: 28px;
            font-weight: bold;
            color: #ffffff;
            letter-spacing: 3px;
            text-transform: uppercase;
            line-height: 1.1;
        }

        .doc-title span {
            color: #F59E0B;
        }

        .doc-meta {
            font-size: 10px;
            color: #aaaaaa;
            margin-top: 10px;
            line-height: 1.8;
        }

        .doc-meta strong {
            color: #F59E0B;
        }

        .period-pill {
            display: inline-block;
            background: rgba(245,158,11,0.15);
            border: 1px solid rgba(245,158,11,0.4);
            color: #F59E0B;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 4px 12px;
            border-radius: 20px;
            margin-top: 8px;
            text-transform: uppercase;
        }

        /* ── ORANGE DIVIDER ── */
        .divider { height: 3px; background: #F59E0B; }

        /* ── BODY ── */
        .body { padding: 28px 36px; }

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

        /* ── INFO GRID ── */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 28px;
        }

        .info-card {
            background: #fafafa;
            border: 1px solid #f0f0f0;
            border-left: 4px solid #F59E0B;
            border-radius: 4px;
            padding: 14px 16px;
        }

        .info-card-dark {
            background: #0A0A0A;
            border: 1px solid #222222;
            border-left: 4px solid #F59E0B;
            border-radius: 4px;
            padding: 14px 16px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px dashed #eeeeee;
            font-size: 11px;
        }

        .info-row-dark {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px dashed #222222;
            font-size: 11px;
        }

        .info-row:last-child,
        .info-row-dark:last-child { border-bottom: none; }

        .info-label { color: #888888; }
        .info-label-dark { color: #888888; }
        .info-value { font-weight: bold; color: #1a1a1a; }
        .info-value-dark { font-weight: bold; color: #ffffff; }

        .card-heading {
            font-size: 13px;
            font-weight: bold;
            color: #0A0A0A;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #eeeeee;
        }

        .card-heading-dark {
            font-size: 13px;
            font-weight: bold;
            color: #F59E0B;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #222222;
        }

        /* ── KPI STRIP ── */
        .kpi-strip {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 0;
            margin-bottom: 28px;
            border: 1px solid #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .kpi-box {
            padding: 14px 16px;
            border-right: 1px solid #f0f0f0;
            background: #fafafa;
        }

        .kpi-box:last-child { border-right: none; }
        .kpi-box:first-child { border-left: 4px solid #F59E0B; }

        .kpi-label {
            font-size: 9px;
            color: #888888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .kpi-value {
            font-size: 16px;
            font-weight: bold;
            color: #0A0A0A;
        }

        .kpi-value.green { color: #065f46; }
        .kpi-value.red   { color: #991b1b; }
        .kpi-value.amber { color: #F59E0B; }

        /* ── TABLE ── */
        .table-section { margin-bottom: 28px; }

        table { width: 100%; border-collapse: collapse; border-radius: 4px; overflow: hidden; }

        thead tr { background: #0A0A0A; }

        th {
            color: #F59E0B;
            padding: 10px 11px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        th.right, td.right { text-align: right; }
        th.center, td.center { text-align: center; }

        tbody tr { border-bottom: 1px solid #f0f0f0; }
        tbody tr:nth-child(even) { background: #fafafa; }
        tbody tr:last-child { border-bottom: 2px solid #F59E0B; }

        td { padding: 9px 11px; font-size: 11px; color: #333333; }

        .order-num { font-weight: bold; color: #0A0A0A; font-size: 11px; }
        .date-text { color: #555555; font-size: 10px; }

        /* ── STATUS BADGES ── */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .paid     { background: #d1fae5; color: #065f46; }
        .unpaid   { background: #fee2e2; color: #991b1b; }
        .partial  { background: #fef3c7; color: #92400e; }
        .pending  { background: #e0f2fe; color: #0369a1; }

        /* ── SUMMARY BOX ── */
        .summary-outer {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 28px;
        }

        .summary-box {
            width: 380px;
            border-radius: 4px;
            overflow: hidden;
            border: 1px solid #f0f0f0;
        }

        .summary-header {
            background: #0A0A0A;
            color: #F59E0B;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 9px 16px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 16px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 11px;
        }

        .summary-row:last-child { border-bottom: none; }
        .s-label { color: #666666; }
        .s-value { font-weight: bold; color: #1a1a1a; }

        .summary-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 13px 16px;
            background: #F59E0B;
        }

        .s-total-label {
            font-size: 11px;
            font-weight: bold;
            color: #0A0A0A;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .s-total-value {
            font-size: 18px;
            font-weight: bold;
            color: #0A0A0A;
        }

        .sep { color: #F59E0B; font-weight: bold; margin: 0 5px; }
        .sep-dark { color: #0A0A0A; font-weight: bold; margin: 0 5px; opacity: 0.5; }

        /* ── NOTICE BOX ── */
        .notice-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 4px solid #F59E0B;
            border-radius: 4px;
            padding: 12px 16px;
            font-size: 10px;
            color: #78350f;
            margin-bottom: 28px;
            line-height: 1.7;
        }

        .notice-box strong { color: #92400e; }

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
            line-height: 1.8;
        }

        .footer-left strong { color: #F59E0B; }

        .footer-right { text-align: right; }

        .footer-stamp {
            display: inline-block;
            border: 2px solid #F59E0B;
            color: #F59E0B;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 2px;
            padding: 4px 12px;
            border-radius: 3px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .footer-note {
            font-size: 9px;
            color: #555555;
            margin-top: 4px;
        }
    </style>
</head>
<body>

<!-- Top Accent -->
<div class="accent-bar-top"></div>

<!-- Header -->
<div class="header">
    <div class="header-left">
        <div class="company-name">{{ $company['name'] }}</div>
        <div class="company-tagline">Quality Plastics · Wholesale Distribution</div>
        <div class="company-details">
            {{ $company['address'] }}<br>
            Tel: {{ $company['phone'] }}<br>
            {{ $company['email'] }}<br>
            {{ $company['rc'] }}
        </div>
    </div>
    <div class="header-right">
        <div class="doc-badge">Official Document</div>
        <div class="doc-title">STATEMENT<br><span>OF ACCOUNT</span></div>
        <div class="doc-meta">
            Generated: <strong>{{ $generated_at }}</strong><br>
            Prepared for: <strong>{{ $distributor->distributor_id }}</strong>
        </div>
        <div class="period-pill">
            Period: {{ $from_date }} &mdash; {{ $to_date }}
        </div>
    </div>
</div>
<div class="divider"></div>

<!-- Body -->
<div class="body">

    <!-- Distributor + Account Info -->
    <div class="info-grid">
        <div>
            <div class="section-title">Distributor Details</div>
            <div class="info-card">
                <div class="card-heading">{{ $distributor->business_name }}</div>
                <div class="info-row">
                    <span class="info-label">Distributor ID</span>
                    <span class="info-value">{{ $distributor->distributor_id }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tier</span>
                    <span class="info-value">{{ ucfirst($distributor->tier) }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">State</span>
                    <span class="info-value">{{ $distributor->state }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone</span>
                    <span class="info-value">{{ $distributor->contact_phone }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value">{{ $distributor->contact_email }}</span>
                </div>
            </div>
        </div>
        <div>
            <div class="section-title">Account Summary</div>
            <div class="info-card-dark">
                <div class="card-heading-dark">Financial Overview</div>
                <div class="info-row-dark">
                    <span class="info-label-dark">Total Orders</span>
                    <span class="info-value-dark">{{ $summary['total_orders'] }}</span>
                </div>
                <div class="info-row-dark">
                    <span class="info-label-dark">Total Value</span>
                    <span class="info-value-dark"><span class="sep" style="color:#F59E0B;">=</span> &#8358;{{ number_format($summary['total_value'], 2) }}</span>
                </div>
                <div class="info-row-dark">
                    <span class="info-label-dark">Total Paid</span>
                    <span style="font-weight:bold; color:#34d399;"><span class="sep" style="color:#F59E0B;">=</span> &#8358;{{ number_format($summary['total_paid'], 2) }}</span>
                </div>
                <div class="info-row-dark">
                    <span class="info-label-dark">Outstanding Balance</span>
                    <span style="font-weight:bold; color:#f87171;"><span class="sep" style="color:#F59E0B;">=</span> &#8358;{{ number_format($summary['total_balance'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="kpi-strip">
        <div class="kpi-box">
            <div class="kpi-label">Total Orders</div>
            <div class="kpi-value amber">{{ $summary['total_orders'] }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Total Value</div>
            <div class="kpi-value">&#8358;{{ number_format($summary['total_value'], 2) }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Amount Paid</div>
            <div class="kpi-value green">&#8358;{{ number_format($summary['total_paid'], 2) }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Balance Due</div>
            <div class="kpi-value red">&#8358;{{ number_format($summary['total_balance'], 2) }}</div>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="table-section">
        <div class="section-title">Transaction History</div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Order No.</th>
                    <th class="center">Items</th>
                    <th class="right">Total Amount</th>
                    <th class="right">Amount Paid</th>
                    <th class="right">Balance</th>
                    <th>Method</th>
                    <th class="center">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                <tr>
                    <td><span class="date-text">{{ $order->created_at->format('d M, Y') }}</span></td>
                    <td><span class="order-num">{{ $order->order_number }}</span></td>
                    <td class="center">{{ $order->items->count() }}</td>
                    <td class="right"><span class="sep">=</span> &#8358;{{ number_format($order->total_amount, 2) }}</td>
                    <td class="right" style="color:#065f46; font-weight:bold;"><span class="sep">=</span> &#8358;{{ number_format($order->amount_paid, 2) }}</td>
                    <td class="right" style="color:#991b1b; font-weight:bold;"><span class="sep">=</span> &#8358;{{ number_format($order->total_amount - $order->amount_paid, 2) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</td>
                    <td class="center">
                        <span class="badge {{ $order->payment_status }}">{{ strtoupper($order->payment_status) }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Closing Summary -->
    <div class="summary-outer">
        <div class="summary-box">
            <div class="summary-header">Closing Balance Summary</div>
            <div class="summary-row">
                <span class="s-label">Total Orders</span>
                <span class="s-value">{{ $summary['total_orders'] }}</span>
            </div>
            <div class="summary-row">
                <span class="s-label">Total Invoice Value</span>
                <span class="s-value"><span class="sep">=</span> &#8358;{{ number_format($summary['total_value'], 2) }}</span>
            </div>
            <div class="summary-row">
                <span class="s-label">Total Amount Paid</span>
                <span class="s-value" style="color:#065f46;"><span class="sep">=</span> &#8358;{{ number_format($summary['total_paid'], 2) }}</span>
            </div>
            <div class="summary-total-row">
                <span class="s-total-label">Outstanding Balance</span>
                <span class="s-total-value">
                    <span class="sep-dark">=</span> &#8358;{{ number_format($summary['total_balance'], 2) }}
                </span>
            </div>
        </div>
    </div>

    <!-- Notice -->
    <div class="notice-box">
        <strong>Important Notice:</strong> This statement covers the period from <strong>{{ $from_date }}</strong> to <strong>{{ $to_date }}</strong>.
        If you have any discrepancies with this statement, please contact us within 7 business days of receipt.
        All amounts are in Nigerian Naira (&#8358;). Payments should reference your Distributor ID: <strong>{{ $distributor->distributor_id }}</strong>.
    </div>

</div>

<!-- Footer -->
<div class="divider"></div>
<div class="footer">
    <div class="footer-left">
        <strong>{{ $company['name'] }}</strong><br>
        {{ $company['address'] }}<br>
        {{ $company['phone'] }} &nbsp;|&nbsp; {{ $company['email'] }}
        @if(isset($company['website']))<br>{{ $company['website'] }}@endif
    </div>
    <div class="footer-right">
        <div class="footer-stamp">Computer Generated Statement</div>
        <div class="footer-note">No signature required &nbsp;|&nbsp; {{ $generated_at }}</div>
    </div>
</div>
<div class="accent-bar-bottom"></div>

</body>
</html>