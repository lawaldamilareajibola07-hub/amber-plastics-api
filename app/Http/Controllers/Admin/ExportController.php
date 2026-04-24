<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExportController extends Controller
{
    // Export payments to QuickBooks CSV format
    public function quickbooksPayments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $payments = Payment::with(['order.distributor', 'user'])
            ->where('status', 'success')
            ->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ])
            ->get();

        // QuickBooks IIF format
        $output = "!TRNS\tTRNSTYPE\tDATE\tACCNT\tNAME\tAMOUNT\tDOCNUM\tMEMO\n";
        $output .= "!SPL\tTRNSTYPE\tDATE\tACCNT\tAMOUNT\tMEMO\n";
        $output .= "!ENDTRNS\n";

        foreach ($payments as $payment) {
            $date        = $payment->created_at->format('m/d/Y');
            $amount      = number_format($payment->amount, 2, '.', '');
            $distributor = $payment->order?->distributor?->business_name ?? 'Unknown';
            $docNum      = $payment->reference;
            $memo        = "Order {$payment->order?->order_number} — {$payment->gateway}";

            $output .= "TRNS\tCASH SALE\t{$date}\tAccounts Receivable\t{$distributor}\t{$amount}\t{$docNum}\t{$memo}\n";
            $output .= "SPL\tCASH SALE\t{$date}\tSales\t-{$amount}\t{$memo}\n";
            $output .= "ENDTRNS\n";
        }

        $filename = "amber-quickbooks-{$request->from_date}-to-{$request->to_date}.iif";

        return response($output, 200, [
            'Content-Type'        => 'application/octet-stream',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // Export to CSV for Sage
    public function sagePayments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $payments = Payment::with(['order.distributor'])
            ->where('status', 'success')
            ->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ])
            ->get();

        // Sage CSV format
        $csv = "Reference,Date,Customer,Description,Net Amount,VAT,Gross Amount,Payment Method\n";

        foreach ($payments as $payment) {
            $order       = $payment->order;
            $distributor = $order?->distributor?->business_name ?? 'Unknown';
            $vatAmount   = $order?->vat_amount ?? 0;
            $netAmount   = $payment->amount - $vatAmount;

            $csv .= implode(',', [
                $payment->reference,
                $payment->created_at->format('d/m/Y'),
                '"' . $distributor . '"',
                '"Order ' . ($order?->order_number ?? 'N/A') . '"',
                number_format($netAmount, 2),
                number_format($vatAmount, 2),
                number_format($payment->amount, 2),
                ucfirst(str_replace('_', ' ', $payment->gateway)),
            ]) . "\n";
        }

        $filename = "amber-sage-{$request->from_date}-to-{$request->to_date}.csv";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // Export orders to Excel CSV
    public function ordersCSV(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
            'status'    => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $query = Order::with(['distributor', 'items'])
            ->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ]);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $orders = $query->get();

        $csv = "Order Number,Date,Distributor,Distributor ID,State,Items,Subtotal,VAT,Delivery Fee,Total,Amount Paid,Balance,Payment Status,Order Status,Payment Method\n";

        foreach ($orders as $order) {
            $csv .= implode(',', [
                $order->order_number,
                $order->created_at->format('d/m/Y'),
                '"' . $order->distributor->business_name . '"',
                $order->distributor->distributor_id,
                $order->delivery_state ?? 'Pickup',
                $order->items->count(),
                number_format($order->subtotal, 2),
                number_format($order->vat_amount, 2),
                number_format($order->delivery_fee, 2),
                number_format($order->total_amount, 2),
                number_format($order->amount_paid, 2),
                number_format($order->total_amount - $order->amount_paid, 2),
                ucfirst($order->payment_status),
                ucfirst($order->status),
                ucfirst(str_replace('_', ' ', $order->payment_method)),
            ]) . "\n";
        }

        $filename = "amber-orders-{$request->from_date}-to-{$request->to_date}.csv";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // Export distributors to CSV
    public function distributorsCSV()
    {
        $distributors = \App\Models\Distributor::with('user')->get();

        $csv = "Distributor ID,Business Name,CAC Number,Contact Person,Phone,Email,State,City,Tier,Total Orders,Total Spent,Credit Limit,Credit Used,Wallet Balance,Status,Registration Date\n";

        foreach ($distributors as $d) {
            $csv .= implode(',', [
                $d->distributor_id,
                '"' . $d->business_name . '"',
                $d->cac_number,
                '"' . $d->contact_person . '"',
                $d->contact_phone,
                $d->contact_email,
                $d->state,
                $d->city,
                ucfirst($d->tier),
                $d->total_orders,
                number_format($d->total_spent, 2),
                number_format($d->credit_limit, 2),
                number_format($d->credit_used, 2),
                number_format($d->wallet_balance, 2),
                ucfirst($d->user->status),
                $d->created_at->format('d/m/Y'),
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="amber-distributors.csv"',
        ]);
    }

    // Export purchase orders to CSV
    public function purchaseOrdersCSV(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $pos = PurchaseOrder::with(['supplier', 'items.rawMaterial'])
            ->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ])
            ->get();

        $csv = "PO Number,Date,Supplier,Material,Quantity,Unit,Unit Cost,Subtotal,Total PO Amount,Status,Expected Delivery,Actual Delivery\n";

        foreach ($pos as $po) {
            foreach ($po->items as $item) {
                $csv .= implode(',', [
                    $po->po_number,
                    $po->created_at->format('d/m/Y'),
                    '"' . $po->supplier->name . '"',
                    '"' . $item->material_name . '"',
                    $item->quantity,
                    $item->unit,
                    number_format($item->unit_cost, 2),
                    number_format($item->subtotal, 2),
                    number_format($po->total_amount, 2),
                    ucfirst($po->status),
                    $po->expected_delivery_date?->format('d/m/Y') ?? 'N/A',
                    $po->delivered_at?->format('d/m/Y') ?? 'Pending',
                ]) . "\n";
            }
        }

        $filename = "amber-purchase-orders-{$request->from_date}-to-{$request->to_date}.csv";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}