<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\CreditTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CreditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CreditController extends Controller
{
    // Get credit info
    public function index(Request $request)
    {
        $distributor  = $request->user()->distributor;
        $transactions = CreditTransaction::where('distributor_id', $distributor->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => [
                'credit_limit'     => number_format($distributor->credit_limit, 2),
                'credit_used'      => number_format($distributor->credit_used, 2),
                'available_credit' => number_format($distributor->available_credit, 2),
                'credit_score'     => $distributor->credit_score,
                'credit_status'    => $distributor->credit_status,
                'tier'             => $distributor->tier,
                'can_use_credit'   => CreditService::canUseCredit($distributor),
                'transactions'     => $transactions,
            ],
        ]);
    }

    // Pay for order using credit
    public function payWithCredit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_number' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user        = $request->user();
        $distributor = $user->distributor;

        // Check if credit is enabled for this tier
        if (!CreditService::canUseCredit($distributor)) {
            return response()->json([
                'success' => false,
                'message' => 'Credit / pay-later is only available for Silver, Gold, and Platinum distributors with an active credit account.',
            ], 403);
        }

        $order = Order::where('order_number', $request->order_number)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        if ($order->payment_status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'This order has already been paid.',
            ], 400);
        }

        $amountDue = $order->total_amount - $order->amount_paid;

        // Check available credit
        if (!CreditService::hasEnoughCredit($distributor, $amountDue)) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credit. Available credit is ₦' . number_format($distributor->available_credit, 2) . ' but ₦' . number_format($amountDue, 2) . ' is required.',
            ], 400);
        }

        // Determine due days based on tier
        $dueDays = match($distributor->tier) {
            'silver'   => 30,
            'gold'     => 45,
            'platinum' => 60,
            default    => 30,
        };

        // Use credit
        $creditTransaction = CreditService::useCredit(
            $distributor,
            $amountDue,
            $order->id,
            $dueDays
        );

        // Create payment record
        Payment::create([
            'order_id' => $order->id,
            'user_id'  => $user->id,
            'gateway'  => 'credit',
            'amount'   => $amountDue,
            'status'   => 'success',
        ]);

        // Update order
        $order->update([
            'amount_paid'    => $order->total_amount,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);

        // Notify distributor
        NotificationService::send(
            $user->id,
            'Order Paid on Credit',
            "Your order {$order->order_number} has been paid using credit. Payment of ₦" . number_format($amountDue, 2) . " is due by " . $creditTransaction->due_date->format('M d, Y') . ".",
            'credit'
        );

        return response()->json([
            'success' => true,
            'message' => 'Order paid on credit successfully.',
            'data'    => [
                'order_number'     => $order->order_number,
                'amount'           => number_format($amountDue, 2),
                'due_date'         => $creditTransaction->due_date->format('M d, Y'),
                'credit_used'      => number_format($distributor->fresh()->credit_used, 2),
                'available_credit' => number_format($distributor->fresh()->available_credit, 2),
                'order_status'     => 'confirmed',
            ],
        ]);
    }

    // Repay credit
    public function repay(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_number' => 'nullable|string',
            'amount'       => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user        = $request->user();
        $distributor = $user->distributor;

        $orderId = null;
        if ($request->order_number) {
            $order   = Order::where('order_number', $request->order_number)->first();
            $orderId = $order?->id;
        }

        // Check wallet has enough to repay
        if ($distributor->wallet_balance < $request->amount) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient wallet balance to repay. Please top up your wallet first.',
            ], 400);
        }

        // Deduct from wallet
        $distributor->decrement('wallet_balance', $request->amount);

        // Repay credit
        CreditService::repayCredit($distributor, $request->amount, $orderId);

        // Update credit score
        CreditService::updateCreditScore($distributor->fresh());

        // Notify
        NotificationService::send(
            $user->id,
            'Credit Repaid',
            '₦' . number_format($request->amount, 2) . ' credit repayment received. Your available credit has been updated.',
            'credit'
        );

        return response()->json([
            'success' => true,
            'message' => 'Credit repaid successfully.',
            'data'    => [
                'amount_repaid'    => number_format($request->amount, 2),
                'credit_used'      => number_format($distributor->fresh()->credit_used, 2),
                'available_credit' => number_format($distributor->fresh()->available_credit, 2),
                'credit_score'     => $distributor->fresh()->credit_score,
            ],
        ]);
    }
}