<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    // Get all payments
    public function index(Request $request)
    {
        $query = Payment::with(['order', 'user', 'verifiedBy'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by gateway
        if ($request->gateway) {
            $query->where('gateway', $request->gateway);
        }

        // Filter by date
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $payments = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $payments,
        ]);
    }

    // Verify bank transfer (Accountant)
    public function verifyBankTransfer(Request $request, $reference)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $payment = Payment::where('reference', $reference)
            ->where('gateway', 'bank_transfer')
            ->where('status', 'pending')
            ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found or already processed.',
            ], 404);
        }

        if ($request->action === 'approve') {
            // Approve payment
            $payment->update([
                'status'      => 'success',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            // Update order
            $order         = $payment->order;
            $newAmountPaid = $order->amount_paid + $payment->amount;
            $paymentStatus = $newAmountPaid >= $order->total_amount
                ? 'paid'
                : 'partial';

            $order->update([
                'amount_paid'    => $newAmountPaid,
                'payment_status' => $paymentStatus,
                'status'         => $paymentStatus === 'paid'
                    ? 'confirmed'
                    : $order->status,
            ]);

            // Notify distributor
            NotificationService::paymentConfirmed(
                $payment->user_id,
                $order->order_number,
                number_format($payment->amount, 2)
            );

            // Log activity
            ActivityLogService::log(
                $request,
                'verify_payment',
                'payment',
                "Approved bank transfer payment {$reference} of ₦" . number_format($payment->amount, 2),
                'payment',
                $reference
            );

            return response()->json([
                'success' => true,
                'message' => 'Bank transfer payment approved successfully.',
                'data'    => [
                    'reference'      => $reference,
                    'amount'         => number_format($payment->amount, 2),
                    'order_number'   => $order->order_number,
                    'payment_status' => $paymentStatus,
                ],
            ]);

        } else {
            // Reject payment
            $payment->update([
                'status'      => 'failed',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            // Notify distributor
            NotificationService::send(
                $payment->user_id,
                'Payment Rejected',
                "Your bank transfer payment for order {$payment->order->order_number} was rejected. Reason: {$request->notes}. Please resubmit.",
                'payment'
            );

            return response()->json([
                'success' => true,
                'message' => 'Bank transfer payment rejected.',
            ]);
        }
    }

    // Get pending bank transfers
    public function pendingBankTransfers()
    {
        $payments = Payment::with(['order', 'user'])
            ->where('gateway', 'bank_transfer')
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'count'   => $payments->count(),
            'data'    => $payments,
        ]);
    }

    // Payment stats
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total_payments'          => Payment::where('status', 'success')->count(),
                'total_amount_collected'  => Payment::where('status', 'success')->sum('amount'),
                'pending_bank_transfers'  => Payment::where('gateway', 'bank_transfer')->where('status', 'pending')->count(),
                'paystack_total'          => Payment::where('gateway', 'paystack')->where('status', 'success')->sum('amount'),
                'flutterwave_total'       => Payment::where('gateway', 'flutterwave')->where('status', 'success')->sum('amount'),
                'bank_transfer_total'     => Payment::where('gateway', 'bank_transfer')->where('status', 'success')->sum('amount'),
            ],
        ]);
    }
}